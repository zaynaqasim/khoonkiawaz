<?php
// Login state and role-based access control (FR-2, FR-3, NFR-8).

/** The logged-in user (with donor profile fields), re-read from the database on every request. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['uid'])) {
        $row = q('SELECT u.*, d.blood_group, d.gender, d.area, d.last_donation_date, d.donation_count, d.is_available
                  FROM users u LEFT JOIN donor_profiles d ON d.user_id = u.id WHERE u.id = ?', [$_SESSION['uid']])->fetch();
        if ($row && $row['status'] === 'active') {
            $user = $row;
        } else {
            unset($_SESSION['uid']); // deleted or suspended accounts are logged out immediately
        }
    }
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true); // new session id after login prevents session fixation
    $_SESSION['uid'] = (int)$user['id'];
    q('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    log_activity((int)$user['id'], 'login');
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Guests are sent to the login page and brought back afterwards. */
function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'error');
        redirect('login.php?next=' . urlencode(current_page()));
    }
    return $user;
}

/** Non-admins get a 403 "Access restricted" page (NFR-8). */
function require_admin(): array
{
    $user = require_login();
    if ($user['role'] !== 'admin') {
        abort(403, 'Access restricted', 'This page needs an admin login. Role-based access keeps other users out.');
    }
    return $user;
}

function home_for(array $user): string
{
    if ($user['role'] === 'admin') {
        return 'admin.php';
    }
    return $user['is_donor'] ? 'donor.php' : 'requester.php';
}

/** Registration is limited to the university's email domains (FR-1). */
function email_allowed(string $email): bool
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    $domain = strtolower(substr(strrchr($email, '@'), 1));
    foreach (config('allowed_email_domains', []) as $allowed) {
        if ($domain === $allowed || str_ends_with($domain, '.' . $allowed)) {
            return true;
        }
    }
    return false;
}

/** At least 8 characters with a letter and a number. */
function password_error(string $password): string
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Use at least one letter and one number.';
    }
    return '';
}
