<?php
declare(strict_types=1);

const STAFF_ROLES = ['support', 'admin', 'developer', 'consultant'];
const USER_ROLES = ['employee', 'support', 'admin', 'developer', 'consultant'];
const TICKET_STATUSES = ['open', 'in-progress', 'pending', 'resolved', 'closed'];
const TICKET_PRIORITIES = ['low', 'medium', 'high', 'critical'];
const SLA_HOURS = ['critical' => 4, 'high' => 8, 'medium' => 24, 'low' => 72];

/* ---------- helpers ---------- */

/** SQL expression that returns a UTC ISO-8601 string (e.g. 2026-12-01T10:00:00Z). */
function iso(string $column): string
{
    return "DATE_FORMAT($column, '%Y-%m-%dT%H:%i:%sZ')";
}

/** SQL list of staff role names, e.g. 'support','admin'. Built only from the constant above, never from user input. */
function staff_role_sql(): string
{
    return "'" . implode("','", STAFF_ROLES) . "'";
}

function safe_user(array $u): array
{
    return [
        'id' => (int) $u['id'],
        'name' => $u['full_name'],
        'userId' => $u['employee_id'],
        'department' => $u['department'],
        'email' => $u['email'],
        'role' => $u['role'],
    ];
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_staff(array $user): bool
{
    return in_array($user['role'], STAFF_ROLES, true);
}

function require_auth(): array
{
    $user = current_user();
    if ($user === null) {
        json_response(['error' => 'Please log in first.'], 401);
    }
    return $user;
}

function require_staff(): array
{
    $user = current_user();
    if ($user === null || !is_staff($user)) {
        json_response(['error' => 'IT Support or Admin permission required.'], 403);
    }
    return $user;
}

function require_admin(): array
{
    $user = current_user();
    if ($user === null || $user['role'] !== 'admin') {
        json_response(['error' => 'Administrator permission required.'], 403);
    }
    return $user;
}

function log_activity(PDO $pdo, ?int $ticketId, ?int $actorId, string $action, ?string $details): void
{
    $st = $pdo->prepare('INSERT INTO activity_logs (ticket_id, actor_id, action, details) VALUES (?, ?, ?, ?)');
    $st->execute([$ticketId, $actorId, $action, $details]);
}

function fetch_user_by_id(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch();
    return $row ?: null;
}

function ticket_select_sql(): string
{
    return 'SELECT t.id, t.ticket_number AS ticketNumber, t.subject, t.description, t.priority, t.status,
        t.request_type AS type, t.category, t.assignment_group AS assignmentGroup,
        ' . iso('t.sla_due') . ' AS slaDue,
        ' . iso('t.created_at') . ' AS createdAt,
        ' . iso('t.updated_at') . ' AS updatedAt,
        u.id AS requesterId, u.full_name AS name, u.employee_id AS userId, u.email, u.department,
        t.requester_id AS ownerId, a.full_name AS assignee, t.assignee_id AS assigneeId
        FROM tickets t
        JOIN users u ON u.id = t.requester_id
        LEFT JOIN users a ON a.id = t.assignee_id';
}

/* ---------- auth ---------- */

function auth_me(): void
{
    json_response(['user' => current_user()]);
}

/** Adds the must_change_password column to older databases (runs once per request). */
function ensure_user_columns(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $st = db()->query("SHOW COLUMNS FROM users LIKE 'must_change_password'");
    if (!$st->fetch()) {
        db()->exec('ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0');
    }
    $st = db()->query("SHOW COLUMNS FROM users LIKE 'source'");
    if (!$st->fetch()) {
        db()->exec("ALTER TABLE users ADD COLUMN source ENUM('local','fusion') NOT NULL DEFAULT 'local'");
    }
    $st = db()->query("SHOW COLUMNS FROM users LIKE 'last_synced_at'");
    if (!$st->fetch()) {
        db()->exec('ALTER TABLE users ADD COLUMN last_synced_at DATETIME NULL');
    }
    // Fusion accounts have no local password, so the hash must allow NULL.
    $st = db()->query("SHOW COLUMNS FROM users LIKE 'password_hash'");
    $col = $st->fetch();
    if ($col && ($col['Null'] ?? 'NO') === 'NO') {
        db()->exec('ALTER TABLE users MODIFY password_hash VARCHAR(255) NULL');
    }
    db()->exec('CREATE TABLE IF NOT EXISTS login_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        identifier VARCHAR(190) NOT NULL,
        success TINYINT(1) NOT NULL DEFAULT 0,
        attempted_at DATETIME NOT NULL,
        INDEX idx_login_identifier (identifier, attempted_at)
    ) ENGINE=InnoDB');
    $done = true;
}

/** Failed sign-ins for one identifier in the last 15 minutes. Five or more blocks further attempts. */
const LOGIN_MAX_FAILURES = 5;
const LOGIN_WINDOW_MINUTES = 15;

function login_is_locked(string $identifier): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts
                         WHERE identifier = ? AND success = 0 AND attempted_at > UTC_TIMESTAMP() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE');
    $st->execute([$identifier]);
    return (int) $st->fetchColumn() >= LOGIN_MAX_FAILURES;
}

function login_record(string $identifier, bool $success): void
{
    db()->prepare('INSERT INTO login_attempts (identifier, success, attempted_at) VALUES (?, ?, UTC_TIMESTAMP())')
        ->execute([$identifier, $success ? 1 : 0]);
}

function auth_login(): void
{
    $b = json_input();
    // The form field is still called "email" for compatibility. In Fusion mode it holds the Fusion username
    // (employee number or work email). It is sent to Fusion exactly as typed, because usernames can be case-sensitive.
    $typed      = str_field($b, 'email');
    $identifier = mb_strtolower($typed);
    $password   = raw_str($b, 'password');
    $invalid    = ['error' => 'Invalid username or password.'];

    ensure_user_columns();
    if ($typed === '' || $password === '') {
        json_response($invalid, 401);
    }
    if (login_is_locked($identifier)) {
        json_response(['error' => 'Too many failed attempts. Try again in 15 minutes or contact IT Support.'], 429);
    }

    $findUser = function () use ($identifier): ?array {
        $st = db()->prepare('SELECT * FROM users
                             WHERE (LOWER(email) = ? OR LOWER(employee_id) = ?) AND is_active = 1 LIMIT 1');
        $st->execute([$identifier, $identifier]);
        return $st->fetch() ?: null;
    };
    $row = $findUser();

    $ok = false;
    try {
        if ($row && ($row['source'] ?? 'local') === 'local' && $row['password_hash'] !== null) {
            // Local account (for example the break-glass administrator): checked against the local hash.
            $ok = password_verify($password, $row['password_hash']);
        } elseif (fusion_enabled() && (!$row || ($row['source'] ?? '') === 'fusion')) {
            // Oracle Fusion employee: the password is checked by Oracle IDCS and never stored here.
            $ok = fusion_check_password($typed, $password);
            if ($ok && !$row) {
                // First sign-in: read the employee from HCM and create the local account.
                $worker = fusion_find_worker($typed);
                $userId = $worker ? fusion_upsert_user(db(), $worker, gmdate('Y-m-d H:i:s')) : null;
                if ($userId === null) {
                    login_record($identifier, false);
                    json_response(['error' => 'Your Oracle Fusion account is not linked to an employee record. Contact IT Support.'], 403);
                }
                $row = $findUser();
                if (!$row) {
                    login_record($identifier, false);
                    json_response($invalid, 401);
                }
            }
        }
    } catch (RuntimeException $e) {
        error_log('ITSM Fusion login unavailable: ' . $e->getMessage());
        json_response(['error' => 'Sign-in service is unavailable. Try again later or contact IT Support.'], 503);
    }

    login_record($identifier, $ok);
    if (!$ok || !$row) {
        json_response($invalid, 401);
    }
    session_regenerate_id(true);
    $_SESSION['user'] = safe_user($row);
    json_response(['user' => $_SESSION['user']]);
}

function auth_logout(): void
{
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $params['path'],
        'domain' => $params['domain'],
        'secure' => $params['secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_destroy();
    json_response(['ok' => true]);
}

/* ---------- tickets ---------- */

function tickets_list(): void
{
    $user = require_auth();
    $staff = is_staff($user);
    $sql = ticket_select_sql() . ($staff
        ? ' ORDER BY t.created_at DESC'
        : ' WHERE t.requester_id = ? ORDER BY t.created_at DESC');
    $st = db()->prepare($sql);
    $st->execute($staff ? [] : [(int) $user['id']]);
    json_response(['tickets' => $st->fetchAll()]);
}

function ticket_create(): void
{
    $user = require_auth();
    $b = json_input();
    $subject = str_field($b, 'subject');
    $description = str_field($b, 'description');
    $priority = array_key_exists('priority', $b) ? $b['priority'] : 'medium';
    $type = str_or($b, 'type', 'Incident');
    $category = str_or($b, 'category', 'Other');

    if ($subject === '' || $description === '') {
        json_response(['error' => 'Subject and description are required.'], 400);
    }
    if (mb_strlen($subject) > 120 || mb_strlen($type) > 40 || mb_strlen($category) > 60) {
        json_response(['error' => 'One of the fields is too long.'], 400);
    }
    if (!in_array($priority, TICKET_PRIORITIES, true)) {
        json_response(['error' => 'Invalid priority.'], 400);
    }

    $slaDue = gmdate('Y-m-d H:i:s', time() + SLA_HOURS[$priority] * 3600);
    $number = 'INC-' . substr((string) (int) (microtime(true) * 1000), -9);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('INSERT INTO tickets (ticket_number, requester_id, subject, description, priority, request_type, category, sla_due)
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $st->execute([$number, (int) $user['id'], $subject, $description, $priority, $type, $category, $slaDue]);
        $id = (int) $pdo->lastInsertId();
        log_activity($pdo, $id, (int) $user['id'], 'Created', 'Priority: ' . $priority);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    // Email is sent after the database commit; SMTP failures never undo ticket creation.
    notify_ticket_created($pdo, $id);
    json_response(['id' => $id, 'ticketNumber' => $number], 201);
}

function ticket_update(int $id): void
{
    $user = require_auth();
    $b = json_input();
    $pdo = db();

    $st = $pdo->prepare('SELECT * FROM tickets WHERE id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) {
        json_response(['error' => 'Ticket not found.'], 404);
    }

    $oldTicket = $t;
    $staff = is_staff($user);
    $own = (int) $t['requester_id'] === (int) $user['id'];
    if (!$staff && !$own) {
        json_response(['error' => 'You can only edit your own tickets.'], 403);
    }

    // Optional comment from the Administration page. Only IT staff can add one; it is written to the activity log.
    // It is taken out of the body first so it never changes the "owner close" check below.
    $comment = $staff ? str_field($b, 'comment') : '';
    unset($b['comment']);
    if (mb_strlen($comment) > 500) {
        json_response(['error' => 'Comment is too long (maximum 500 characters).'], 400);
    }

    // A requester may close their own ticket, and nothing else in that request.
    $isOwnerClose = !$staff && $own && ($b['status'] ?? null) === 'closed' && count($b) === 1;

    if (!$staff && !$isOwnerClose && in_array($t['status'], ['resolved', 'closed'], true)) {
        json_response(['error' => 'Resolved or closed tickets cannot be edited.'], 403);
    }
    if (!$staff && !$isOwnerClose && array_key_exists('status', $b)) {
        json_response(['error' => 'Only IT Support can change ticket status.'], 403);
    }
    if (!empty($b['status']) && !in_array($b['status'], TICKET_STATUSES, true)) {
        json_response(['error' => 'Invalid status.'], 400);
    }
    if (!empty($b['priority']) && !in_array($b['priority'], TICKET_PRIORITIES, true)) {
        json_response(['error' => 'Invalid priority.'], 400);
    }

    // IT Support and Admin can assign a ticket to themselves, a colleague, or the Administrator.
    // The assignee must be an active staff account ('' or null means unassigned).
    if ($staff && array_key_exists('assigneeId', $b) && !in_array($b['assigneeId'], ['', null], true)) {
        $check = $pdo->prepare('SELECT id FROM users WHERE id = ? AND role IN (' . staff_role_sql() . ') AND is_active = 1');
        $check->execute([(int) $b['assigneeId']]);
        if (!$check->fetch()) {
            json_response(['error' => 'The assignee must be an active IT Support or Admin user.'], 400);
        }
    }
    // Only the Administrator can change the support group. For other staff the group is kept as it is,
    // so saving a ticket (for example setting it to Resolved) does not fail because of the group field.
    if ($staff && $user['role'] !== 'admin') {
        unset($b['assignmentGroup']);
    }

    $pdo->beginTransaction();
    try {
        if ($isOwnerClose) {
            $pdo->prepare("UPDATE tickets SET status = 'closed' WHERE id = ?")->execute([$id]);
            log_activity($pdo, $id, (int) $user['id'], 'Closed', 'Requester closed the ticket');
        }

        if (array_intersect(array_keys($b), ['subject', 'description', 'priority', 'type', 'category'])) {
            $pdo->prepare('UPDATE tickets SET subject = ?, description = ?, priority = ?, request_type = ?, category = ? WHERE id = ?')
                ->execute([
                    $b['subject'] ?? $t['subject'],
                    $b['description'] ?? $t['description'],
                    $b['priority'] ?? $t['priority'],
                    $b['type'] ?? $t['request_type'],
                    $b['category'] ?? $t['category'],
                    $id,
                ]);
            log_activity($pdo, $id, (int) $user['id'], 'Updated', 'Ticket details updated');
        }

        if ($staff && (!empty($b['status']) || array_key_exists('assigneeId', $b)
                || array_key_exists('assignmentGroup', $b) || array_key_exists('priority', $b))) {
            $status = !empty($b['status']) ? $b['status'] : $t['status'];
            $priority = !empty($b['priority']) ? $b['priority'] : $t['priority'];
            if (($b['assigneeId'] ?? null) === '') {
                $assigneeId = null;
            } else {
                $assigneeId = $b['assigneeId'] ?? $t['assignee_id'];
                $assigneeId = $assigneeId === null ? null : (int) $assigneeId;
            }
            $group = $b['assignmentGroup'] ?? $t['assignment_group'];

            $pdo->prepare('UPDATE tickets SET status = ?, assignee_id = ?, assignment_group = ?, priority = ? WHERE id = ?')
                ->execute([$status, $assigneeId, $group, $priority, $id]);
            log_activity($pdo, $id, (int) $user['id'], 'IT update',
                'Status: ' . $status . '; Assignee: ' . ($assigneeId ?? 'Unassigned'));
        }

        if ($staff && $comment !== '') {
            log_activity($pdo, $id, (int) $user['id'], 'Comment', $comment);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    // Notify the requester and assigned IT agent when status, priority or assignment changes.
    notify_ticket_updated($pdo, $id, $oldTicket, (int) $user['id']);
    json_response(['ok' => true]);
}

function activity_list(): void
{
    $user = require_auth();
    $staff = is_staff($user);
    $sql = 'SELECT l.id, l.action, l.details, ' . iso('l.created_at') . ' AS at,
                   t.ticket_number AS ticketId, t.subject, u.full_name AS byName
            FROM activity_logs l
            LEFT JOIN tickets t ON t.id = l.ticket_id
            LEFT JOIN users u ON u.id = l.actor_id '
        . ($staff ? '' : 'WHERE t.requester_id = ? ')
        . 'ORDER BY l.created_at DESC, l.id DESC';
    $st = db()->prepare($sql);
    $st->execute($staff ? [] : [(int) $user['id']]);
    json_response(['activity' => $st->fetchAll()]);
}

/* ---------- users and groups ---------- */

function support_users_list(): void
{
    require_staff();
    $rows = db()->query('SELECT id, full_name AS name, role FROM users
                         WHERE role IN (' . staff_role_sql() . ') AND is_active = 1
                         ORDER BY full_name')->fetchAll();
    json_response(['users' => $rows]);
}

/** Admin creates an employee or support account directly (no self-registration needed). */
function users_create(): void
{
    require_admin();
    $b = json_input();
    $name = str_field($b, 'name');
    $employeeId = str_field($b, 'userId');
    $department = str_field($b, 'department');
    $email = mb_strtolower(str_field($b, 'email'));
    $password = raw_str($b, 'password');
    $role = str_or($b, 'role', 'employee');

    if ($name === '' || $employeeId === '' || $department === '' || $email === '' || mb_strlen($password) < 8) {
        json_response(['error' => 'Complete all fields. Password must be at least 8 characters.'], 400);
    }
    if (mb_strlen($name) > 100 || mb_strlen($employeeId) > 30 || mb_strlen($department) > 80 || mb_strlen($email) > 190) {
        json_response(['error' => 'One of the fields is too long.'], 400);
    }
    if (!in_array($role, USER_ROLES, true)) {
        json_response(['error' => 'Invalid role.'], 400);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $pdo = db();
    try {
        $st = $pdo->prepare('INSERT INTO users (full_name, employee_id, department, email, password_hash, role) VALUES (?, ?, ?, ?, ?, ?)');
        $st->execute([$name, $employeeId, $department, $email, $hash, $role]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) {
            json_response(['error' => 'Email or Employee ID is already registered.'], 409);
        }
        throw $e;
    }
    json_response(['user' => safe_user(fetch_user_by_id((int) $pdo->lastInsertId()))], 201);
}

function users_list(): void
{
    require_admin();
    ensure_user_columns();
    $rows = db()->query('SELECT id, full_name AS name, employee_id AS userId, email, department, role,
                                is_active AS isActive, ' . iso('created_at') . ' AS createdAt
                         FROM users ORDER BY created_at DESC')->fetchAll();
    foreach ($rows as &$row) {
        $row['id'] = (int) $row['id'];
        $row['isActive'] = (bool) $row['isActive'];
    }
    unset($row);
    json_response(['users' => $rows]);
}

/** Admin edits an account's details: name, employee ID, department and email. Role and password have their own actions. */
function user_update(int $id): void
{
    $admin = require_admin();
    $b = json_input();
    $pdo = db();

    $st = $pdo->prepare('SELECT id, source FROM users WHERE id = ?');
    $st->execute([$id]);
    $target = $st->fetch();
    if (!$target) {
        json_response(['error' => 'User not found.'], 404);
    }
    if (($target['source'] ?? 'local') === 'fusion') {
        // Fusion is the source of truth for identity fields. They are refreshed by the sync script.
        json_response(['error' => 'Name, employee ID, department and email come from Oracle Fusion and cannot be edited here.'], 403);
    }

    $name = str_field($b, 'name');
    $employeeId = str_field($b, 'userId');
    $department = str_field($b, 'department');
    $email = mb_strtolower(str_field($b, 'email'));

    if ($name === '' || $employeeId === '' || $department === '' || $email === '') {
        json_response(['error' => 'Complete all fields.'], 400);
    }
    if (mb_strlen($name) > 100 || mb_strlen($employeeId) > 30 || mb_strlen($department) > 80 || mb_strlen($email) > 190) {
        json_response(['error' => 'One of the fields is too long.'], 400);
    }

    try {
        $pdo->prepare('UPDATE users SET full_name = ?, employee_id = ?, department = ?, email = ? WHERE id = ?')
            ->execute([$name, $employeeId, $department, $email, $id]);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? null) === 1062) {
            json_response(['error' => 'Email or Employee ID is already registered.'], 409);
        }
        throw $e;
    }

    // Keep the admin's own session in step when they edit their own account.
    if ((int) $admin['id'] === $id) {
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['userId'] = $employeeId;
        $_SESSION['user']['department'] = $department;
        $_SESSION['user']['email'] = $email;
    }
    json_response(['ok' => true]);
}

function user_set_role(int $id): void
{
    require_admin();
    $b = json_input();
    $role = $b['role'] ?? null;
    if (!is_string($role) || !in_array($role, USER_ROLES, true)) {
        json_response(['error' => 'Invalid role.'], 400);
    }
    db()->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
    json_response(['ok' => true]);
}

function groups_list(): void
{
    require_auth();
    $rows = db()->query('SELECT id, name FROM support_groups ORDER BY name')->fetchAll();
    json_response(['groups' => $rows]);
}

/* ---------- router ---------- */

function dispatch_api(string $method, string $path): void
{

    if ($method === 'GET' && $path === '/api/auth/me') auth_me();
    if ($method === 'POST' && $path === '/api/auth/login') auth_login();
    if ($method === 'POST' && $path === '/api/auth/logout') auth_logout();

    if ($path === '/api/tickets' && $method === 'GET') tickets_list();
    if ($path === '/api/tickets' && $method === 'POST') ticket_create();
    if ($method === 'PATCH' && preg_match('#^/api/tickets/(\d+)$#', $path, $m)) ticket_update((int) $m[1]);

    if ($method === 'GET' && $path === '/api/activity') activity_list();
    if ($method === 'GET' && $path === '/api/users/support') support_users_list();
    if ($method === 'GET' && $path === '/api/users') users_list();
    if ($method === 'POST' && $path === '/api/users') users_create();
    if ($method === 'PATCH' && preg_match('#^/api/users/(\d+)$#', $path, $m)) user_update((int) $m[1]);
    if ($method === 'PATCH' && preg_match('#^/api/users/(\d+)/role$#', $path, $m)) user_set_role((int) $m[1]);
    if ($method === 'GET' && $path === '/api/groups') groups_list();
}
