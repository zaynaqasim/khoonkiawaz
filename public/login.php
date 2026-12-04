<?php
// Log in (FR-3). Five failed attempts for one email within 15 minutes locks it for a while (brute-force protection).
require __DIR__ . '/../includes/bootstrap.php';

$next = safe_next(input('next', $_GET) ?: input('next'), '');
if (current_user()) {
    redirect($next ?: home_for(current_user()));
}

$email = '';
$error = '';
if (is_post()) {
    $email = strtolower(input('email'));
    $password = $_POST['password'] ?? '';
    $recentFails = (int)q("SELECT COUNT(*) FROM activity_log WHERE action = 'login_failed' AND detail = ?
                           AND created_at > NOW() - INTERVAL 15 MINUTE", [$email])->fetchColumn();
    $user = q('SELECT * FROM users WHERE email = ?', [$email])->fetch();

    if ($recentFails >= 5) {
        http_response_code(429);
        $error = 'Too many failed attempts. Please wait 15 minutes or reset your password.';
    } elseif (!$user || !is_string($password) || !password_verify($password, $user['password_hash'])) {
        log_activity($user ? (int)$user['id'] : null, 'login_failed', $email);
        http_response_code(401);
        $error = 'Email or password is incorrect.';
    } elseif ($user['status'] === 'pending') {
        $error = 'Please confirm your email first. We sent a link to your university inbox.';
    } elseif ($user['status'] === 'suspended') {
        http_response_code(403);
        $error = 'This account is suspended. Contact the university health society.';
    } else {
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT)) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_BCRYPT), $user['id']]);
        }
        login_user($user);
        flash('Welcome back, ' . explode(' ', $user['name'])[0] . '!');
        redirect($next ?: home_for($user));
    }
}

page_header('Log in', 'login.php');
?>
<div class="narrow">
  <h1 class="page-title">Welcome back</h1>
  <div class="tabs"><a class="on" href="login.php" aria-current="page">Log in</a><a href="register.php">Register</a></div>
  <form class="card" method="post" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php if ($error): ?><div class="note warn" role="alert"><?= e($error) ?></div><?php endif; ?>
    <div class="field"><label for="email">University email</label>
      <input id="email" name="email" type="email" autocomplete="username" placeholder="name@seecs.edu.pk" value="<?= e($email) ?>" required></div>
    <div class="field"><label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required></div>
    <p class="mt"><a href="forgot.php" class="muted">Forgot password?</a></p>
    <button class="btn w100" type="submit">Log in</button>
  </form>
  <p class="muted mt">New here? <a href="register.php">Create an account</a> with your university email.</p>
</div>
<?php page_footer();
