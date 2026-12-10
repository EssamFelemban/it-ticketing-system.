<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Usage: php scripts/reset-password.php user@company.com "NewPassword123"
$email = strtolower(trim($argv[1] ?? ''));
$password = $argv[2] ?? '';

if ($email === '' || $password === '') {
    fwrite(STDERR, "Usage: php scripts/reset-password.php user@company.com \"NewPassword\"\n");
    exit(1);
}
if (strlen($password) < 8) {
    fwrite(STDERR, "Password must be at least 8 characters.\n");
    exit(1);
}

$pdo = db();
$st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$st->execute([$email]);
$user = $st->fetch();

if (!$user) {
    echo "No account found with that email.\n";
    exit(1);
}

$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
$pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, $user['id']]);
echo "Password updated for $email. You can log in with the new password now.\n";
