<?php
declare(strict_types=1);

/**
 * Optional SMTP notifications. Install PHPMailer with `composer install`.
 * Email errors are logged and never roll back a successfully saved ticket.
 */
$autoload = APP_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require_once $autoload;
}

function email_notifications_enabled(): bool
{
    return env('SMTP_HOST') !== '' && env('SMTP_FROM_EMAIL') !== ''
        && class_exists(\PHPMailer\PHPMailer\PHPMailer::class);
}

function send_app_email(string $toEmail, string $toName, string $subject, string $html): bool
{
    if (!email_notifications_enabled()) {
        error_log('ITSM email not sent: SMTP is not configured or PHPMailer is not installed.');
        return false;
    }
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        error_log('ITSM email not sent: invalid recipient address.');
        return false;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = env('SMTP_HOST');
        $mail->Port = (int) env('SMTP_PORT', '587');
        $mail->SMTPAuth = env('SMTP_AUTH', 'true') === 'true';
        if ($mail->SMTPAuth) {
            $mail->Username = env('SMTP_USERNAME');
            $mail->Password = env('SMTP_PASSWORD');
        }
        $encryption = strtolower(env('SMTP_ENCRYPTION', 'tls'));
        if ($encryption === 'ssl') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($encryption === 'tls') {
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPSecure = '';
            $mail->SMTPAutoTLS = false;
        }
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(env('SMTP_FROM_EMAIL'), env('SMTP_FROM_NAME', 'IT Service Desk'));
        $mail->addAddress($toEmail, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = trim(strip_tags(str_replace(['</p>', '<br>', '<br/>', '<br />'], "\n", $html)));
        $mail->send();
        return true;
    } catch (Throwable $e) {
        error_log('ITSM email delivery failed: ' . $e->getMessage());
        return false;
    }
}

function email_escape(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ticket_email_html(array $ticket, string $intro, string $appUrl = ''): string
{
    $rows = [
        'Ticket' => $ticket['ticket_number'] ?? '',
        'Subject' => $ticket['subject'] ?? '',
        'Requester' => $ticket['requester_name'] ?? '',
        'Department' => $ticket['department'] ?? '',
        'Priority' => ucfirst((string) ($ticket['priority'] ?? '')),
        'Status' => ucfirst(str_replace('-', ' ', (string) ($ticket['status'] ?? ''))),
        'Category' => $ticket['category'] ?? '',
    ];
    $table = '';
    foreach ($rows as $label => $value) {
        $table .= '<tr><td style="padding:8px;border-bottom:1px solid #eee;color:#666">' . email_escape($label)
            . '</td><td style="padding:8px;border-bottom:1px solid #eee;font-weight:600">' . email_escape((string) $value) . '</td></tr>';
    }
    $description = nl2br(email_escape((string) ($ticket['description'] ?? '')));
    $link = $appUrl !== '' ? '<p><a href="' . email_escape($appUrl) . '">Open IT Ticketing System</a></p>' : '';
    return '<div style="font-family:Arial,sans-serif;color:#222;max-width:640px;margin:auto">'
        . '<h2 style="color:#2457a7">IT Service Desk</h2><p>' . email_escape($intro) . '</p>'
        . '<table style="border-collapse:collapse;width:100%">' . $table . '</table>'
        . '<h3>Description</h3><p style="white-space:normal">' . $description . '</p>' . $link
        . '<p style="color:#888;font-size:12px">This is an automated notification. Please do not reply to this email.</p></div>';
}

/** Return active support/admin users, optionally narrowed to configured notification addresses. */
function ticket_notification_recipients(PDO $pdo): array
{
    $configured = array_filter(array_map('trim', explode(',', env('IT_NOTIFY_EMAILS'))));
    if ($configured) {
        $recipients = [];
        foreach ($configured as $email) {
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[] = ['email' => $email, 'full_name' => 'IT Support'];
            }
        }
        return $recipients;
    }
    return $pdo->query("SELECT email, full_name FROM users WHERE role IN (" . staff_role_sql() . ") AND is_active = 1")
        ->fetchAll();
}

function notify_ticket_created(PDO $pdo, int $ticketId): void
{
    $st = $pdo->prepare('SELECT t.*, u.full_name AS requester_name, u.email AS requester_email, u.department
                         FROM tickets t JOIN users u ON u.id = t.requester_id WHERE t.id = ?');
    $st->execute([$ticketId]);
    $ticket = $st->fetch();
    if (!$ticket) return;

    $url = env('APP_URL');
    $subject = 'New IT Ticket ' . $ticket['ticket_number'] . ': ' . $ticket['subject'];
    $html = ticket_email_html($ticket, 'A new IT support ticket has been submitted.', $url);

    // Confirmation to the employee who created the ticket.
    send_app_email((string) $ticket['requester_email'], (string) $ticket['requester_name'],
        'Your ticket ' . $ticket['ticket_number'] . ' has been created',
        ticket_email_html($ticket, 'Your IT support ticket has been received.', $url));

    // Notify the IT team. Each recipient receives a separate message (no exposed email list).
    foreach (ticket_notification_recipients($pdo) as $recipient) {
        if (strcasecmp((string) $recipient['email'], (string) $ticket['requester_email']) === 0) continue;
        send_app_email((string) $recipient['email'], (string) $recipient['full_name'], $subject, $html);
    }
}

function notify_ticket_updated(PDO $pdo, int $ticketId, array $oldTicket, int $actorId): void
{
    $st = $pdo->prepare('SELECT t.*, u.full_name AS requester_name, u.email AS requester_email, u.department,
                                a.email AS assignee_email, a.full_name AS assignee_name
                         FROM tickets t JOIN users u ON u.id = t.requester_id
                         LEFT JOIN users a ON a.id = t.assignee_id WHERE t.id = ?');
    $st->execute([$ticketId]);
    $ticket = $st->fetch();
    if (!$ticket) return;

    $changes = [];
    foreach (['status' => 'Status', 'priority' => 'Priority', 'assignee_id' => 'Assignment', 'assignment_group' => 'Assignment group'] as $key => $label) {
        if ((string) ($oldTicket[$key] ?? '') !== (string) ($ticket[$key] ?? '')) {
            $before = $oldTicket[$key] ?? 'Unassigned';
            $after = $ticket[$key] ?? 'Unassigned';
            $changes[] = $label . ': ' . ($before === null || $before === '' ? 'Unassigned' : $before)
                . ' → ' . ($after === null || $after === '' ? 'Unassigned' : $after);
        }
    }
    if (!$changes) return;

    $url = env('APP_URL');
    $intro = 'Your IT ticket has been updated: ' . implode('; ', $changes);
    $html = ticket_email_html($ticket, $intro, $url);
    $subject = 'Update on IT Ticket ' . $ticket['ticket_number'];

    // Notify requester and assigned agent. If unassigned, notify the IT team instead.
    $targets = [[ 'email' => $ticket['requester_email'], 'name' => $ticket['requester_name'] ]];
    if (!empty($ticket['assignee_email'])) {
        $targets[] = ['email' => $ticket['assignee_email'], 'name' => $ticket['assignee_name']];
    } else {
        foreach (ticket_notification_recipients($pdo) as $r) {
            $targets[] = ['email' => $r['email'], 'name' => $r['full_name']];
        }
    }
    $seen = [];
    foreach ($targets as $target) {
        $email = strtolower((string) $target['email']);
        if ($email === '' || isset($seen[$email])) continue;
        $seen[$email] = true;
        send_app_email($email, (string) $target['name'], $subject, $html);
    }
}
