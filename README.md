# Lightweight PHP CRM

A single-folder outreach CRM built to run on ordinary shared PHP/MySQL hosting with zero build step. It was originally built during my marketing internship for [landsiedel-seminare.de](https://www.landsiedel-seminare.de) to manage trainer, coach, and partner contacts, log conversations across channels, send templated emails, and enrich incomplete profiles with web-grounded AI research.

This public version keeps the domain fields (`nlp_status`, `nlp_coach`) so the app still reflects what it was built for, while removing live uploads, credentials, and hardcoded company references.

## Main Goal

The team needed a fast way to work through hundreds of outreach leads without paying for a bloated SaaS CRM or fighting spreadsheets. Every contact needed a single view: profile info, interaction timeline across LinkedIn/Xing/Instagram/Email/Phone, a rich email composer with templates, and a quick way to verify public contact details before reaching out.

## Screenshots

![CRM Dashboard](docs/screenshots/01-dashboard.png)

*Drop a sanitized screenshot at `docs/screenshots/01-dashboard.png` before publishing.*

## Features

- **Contact workspace (`index.php`)**: Search, multi-filter sidebar (status, favorites, blacklist, last direction, NLP qualification, lead source), inline editing, and per-contact interaction logs.
- **Email composer & templates (`components/email.php`, `data.php`)**: Quill rich-text editor with an HTML source toggle, image uploads (`upload-image.php`), attachments, `(((vorname)))`-style merge placeholders, and reusable templates stored in MySQL.
- **Scheduled sending (`cron-send-emails.php`)**: Queue emails up to 7 days out (or pick a random time within the next 24 hours). A key-protected cron endpoint sends due messages through SMTP, logs them into `interaktionen`, and cleans up temporary attachment files.
- **IMAP reply sync (`config.php`)**: Opens a selected contact's inbox matches via PHP's IMAP extension, strips quoted reply chains, and saves new inbound emails straight into the contact timeline.
- **AI research assistant (`components/ai-chat.php`)**: Calls Gemini Flash Lite with Google Search grounding to verify existing profile fields and surface missing public contact info right beside the inline edit form.
- **CSV imports (`import.php`, `import2.php`)**: A strict header-matching importer plus a two-step mapper that detects delimiters/encoding and upserts rows by `contact_name`.
- **Duplicate merger (`merge-duplicates.php`)**: Groups likely duplicates using union-find over normalized names and non-dummy emails. Clean groups merge in one click; conflicting fields get a side-by-side picker that preserves linked interactions, scheduled emails, and AI chats.
- **Database manager (`data.php`)**: Browse, search, edit, delete, and CSV-export all five tables (`kontakte`, `interaktionen`, `email_templates`, `ai_messages`, `scheduled_emails`).

## How It Was Built

Everything lives as straightforward PHP pages paired with focused partials in `components/`. State changes go through plain POST handlers with PDO prepared statements. There is no SPA router, no bundler, and no Composer install required on the server—you upload the folder, point it at a database, and open `index.php`.

That structure made iteration quick during the internship. Adding a new filter or fixing an edge case in duplicate detection meant editing one readable file and testing it immediately against the real workflow.

## Tools Used and Why

- **PHP (PDO + IMAP + cURL)**: Shared hosting already supported it out of the box, with direct database access, mail fetching, and outbound API calls.
- **MySQL / MariaDB (`utf8mb4`)**: Simple relational storage with cascading deletes so removing or merging a contact keeps related messages clean.
- **Bundled `phpmailer/`**: Committed directly so SMTP sending works on hosts without SSH or Composer.
- **Tailwind CSS (CDN) & Quill 2.0.2**: Fast layout iteration and a dependable rich-text editor with zero Node.js toolchain.
- **Google Gemini Flash Lite API + Google Search grounding**: Cheap and quick enough to sit next to the edit form and research public contact profiles on demand.

## Setup

### Requirements

- PHP 7.4+ (PHP 8.x recommended) with `pdo_mysql`, `curl`, `mbstring`, `fileinfo`, and optionally `imap`
- MySQL 5.7+ or MariaDB 10.3+
- An SMTP account for sending emails (and IMAP access if you want automatic reply syncing)
- A Google AI Studio API key if you want to use the AI research sidebar

### 1. Import the database schema

Create a database and import [`database/schema.sql`](database/schema.sql):

```bash
mysql -u your_user -p your_database < database/schema.sql
```

### 2. Configure credentials

Copy [`crm-app-passwords.example.php`](crm-app-passwords.example.php) to `crm-app-passwords.php` (either in the repo root or one folder above your web root at `../config/crm-app-passwords.php`) and fill in your values:

```bash
cp crm-app-passwords.example.php crm-app-passwords.php
```

Keep `crm-app-passwords.php` out of Git—it is already listed in `.gitignore`.

### 3. Check folder permissions

Make sure the web server can write to:

- `uploads/img/`
- `uploads/mailings/`
- `uploads/scheduled_attachments/`

### 4. Run locally or deploy

For local testing:

```bash
php -S localhost:8000
```

Then open `http://localhost:8000` and sign in with `ADMIN_PASSWORD`.

### 5. Set up scheduled email delivery (optional)

Point a cron job at `cron-send-emails.php` with your configured `CRON_SECURITY_KEY`:

```cron
* * * * * curl -fsS "https://your-domain.example/cron-send-emails.php?key=YOUR_CRON_SECURITY_KEY" > /dev/null
```

## Notes

- All UI labels and AI prompts are in German because the tool was built for a German-speaking marketing team.
- The codebase is shared as a portfolio project. If you deploy it on the public internet, put it behind HTTPS, use strong random values for `ADMIN_PASSWORD` and `CRON_SECURITY_KEY`, and restrict upload folders from executing PHP.
