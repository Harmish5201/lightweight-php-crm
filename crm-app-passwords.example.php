<?php
/**
 * Copy this file to `crm-app-passwords.php` (either in the project root
 * or one directory up at `../config/crm-app-passwords.php`) and fill in
 * your real credentials. Never commit `crm-app-passwords.php` to Git.
 */

// Branding / AI assistant context
define('COMPANY_NAME', 'Your Company');

// Access & cron authentication
define('ADMIN_PASSWORD', 'change-me-to-a-strong-password');
define('CRON_SECURITY_KEY', 'change-me-to-a-long-random-string');

// MySQL database connection
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

// Outgoing SMTP mail (PHPMailer)
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_USER', 'your-email@example.com');
define('SMTP_PASS', 'your_smtp_password');
define('SMTP_SECURE', 'tls'); // 'tls' or 'ssl'
define('SMTP_PORT', 587);     // 587 for TLS, 465 for SSL
define('SMTP_FROM_EMAIL', 'your-email@example.com');
define('SMTP_FROM_NAME', 'Your Company CRM');

// Incoming IMAP sync (used in config.php to pull replies per contact)
define('IMAP_SERVER', '{imap.example.com:993/imap/ssl}INBOX');

// Google AI Studio API key (Gemini Flash Lite + Google Search grounding)
define('GEMINI_API_KEY', 'your-gemini-api-key');
