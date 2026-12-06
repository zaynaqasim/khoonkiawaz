# Final Presentation Notes

Material for each part of the 10–12 minute presentation. Every member should present at least one section and be ready to explain the code behind it.

## 1. Deployment

- **Local:** `php -S localhost:8000 -t public` after importing `database/schema.sql` and `seed.sql` (see README).
- **Public:** any PHP 8.1 + MySQL host (e.g. InfinityFree). Document root points to `public/`; `includes/config.php` is created on the server only; HTTPS is switched on in the host's panel; `cron/reminders.php` runs daily.
- **How someone else runs it:** clone, import two SQL files, copy `config.example.php` to `config.php`, start PHP. Demo password for all sample accounts: `Donate@123`.

## 2. Architecture

```
 Browser (HTML, CSS, JS)
     │  HTTP GET / POST (forms), session cookie
     ▼
 PHP pages in public/  ──require──▶  includes/ (bootstrap, auth, blood matching, mailer)
     │  PDO prepared statements                      │  SMTP (port 587, TLS)
     ▼                                               ▼
 MySQL database (9 tables)                    Email service (Brevo / Gmail)
     ▲
 cron/reminders.php (daily, command line)
```

- **Client:** server-rendered HTML, one stylesheet, one small script (menu, dialogs, 3-step form).
- **Server:** one PHP file per page. Each page loads `includes/bootstrap.php`, which reads the config, starts the session, sends security headers and checks the CSRF token on every POST.
- **Database:** `users`, `donor_profiles`, `requests`, `contact_requests`, `donation_offers`, `reports`, `events`, `event_attendees`, `activity_log`.
- **External service:** SMTP email for confirmations, resets, matching-donor alerts and reminders.

## 3. HTTP methods and status codes (real responses from the site)

| Method and URL | When | Status |
|---|---|---|
| `GET /search.php?g=O-` | Visitor searches | **200 OK** with "2 donors found" |
| `POST /login.php` (wrong password) | Failed login | **401 Unauthorized** |
| `POST /login.php` (correct) | Successful login | **303 See Other**, `Location: requester.php`, `Set-Cookie: kka_session=…; HttpOnly; SameSite=Lax` |
| `POST /requester.php` (units=0, no hospital) | Invalid request form | **422 Unprocessable Content**, errors beside fields |
| `POST /requester.php` (no CSRF token) | Forged form | **419** "Page expired" |
| `GET /admin.php` as a donor | Wrong role | **403 Forbidden** "Access restricted" |
| `GET /admin.php` as a guest | Not logged in | **303 See Other**, `Location: login.php?next=admin.php` |
| `POST /search.php` 11th contact today | Rate limit | **429 Too Many Requests** |
| `GET /logout.php` | Wrong method | **405 Method Not Allowed**, `Allow: POST` |
| `GET /search.php?g=ZZ` | Bad input | **400 Bad Request** |
| `GET /verify.php?token=abc` | Unknown link | **404 Not Found** |

GET is used only to read (pages, search, filters), so results can be bookmarked. Every change uses POST and then redirects with 303 (Post/Redirect/Get), so refreshing never submits twice.

## 4. Request lifecycle: "Contact donor"

1. **Browser:** Zara presses *Contact donor* on `search.php?g=O-`. The form sends `POST /search.php?g=O-` with the chosen `donor_id` and the CSRF token; the browser adds the session cookie.
2. **Server, bootstrap:** session started, CSRF token compared with `hash_equals`; a mismatch stops with 419.
3. **Server, page:** `require_login()` loads Zara from `users` by the session id. The page checks the donor is still active, available and eligible (`SELECT … WHERE u.id = ? AND … eligible_sql()`), counts Zara's contact requests today (limit 10, else 429) and checks for a pending duplicate.
4. **Database:** `INSERT INTO contact_requests (requester_id, donor_id, request_id) VALUES (?, ?, ?)` and `INSERT INTO activity_log …`.
5. **Email:** the donor is told someone asked; their phone is **not** shared.
6. **Response:** `303 See Other` back to the search page; the browser follows with a GET and shows the toast "Request sent to <donor>. They can accept or decline.".
7. **Later:** the donor presses *Accept* on her dashboard (`POST /donor.php?tab=contacts`), the row becomes `accepted`, and only then does Zara's Contact Status page select and show the phone number.

## 5. Security (threat → measure → where in the code)

| Threat | Measure | Code |
|---|---|---|
| Password database leak | bcrypt hashes | `register.php`, `login.php` (`password_hash`, `password_verify`) |
| SQL injection | PDO prepared statements only | `includes/db.php` `q()` |
| XSS | Escape all output; CSP blocks inline/third-party scripts | `e()` in `helpers.php`; header in `bootstrap.php` |
| CSRF | Per-session token on every POST | `csrf_field()`, check in `bootstrap.php` |
| Phone harvesting | Phones never selected publicly; consent; 10/day limit | `find_donors()` in `blood.php`; `search.php` |
| Brute force | 5 failures / 15 min lockout | `login.php` |
| Privilege escalation | `require_login()`, `require_admin()` | `includes/auth.php` |
| Secrets in Git | `config.php` git-ignored | `.gitignore` |

## 6. Performance and accessibility (Lighthouse, mobile, simulated slow 4G)

| Page | Before: Perf / A11y / BP / SEO | After: Perf / A11y / BP / SEO | First paint before → after | Page weight before → after |
|---|---|---|---|---|
| Home | 56 / 100 / 100 / 100 | 99 / 100 / 100 / 100 | 10.2 s → 1.4 s | 2,349 KB → 125 KB |
| Search | 56 / 100 / 100 / 100 | 99 / 100 / 100 / 100 | 10.3 s → 1.4 s | 2,349 KB → 125 KB |
| Feed | 58 / 100 / 100 / 100 | 100 / 100 / 100 / 100 | 7.1 s → 1.2 s | 1,740 KB → 105 KB |

**Improvements made:**
1. Converted the seven OTF/TTF font files (3 MB) to Latin-subset WOFF2 (128 KB total) and preloaded the two fonts used above the fold.
2. Turned on gzip compression for HTML (`ob_gzhandler`) and, on Apache, for CSS/JS/SVG (`mod_deflate` in `public/.htaccess`), plus a one-week cache for static files.

Accessibility work: labels on every field, errors linked to fields, skip link, visible saffron focus ring, keyboard-usable dialogs and tabs, `aria-current` on the active page, contrast of at least 4.5:1 for text (input borders darkened to 3:1).

## 7. Testing

`docs/test-table.md` covers all 16 functional and 10 non-functional requirements (50 automated checks, all passing) and lists the 5 bugs found and fixed.

## 8. Suggested demo order (about 6 minutes)

1. Home → search O- as a guest; point out compatible chips, no phone numbers; click *Contact donor* → login dialog.
2. Register with a Gmail address (error), then a university address → confirmation link → log in.
3. As **Zara**: post a request through the 3 steps (show an inline error), then *My Requests* shows "Pending approval".
4. As **admin**: approve it → "N matching donors emailed" (open `storage/mail.log`); show Reports → *Remove & suspend*.
5. As **Ayesha**: accept a contact request; show availability switch.
6. Back as **Zara**: *Contact Status* now shows Ayesha's number.
7. Resize to phone width: hamburger menu and stacked cards.
