"""
End-to-end tests for KhoonKiAwaz, one or more per SRS requirement.

Run against a FRESH copy of the sample data (the tests change it):
    mysql -u root -p < database/schema.sql && mysql -u root -p khoonkiawaz < database/seed.sql
    php -S localhost:8000 -t public            (in another terminal)
    python tests/e2e_test.py http://localhost:8000

Needs: pip install requests. Mail must use the 'log' driver (default), because the
tests read confirmation and reset links from storage/mail.log.
"""
import os
import re
import subprocess
import sys
import time

import requests

BASE = (sys.argv[1] if len(sys.argv) > 1 else "http://localhost:8000").rstrip("/")
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
MAIL_LOG = os.path.join(ROOT, "storage", "mail.log")
PW = "Donate@123"
results = []


class Client:
    def __init__(self):
        self.s = requests.Session()
        self.csrf = ""

    def get(self, path, **kw):
        r = self.s.get(BASE + "/" + path, allow_redirects=kw.pop("follow", True), **kw)
        m = re.search(r'name="csrf" value="([a-f0-9]+)"', r.text)
        if m:
            self.csrf = m.group(1)
        return r

    def post(self, path, data=None, follow=True, csrf=True):
        if not self.csrf:
            self.get("index.php")
        data = dict(data or {})
        if csrf:
            data["csrf"] = self.csrf
        r = self.s.post(BASE + "/" + path, data=data, allow_redirects=follow)
        m = re.search(r'name="csrf" value="([a-f0-9]+)"', r.text)
        if m:
            self.csrf = m.group(1)
        return r

    def login(self, email, password=PW):
        self.get("login.php")
        return self.post("login.php", {"email": email, "password": password})


def check(req, name, ok, detail=""):
    results.append((req, name, ok, detail))
    print(("PASS" if ok else "FAIL"), req, "-", name, ("(" + detail + ")") if detail else "")


def mail_log():
    return open(MAIL_LOG, encoding="utf-8").read() if os.path.exists(MAIL_LOG) else ""


def last_link(kind):
    links = re.findall(r"https?://\S+/" + kind + r"\.php\?token=[a-f0-9]{64}", mail_log())
    return links[-1].split("/")[-1] if links else None


def names_in(html):
    return re.findall(r"<b>([A-Z][a-z]+ [A-Z]\.)</b>", html)


PHONE = re.compile(r"03\d{2}[ -]?\d{7}")

# ---------------- FR-1 / FR-2 registration ----------------
guest = Client()
guest.get("register.php")
r = guest.post("register.php", {"name": "Dua Fatima", "email": "dua@gmail.com", "password": "abc12345", "donor": "1"})
check("FR-1", "Non-university email is rejected", r.status_code == 422 and "university email" in r.text, f"HTTP {r.status_code}")
r = guest.post("register.php", {"name": "Dua Fatima", "email": "dua.fatima@seecs.edu.pk", "password": "short", "donor": "1"})
check("FR-1", "Weak password is rejected with a message beside the field", r.status_code == 422 and "at least 8" in r.text)
r = guest.post("register.php", {"name": "Dua Fatima", "email": "dua.fatima@seecs.edu.pk", "password": "Blood2026", "donor": "1"})
check("FR-1", "Valid registration sends a confirmation email", "Check your inbox" in r.text and "dua.fatima@seecs.edu.pk" in mail_log())
c = Client()
r = c.login("dua.fatima@seecs.edu.pk", "Blood2026")
check("FR-1", "Login is blocked until the email is confirmed", "confirm your email" in r.text)
r = c.get(last_link("verify"))
r = c.login("dua.fatima@seecs.edu.pk", "Blood2026")
check("FR-1", "Confirmation link activates the account", "Donor dashboard" in r.text, r.url.split("/")[-1])
r = c.get("requester.php")
check("FR-2", "A donor can also use the requester dashboard", r.status_code == 200 and "Post a Request" in r.text)

# ---------------- FR-3 login, logout, reset ----------------
c = Client()
r = c.login("zara.ahmed@seecs.edu.pk", "wrong-password")
check("FR-3", "Wrong password gives HTTP 401 and a clear message", r.status_code == 401 and "incorrect" in r.text)
r = c.login("zara.ahmed@seecs.edu.pk")
check("FR-3", "Correct password logs in", "Requester dashboard" in r.text)
r = c.post("logout.php")
check("FR-3", "Log out ends the session", "Login / Register" in r.text and c.get("requester.php", follow=False).status_code == 303)
c.get("forgot.php")
c.post("forgot.php", {"email": "zara.ahmed@seecs.edu.pk"})
link = last_link("reset")
c.get(link)
r = c.post(link, {"token": link.split("=")[1], "password": "NewPass123", "password2": "NewPass123"})
r = Client().login("zara.ahmed@seecs.edu.pk", "NewPass123")
check("FR-3", "Password reset link sets a new password", "Requester dashboard" in r.text)
zara = Client()
zara.login("zara.ahmed@seecs.edu.pk", "NewPass123")

# ---------------- FR-4 / FR-5 / FR-6 donor profile ----------------
dua = Client()
dua.login("dua.fatima@seecs.edu.pk", "Blood2026")
bad = {"action": "profile", "name": "Dua Fatima", "blood_group": "B+", "gender": "Female", "age": "20",
       "area": "H-12 (NUST)", "phone": "12345", "last_donation_date": "2099-01-01"}
r = dua.post("donor.php", bad)
check("FR-4", "Invalid phone and future donation date are rejected", r.status_code == 422
      and "valid number" in r.text and "cannot be in the future" in r.text)
good = dict(bad, phone="0333 1234567", last_donation_date="")
r = dua.post("donor.php", good)
check("FR-4", "Valid profile is saved", "Profile saved" in r.text)
r = guest.get("search.php?g=B%2B&area=H-12+(NUST)")
check("FR-4", "Saved donor appears in matching search", "Dua F." in names_in(r.text))
dua.post("donor.php?tab=availability", {"action": "toggle"})
r = guest.get("search.php?g=B%2B&area=H-12+(NUST)")
check("FR-5", "Unavailable donor is hidden from search", "Dua F." not in names_in(r.text))
dua.post("donor.php?tab=availability", {"action": "toggle"})
r = guest.get("search.php?g=O-")
check("FR-6", "Donor who gave 1 month ago (Omar, O-) is hidden", "Omar L." not in names_in(r.text) and "Ayesha K." in names_in(r.text))
today = time.strftime("%Y-%m-%d")
dua.post("donor.php", dict(good, last_donation_date=today))
r = guest.get("search.php?g=B%2B")
check("FR-6", "Recording a donation today hides the donor until eligible", "Dua F." not in names_in(r.text))

# ---------------- FR-7 reminders ----------------
before = mail_log().count("Are you still available")
out = subprocess.run(["php", os.path.join(ROOT, "cron", "reminders.php")], capture_output=True, text=True).stdout.strip()
sent = mail_log().count("Are you still available") - before
r = guest.get("search.php?g=A%2B&area=G-13")
check("FR-7", "Cron sends 90-day reminders and hides non-responders", sent == 1 and "1 donor(s) marked unavailable" in out
      and "Bilal R." not in names_in(r.text), out)

# ---------------- FR-8 / FR-9 search ----------------
t0 = time.time()
r = guest.get("search.php?g=AB%2B")
elapsed = time.time() - t0
groups = set(re.findall(r'aria-label="Blood group ([ABO+-]+)"', r.text))
check("FR-8", "Visitor can search without an account", r.status_code == 200 and "donors found" in r.text)
check("FR-9", "AB+ search returns donors of several compatible groups", len(groups) >= 5, ", ".join(sorted(groups)))
check("FR-9", "No phone number appears in search results", not PHONE.search(r.text))
check("NFR-2", "Search responds in under 2 seconds", elapsed < 2, f"{elapsed * 1000:.0f} ms")

# ---------------- FR-10 post request (3 steps) ----------------
r = zara.post("requester.php", {"action": "post", "blood_group": "B+", "units": "0", "hospital": "", "area": "",
                                "deadline": "2020-01-01T10:00", "contact_phone": "123"})
check("FR-10", "Invalid request shows an error beside each field", r.status_code == 422 and all(
    m in r.text for m in ["between 1 and 10", "hospital name", "in the future", "valid number"]))
deadline = time.strftime("%Y-%m-%dT%H:%M", time.localtime(time.time() + 86400))
r = zara.post("requester.php", {"action": "post", "blood_group": "B+", "units": "2",
                                "hospital": "<script>alert(1)</script> Shifa", "area": "",
                                "deadline": deadline, "contact_phone": "0321 5550101"})
check("FR-10", "Valid request is saved as pending", "Pending approval" in r.text)
check("NFR-9", "HTML in a field is escaped, not executed (XSS)", "&lt;script&gt;alert(1)&lt;/script&gt;" in r.text
      and "<script>alert(1)</script>" not in r.text)
new_id = subprocess.run(["mysql", "-uroot", "-N", "khoonkiawaz", "-e", "SELECT MAX(id) FROM requests"],
                        capture_output=True, text=True).stdout.strip()

# ---------------- FR-11 / FR-13 approval and notification ----------------
r = guest.get("feed.php")
check("FR-11", "Pending request is not shown publicly", "alert(1)" not in r.text)
admin = Client()
admin.login("admin@nust.edu.pk")
before = mail_log().count("Urgent: B+ blood needed")
r = admin.post("admin.php?tab=pending", {"action": "approve", "id": new_id})
emailed = mail_log().count("Urgent: B+ blood needed") - before
check("FR-13", "Approval emails all compatible, eligible, available donors", emailed >= 3 and f"{emailed} matching" in r.text,
      f"{emailed} emails")
r = guest.get("feed.php")
check("FR-11", "Approved request appears on the feed", "alert(1)" in r.text)
check("NFR-7", "No phone number appears on the public feed or home page",
      not PHONE.search(r.text) and not PHONE.search(guest.get("index.php").text))
r = admin.post("admin.php?tab=pending", {"action": "reject", "id": "7"})
check("FR-15", "Admin can reject a request", "Request rejected" in r.text and "Shifa International, 1 unit" not in r.text)

# ---------------- FR-12 expiry and fulfilment ----------------
r = guest.get("feed.php")
check("FR-12", "Request past its deadline is not on the feed", "Ali Medical Centre" not in r.text)
r = zara.post("requester.php?tab=mine", {"action": "fulfil", "request_id": new_id})
check("FR-12", "Marking fulfilled removes the request from the feed", "Marked fulfilled" in r.text and "alert(1)" not in guest.get("feed.php").text)

# ---------------- FR-14 contact donor with consent ----------------
r = zara.get("search.php?g=B%2B&area=I-8")
donor_ids = re.findall(r'name="donor_id" value="(\d+)"', r.text)
r = zara.post("search.php?g=B%2B&area=I-8", {"donor_id": donor_ids[0]})
check("FR-14", "Requester can send a contact request", "Request sent to" in r.text)
hira = Client()
hira.login("hira.saeed@seecs.edu.pk")
r = hira.get("donor.php?tab=contacts")
cid = re.search(r'name="contact_id" value="(\d+)"', r.text).group(1)
r = zara.get("requester.php?tab=status")
check("FR-14", "Phone stays hidden while the request is pending", "0302 3334455" not in r.text)
hira.post("donor.php?tab=contacts", {"contact_id": cid, "action": "accept"})
r = zara.get("requester.php?tab=status")
check("FR-14", "After the donor accepts, only that requester sees the phone", "0302 3334455" in r.text
      and "0302 3334455" not in guest.get("search.php?g=B%2B").text)
ayesha = Client()
ayesha.login("ayesha.khan@seecs.edu.pk")
r = ayesha.get("donor.php?tab=contacts")
cid = re.findall(r'name="contact_id" value="(\d+)"', r.text)[0]
r = ayesha.post("donor.php?tab=contacts", {"contact_id": cid, "action": "decline"})
check("FR-14", "Donor can decline a contact request", "Request declined" in r.text)
r = ayesha.post("feed.php", {"action": "offer", "request_id": "1"})
check("FR-14", "\"I can donate\" shares the donor's number with the requester", "Thank you" in r.text
      and "0300 1112233" in zara.get("requester.php?tab=mine").text)

# ---------------- NFR-10 daily contact limit ----------------
limit = Client()
limit.login("sara.qureshi@seecs.edu.pk")
r = limit.get("search.php?g=AB%2B")
ids = re.findall(r'name="donor_id" value="(\d+)"', r.text)
targets = (ids * 2)[:11]  # 10 different donors, then an 11th attempt
codes = [limit.post("search.php?g=AB%2B", {"donor_id": i}, follow=False).status_code for i in targets]
check("NFR-10", "11th contact request in a day is refused with HTTP 429",
      len(ids) >= 10 and codes[:10] == [303] * 10 and codes[10] == 429, f"codes {codes[0]} x10, then {codes[-1]}")

# ---------------- FR-15 events, FR-16 reports ----------------
r = admin.post("admin.php?tab=events", {"action": "event", "title": "", "venue": "Hall", "event_date": "2020-01-01",
                                        "start_time": "10:00", "end_time": "09:00", "organiser": "Health Society"})
check("FR-15", "Invalid blood drive is rejected with field errors", r.status_code == 422 and "future date" in r.text)
future = time.strftime("%Y-%m-%d", time.localtime(time.time() + 5 * 86400))
admin.post("admin.php?tab=events", {"action": "event", "title": "Test Drive 2026", "venue": "C1 Hall", "event_date": future,
                                    "start_time": "10:00", "end_time": "14:00", "organiser": "Health Society"})
check("FR-15", "Admin can post a blood drive", "Test Drive 2026" in guest.get("drives.php").text)
r = admin.post("admin.php?tab=live", {"action": "remove", "id": "5"})
check("FR-15", "Admin can remove a live request", "Kulsum International" not in guest.get("feed.php").text)
r = zara.post("feed.php", {"action": "report", "request_id": "4", "reason": "Looks fake", "details": "Number not reachable"})
check("FR-16", "Member can report a request", "Report sent" in r.text)
r = admin.get("admin.php?tab=reports")
check("FR-16", "Admin sees grouped reports", "Maroof International" in r.text and "Reported by 2 users" in r.text)
admin.post("admin.php?tab=reports", {"action": "suspend_poster", "id": "4"})
r = Client().login("ali.raza@nust.edu.pk")
check("FR-16", "Suspended poster can no longer log in", r.status_code == 403 and "suspended" in r.text)

# ---------------- Security and access control ----------------
r = ayesha.get("admin.php")
check("NFR-8", "Non-admin gets 403 Access restricted on the admin panel", r.status_code == 403 and "Access restricted" in r.text)
r = Client().get("admin.php", follow=False)
check("NFR-8", "Guest is redirected (303) to login", r.status_code == 303 and "login.php" in r.headers["Location"])
r = Client().login("' OR '1'='1' -- ", "x")
check("NFR-9", "SQL injection in the login form fails safely", r.status_code == 401)
r = zara.post("requester.php", {"action": "fulfil", "request_id": "3"}, csrf=False)
check("NFR-9", "POST without a CSRF token is refused (HTTP 419)", r.status_code == 419)
hashes = subprocess.run(["mysql", "-uroot", "-N", "khoonkiawaz", "-e",
                         "SELECT password_hash FROM users WHERE email='dua.fatima@seecs.edu.pk'"],
                        capture_output=True, text=True).stdout.strip()
check("NFR-6", "Passwords are stored as bcrypt hashes", hashes.startswith("$2y$") and "Blood2026" not in hashes, hashes[:7] + "...")
c = Client()
for _ in range(5):
    c.login("omar.latif@seecs.edu.pk", "wrong")
r = c.login("omar.latif@seecs.edu.pk")
check("NFR-9", "Login locks for 15 minutes after 5 failed attempts", r.status_code == 429)

# ---------------- Performance ----------------
slow = []
for page in ["index.php", "search.php?g=O-", "feed.php", "drives.php", "about.php"]:
    t0 = time.time()
    guest.get(page)
    slow.append(time.time() - t0)
check("NFR-1", "Public pages respond quickly (server time)", max(slow) < 1, f"max {max(slow) * 1000:.0f} ms")

passed = sum(1 for r in results if r[2])
print(f"\n{passed}/{len(results)} checks passed")
sys.exit(0 if passed == len(results) else 1)
