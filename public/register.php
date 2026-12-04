<?php
// Registration with a university email, confirmed by an emailed link (FR-1, FR-2).
require __DIR__ . '/../includes/bootstrap.php';

if (current_user()) {
    redirect(home_for(current_user()));
}

$v = ['name' => '', 'email' => '', 'donor' => true];
$errors = [];
$sentTo = null;
$devLink = null;

if (is_post()) {
    $v = ['name' => input('name'), 'email' => strtolower(input('email')), 'donor' => isset($_POST['donor'])];
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (mb_strlen($v['name']) < 2 || mb_strlen($v['name']) > 80 || !preg_match("/^[\p{L} .'-]+$/u", $v['name'])) {
        $errors['name'] = 'Enter your full name (letters only).';
    }
    if (!email_allowed($v['email'])) {
        $errors['email'] = 'Use your university email, e.g. name@seecs.edu.pk';
    } elseif (q('SELECT 1 FROM users WHERE email = ?', [$v['email']])->fetchColumn()) {
        $errors['email'] = 'An account with this email already exists. Try logging in.';
    }
    if ($msg = password_error($password)) {
        $errors['password'] = $msg;
    }

    if (!$errors) {
        $token = bin2hex(random_bytes(32));
        db()->beginTransaction();
        q('INSERT INTO users (name, email, password_hash, is_donor, verify_token) VALUES (?, ?, ?, ?, ?)',
            [$v['name'], $v['email'], password_hash($password, PASSWORD_BCRYPT), (int)$v['donor'], hash('sha256', $token)]);
        $id = (int)db()->lastInsertId();
        if ($v['donor']) {
            q('INSERT INTO donor_profiles (user_id) VALUES (?)', [$id]);
        }
        db()->commit();

        $link = app_link('verify.php?token=' . $token);
        send_mail($v['email'], 'Confirm your KhoonKiAwaz account',
            "Hi {$v['name']},\n\nPlease confirm your university email to activate your account:\n$link\n\n"
            . "If you did not sign up, you can ignore this email.");
        $sentTo = $v['email'];
        if (config('mail.driver') === 'log' && config('env') === 'local') {
            $devLink = 'verify.php?token=' . $token; // local demo only: no real inbox
        }
    } else {
        http_response_code(422); // Unprocessable Content: validation failed
    }
}

page_header('Register', 'register.php');
?>
<div class="narrow">
<?php if ($sentTo): ?>
  <div class="card center-card">
    <h1 class="h2">Check your inbox</h1>
    <p class="muted">We sent a confirmation link to <b><?= e($sentTo) ?></b>. Click it to activate your account.</p>
    <?php if ($devLink): ?>
      <div class="note">Local demo mode: emails are written to <code>storage/mail.log</code>.
        <a href="<?= e($devLink) ?>">Open the confirmation link</a></div>
    <?php endif; ?>
    <a class="btn" href="login.php">Go to login</a>
  </div>
<?php else: ?>
  <h1 class="page-title">Create your account</h1>
  <div class="tabs"><a href="login.php">Log in</a><a class="on" href="register.php" aria-current="page">Register</a></div>
  <form class="card" method="post" novalidate>
    <?= csrf_field() ?>
    <div class="field"><label for="name">Full name</label>
      <input id="name" name="name" autocomplete="name" value="<?= e($v['name']) ?>"<?= bad($errors, 'name') ?> required><?= field_error($errors, 'name') ?></div>
    <div class="field"><label for="email">University email</label>
      <input id="email" name="email" type="email" autocomplete="email" placeholder="name@seecs.edu.pk" value="<?= e($v['email']) ?>"<?= bad($errors, 'email') ?> required><?= field_error($errors, 'email') ?></div>
    <div class="field"><label for="password">Password</label>
      <input id="password" name="password" type="password" autocomplete="new-password" aria-describedby="pw-hint"<?= bad($errors, 'password') ?> required>
      <div class="hint" id="pw-hint">At least 8 characters, with a letter and a number.</div><?= field_error($errors, 'password') ?></div>
    <fieldset class="field"><legend>I want to</legend>
      <label class="check"><input type="checkbox" name="donor" value="1"<?= $v['donor'] ? ' checked' : '' ?>> Donate blood</label>
      <label class="check"><input type="checkbox" checked disabled> Post requests for a patient (every member can)</label>
    </fieldset>
    <button class="btn w100" type="submit">Create account</button>
  </form>
<?php endif; ?>
</div>
<?php page_footer();
