# KhoonKiAwaz Test Table

Every implemented SRS requirement was tested end to end against MariaDB with fresh sample data. The automated version of each test is in `tests/e2e_test.py` (50 checks, **50 passed**). Run on 3 December 2026.

| ID | Requirement | Test steps | Expected result | Actual result | Status |
|---|---|---|---|---|---|
| FR-1 | Register with university email, confirmed by link | 1. Register with `dua@gmail.com`. 2. Register with password `short`. 3. Register `dua.fatima@seecs.edu.pk` / `Blood2026`. 4. Log in before confirming. 5. Open the emailed link, log in. | 1–2 refused with a message beside the field (HTTP 422). 3 "Check your inbox" and email sent. 4 refused. 5 logged in. | As expected | Pass |
| FR-2 | Donor, requester and admin roles; a user can be both | Log in as the new donor and open the Requester dashboard. | Both dashboards open. | As expected | Pass |
| FR-3 | Log in, log out, reset password | 1. Wrong password. 2. Correct password. 3. Log out, then open a dashboard. 4. Forgot password, open link, set `NewPass123`, log in. | 1 HTTP 401 "incorrect". 2 dashboard. 3 redirected to login. 4 new password works. | As expected | Pass |
| FR-4 | Donor enters and edits profile | 1. Save phone `12345` and a 2099 donation date. 2. Save valid data. 3. Search B+ in H-12. | 1 both errors shown (HTTP 422). 2 "Profile saved". 3 donor listed. | As expected | Pass |
| FR-5 | Availability switch | Turn availability off, search, turn it back on. | Donor hidden while unavailable. | As expected | Pass |
| FR-6 | Hide donors until eligible | 1. Search O- (Omar donated 1 month ago). 2. Donor records a donation today. | Omar and the new donor are hidden; Ayesha (5 months) shown. | As expected | Pass |
| FR-7 | 90-day reminder, inactive after 14 days | Run `php cron/reminders.php`. | Faizan (95 days) emailed; Bilal (ignored reminder 15 days ago) hidden. | "1 reminder(s) sent, 1 donor(s) marked unavailable" | Pass |
| FR-8 | Any visitor can search | Search AB+ while logged out. | Results shown, no login needed. | As expected | Pass |
| FR-9 | Compatible groups, available and eligible only, no phones | Search AB+; scan HTML for phone patterns. | Donors from several groups; no `03xx xxxxxxx` anywhere. | 7 groups returned, no phone numbers | Pass |
| FR-10 | Post a request (3 steps) | 1. Submit 0 units, no hospital, past deadline, phone `123`. 2. Submit valid data. | 1 four inline errors (HTTP 422); the form opens at the first step with an error. 2 saved as "Pending approval". | As expected | Pass |
| FR-11 | Public only after approval | Check feed before and after admin approval. | Hidden before, visible after. | As expected | Pass |
| FR-12 | Expire at deadline or when fulfilled | 1. Check feed for the expired seed request. 2. Mark own live request fulfilled. | Neither appears on the feed. | As expected | Pass |
| FR-13 | Email matching donors on approval | Approve a B+ request (all areas); count emails in `storage/mail.log`. | One email per compatible, eligible, available donor. | 7 emails; flash "7 matching donor(s) emailed" | Pass |
| FR-14 | Contact donor; donor accepts or declines | 1. Zara contacts Hira. 2. Check Zara's status page. 3. Hira accepts. 4. Ayesha declines another. 5. Ayesha presses "I can donate". | 2 phone hidden while pending. 3 phone shown to Zara only. 4 "declined". 5 Zara sees Ayesha's number. | As expected | Pass |
| FR-15 | Admin approves, rejects, removes, posts drives | Reject a request; remove a live one; post an invalid then a valid drive. | Rejected/removed requests leave the feed; invalid drive shows errors (HTTP 422); valid drive appears on Blood Drives. | As expected | Pass |
| FR-16 | Report requests; admin suspends | Zara reports request 4; admin opens Reports and clicks "Remove & suspend"; poster logs in. | Report grouped ("Reported by 2 users"); login refused (HTTP 403). | As expected | Pass |
| NFR-1 | Pages load within 3 s on 4G | Lighthouse mobile (simulated slow 4G) on Home, Search, Feed. | First paint well under 3 s. | FCP 1.2–1.4 s, LCP 1.6–1.8 s | Pass |
| NFR-2 | Search under 2 s | Time an AB+ search. | Under 2 s. | 2–3 ms on the server (indexed query) | Pass |
| NFR-3 | Emails within 5 minutes of approval | Approve a request and check `mail.log` time. | Under 5 minutes. | Sent during the approval request itself | Pass |
| NFR-4 | Usable on 360 px phones | Screenshots at 375 px and 800 px; check horizontal scroll width. | No overflow; menu collapses to hamburger. | scrollWidth equals viewport at all sizes | Pass |
| NFR-5 | Request in 3 steps, errors beside fields | Click Next with empty units. | Error under "Units needed"; cannot continue. | As expected | Pass |
| NFR-6 | Passwords hashed | Read `password_hash` for the new user from MySQL. | bcrypt hash, no plain text. | `$2y$10$…` | Pass |
| NFR-7 | Phones never public | Scan Home, Search and Feed HTML for phone patterns. | None found. | None found | Pass |
| NFR-8 | Role-based access | 1. Donor opens `admin.php`. 2. Guest opens `admin.php`. | 1 HTTP 403 "Access restricted". 2 HTTP 303 to login. | As expected | Pass |
| NFR-9 | Server validation, no SQL injection or XSS | 1. Log in with `' OR '1'='1' -- `. 2. Post a request with `<script>` in the hospital. 3. POST without CSRF token. 4. Five wrong passwords. | 1 HTTP 401. 2 shown as text `&lt;script&gt;`. 3 HTTP 419. 4 HTTP 429 lockout. | As expected | Pass |
| NFR-10 | 10 contact requests per day | Send 10 contact requests, then an 11th. | 11th refused with HTTP 429. | 10 × 303, then 429 | Pass |

## Bugs found and fixed

| # | Bug | Found by | Fix |
|---|---|---|---|
| 1 | The 11th contact request returned "You already asked this donor" (HTTP 303) instead of the daily-limit error (HTTP 429), because the duplicate check ran first. | NFR-10 test | Check the daily limit before the duplicate check (`search.php`). |
| 2 | The wizard's Back button showed on step 1 because `.btn { display: inline-block }` overrode the `hidden` attribute. | Browser screenshot | Added `[hidden] { display: none !important; }`. |
| 3 | When logged in, the navigation wrapped onto two lines at 1280 px (two dashboard links). | Browser screenshot | One "My Dashboard" link; each dashboard links to the other. |
| 4 | "Mark fulfilled" appeared on requests still waiting for approval. | Manual review | Shown and allowed only for live requests. |
| 5 | Lighthouse Performance 56: 2.3 MB of OTF/TTF fonts delayed first paint to 10 s on mobile. | Lighthouse | Fonts subset to WOFF2 (3 MB → 128 KB) and HTML gzip compression: Performance 99. |
