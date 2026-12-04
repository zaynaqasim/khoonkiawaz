<?php
// Choose a new password from the emailed link (FR-3).
require __DIR__ . '/../includes/bootstrap.php';

$token = input('token', $_GET) ?: input('token');
$user = preg_match('/^[a-f0-9]{64}$/', $token)
    ? q('SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW()', [hash('sha256', $token)])->fetch()
    : null;
if (!$user) {
    abort(404, 'Link expired', 'This reset link is invalid or has expired. Ask for a new one.');
}

$error = '';
if (is_post()) {
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $error = password_error($password);
    if (!$error && $password !== ($_POST['password2'] ?? '')) {
        $error = 'The two passwords do not match.';
    }
    if (!$error) {
        q('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?',
            [password_hash($password, PASSWORD_BCRYPT), $user['id']]);
        flash('Password changed. Log in with your new password.');
        redirect('login.php');
    }
    http_response_code(422);
}

page_header('Choose a new password', 'login.php');
?>
<div class="narrow">
  <h1 class="page-title">Choose a new password</h1>
  <form class="card" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="field"><label for="password">New password</label>
      <input id="password" name="password" type="password" autocomplete="new-password"<?= $error ? ' class="bad"' : '' ?> required></div>
    <div class="field"><label for="password2">Repeat new password</label>
      <input id="password2" name="password2" type="password" autocomplete="new-password" required>
      <div class="err" role="alert"><?= e($error) ?></div></div>
    <button class="btn w100 mt" type="submit">Save password</button>
  </form>
</div>
<?php page_footer();
