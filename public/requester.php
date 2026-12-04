<?php
// Requester dashboard: post a request in three steps (FR-10, NFR-5), track requests (FR-12) and contact status (FR-14).
require __DIR__ . '/../includes/bootstrap.php';

$me = require_login();
$uid = (int)$me['id'];
$tab = in_array($_GET['tab'] ?? '', ['post', 'mine', 'status'], true) ? $_GET['tab'] : 'post';
$errors = [];
$f = ['blood_group' => 'O-', 'units' => '', 'hospital' => '', 'area' => '', 'deadline' => '', 'contact_phone' => ''];

if (is_post()) {
    $action = input('action');

    if ($action === 'post') {
        foreach ($f as $k => $_) {
            $f[$k] = input($k);
        }
        if (!in_array($f['blood_group'], BLOOD_GROUPS, true)) $errors['blood_group'] = 'Choose the patient\'s blood group.';
        if (!ctype_digit($f['units']) || (int)$f['units'] < 1 || (int)$f['units'] > 10) $errors['units'] = 'Enter between 1 and 10 units.';
        if (mb_strlen($f['hospital']) < 3 || mb_strlen($f['hospital']) > 120) $errors['hospital'] = 'Enter the hospital name.';
        if ($f['area'] !== '' && !in_array($f['area'], AREAS, true)) $errors['area'] = 'Choose an area from the list.';
        $deadline = DateTime::createFromFormat('Y-m-d\TH:i', $f['deadline']);
        if (!$deadline) $errors['deadline'] = 'Choose a deadline.';
        elseif ($deadline <= new DateTime()) $errors['deadline'] = 'The deadline must be in the future.';
        elseif ($deadline > new DateTime('+30 days')) $errors['deadline'] = 'The deadline must be within 30 days.';
        if (!valid_phone($f['contact_phone'])) $errors['contact_phone'] = 'Enter a valid number like 0300 1234567.';

        if (!$errors) {
            q('INSERT INTO requests (requester_id, patient_blood_group, units, hospital, area, contact_phone, deadline)
               VALUES (?, ?, ?, ?, ?, ?, ?)',
               [$uid, $f['blood_group'], (int)$f['units'], $f['hospital'], $f['area'] ?: null, $f['contact_phone'], $deadline->format('Y-m-d H:i:00')]);
            log_activity($uid, 'request_posted', 'request ' . db()->lastInsertId());
            flash('Request sent for admin approval. We will email matching donors once it is approved.');
            redirect('requester.php?tab=mine');
        }
        http_response_code(422);
        $tab = 'post';
    }

    if ($action === 'fulfil') {
        $done = q("UPDATE requests SET status = 'fulfilled', fulfilled_at = NOW()
                   WHERE id = ? AND requester_id = ? AND status = 'approved'", [(int)input('request_id'), $uid]);
        flash($done->rowCount() ? 'Marked fulfilled and removed from the feed. Thank you!' : 'That request could not be updated.', $done->rowCount() ? 'ok' : 'error');
        redirect('requester.php?tab=mine');
    }
}

// Which wizard step to open when the server found an error.
$startStep = 1;
if (array_intersect_key($errors, ['hospital' => 1, 'area' => 1, 'deadline' => 1])) $startStep = 2;
if (isset($errors['contact_phone']) && count($errors) === 1) $startStep = 3;
if (array_intersect_key($errors, ['blood_group' => 1, 'units' => 1])) $startStep = 1;

page_header('Requester dashboard', 'requester.php');
?>
<a class="switch-link" href="donor.php"><?= $me['is_donor'] ? 'Donor dashboard' : 'Become a donor' ?> &rarr;</a>
<h1 class="page-title">Requester dashboard</h1>
<nav class="tabs" aria-label="Requester sections">
  <?php foreach (['post' => 'Post a Request', 'mine' => 'My Requests', 'status' => 'Contact Status'] as $k => $label): ?>
    <a href="requester.php?tab=<?= $k ?>"<?= $tab === $k ? ' class="on" aria-current="page"' : '' ?>><?= $label ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'post'): ?>
  <div class="wiz js-only" aria-hidden="true"><span>Step 1: Patient</span><span>Step 2: Hospital</span><span>Step 3: Contact</span></div>
  <form id="wizard" class="card" method="post" data-start="<?= $startStep ?>" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="post">
    <?php if ($errors): ?><div class="note warn" role="alert">Please fix the highlighted fields.</div><?php endif; ?>

    <fieldset class="wiz-step"><legend>Step 1: Patient</legend>
      <div class="field"><label for="blood_group">Patient's blood group</label>
        <select id="blood_group" name="blood_group"<?= bad($errors, 'blood_group') ?>><?= options(BLOOD_GROUPS, $f['blood_group']) ?></select><?= field_error($errors, 'blood_group') ?></div>
      <div class="field"><label for="units">Units needed</label>
        <input id="units" name="units" type="number" min="1" max="10" value="<?= e($f['units']) ?>"<?= bad($errors, 'units') ?>><?= field_error($errors, 'units') ?></div>
    </fieldset>

    <fieldset class="wiz-step"><legend>Step 2: Hospital</legend>
      <div class="field"><label for="hospital">Hospital</label>
        <input id="hospital" name="hospital" placeholder="e.g. PIMS, Islamabad" value="<?= e($f['hospital']) ?>"<?= bad($errors, 'hospital') ?>><?= field_error($errors, 'hospital') ?></div>
      <div class="field"><label for="area">Area to notify donors in</label>
        <select id="area" name="area"<?= bad($errors, 'area') ?>><?= options(AREAS, $f['area'], 'All areas') ?></select><?= field_error($errors, 'area') ?></div>
      <div class="field"><label for="deadline">Deadline</label>
        <input id="deadline" name="deadline" type="datetime-local" value="<?= e($f['deadline']) ?>"<?= bad($errors, 'deadline') ?>><?= field_error($errors, 'deadline') ?></div>
    </fieldset>

    <fieldset class="wiz-step"><legend>Step 3: Contact</legend>
      <div class="field"><label for="contact_phone">Contact number</label>
        <input id="contact_phone" name="contact_phone" type="tel" placeholder="0300 1234567" value="<?= e($f['contact_phone']) ?>"<?= bad($errors, 'contact_phone') ?>><?= field_error($errors, 'contact_phone') ?></div>
      <div class="note" id="review">Your request is shown publicly only after admin approval.</div>
    </fieldset>

    <div class="actions">
      <button class="btn alt" type="button" data-back hidden>Back</button>
      <button class="btn" type="button" data-next hidden>Next</button>
      <button class="btn" type="submit">Submit request</button>
    </div>
  </form>

<?php elseif ($tab === 'mine'):
    $mine = q('SELECT * FROM requests WHERE requester_id = ? ORDER BY created_at DESC', [$uid])->fetchAll();
    $offers = q('SELECT o.request_id, u.name, d.blood_group, d.phone FROM donation_offers o
                 JOIN requests r ON r.id = o.request_id JOIN users u ON u.id = o.donor_id JOIN donor_profiles d ON d.user_id = o.donor_id
                 WHERE r.requester_id = ? ORDER BY o.created_at', [$uid])->fetchAll(PDO::FETCH_GROUP); ?>
  <?php foreach ($mine as $r): $state = request_state($r); ?>
    <div class="item">
      <?= bg_badge($r['patient_blood_group']) ?>
      <div class="grow"><b><?= e($r['hospital']) ?></b>
        <span class="muted"><?= plural((int)$r['units'], 'unit') ?> &middot; Deadline <?= e(fmt_when($r['deadline'])) ?>
          <?= $r['notified_count'] ? '&middot; ' . plural((int)$r['notified_count'], 'donor') . ' emailed' : '' ?></span>
        <?php if (!empty($offers[$r['id']])): ?>
          <ul class="sub">
            <?php foreach ($offers[$r['id']] as $o): ?>
              <li><b><?= e($o['name']) ?> (<?= e($o['blood_group']) ?>)</b> can donate: <?= e($o['phone']) ?></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
      <?= state_chip($state) ?>
      <?php if ($state === 'Live'): ?>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="fulfil"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
          <button class="btn sm alt" type="submit">Mark fulfilled</button></form>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$mine): ?><div class="card">You have not posted any requests yet. <a href="requester.php">Post a request</a>.</div><?php endif; ?>

<?php else:
    $sent = q('SELECT c.*, u.name, d.blood_group, d.phone FROM contact_requests c JOIN users u ON u.id = c.donor_id
               JOIN donor_profiles d ON d.user_id = c.donor_id WHERE c.requester_id = ? ORDER BY c.created_at DESC LIMIT 50', [$uid])->fetchAll();
    $today = (int)q('SELECT COUNT(*) FROM contact_requests WHERE requester_id = ? AND created_at >= CURDATE()', [$uid])->fetchColumn(); ?>
  <?php foreach ($sent as $c): ?>
    <div class="item">
      <?= bg_badge($c['blood_group']) ?>
      <div class="grow">
        <?php if ($c['status'] === 'accepted'): ?>
          <b><?= e($c['name']) ?></b><span class="muted">Accepted. Phone: <?= e($c['phone']) ?> (shared with you only)</span>
        <?php else: ?>
          <b><?= e(short_name($c['name'])) ?></b><span class="muted"><?= $c['status'] === 'pending' ? 'Waiting for the donor to respond' : 'Donor declined' ?> &middot; sent <?= e(fmt_when($c['created_at'])) ?></span>
        <?php endif; ?>
      </div>
      <?= state_chip(ucfirst($c['status'])) ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$sent): ?><div class="card">You have not contacted any donors yet. <a href="search.php">Search donors</a>.</div><?php endif; ?>
  <div class="note">You have used <?= $today ?> of 10 contact requests today.</div>
<?php endif; ?>
<?php page_footer();
