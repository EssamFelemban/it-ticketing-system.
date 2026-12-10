<?php
declare(strict_types=1);

/**
 * Oracle Fusion integration.
 *  - Login: the employee's Fusion username and password are checked against IDCS (grant_type=password).
 *  - Sync: employee records are read from HCM Workers by scripts/sync-fusion-users.php.
 * Credentials live only in .env on the server. Passwords are never stored or logged.
 */

function fusion_enabled(): bool
{
    return strtolower(env('FUSION_AUTH', 'false')) === 'true';
}

/** Client-credentials token for the integration app (used by the sync script). */
function fusion_app_token(): string
{
    static $token = null;
    static $expires = 0;
    if ($token !== null && time() < $expires - 60) {
        return $token;
    }
    $data = fusion_token_request([
        'grant_type' => 'client_credentials',
        'scope'      => env('FUSION_SCOPE'),
    ]);
    if (empty($data['access_token'])) {
        throw new RuntimeException('Fusion token request did not return an access token.');
    }
    $token   = (string) $data['access_token'];
    $expires = time() + (int) ($data['expires_in'] ?? 3600);
    return $token;
}

/**
 * Checks an employee's Fusion username and password.
 * Returns true when the password is valid, false when it is wrong.
 * Throws RuntimeException when Fusion cannot be reached or is misconfigured.
 */
function fusion_check_password(string $username, string $password): bool
{
    $ch = curl_init(env('FUSION_TOKEN_URL'));
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type' => 'password',
            'username'   => $username,
            'password'   => $password,
            'scope'      => env('FUSION_SCOPE'),
        ]),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . base64_encode(env('FUSION_CLIENT_ID') . ':' . env('FUSION_CLIENT_SECRET')),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Cannot reach Oracle IDCS: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string) $res, true) ?: [];
    if ($code === 200 && !empty($data['access_token'])) {
        return true;
    }
    // invalid_grant = wrong username or password. Anything else is a configuration problem (for example,
    // the password grant is not enabled for this IDCS app), so it must not look like a wrong password.
    if (($data['error'] ?? '') === 'invalid_grant') {
        return false;
    }
    throw new RuntimeException('IDCS password login failed (HTTP ' . $code . ', ' . ($data['error'] ?? 'no error code') . ')');
}

/** GET request to the Fusion REST API using the integration app token. */
function fusion_get(string $path): array
{
    $ch = curl_init(rtrim(env('FUSION_HOST'), '/') . $path);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . fusion_app_token(), 'Accept: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 60,
    ]);
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Cannot reach Oracle Fusion: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code !== 200) {
        throw new RuntimeException('Fusion API error (HTTP ' . $code . ') for ' . $path);
    }
    return json_decode((string) $res, true) ?: [];
}

/** @param array<string,string> $fields */
function fusion_token_request(array $fields): array
{
    $ch = curl_init(env('FUSION_TOKEN_URL'));
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($fields),
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . base64_encode(env('FUSION_CLIENT_ID') . ':' . env('FUSION_CLIENT_SECRET')),
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
    ]);
    $res = curl_exec($ch);
    if ($res === false) {
        $err = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Cannot reach Oracle IDCS: ' . $err);
    }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode((string) $res, true) ?: [];
    if ($code !== 200) {
        throw new RuntimeException('IDCS token request failed (HTTP ' . $code . ')');
    }
    return $data;
}

/**
 * Finds one HCM worker by employee number (PersonNumber) or work email.
 * Returns the worker record, or null when no worker matches.
 */
function fusion_find_worker(string $identifier): ?array
{
    $field = str_contains($identifier, '@') ? 'WorkEmail' : 'PersonNumber';
    $query = $field . '=' . rawurlencode($identifier);
    $data  = fusion_get('/hcmRestApi/resources/11.13.18.05/workers?q=' . $query . '&onlyData=true&limit=2');
    $items = $data['items'] ?? [];
    return count($items) === 1 ? $items[0] : null;
}

/**
 * Creates or updates a local user from a Fusion worker record. Returns the local user id, or null
 * when the worker has no usable employee number or work email.
 * The role is never changed here, so an administrator's role assignment is kept.
 */
function fusion_upsert_user(PDO $pdo, array $worker, string $stamp): ?int
{
    $personNumber = trim((string) ($worker['PersonNumber'] ?? ''));
    $email        = mb_strtolower(trim((string) ($worker['WorkEmail'] ?? '')));
    if ($personNumber === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    $name = trim((string) ($worker['DisplayName'] ?? '')) ?: $personNumber;

    $pdo->prepare("
        INSERT INTO users (full_name, employee_id, department, email, password_hash, role, is_active, source, last_synced_at)
        VALUES (?, ?, ?, ?, NULL, 'employee', 1, 'fusion', ?)
        ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), email = VALUES(email),
            department = VALUES(department), is_active = 1, source = 'fusion',
            last_synced_at = VALUES(last_synced_at)
    ")->execute([
        $name,
        $personNumber,
        'Not set', // TODO: department comes from the worker's assignment. Confirm the field name in your Fusion response.
        $email,
        $stamp,
    ]);

    $st = $pdo->prepare('SELECT id FROM users WHERE employee_id = ?');
    $st->execute([$personNumber]);
    $id = $st->fetchColumn();
    return $id === false ? null : (int) $id;
}
