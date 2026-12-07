<?php
// Donor dashboard: profile (FR-4), availability (FR-5, FR-7) and contact requests (FR-14).
require __DIR__ . '/../includes/bootstrap.php';

$me = require_login();
if ($me['role'] === 'admin') {
    abort(403, 'Access restricted', 'Admin accounts do not have a donor dashboard. Use a member account to donate.');
}
$uid = (int)$me['id'];
$tab = in_array($_GET['tab'] ?? '', ['profile', 'availability', 'contacts'], true) ? $_GET['tab'] : 'profile';
$errors = [];

if (is_post()) {
    $action = input('action');

    if ($action === 'become') {
        q('UPDATE users SET is_donor = 1 WHERE id = ?', [$uid]);
        q('INSERT IGNORE INTO donor_profiles (user_id) VALUES (?)', [$uid]);
        flash('Thank you for joining as a donor! Please complete your profile.');
        redirect('donor.php');
    }
    if (!$me['is_donor']) {
        redirect('donor.php');
    }

    if ($action === 'profile') {
        $f = [
            'name'   => input('name'),
            'group'  => input('blood_group'),
            'gender' => input('gender'),
            'age'    => input('age'),
            'area'   => input('area'),
            'phone'  => input('phone'),
            'last'   => input('last_donation_date'),
        ];
        if (mb_strlen($f['name']) < 2 || mb_strlen($f['name']) > 80 || !preg_match("/^[\p{L} .'-]+$/u", $f['name'])) $errors['name'] = 'Enter your full name (letters only).';
        if (!in_array($f['group'], BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose your blood group.';
        if (!in_array($f['gender'], ['Female', 'Male'], true)) $errors['gender'] = 'Choose your gender (it sets your waiting period).';
        if (!ctype_digit($f['age']) || (int)$f['age'] < 18 || (int)$f['age'] > 60) $errors['age'] = 'Donors must be between 18 and 60.';
        if (!in_array($f['area'], AREAS, true)) $errors['area'] = 'Choose your area.';
        if (!valid_phone($f['phone'])) $errors['phone'] = 'Enter a valid number like 0300 1234567.';
        if ($f['last'] !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $f['last']);
            if (!$d || $d->format('Y-m-d') !== $f['last']) $errors['last_donation_date'] = 'Enter a valid date.';
            elseif ($f['last'] > date('Y-m-d')) $errors['last_donation_date'] = 'This date cannot be in the future.';
        }

        if (!$errors) {
            $old = q('SELECT last_donation_date FROM donor_profiles WHERE user_id = ?', [$uid])->fetchColumn();
            $newDonation = $f['last'] !== '' && (!$old || $f['last'] > $old);
            q('UPDATE users SET name = ? WHERE id = ?', [$f['name'], $uid]);
            q('UPDATE donor_profiles SET blood_group = ?, gender = ?, age = ?, area = ?, phone = ?, last_donation_date = ?,
               donation_count = donation_count + ? WHERE user_id = ?',
               [$f['group'], $f['gender'], (int)$f['age'], $f['area'], $f['phone'], $f['last'] ?: null, $newDonation ? 1 : 0, $uid]);
            $next = next_eligible($f['last'] ?: null, $f['gender']);
            flash($next ? 'Profile saved. You will be hidden from search until ' . fmt_date($next) . '.' : 'Profile saved. You are eligible to donate.');
            redirect('donor.php');
        }
        http_response_code(422);
    }

    if ($action === 'toggle') {
        q('UPDATE donor_profiles SET is_available = 1 - is_available,
           confirmed_at = IF(is_available = 1, NOW(), confirmed_at), reminder_sent_at = NULL WHERE user_id = ?', [$uid]);
        $now = (int)q('SELECT is_available FROM donor_profiles WHERE user_id = ?', [$uid])->fetchColumn();
        flash($now ? 'You are now available.' : 'You are hidden from search.');
        redirect('donor.php?tab=availability');
    }

    if ($action === 'confirm') {
        q('UPDATE donor_profiles SET is_available = 1, confirmed_at = NOW(), reminder_sent_at = NULL WHERE user_id = ?', [$uid]);
        flash('Thanks! Availability confirmed for 90 days.');
        redirect('donor.php?tab=availability');
    }

    if ($action === 'accept' || $action === 'decline') {
        $c = q("SELECT c.*, u.name, u.email FROM contact_requests c JOIN users u ON u.id = c.requester_id
                WHERE c.id = ? AND c.donor_id = ? AND c.status = 'pending'", [(int)input('contact_id'), $uid])->fetch();
        if (!$c) {
            abort(404, 'Request not found', 'This contact request was already answered or does not exist.');
        }
        $status = $action === 'accept' ? 'accepted' : 'declined';
        q('UPDATE contact_requests SET status = ?, responded_at = NOW() WHERE id = ?', [$status, $c['id']]);
        $phone = q('SELECT phone FROM donor_profiles WHERE user_id = ?', [$uid])->fetchColumn();
        send_mail($c['email'], $status === 'accepted' ? "{$me['name']} accepted your request" : 'A donor could not help this time',
            $status === 'accepted'
                ? "Hi {$c['name']},\n\n{$me['name']} accepted your request. Phone: $phone (shared with you only).\n" . app_link('requester.php?tab=status')
                : "Hi {$c['name']},\n\n" . short_name($me['name']) . " cannot donate right now. Please contact another donor:\n" . app_link('search.php'));
        flash($status === 'accepted' ? 'Number shared with the requester only.' : 'Request declined.');
        redirect('donor.php?tab=contacts');
    }
}

$p = $me['is_donor'] ? q('SELECT * FROM donor_profiles WHERE user_id = ?', [$uid])->fetch() : null;
$pending = $p ? q("SELECT c.*, u.name, r.hospital, r.patient_blood_group FROM contact_requests c
                    JOIN users u ON u.id = c.requester_id LEFT JOIN requests r ON r.id = c.request_id
                    WHERE c.donor_id = ? AND c.status = 'pending' ORDER BY c.created_at DESC", [$uid])->fetchAll() : [];

page_header('Donor dashboard', 'donor.php');
?>
<a class="switch-link" href="requester.php">Requester dashboard &rarr;</a>
<h1 class="page-title">Donor dashboard</h1>

<?php if (!$p): ?>
  <div class="card center-card">
    <h2>Become a donor</h2>
    <p class="muted">Add your blood group and area so requesters can find you. Your phone number stays private.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="become"><button class="btn" type="submit">Join as a donor</button></form>
  </div>
<?php page_footer(); exit; endif; ?>

<?php $next = next_eligible($p['last_donation_date'], $p['gender']); ?>
<p class="muted"><?= $p['donation_count'] ? e($p['donation_count']) . '-time donor' : 'New donor' ?>
  &middot; Next eligible: <?= $next ? e(fmt_date($next)) : 'now' ?>
  &middot; <?= $p['is_available'] ? 'Available' : 'Unavailable' ?></p>
<?php if (!$p['blood_group'] || !$p['phone']): ?>
  <div class="note warn">Your profile is incomplete, so you do not appear in search results yet.</div>
<?php endif; ?>

<nav class="tabs" aria-label="Donor sections">
  <?php foreach (['profile' => 'My Profile', 'availability' => 'Availability', 'contacts' => 'Contact Requests'] as $k => $label): ?>
    <a href="donor.php?tab=<?= $k ?>"<?= $tab === $k ? ' class="on" aria-current="page"' : '' ?>><?= $label ?><?= $k === 'contacts' && $pending ? ' (' . count($pending) . ')' : '' ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'profile'):
    $val = fn($k, $db) => is_post() ? input($k) : ($p[$db] ?? ''); ?>
  <form class="card grid2" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div><label for="name">Name</label><input id="name" name="name" autocomplete="name" value="<?= e(is_post() ? input('name') : $me['name']) ?>"<?= bad($errors, 'name') ?>><?= field_error($errors, 'name') ?></div>
    <div><label for="blood_group">Blood group</label><select id="blood_group" name="blood_group"<?= bad($errors, 'blood_group') ?>><?= options(BLOOD_GROUPS, $val('blood_group', 'blood_group'), 'Choose') ?></select><?= field_error($errors, 'blood_group') ?></div>
    <div><label for="gender">Gender</label><select id="gender" name="gender"<?= bad($errors, 'gender') ?>><?= options(['Female', 'Male'], $val('gender', 'gender'), 'Choose') ?></select><?= field_error($errors, 'gender') ?></div>
    <div><label for="age">Age</label><input id="age" name="age" type="number" min="18" max="60" value="<?= e($val('age', 'age')) ?>"<?= bad($errors, 'age') ?>><?= field_error($errors, 'age') ?></div>
    <div><label for="area">Area</label><select id="area" name="area"<?= bad($errors, 'area') ?>><?= options(AREAS, $val('area', 'area'), 'Choose') ?></select><?= field_error($errors, 'area') ?></div>
    <div><label for="last_donation_date">Last donation date</label><input id="last_donation_date" name="last_donation_date" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($val('last_donation_date', 'last_donation_date')) ?>" aria-describedby="ld-hint"<?= bad($errors, 'last_donation_date') ?>>
      <div class="hint" id="ld-hint">Leave empty if you have never donated.</div><?= field_error($errors, 'last_donation_date') ?></div>
    <div><label for="phone">Phone number (private)</label><input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="0300 1234567" value="<?= e($val('phone', 'phone')) ?>"<?= bad($errors, 'phone') ?>><?= field_error($errors, 'phone') ?></div>
    <div class="end"><button class="btn" type="submit">Save profile</button></div>
  </form>
  <div class="note">Your phone number is never shown publicly. It is shared only when you accept a request or press "I can donate".</div>

<?php elseif ($tab === 'availability'): ?>
  <div class="item">
    <div class="grow"><b><?= $p['is_available'] ? 'You are available' : 'You are unavailable' ?></b>
      <span class="muted"><?= $p['is_available'] ? 'Matching requesters can find you.' : 'You are hidden from search results.' ?>
        Last confirmed <?= e(fmt_date($p['confirmed_at'])) ?>.</span></div>
    <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle">
      <button class="switch<?= $p['is_available'] ? ' on' : '' ?>" type="submit" role="switch" aria-checked="<?= $p['is_available'] ? 'true' : 'false' ?>" aria-label="Availability"></button></form>
  </div>
  <div class="note">We email you every 90 days to confirm. No reply within 14 days marks you unavailable.</div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm"><button class="btn alt" type="submit">Confirm availability now</button></form>

<?php else: ?>
  <?php foreach ($pending as $c): ?>
    <div class="item">
      <?= bg_badge($c['patient_blood_group'] ?: $p['blood_group']) ?>
      <div class="grow"><b><?= e(short_name($c['name'])) ?> asks you to donate</b>
        <span class="muted"><?= e($c['hospital'] ?: 'Hospital not given yet') ?> &middot; <?= e(fmt_when($c['created_at'])) ?></span></div>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="contact_id" value="<?= (int)$c['id'] ?>">
        <button class="btn sm" name="action" value="accept" type="submit">Accept &amp; share my number</button>
        <button class="btn sm ghost" name="action" value="decline" type="submit">Decline</button></form>
    </div>
  <?php endforeach; ?>
  <?php if (!$pending): ?>
    <div class="card"><b>No pending contact requests.</b><p class="muted">When a requester contacts you, it appears here and we email you.</p></div>
  <?php endif; ?>
<?php endif; ?>
<?php page_footer();
