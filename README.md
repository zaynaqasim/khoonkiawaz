# KhoonKiAwaz: A Campus Blood Donor Network

KhoonKiAwaz connects patients who urgently need blood with compatible, eligible and available donors from the university community. Donor phone numbers stay private until the donor agrees to share them.

CS313 Web Engineering, Fall 2026, NUST SEECS. Team: Zayna Qasim (lead, 501288), Hamna Shah (507662), Dua Fatima (510591).

## Features

| Area | What works |
|---|---|
| Accounts | Register with a university email, confirm by emailed link, log in, log out, reset password (FR-1 to FR-3) |
| Donor | Profile, availability switch, automatic eligibility (3 months men, 4 months women), 90-day reminder emails (FR-4 to FR-7) |
| Search | Anyone can search by patient blood group and area; results include every compatible group and never show phone numbers (FR-8, FR-9) |
| Requests | Three-step request form, admin approval before going public, automatic expiry at the deadline, "Mark fulfilled" (FR-10 to FR-12) |
| Contact | Approval emails every matching donor; "Contact donor" lets the donor accept (shares number) or decline; "I can donate" on the feed (FR-13, FR-14) |
| Admin | Approve, reject or remove requests, review reports, suspend users, post blood drives, success-metric dashboard (FR-15, FR-16) |

## Technology

- **Front end:** semantic HTML5, one external stylesheet (`public/assets/css/style.css`), vanilla JavaScript (`public/assets/js/main.js`). Every feature also works without JavaScript.
- **Back end:** PHP 8.1+ with PDO (no framework).
- **Database:** MySQL 8 or MariaDB 10.6+.
- **Email:** built-in SMTP client (Brevo or Gmail) or a log file for local testing.
- **Fonts:** Lora, Inter and Poppins (SIL Open Font License), subset to WOFF2 and served locally.
- No third-party PHP or JavaScript libraries.

## Folder structure

```
khoonkiawaz/
├── public/              Web root: one PHP file per page, plus assets/
│   ├── index.php        Home
│   ├── search.php       Search donors + contact donor
│   ├── feed.php         Request feed, "I can donate", report
│   ├── drives.php       Blood drives
│   ├── about.php        Compatibility table and FAQs
│   ├── login.php, register.php, verify.php, forgot.php, reset.php, logout.php
│   ├── donor.php        Donor dashboard
│   ├── requester.php    Requester dashboard
│   ├── admin.php        Admin panel
│   └── assets/          css/, js/, fonts/, img/
├── includes/            Shared PHP (not web-accessible)
│   ├── bootstrap.php    Loaded by every page: config, session, security headers, CSRF
│   ├── db.php           PDO connection and q() query helper
│   ├── auth.php         Login state and role checks
│   ├── blood.php        Compatibility, eligibility and donor matching
│   ├── mailer.php       Email (log or SMTP) and donor notifications
│   ├── helpers.php, partials.php, layout/
│   └── config.example.php   Copy to config.php (config.php is git-ignored)
├── database/            schema.sql and seed.sql (sample data)
├── cron/reminders.php   Daily 90-day availability reminders (FR-7)
├── tests/e2e_test.py    50 automated end-to-end checks
├── docs/                Test table and presentation notes
└── storage/             mail.log and error.log (git-ignored)
```

## Run it locally

You need PHP 8.1+ (with `pdo_mysql`) and MySQL or MariaDB. XAMPP includes both.

1. **Get the code**
   ```bash
   git clone <repository-url> khoonkiawaz
   cd khoonkiawaz
   ```
2. **Create the database and sample data**
   ```bash
   mysql -u root -p < database/schema.sql
   mysql -u root -p khoonkiawaz < database/seed.sql
   ```
   (With XAMPP you can instead import both files in phpMyAdmin, schema first.)
3. **Configure**
   ```bash
   cp includes/config.example.php includes/config.php
   ```
   Edit `includes/config.php` with your database user and password.
4. **Start the site**
   ```bash
   php -S localhost:8000 -t public
   ```
   Open http://localhost:8000.
   With XAMPP: put the folder in `htdocs/` and open http://localhost/khoonkiawaz/ (it forwards to `public/`). Set `app_url` in `config.php` to `http://localhost/khoonkiawaz/public`.

### Demo accounts

Every sample account uses the password **`Donate@123`**.

| Role | Email | Good for showing |
|---|---|---|
| Admin | `admin@nust.edu.pk` | Pending requests, reports, users, events |
| Donor | `ayesha.khan@seecs.edu.pk` | Profile, availability, 2 waiting contact requests |
| Requester | `zara.ahmed@seecs.edu.pk` | Own requests, donor offers, accepted/pending/declined contacts |
| Donor (not eligible) | `omar.latif@seecs.edu.pk` | Donated 1 month ago, so hidden from search |
| Suspended | `test.user@nust.edu.pk` | Login is refused |

Sample dates are relative to the moment you import `seed.sql`, so re-import it before a demo to get fresh live requests.

### Email

By default (`'driver' => 'log'`) emails are written to `storage/mail.log`, and on the register and forgot-password pages a local-only link appears so you can finish the flow without an inbox. To send real email, set `'driver' => 'smtp'` and fill in the SMTP settings, for example Brevo (`smtp-relay.brevo.com`, port 587) or Gmail (`smtp.gmail.com`, port 587, with an app password).

### Availability reminders (FR-7)

Run once a day:
```bash
php cron/reminders.php
```
On Linux hosting add a cron job (`0 9 * * * php /path/to/cron/reminders.php`); on Windows use Task Scheduler.

## Tests

`tests/e2e_test.py` runs 50 checks covering every SRS requirement. It changes data, so start from fresh sample data:
```bash
mysql -u root < database/schema.sql && mysql -u root khoonkiawaz < database/seed.sql
php -S localhost:8000 -t public          # in a second terminal
pip install requests
python tests/e2e_test.py http://localhost:8000
```
The script assumes the MySQL `root` user has no password (the XAMPP default) for two direct database checks, and the `log` mail driver. The full test table is in `docs/test-table.md`.

## Deployment

Any host with PHP 8.1+ and MySQL works (for example InfinityFree, a university server, or a VPS):

1. Upload the project and point the domain's document root to `public/` (or upload the contents of `public/` into `htdocs/` and the other folders one level above it).
2. Create a MySQL database in the host's control panel and import `schema.sql` (remove the first `CREATE DATABASE` and `USE` lines if the host names the database for you), then `seed.sql` for demo data.
3. Create `includes/config.php` on the server with the host's database details, `'env' => 'production'`, the live `app_url`, and SMTP settings.
4. Turn on HTTPS in the host's panel (most free hosts provide a free certificate). The session cookie switches to Secure automatically.
5. Add the daily cron job for `cron/reminders.php`.

## Security measures

| Threat | Measure |
|---|---|
| Stolen password database | Passwords hashed with bcrypt (`password_hash`) |
| SQL injection | Every query uses PDO prepared statements |
| Cross-site scripting (XSS) | All output escaped with `htmlspecialchars` (`e()`), plus a Content-Security-Policy that blocks inline and third-party scripts |
| Cross-site request forgery | A secret token is checked on every POST form (HTTP 419 if missing) |
| Phone-number harvesting | Phone numbers are never selected by public queries; shared only on donor consent; limit of 10 contact requests per day (HTTP 429) |
| Password guessing | 5 failed logins for an email within 15 minutes locks it (HTTP 429) |
| Unauthorised pages | Role checks on every dashboard (HTTP 303 to login for guests, 403 for the wrong role) |
| Session theft or fixation | HttpOnly, SameSite=Lax session cookie, new session id at login, Secure flag on HTTPS |
| Leaked secrets | `includes/config.php` is git-ignored; only `config.example.php` is committed |
| Clickjacking, MIME sniffing | `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff` |

## Git workflow

- `main` always holds working code. Each feature is built on its own branch (`feature/search`, `feature/admin-panel`, …) and merged through a pull request reviewed by another member.
- Commit messages describe the change, e.g. `Add 3-step request form with server validation`.
- Never commit `includes/config.php` or anything in `storage/`.

## Credits

Fonts: [Lora](https://fonts.google.com/specimen/Lora), [Inter](https://rsms.me/inter/) and [Poppins](https://fonts.google.com/specimen/Poppins), all under the SIL Open Font License 1.1. Blood-group compatibility follows standard red-cell transfusion rules. All code was written for this project without external libraries.
