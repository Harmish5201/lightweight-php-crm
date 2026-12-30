<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$passwords_path = __DIR__ . '/crm-app-passwords.php';

if (!file_exists($passwords_path)) {
    $passwords_path = dirname(__DIR__) . '/config/crm-app-passwords.php';
}

if (file_exists($passwords_path)) {
    require_once $passwords_path;
} else {
    die("Configuration Error: Environment credentials file (crm-app-passwords.php) could not be located.");
}

if (!defined('ADMIN_PASSWORD')) {
    die("Configuration Error: ADMIN_PASSWORD is not defined in crm-app-passwords.php.");
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) {
            $_SESSION['logged_in'] = true;
            header("Location: index.php");
            exit();
        } else {
            $error = "Incorrect password. Please try again.";
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>CRM Access Login</title>
        <style>
            body { font-family: -apple-system, sans-serif; background-color: #f3f4f6; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
            .login-card { background: white; padding: 2.5rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); width: 320px; text-align: center; }
            h2 { margin-bottom: 1.5rem; color: #1f2937; }
            input[type="password"] { width: 100%; padding: 12px; margin-bottom: 1rem; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; font-size: 16px; }
            button { background-color: #2563eb; color: white; border: none; padding: 12px; border-radius: 6px; cursor: pointer; font-size: 16px; width: 100%; font-weight: bold; }
            button:hover { background-color: #1d4ed8; }
            .error { color: #dc2626; margin-bottom: 1rem; font-size: 14px; text-align: left; }
        </style>
</head>
    <body>
        <div class="login-card">
            <h2>CRM Login</h2>
            <?php if (isset($error)): ?>
                <div class="error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            <form method="POST">
                <input type="password" name="password" placeholder="Enter Admin Password" required autofocus>
                <button type="submit">Sign In</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit();
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

function sync_received_emails($pdo, $contact_id, $contact_email) {
    if (empty($contact_email) || !function_exists('imap_open')) {
        return false;
    }

    if (!defined('SMTP_USER') || !defined('SMTP_PASS') ||
        SMTP_USER === 'your-email@example.com' || empty(SMTP_USER) || empty(SMTP_PASS)) {
        return false;
    }

    imap_timeout(IMAP_OPENTIMEOUT, 3);
    imap_timeout(IMAP_READTIMEOUT, 3);

    $imap_server = defined('IMAP_SERVER') ? IMAP_SERVER : '{imap.example.com:993/imap/ssl}INBOX';
    $username = SMTP_USER;
    $password = SMTP_PASS;

    $old_error_reporting = error_reporting();
    error_reporting(0);

    $mbox = imap_open($imap_server, $username, $password, 0, 1);
    if (!$mbox) {
        error_reporting($old_error_reporting);
        return false;
    }

    $search_criteria = 'FROM "' . $contact_email . '"';
    $emails = imap_search($mbox, $search_criteria);

    if ($emails) {
        if (count($emails) > 5) {
            $emails = array_slice($emails, -5);
        }
        sort($emails);

        foreach ($emails as $mail_id) {
            $header = imap_headerinfo($mbox, $mail_id);
            if (!$header) {
                continue;
            }

            $email_timestamp = isset($header->udate) ? $header->udate : strtotime($header->date);
            $formatted_date = date('Y-m-d H:i:s', $email_timestamp);

            $subject = isset($header->subject) ? imap_utf8($header->subject) : '(Kein Betreff)';

            $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM interaktionen WHERE kontakt_id = :kontakt_id AND sent = 0 AND created_at = :created_at");
            $check_stmt->execute([
                'kontakt_id' => $contact_id,
                'created_at' => $formatted_date,
            ]);
            $already_cached = $check_stmt->fetchColumn() > 0;

            if (!$already_cached) {
                $raw_body = fetch_imap_body($mbox, $mail_id);

                $cleaned_body = strip_email_replies($raw_body);

                $log_message = "E-Mail empfangen.\nBetreff: " . $subject . "\n\nInhalt:\n" . $cleaned_body;

                $insert_stmt = $pdo->prepare("INSERT INTO interaktionen (kontakt_id, nachricht, sent, created_at) VALUES (:kontakt_id, :nachricht, 0, :created_at)");
                $insert_stmt->execute([
                    'kontakt_id' => $contact_id,
                    'nachricht' => $log_message,
                    'created_at' => $formatted_date,
                ]);
            }
        }
    }

    imap_close($mbox);
    error_reporting($old_error_reporting);
    return true;
}

function cut_reply_headers($text) {
    $patterns = [
        '/^-----Original Message-----/im',
        '/^Am\s+.*\s+schrieb\s+.*:/iu',
        '/^On\s+.*\s+wrote:/im',
        '/^On\s+.*,\s+at\s+.*,\s+.*wrote:/i',
        '/^From:\s+/i',
        '/^Von:\s+/i',
        '/^An:\s+/i',
        '/^Sent:\s+/i',
    ];

    foreach ($patterns as $pattern) {
        $parts = preg_split($pattern, $text, 2);
        if ($parts !== false && count($parts) > 1) {
            $text = $parts[0];
        }
    }
    return $text;
}

function strip_quote_lines($text) {
    $lines = explode("\n", $text);
    $cleaned_lines = [];

    foreach ($lines as $line) {
        $trimmed_line = trim($line);
        if (strpos($trimmed_line, '>') === 0) {
            continue;
        }
        $cleaned_lines[] = $line;
    }
    return implode("\n", $cleaned_lines);
}

function strip_email_replies($text) {
    $text = cut_reply_headers($text);
    $text = strip_quote_lines($text);
    return trim($text);
}

function fetch_imap_body($mbox, $mail_id) {
    $structure = imap_fetchstructure($mbox, $mail_id);
    if (!$structure) {
        return clean_imap_text(imap_body($mbox, $mail_id));
    }

    $part = find_text_part($structure);
    if ($part === null) {
        return clean_imap_text(imap_body($mbox, $mail_id));
    }

    $part_number = $part['part_number'];
    $encoding = $part['encoding'];

    $body = $part_number ? imap_fetchbody($mbox, $mail_id, $part_number) : imap_body($mbox, $mail_id);

    if ($encoding == 3) {
        $body = base64_decode($body);
    } elseif ($encoding == 4) {
        $body = quoted_printable_decode($body);
    }

    return clean_imap_text($body);
}

function find_text_part($structure, $prefix = '') {
    if ($structure->type == 0) {
        if (strtolower($structure->subtype) == 'plain') {
            return [
                'part_number' => $prefix ? rtrim($prefix, '.') : '1',
                'encoding' => $structure->encoding,
            ];
        }
    }
    if ($structure->type == 1 && !empty($structure->parts)) {
        foreach ($structure->parts as $index => $sub_structure) {
            $new_prefix = $prefix . ($index + 1) . '.';
            $part = find_text_part($sub_structure, $new_prefix);
            if ($part !== null) {
                return $part;
            }
        }
    }
    return null;
}

function clean_imap_text($text) {
    return mb_convert_encoding($text, 'UTF-8', 'UTF-8, ISO-8859-1, WINDOWS-1252');
}

function format_email_html_for_sending($body) {
    if (empty($body)) {
        return '';
    }
    $body = preg_replace_callback('/<p(\s+[^>]*)?>/i', function ($matches) {
        $attrs = $matches[1] ?? '';
        if (stripos($attrs, 'style=') !== false) {
            return preg_replace('/style=(["\'])/i', 'style=$1margin: 0; margin-bottom: 0; ', $matches[0]);
        }
        return '<p style="margin: 0; margin-bottom: 0;"' . $attrs . '>';
    }, $body);

    return '<style>p { margin: 0 !important; margin-bottom: 0 !important; }</style>' .
           '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; font-size: 15px; line-height: 1.6; color: #1f2937;">' .
           $body .
           '</div>';
}

function replace_contact_placeholders($text, $contact) {
    if (empty($text) || empty($contact)) {
        return $text;
    }

    $c_contact_name = trim($contact['contact_name'] ?? '');
    $c_first_name   = trim($contact['first_name'] ?? '');
    $c_last_name    = trim($contact['last_name'] ?? '');

    if (empty($c_first_name) && !empty($c_contact_name)) {
        $parts = preg_split('/\s+/', $c_contact_name);
        $c_first_name = $parts[0] ?? '';
        if (empty($c_last_name) && count($parts) > 1) {
            $c_last_name = implode(' ', array_slice($parts, 1));
        }
    }
    if (empty($c_contact_name) && (!empty($c_first_name) || !empty($c_last_name))) {
        $c_contact_name = trim($c_first_name . ' ' . $c_last_name);
    }

    $map = [
        'institut'           => $contact['institute_name'] ?? '',
        'name_institut'      => $contact['institute_name'] ?? '',
        'institute_name'     => $contact['institute_name'] ?? '',
        'name'               => $c_contact_name,
        'contact_name'       => $c_contact_name,
        'name_kontaktperson' => $c_contact_name,
        'vorname'            => $c_first_name,
        'first_name'         => $c_first_name,
        'nachname'           => $c_last_name,
        'last_name'          => $c_last_name,
        'email'              => $contact['email'] ?? '',
        'e-mail'             => $contact['email'] ?? '',
        'webseite'           => $contact['website'] ?? '',
        'website'            => $contact['website'] ?? '',
        'telefon'            => $contact['phone'] ?? '',
        'phone'              => $contact['phone'] ?? '',
        'linkedin'           => $contact['linkedin'] ?? '',
        'xing'               => $contact['xing'] ?? '',
        'instagram'          => $contact['instagram'] ?? '',
        'strasse'            => $contact['street_address'] ?? '',
        'straße'             => $contact['street_address'] ?? '',
        'street_address'     => $contact['street_address'] ?? '',
        'plz'                => $contact['zip_code'] ?? '',
        'zip_code'           => $contact['zip_code'] ?? '',
        'stadt'              => $contact['city'] ?? '',
        'city'               => $contact['city'] ?? '',
        'land'               => $contact['country'] ?? '',
        'country'            => $contact['country'] ?? '',
    ];

    foreach ($map as $key => $val) {
        $pattern = '/\(\(\(\s*' . preg_quote($key, '/') . '\s*\)\)\)/i';
        $text = preg_replace($pattern, $val, $text);
    }

    return $text;
}