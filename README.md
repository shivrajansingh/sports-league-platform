# Sports League Platform

A self-hosted PHP + MySQL publisher platform for sports content. Publishers register, get approved by an administrator, generate personal tracking links for sports campaigns, follow pageviews and earnings in a dashboard, and receive payouts. Administrators manage users, campaigns, daily performance reports, deductions, payment records, payout details and support conversations.

This is a sanitized, security-hardened and rebranded release rebuilt from an older PHP 7 sports-affiliate dashboard. Demo data, links and credentials are fictional placeholders.

## Features

### Publishers

- Registration with administrator approval workflow (pending, approved, rejected, banned, disabled).
- Dashboard with yesterday/total earnings, paid and pending payouts, pageviews and the current RPM rate.
- Date-range earnings report grouped by date and device, with bounce rate, average session length and effective RPM.
- Campaign library with one-click personal tracking link generation (UTM parameters + unique link key) and copy-to-clipboard.
- Per-campaign, per-device performance reports.
- Payout details form (bank, Tax ID/PAN, wallet, UPI) with private document uploads for Tax ID and cancelled cheque.
- Payout history and a direct message thread with administrators.
- Profile updates, password change, password reset by e-mail token, and self-service account deletion with anonymisation.

### Administrators

- Overview page with registration, campaign, message and payout counters.
- User management: search/filter, edit role, status, remarks and social URL; approve or reject pending registrations.
- Campaign management: create, edit, pause, archive and delete campaigns.
- Daily reports: record or edit pageviews, sessions, bounce rate and session length per publisher/campaign/device; earnings are calculated automatically; change the global RPM rate.
- Payments ledger: record, update, mark as paid or delete payouts.
- Deduction management (0–100% per publisher, applied to newly recorded report rows).
- Payout details viewer with access-controlled document links.
- Contact form inbox and publisher conversation threads.

## Tech stack

- **Backend:** plain PHP 8.1+ (PDO MySQL, prepared statements everywhere), no Composer dependencies.
- **Database:** MySQL 8.0+ or MariaDB 10.4+ (InnoDB, `utf8mb4`).
- **Frontend:** server-rendered PHP templates, Bootstrap 4 (admin theme), a TEMPLATED landing theme, Font Awesome 4.7, jQuery 1.11 and a small custom script. All assets are served locally; no CDN or remote widgets are loaded.
- **Web server:** Apache 2.4 with `mod_rewrite` and `.htaccess` support recommended; the PHP built-in server works for local development.

## Requirements

- PHP 8.1 or newer with `pdo_mysql`, `fileinfo` and `session` extensions (PHP 8.3 tested).
- MySQL 8.0+ or MariaDB 10.4+.
- Apache 2.4 (`AllowOverride All` for the bundled `.htaccess` files) or another web server that blocks direct access to `config/`, `includes/`, `database/`, `storage/` and `tools/`.
- Writable `storage/uploads/` directory for the web server user.

## Project structure

```text
sports-league-platform/
├── index.php                  Public landing page and contact form
├── contact.php                Contact form handler
├── terms.php, privacy.php     Sample policy templates
├── dashboard.php              Publisher/admin dashboard and earnings report
├── auth/                      Sign in, register, logout, password reset/change
├── account/                   Publisher area (campaigns, reports, payouts, messages)
├── admin/                     Administrator area
├── config/                    config.example.php (copy to config.php, ignored by git)
├── includes/                  Bootstrap, helpers, auth, mailer, layout partials
├── database/                  schema.sql and seed.sql (placeholder data only)
├── tools/                     create-admin.php CLI helper
├── storage/uploads/           Private payout documents (deny rules + gitignore)
├── assets/, css/, js/, fonts/, images/, img/
├── licenses/                  Third-party license texts and template image credits
├── CREDITS.md                 Third-party attributions
├── LICENSE                    MIT License (project code)
└── .htaccess                  Hardened Apache configuration
```

## Installation

1. **Get the code** into your web root (or a folder served by PHP):

   ```bash
   git clone <your-repository-url> sports-league-platform
   cd sports-league-platform
   ```

2. **Create the configuration file** and edit the database credentials:

   ```bash
   cp config/config.example.php config/config.php
   ```

   `config/config.php` is listed in `.gitignore`; never commit it.

3. **Create the database and a dedicated database user** (example names):

   ```sql
   CREATE DATABASE sports_league_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'sports_app'@'localhost' IDENTIFIED BY 'change-me';
   GRANT ALL PRIVILEGES ON sports_league_platform.* TO 'sports_app'@'localhost';
   FLUSH PRIVILEGES;
   ```

4. **Import the schema** and, optionally, the example seed data:

   ```bash
   mysql -u root -p sports_league_platform < database/schema.sql
   mysql -u root -p sports_league_platform < database/seed.sql
   ```

5. **Ensure `storage/uploads/` is writable** by the web server (for example `chmod 770 storage/uploads` and matching ownership). Uploaded documents are stored there with random names and served only through `account/file.php`.

6. **Create your own administrator** (or change the demo password from the seed immediately):

   ```bash
   php tools/create-admin.php admin admin@example.com
   ```

7. **Open the site** at the URL configured in `app.url` (for example `http://localhost:8000`) and sign in.

### Demo accounts (seed data only)

| Role        | Username      | Password         | Status             |
|-------------|---------------|------------------|--------------------|
| Administrator | `admin`     | `Admin@12345`    | Approved           |
| Publisher   | `alex_morgan` | `Publisher@12345`| Approved           |
| Publisher   | `jordan_lee`  | `Pending@12345`  | Pending approval   |

These credentials are public examples. Change or remove them before exposing an installation to anyone else.

## Configuration

`config/config.example.php` returns a PHP array. Each value reads an environment variable when present and otherwise uses the placeholder default shown below.

| Config key | Environment variable | Placeholder example | Purpose |
|---|---|---|---|
| `app.name` | `APP_NAME` | `Sports League Platform` | Brand name in titles, e-mails and footer |
| `app.url` | `APP_URL` | `http://localhost:8000` | Public base URL (no trailing slash) |
| `app.debug` | `APP_DEBUG` | `false` | Show error details; keep `false` in production |
| `app.timezone` | `APP_TIMEZONE` | `UTC` | PHP timezone for dates and reports |
| `app.currency` | `APP_CURRENCY` | `$` | Currency symbol shown with amounts |
| `db.host` | `DB_HOST` | `127.0.0.1` | MySQL/MariaDB host |
| `db.port` | `DB_PORT` | `3306` | Database port |
| `db.name` | `DB_NAME` | `sports_league_platform` | Database name |
| `db.user` | `DB_USER` | `sports_app` | Database user |
| `db.pass` | `DB_PASS` | `change-me` | Database password (placeholder) |
| `db.socket` | `DB_SOCKET` | *(empty)* | Optional Unix socket path; overrides host/port when set |
| `mail.enabled` | `MAIL_ENABLED` | `false` | Enable PHP `mail()` for registration/reset e-mails |
| `mail.from` | `MAIL_FROM` | `no-reply@example.com` | Sender address for outgoing mail |
| `mail.from_name` | `MAIL_FROM_NAME` | `Sports League Platform` | Sender display name |
| `uploads.dir` | — | `<project>/storage/uploads` | Private upload directory |
| `uploads.max_bytes` | `UPLOAD_MAX_BYTES` | `2097152` | Maximum document upload size in bytes (2 MB) |

With mail disabled, registration still completes, password-reset tokens are stored, and the reset e-mail is simply not delivered. Configure a real mail transport (or replace `send_mail()` in `includes/mailer.php` with an SMTP library) before relying on password reset in production.

## How earnings are calculated

1. An administrator records a daily report row for a publisher, campaign, date and device: pageviews, valid sessions, average session length and bounce rate.
2. Recorded earnings are calculated as:

   ```text
   earnings = (pageviews / 1000) * RPM * (1 - deduction_percent / 100)
   ```

   `RPM` is the `earning_rate_per_1000` setting (default `4.00`) managed on the Daily Reports page. `deduction_percent` comes from the publisher's entry on the Deductions page (default `0`).
3. Re-saving a row for the same publisher, campaign, date and device updates the existing figures. Changing the RPM or a deduction affects rows saved afterwards; edit and re-save a row to recalculate it.
4. Payouts are recorded separately on the Payments page (`PENDING`, `APPROVED`, `PAID`, `REJECTED`) and appear in the publisher's Payment History.

## Running locally

```bash
# PHP built-in server (development only)
php -S localhost:8000

# Optional: override config values through environment variables on Linux/macOS
APP_DEBUG=true php -S localhost:8000
```

Then open `http://localhost:8000`. For Apache, point the document root at the project directory and make sure `.htaccess` files are honoured. Extensionless URLs such as `/dashboard` also resolve to `dashboard.php` when `mod_rewrite` is enabled; all generated links use explicit `.php` paths so the app works without rewriting.

> **Development server warning:** `php -S` ignores `.htaccess` files, so the deny rules for `config/`, `includes/`, `database/`, `storage/` and `tools/` are not enforced by the built-in server. Use it for local development only, bind it to `localhost`, and never expose it to the public internet. On Nginx, add equivalent `location` deny rules for those directories.

No Dockerfile is bundled; a standard `php:8.3-apache` image with `pdo_mysql` and `fileinfo` enabled can be used if you prefer containers.

## Verification and tests

No automated test suite is included. Run these checks after changing code:

```bash
# PHP syntax check for every PHP file (Linux/macOS)
find . -name '*.php' -print0 | xargs -0 -n1 php -l

# Windows PowerShell equivalent
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }

# JavaScript syntax check
node --check js/app.js
```

Recommended manual smoke test:

1. Import `database/schema.sql` and `database/seed.sql` into a fresh database.
2. Sign in as `alex_morgan` / `Publisher@12345`; open **Campaigns**, generate a link, check **Reports**, upload a small image on **Bank Details**, send a message, then sign out.
3. Sign in as `admin` / `Admin@12345`; approve `jordan_lee` on **User Requests**, record a daily report, mark a payment as paid, reply to the conversation, and open a payout document.
4. Submit the contact form on the landing page and confirm the message appears under **Contact Messages**.

## Security notes

The source archive behind this release contained critical vulnerabilities. This release rewrites the data layer and authentication flow to address them:

- **SQL injection:** every query uses PDO prepared statements with bound parameters; no request data is concatenated into SQL. Dynamic identifiers (such as the document column name) come from fixed whitelists.
- **Cross-site scripting:** all dynamic output is escaped with `e()` (`htmlspecialchars` with `ENT_QUOTES`). No unescaped request or database data is echoed.
- **CSRF:** every POST request in the application is verified against a per-session token in `includes/bootstrap.php`; forms include a hidden token field.
- **Broken authentication and sessions:** passwords use `password_hash()` / `password_verify()` (bcrypt) with transparent rehashing; sessions are regenerated on sign-in and password change; session cookies are `HttpOnly`, `SameSite=Lax` and `Secure` over HTTPS; the old unsigned "remember me" cookie and the admin "log in as user" session swap were removed.
- **Authorisation:** admin pages require an administrator role checked against the database; publishers can only read or modify their own links, reports, payments, payout details, documents and messages. Payout documents are streamed through an ownership-checked handler outside the public asset paths.
- **File uploads:** only JPG, PNG, WebP and GIF images are accepted, validated by real MIME type (`finfo`) and image dimensions (`getimagesize`), renamed to random hex names, limited to 2 MB by default, stored in a non-public directory and never executed.
- **Password reset:** 256-bit random tokens stored as SHA-256 hashes with a one-hour expiry, single use, generic responses that do not reveal whether an e-mail exists.
- **Debug output and secrets:** database credentials and mail settings live only in the untracked `config/config.php`; errors are logged, not displayed, unless `app.debug` is enabled. Database dumps, error logs, hard-coded credentials, remote tracking scripts and third-party spreadsheet endpoints from the source archive were removed.
- **Security headers:** `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy` and private cache headers for documents.

Operational checklist for production:

- Serve exclusively over HTTPS and keep `app.debug` set to `false`.
- Replace the placeholder database password and every demo account password.
- Restrict direct web access to `config/`, `includes/`, `database/`, `storage/` and `tools/` (bundled `.htaccess` files do this on Apache; add equivalent rules on Nginx).
- Consider a Content-Security-Policy, edge rate limiting and regular database/upload backups.
- The application has built-in throttling only for repeated failed sign-ins per session; use server-level rate limiting for stronger protection.

## Deployment note (Vercel)

This is a stateful PHP + MySQL application that writes to the local filesystem. It is **not suitable for Vercel** as-is (Vercel does not run PHP/MySQL the way this app needs and its filesystem is ephemeral). Deploy it to conventional PHP hosting (Apache with PHP 8.1+, or a container/Linux server) with a managed MySQL/MariaDB database and persistent storage for `storage/uploads/`.

## Limitations

- **No analytics collector:** the original project pulled statistics from external Google Sheets / Apps Script endpoints and scraped third-party sites. Those integrations were removed. Tracking links are generated correctly, but pageviews/engagement must be entered on the admin **Daily Reports** page or fed in by a collector you build against the `link_reports` table.
- **Single currency and single language:** currency is a display symbol (`app.currency`); all copy is English.
- **Mail:** only PHP `mail()` is wired in, disabled by default; there is no queued or SMTP delivery.
- **Payouts:** payments are recorded manually; no payment gateway or automatic bank transfer integration is included.
- **Legal pages:** `terms.php` and `privacy.php` are sample templates, not legal advice.
- **No automated tests** are included; see the verification steps above.
- **Front-end assets:** Bootstrap 4.0.0-alpha.6, jQuery 1.11.3 and Font Awesome 4.7 are bundled at the versions used by the original themes for visual compatibility. Upgrade them if you modernise the UI.

## License and attribution

- Project code and documentation: **MIT License** (see `LICENSE`). This license was added during the cleanup; the original archive shipped only a CC BY 3.0 text used by its landing theme and no explicit license for the PHP code. Confirm licensing with the original authors if you need to redistribute their code beyond this rewritten release.
- Landing theme "Road Trip" by TEMPLATED: **CC BY 3.0** (`licenses/CC-BY-3.0.txt`).
- Admin theme by Bootstrapious: attribution retained per its license terms.
- Bootstrap, jQuery and Font Awesome: MIT / SIL OFL as noted in `CREDITS.md`.

See `CREDITS.md` for detailed per-file attributions.
