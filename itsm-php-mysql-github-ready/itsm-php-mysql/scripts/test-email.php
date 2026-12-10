<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/../src/mailer.php';

$recipient = $argv[1] ?? '';
if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php scripts/test-email.php recipient@example.com\n");
    exit(1);
}
$sent = send_app_email(
    $recipient,
    'Email test',
    'IT Ticketing System - SMTP test',
    '<p>Your IT Ticketing System email configuration is working.</p>'
);
if (!$sent) {
    fwrite(STDERR, "Email test failed. Check SMTP settings and the PHP error log.\n");
    exit(1);
}
echo "Test email sent successfully to {$recipient}.\n";
