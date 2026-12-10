<?php
// Copies employees from Oracle Fusion HCM (Workers) into the users table.
// Run from the project root, for example every night from cron:
//   php scripts/sync-fusion-users.php
// Requires FUSION_HOST, FUSION_TOKEN_URL, FUSION_CLIENT_ID, FUSION_CLIENT_SECRET and FUSION_SCOPE in .env.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run from the command line only.');
}

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/routes.php';
require __DIR__ . '/../src/fusion.php';

try {
    ensure_user_columns();
    $pdo      = db();
    $runStart = gmdate('Y-m-d H:i:s');
    $offset   = 0;
    $limit    = 100;
    $total    = 0;

    do {
        $data = fusion_get("/hcmRestApi/resources/11.13.18.05/workers?limit=$limit&offset=$offset&onlyData=true");
        foreach ($data['items'] ?? [] as $w) {
            // Records without an employee number or a usable work email are skipped.
            if (fusion_upsert_user($pdo, $w, $runStart) !== null) {
                $total++;
            }
        }
        $offset += $limit;
    } while (!empty($data['hasMore']));

    // Safety: if nothing came back (connection problem, wrong scope), do not deactivate anyone.
    if ($total === 0) {
        fwrite(STDERR, "No workers returned from Fusion. Nobody was deactivated.\n");
        exit(1);
    }

    // Employees who did not appear in this run are deactivated, not deleted, so their tickets stay linked.
    $deactivated = $pdo->prepare("UPDATE users SET is_active = 0 WHERE source = 'fusion' AND last_synced_at < ?");
    $deactivated->execute([$runStart]);

    echo 'Synced ' . $total . " workers. Deactivated: " . $deactivated->rowCount() . "\n";
} catch (Throwable $e) {
    error_log('ITSM Fusion sync failed: ' . $e->getMessage());
    fwrite(STDERR, 'Sync failed: ' . $e->getMessage() . "\n");
    exit(1);
}
