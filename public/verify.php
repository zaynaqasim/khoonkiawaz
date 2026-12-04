<?php
// Confirmation link from the registration email (FR-1).
require __DIR__ . '/../includes/bootstrap.php';

$token = input('token', $_GET);
$user = preg_match('/^[a-f0-9]{64}$/', $token)
    ? q("SELECT id FROM users WHERE verify_token = ? AND status = 'pending'", [hash('sha256', $token)])->fetch()
    : null;

if (!$user) {
    abort(404, 'Link not valid', 'This confirmation link is invalid or was already used. Try logging in.');
}
q("UPDATE users SET status = 'active', email_verified_at = NOW(), verify_token = NULL WHERE id = ?", [$user['id']]);
flash('Email confirmed. You can now log in.');
redirect('login.php');
