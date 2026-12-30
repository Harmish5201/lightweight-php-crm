<?php

$passwords_path = __DIR__ . '/crm-app-passwords.php';
if (!file_exists($passwords_path)) {
    $passwords_path = dirname(__DIR__) . '/config/crm-app-passwords.php';
}

if (file_exists($passwords_path)) {
    require_once $passwords_path;
} else {
    header('HTTP/1.1 500 Internal Server Error');
    die("Configuration Error: Credentials file could not be located.");
}

if (!defined('CRON_SECURITY_KEY') || empty(CRON_SECURITY_KEY)) {
    header('HTTP/1.1 500 Internal Server Error');
    die("Configuration Error: CRON_SECURITY_KEY is not defined in crm-app-passwords.php.");
}

$provided_key = $_GET['key'] ?? '';
$stealth_message = "Page should not be accessed.";

if (!hash_equals(CRON_SECURITY_KEY, (string)$provided_key)) {
    header('HTTP/1.1 403 Forbidden');
    echo $stealth_message;
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo $stealth_message;
    error_log("Database Connection Failed for Cron: " . $e->getMessage());
    exit();
}

require_once __DIR__ . '/phpmailer/Exception.php';
require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

try {
    $stmt = $pdo->prepare("
        SELECT se.*, k.contact_name
        FROM scheduled_emails se
        LEFT JOIN kontakte k ON se.kontakt_id = k.id
        WHERE se.status = 'pending' AND se.scheduled_at <= NOW()
    ");
    $stmt->execute();
    $emails = $stmt->fetchAll();

    foreach ($emails as $email) {
        $mail = new PHPMailer(true);
        $attachment_log = "";
        $attachments = !empty($email['attachments']) ? json_decode($email['attachments'], true) : [];

        try {
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USER;
            $mail->Password = SMTP_PASS;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = 'UTF-8';

            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($email['email_to'], $email['contact_name'] ?: '');

            if (!empty($attachments)) {
                $attached_names = [];
                foreach ($attachments as $file) {
                    if (file_exists($file['path'])) {
                        $mail->addAttachment($file['path'], $file['name']);
                        $attached_names[] = $file['name'];
                    }
                }
                if (!empty($attached_names)) {
                    $attachment_log = "\nAnlagen: " . implode(', ', $attached_names);
                }
            }

            if (function_exists('format_email_html_for_sending')) {
                $mail_body_html = format_email_html_for_sending($email['body']);
            } else {
                $cleaned = preg_replace('/<p(\s+[^>]*)?>/i', '<p style="margin: 0; margin-bottom: 0;"$1>', $email['body']);
                $mail_body_html = '<style>p { margin: 0 !important; }</style><div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; font-size: 15px; line-height: 1.6; color: #1f2937;">' . $cleaned . '</div>';
            }

            $mail->isHTML(true);
            $mail->Subject = $email['subject'];
            $mail->Body = $mail_body_html;
            $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", $email['body']));

            $mail->send();

            $update_stmt = $pdo->prepare("UPDATE scheduled_emails SET status = 'sent' WHERE id = :id");
            $update_stmt->execute(['id' => $email['id']]);

            $log_message = "Geplante E-Mail gesendet.\nBetreff: " . $email['subject'] . $attachment_log . "\n\nInhalt:\n" . $email['body'];
            $log_stmt = $pdo->prepare("
                INSERT INTO interaktionen (kontakt_id, nachricht, sent, channel, created_at)
                VALUES (:kontakt_id, :nachricht, 1, 'Email', :created_at)
            ");
            $log_stmt->execute([
                'kontakt_id' => $email['kontakt_id'],
                'nachricht' => $log_message,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $status_stmt = $pdo->prepare("UPDATE kontakte SET contact_status = 'Kontaktiert' WHERE id = :id");
            $status_stmt->execute(['id' => $email['kontakt_id']]);

            foreach ($attachments as $file) {
                if (file_exists($file['path'])) {
                    unlink($file['path']);
                }
            }
        } catch (Exception $e) {
            $failed_stmt = $pdo->prepare("UPDATE scheduled_emails SET status = 'failed', error_message = :err WHERE id = :id");
            $failed_stmt->execute([
                'err' => $mail->ErrorInfo ?: $e->getMessage(),
                'id' => $email['id'],
            ]);
        }
    }
} catch (Exception $e) {
    error_log("Cron Execution Error: " . $e->getMessage());
}

echo $stealth_message;