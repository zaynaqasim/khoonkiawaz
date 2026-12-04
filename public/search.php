<?php
// Donor search (FR-8, FR-9) and "Contact donor" (FR-14, NFR-10).
require __DIR__ . '/../includes/bootstrap.php';

const DAILY_CONTACT_LIMIT = 10;

$group = input('g', $_GET);
$area = input('area', $_GET);
if ($group !== '' && !in_array($group, BLOOD_GROUPS, true)) {
    abort(400, 'Invalid blood group', 'Choose a blood group from the list and search again.');
}
if ($area !== '' && !in_array($area, AREAS, true)) {
    $area = '';
}
$me = current_user();

// ---- POST: send a contact request to a donor ----
if (is_post()) {
    $me = require_login();
    $donorId = (int)input('donor_id');
    $back = 'search.php?' . http_build_query(['g' => $group, 'area' => $area]);

    $donor = q("SELECT u.id, u.name, u.email FROM users u JOIN donor_profiles d ON d.user_id = u.id
                WHERE u.id = ? AND u.status = 'active' AND u.is_donor = 1 AND d.is_available = 1 AND " . eligible_sql(),
               [$donorId])->fetch();
    if (!$donor || $donorId === (int)$me['id']) {
        flash('This donor is no longer available.', 'error');
        redirect($back);
    }
    $today = (int)q('SELECT COUNT(*) FROM contact_requests WHERE requester_id = ? AND created_at >= CURDATE()',
                    [$me['id']])->fetchColumn();
    if ($today >= DAILY_CONTACT_LIMIT) {
        log_activity((int)$me['id'], 'contact_limit', 'donor ' . $donorId);
        http_response_code(429); // Too Many Requests (NFR-10)
        flash('You have reached the limit of 10 contact requests per day. Please try again tomorrow.', 'error');
    } elseif (q("SELECT 1 FROM contact_requests WHERE requester_id = ? AND donor_id = ? AND status = 'pending'",
                 [$me['id'], $donorId])->fetchColumn()) {
        flash('You already asked ' . short_name($donor['name']) . '. Wait for them to respond.', 'error');
        redirect($back);
    } else {
        // Link the contact to the requester's most recent open request, so the donor sees the hospital.
        $reqId = q("SELECT id FROM requests WHERE requester_id = ? AND status IN ('pending','approved') AND deadline > NOW()
                    ORDER BY created_at DESC LIMIT 1", [$me['id']])->fetchColumn() ?: null;
        q('INSERT INTO contact_requests (requester_id, donor_id, request_id) VALUES (?, ?, ?)', [$me['id'], $donorId, $reqId]);
        log_activity((int)$me['id'], 'contact_request', 'donor ' . $donorId);
        send_mail($donor['email'], 'Someone needs your help: a blood donation request',
            "Hi {$donor['name']},\n\n" . short_name($me['name']) . " from the university community has asked you to donate blood.\n"
            . "Your phone number has NOT been shared. Open your dashboard to accept (sharing your number with this requester only) or decline:\n"
            . app_link('donor.php?tab=contacts'));
        flash('Request sent to ' . short_name($donor['name']) . '. They can accept or decline.');
        redirect($back);
    }
}

$donors = $group !== '' ? find_donors($group, $area ?: null, $me ? (int)$me['id'] : null) : [];

page_header('Search donors', 'search.php');
?>
<h1 class="page-title">Search donors</h1>
<?= finder_form($group ?: 'O-', $area) ?>

<?php if ($group === ''): ?>
  <div class="note mt2">Choose the patient's blood group and press <b>Find donors</b>. Results include every compatible blood group, and only donors who are available and past their waiting period.</div>
<?php else: ?>
  <p class="mt2"><b>Showing groups that can give to <?= e($group) ?>:</b>
    <?php foreach (COMPAT[$group] as $g): ?><span class="chip red"><?= e($g) ?></span><?php endforeach; ?></p>
  <div class="note">Only available donors past their eligibility interval are shown. Phone numbers are never displayed.</div>
  <p class="muted" aria-live="polite"><?= plural(count($donors), 'donor') ?> found<?= $area ? ' in ' . e($area) : '' ?></p>

  <?php foreach ($donors as $d): ?>
    <div class="item">
      <?= bg_badge($d['blood_group']) ?>
      <div class="grow"><b><?= e(short_name($d['name'])) ?></b>
        <span class="muted"><?= e($d['area']) ?> &middot; <?= $d['donation_count'] ? e($d['donation_count']) . '-time donor' : 'New donor' ?></span></div>
      <span class="chip green">Available</span>
      <?php if ($me): ?>
        <form method="post" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="donor_id" value="<?= (int)$d['id'] ?>">
          <button class="btn sm" type="submit">Contact donor</button>
        </form>
      <?php else: ?>
        <a class="btn sm" href="login.php?next=<?= e(urlencode(current_page())) ?>" data-dialog="needlogin">Contact donor</a>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <?php if (!$donors): ?>
    <div class="card"><b>No eligible donors<?= $area ? ' in this area' : '' ?> yet.</b>
      <p class="muted">Try "All areas" or post an urgent request so matching donors are emailed.</p>
      <a class="btn sm" href="requester.php">Post a request</a></div>
  <?php endif; ?>
<?php endif; ?>
<?= $me ? '' : login_dialog() ?>
<?php page_footer();
