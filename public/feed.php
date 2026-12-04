<?php
// Public feed of approved, unexpired requests (FR-11, FR-12), "I can donate" and reporting (FR-16).
require __DIR__ . '/../includes/bootstrap.php';

const REPORT_REASONS = ['Looks fake', 'Already fulfilled', 'Wrong details', 'Other'];

$filter = input('g', $_GET);
if (!in_array($filter, BLOOD_GROUPS, true)) {
    $filter = '';
}
$back = 'feed.php' . ($filter ? '?g=' . urlencode($filter) : '');

if (is_post()) {
    $me = require_login();
    $req = q("SELECT r.*, u.name AS requester_name, u.email AS requester_email FROM requests r
              JOIN users u ON u.id = r.requester_id
              WHERE r.id = ? AND r.status = 'approved' AND r.deadline > NOW()", [(int)input('request_id')])->fetch();
    if (!$req) {
        flash('This request is no longer live.', 'error');
        redirect($back);
    }

    if (input('action') === 'offer') {
        // The donor consents to share their number with this requester only (FR-14).
        $p = q('SELECT * FROM donor_profiles WHERE user_id = ?', [$me['id']])->fetch();
        if (!$me['is_donor'] || !$p || !$p['blood_group'] || !$p['phone']) {
            flash('Complete your donor profile (blood group and phone) first.', 'error');
            redirect('donor.php');
        }
        if ((int)$req['requester_id'] === (int)$me['id']) {
            flash('This is your own request.', 'error');
            redirect($back);
        }
        if (!can_give($p['blood_group'], $req['patient_blood_group'])) {
            flash("Your blood group ({$p['blood_group']}) cannot be given to a {$req['patient_blood_group']} patient.", 'error');
            redirect($back);
        }
        if ($next = next_eligible($p['last_donation_date'], $p['gender'])) {
            flash('You can donate again from ' . fmt_date($next) . '. Thank you for your earlier donation!', 'error');
            redirect($back);
        }
        $ins = q('INSERT IGNORE INTO donation_offers (request_id, donor_id) VALUES (?, ?)', [$req['id'], $me['id']]);
        if ($ins->rowCount()) {
            send_mail($req['requester_email'], "A donor can help: {$me['name']}",
                "Hi {$req['requester_name']},\n\n{$me['name']} ({$p['blood_group']}) can donate for your request at {$req['hospital']}.\n"
                . "Phone: {$p['phone']} (shared with you only, with the donor's consent)\n\n"
                . "Please mark the request fulfilled once you have enough donors:\n" . app_link('requester.php?tab=mine'));
            log_activity((int)$me['id'], 'offer', 'request ' . $req['id']);
        }
        flash('Thank you. The requester has your number and will call you.');
        redirect($back);
    }

    if (input('action') === 'report') {
        $reason = input('reason');
        $details = mb_substr(input('details'), 0, 300);
        if (!in_array($reason, REPORT_REASONS, true)) {
            flash('Choose a reason for the report.', 'error');
            redirect($back);
        }
        q('INSERT IGNORE INTO reports (request_id, reporter_id, reason, details) VALUES (?, ?, ?, ?)',
            [$req['id'], $me['id'], $reason, $details ?: null]);
        log_activity((int)$me['id'], 'report', 'request ' . $req['id']);
        flash('Report sent. An admin will review it.');
        redirect($back);
    }
    abort(400, 'Unknown action', 'That action is not supported.');
}

$me = current_user();
$sql = "SELECT r.*, (SELECT COUNT(*) FROM donation_offers o WHERE o.request_id = r.id) AS offers
        FROM requests r WHERE r.status = 'approved' AND r.deadline > NOW()";
$params = [];
if ($filter) {
    $sql .= ' AND r.patient_blood_group = ?';
    $params[] = $filter;
}
$requests = q($sql . ' ORDER BY r.deadline', $params)->fetchAll();
$myOffers = $me ? q('SELECT request_id FROM donation_offers WHERE donor_id = ?', [$me['id']])->fetchAll(PDO::FETCH_COLUMN) : [];

page_header('Request feed', 'feed.php');
?>
<h1 class="page-title">Request feed</h1>
<p class="muted">Only admin-approved requests appear here. Requests disappear at their deadline or when fulfilled.
  Pressing <b>I can donate</b> shares your phone number with that requester only.</p>

<nav class="filters" aria-label="Filter by blood group">
  <a class="btn sm<?= $filter ? ' alt' : '' ?>" href="feed.php">All</a>
  <?php foreach (BLOOD_GROUPS as $g): ?>
    <a class="btn sm<?= $filter === $g ? '' : ' alt' ?>" href="feed.php?g=<?= urlencode($g) ?>"><?= e($g) ?></a>
  <?php endforeach; ?>
</nav>

<?php foreach ($requests as $r): $mine = $me && (int)$r['requester_id'] === (int)$me['id']; ?>
  <div class="item">
    <?= bg_badge($r['patient_blood_group']) ?>
    <div class="grow"><b><?= e($r['hospital']) ?></b>
      <span class="muted"><?= plural((int)$r['units'], 'unit') ?> needed &middot; Deadline: <?= e(fmt_when($r['deadline'])) ?>
        &middot; <?= e($r['area'] ?: 'All areas') ?><?= $r['offers'] ? ' &middot; ' . plural((int)$r['offers'], 'donor') . ' offered' : '' ?></span></div>
    <?= state_chip('Urgent') ?>
    <?php if ($mine): ?>
      <span class="chip">Your request</span>
    <?php elseif ($me && in_array($r['id'], $myOffers)): ?>
      <span class="chip green">You offered</span>
    <?php elseif ($me): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="offer"><input type="hidden" name="request_id" value="<?= (int)$r['id'] ?>">
        <button class="btn sm" type="submit">I can donate</button>
      </form>
      <a class="btn sm ghost" href="#report" data-dialog="report" data-request="<?= (int)$r['id'] ?>">Report</a>
    <?php else: ?>
      <a class="btn sm" href="login.php?next=feed.php" data-dialog="needlogin">I can donate</a>
      <a class="btn sm ghost" href="login.php?next=feed.php" data-dialog="needlogin">Report</a>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$requests): ?>
  <div class="card">No live requests<?= $filter ? ' for ' . e($filter) : '' ?> right now.</div>
<?php endif; ?>

<?php if ($me): ?>
  <dialog id="report" aria-labelledby="rp-title">
    <form method="post">
      <h2 id="rp-title" class="h3">Report this request</h2>
      <p class="muted">Tell the admins what looks wrong. They review every report.</p>
      <?= csrf_field() ?><input type="hidden" name="action" value="report"><input type="hidden" name="request_id" value="">
      <label for="reason">Reason</label>
      <select id="reason" name="reason" required><?= options(REPORT_REASONS, null) ?></select>
      <div class="field"><label for="details">Details (optional)</label><textarea id="details" name="details" rows="3" maxlength="300"></textarea></div>
      <div class="actions mt"><button class="btn" type="submit">Send report</button><button class="btn ghost" type="button" data-close>Cancel</button></div>
    </form>
  </dialog>
<?php else: ?>
  <?= login_dialog() ?>
<?php endif; ?>
<?php page_footer();
