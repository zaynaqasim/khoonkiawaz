<?php
require __DIR__ . '/../includes/bootstrap.php';

$live = q("SELECT patient_blood_group, hospital, units, deadline FROM requests
           WHERE status = 'approved' AND deadline > NOW() ORDER BY deadline LIMIT 3")->fetchAll();
$liveCount = (int)q("SELECT COUNT(*) FROM requests WHERE status = 'approved' AND deadline > NOW()")->fetchColumn();
$drive = q('SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date, start_time LIMIT 1')->fetch();

page_header('Find a blood donor on campus', 'index.php');
?>
<section class="hero">
  <div>
    <h1>When someone needs blood, find a donor on campus in two minutes.</h1>
    <p class="lead">Search verified students, faculty and staff with a compatible blood group who are eligible and available right now. Phone numbers stay private until a donor says yes.</p>
    <?= finder_form('O-') ?>
    <p class="muted mt">No account needed to search. Log in to post a request or contact a donor.</p>
  </div>
  <aside class="live" aria-labelledby="live-title">
    <h2 id="live-title"><span class="dot"></span>Live requests (<?= $liveCount ?>)</h2>
    <?php foreach ($live as $r): ?>
      <div class="row">
        <?= bg_badge($r['patient_blood_group']) ?>
        <div><b><?= e($r['hospital']) ?></b><small><?= plural((int)$r['units'], 'unit') ?> needed, <?= e(fmt_when($r['deadline'])) ?></small></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$live): ?><div class="row"><small>No live requests right now.</small></div><?php endif; ?>
    <a class="btn sm alt" href="feed.php">See all requests</a>
  </aside>
</section>

<section class="steps" aria-label="How it works">
  <div class="card"><h3>1. Post or search</h3><p class="muted">Enter the patient's blood group and area, or post an urgent request with the hospital and deadline.</p></div>
  <div class="card"><h3>2. Admins approve</h3><p class="muted">The university health society checks each request so the feed stays real and current.</p></div>
  <div class="card"><h3>3. Donors consent</h3><p class="muted">Matching donors are emailed. A donor who accepts shares their number with you only.</p></div>
</section>

<section>
  <h2>Next campus blood drive</h2>
  <?php if ($drive): ?>
    <div class="item">
      <div class="date-badge"><?= e(date('j M', strtotime($drive['event_date']))) ?></div>
      <div class="grow"><b><?= e($drive['title']) ?>, <?= e($drive['venue']) ?></b>
        <span class="muted"><?= e(date('g:i A', strtotime($drive['start_time']))) ?> to <?= e(date('g:i A', strtotime($drive['end_time']))) ?>, <?= e($drive['organiser']) ?></span></div>
      <a class="btn sm ghost" href="drives.php">All drives</a>
    </div>
  <?php else: ?>
    <p class="muted">No drives are scheduled yet. Check back soon.</p>
  <?php endif; ?>
</section>
<?php page_footer();
