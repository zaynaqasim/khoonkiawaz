<?php
// Request a password reset link (FR-3). The same message is shown whether or not the email exists.
require __DIR__ . '/../includes/bootstrap.php';

$done = false;
$devLink = null;
if (is_post()) {
    $email = strtolower(input('email'));
    $user = q("SELECT id, name FROM users WHERE email = ? AND status = 'active'", [$email])->fetch();
    if ($user) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE users SET reset_token = ?, reset_expires = NOW() + INTERVAL 1 HOUR WHERE id = ?', [hash('sha256', $token), $user['id']]);
        send_mail($email, 'Reset your KhoonKiAwaz password',
            "Hi {$user['name']},\n\nUse this link within one hour to choose a new password:\n" . app_link('reset.php?token=' . $token)
            . "\n\nIf you did not ask for this, you can ignore this email.");
        if (config('mail.driver') === 'log' && config('env') === 'local') {
            $devLink = 'reset.php?token=' . $token;
        }
    }
    $done = true;
}

page_header('Forgot password', 'login.php');
?>
<div class="narrow">
  <h1 class="page-title">Forgot password</h1>
  <?php if ($done): ?>
    <div class="card">
      <p>If an account exists for that email, we have sent a reset link. It works for one hour.</p>
      <?php if ($devLink): ?><div class="note">Local demo mode: <a href="<?= e($devLink) ?>">open the reset link</a></div><?php endif; ?>
      <a class="btn" href="login.php">Back to login</a>
    </div>
  <?php else: ?>
    <form class="card" method="post">
      <?= csrf_field() ?>
      <label for="email">University email</label>
      <input id="email" name="email" type="email" autocomplete="email" required>
      <button class="btn w100 mt" type="submit">Send reset link</button>
    </form>
  <?php endif; ?>
</div>
<?php page_footer();
