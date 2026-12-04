<?php
// Upcoming campus blood drives, with an "I will attend" toggle for members.
require __DIR__ . '/../includes/bootstrap.php';

if (is_post()) {
    $me = require_login();
    $eventId = (int)input('event_id');
    if (!q('SELECT 1 FROM events WHERE id = ? AND event_date >= CURDATE()', [$eventId])->fetchColumn()) {
        abort(404, 'Drive not found', 'This blood drive has ended or was removed.');
    }
    $going = q('SELECT 1 FROM event_attendees WHERE event_id = ? AND user_id = ?', [$eventId, $me['id']])->fetchColumn();
    if ($going) {
        q('DELETE FROM event_attendees WHERE event_id = ? AND user_id = ?', [$eventId, $me['id']]);
        flash('You are no longer marked as attending.');
    } else {
        q('INSERT INTO event_attendees (event_id, user_id) VALUES (?, ?)', [$eventId, $me['id']]);
        flash('See you there! Remember to eat well and drink water before donating.');
    }
    redirect('drives.php');
}

$me = current_user();
$drives = q('SELECT e.*, (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id) AS going,
                    (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id AND a.user_id = ?) AS mine
             FROM events e WHERE e.event_date >= CURDATE() ORDER BY e.event_date, e.start_time', [$me['id'] ?? 0])->fetchAll();

page_header('Blood drives', 'drives.php');
?>
<h1 class="page-title">Blood drives</h1>
<p class="muted">Upcoming campus drives organised by the health society.</p>

<?php foreach ($drives as $d): ?>
  <div class="item">
    <div class="date-badge"><?= e(date('D', strtotime($d['event_date']))) ?><br><?= e(date('j M', strtotime($d['event_date']))) ?></div>
    <div class="grow"><b><?= e($d['title']) ?>, <?= e($d['venue']) ?></b>
      <span class="muted"><?= e(date('g:i A', strtotime($d['start_time']))) ?> to <?= e(date('g:i A', strtotime($d['end_time']))) ?>
        &middot; <?= e($d['organiser']) ?> &middot; <?= (int)$d['going'] ?> going</span></div>
    <?php if ($me): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int)$d['id'] ?>">
        <button class="btn sm <?= $d['mine'] ? 'navy' : 'alt' ?>" type="submit"><?= $d['mine'] ? 'You are going' : 'I will attend' ?></button>
      </form>
    <?php else: ?>
      <a class="btn sm alt" href="login.php?next=drives.php" data-dialog="needlogin">I will attend</a>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$drives): ?><div class="card">No drives are scheduled yet. Check back soon.</div><?php endif; ?>
<?= $me ? '' : login_dialog() ?>
<?php page_footer();
