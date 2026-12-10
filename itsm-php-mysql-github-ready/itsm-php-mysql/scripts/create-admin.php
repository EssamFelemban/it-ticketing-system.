<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$email = strtolower(trim($argv[1] ?? ''));
if ($email === '') {
    fwrite(STDERR, "Usage: php scripts/create-admin.php user@company.com\n");
    exit(1);
}

$pdo = db();
$st = $pdo->prepare('SELECT id, role FROM users WHERE email = ?');
$st->execute([$email]);
$user = $st->fetch();

if (!$user) {
    echo "No account found with that email. Register first.\n";
    exit(1);
}
if ($user['role'] === 'admin') {
    echo "$email is already an administrator.\n";
    exit(0);
}
$pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$user['id']]);
echo "Admin role granted to $email\n";
