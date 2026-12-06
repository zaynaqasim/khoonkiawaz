<?php
// Admin panel: moderate requests (FR-11, FR-13, FR-15), reports and users (FR-16), blood drives (FR-15).
require __DIR__ . '/../includes/bootstrap.php';

$admin = require_admin();
$tabs = ['pending' => 'Pending Requests', 'live' => 'Live Requests', 'reports' => 'Reports', 'users' => 'Users', 'events' => 'Events'];
$tab = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'pending';
$errors = [];
$ev = ['title' => '', 'venue' => '', 'event_date' => '', 'start_time' => '09:00', 'end_time' => '15:00', 'organiser' => 'University Health Society'];

if (is_post()) {
    $action = input('action');
    $id = (int)input('id');

    if ($action === 'approve' || $action === 'reject') {
        $r = q("SELECT * FROM requests WHERE id = ? AND status = 'pending'", [$id])->fetch();
        if (!$r) abort(404, 'Request not found', 'This request was already moderated.');
        if ($action === 'approve') {
            q("UPDATE requests SET status = 'approved', approved_by = ?, approved_at = NOW() WHERE id = ?", [$admin['id'], $id]);
            $count = notify_matching_donors($r);
            q('UPDATE requests SET notified_count = ? WHERE id = ?', [$count, $id]);
            $owner = q('SELECT name, email FROM users WHERE id = ?', [$r['requester_id']])->fetch();
            send_mail($owner['email'], 'Your blood request is live',
                "Hi {$owner['name']},\n\nYour request for {$r['patient_blood_group']} blood at {$r['hospital']} was approved and $count matching donor(s) were emailed.\n"
                . app_link('requester.php?tab=mine'));
            flash("Approved. $count matching donor(s) emailed.");
        } else {
            q("UPDATE requests SET status = 'rejected' WHERE id = ?", [$id]);
            flash('Request rejected.');
        }
        redirect('admin.php?tab=pending');
    }

    if ($action === 'remove') {
        q("UPDATE requests SET status = 'removed' WHERE id = ? AND status = 'approved'", [$id]);
        flash('Request removed from the feed.');
        redirect('admin.php?tab=live');
    }

    if ($action === 'dismiss') {
        q("UPDATE reports SET status = 'dismissed' WHERE request_id = ? AND status = 'open'", [$id]);
        flash('Report dismissed.');
        redirect('admin.php?tab=reports');
    }

    if ($action === 'suspend_poster') {
        $r = q('SELECT requester_id FROM requests WHERE id = ?', [$id])->fetch();
        if ($r) {
            q("UPDATE requests SET status = 'removed' WHERE id = ?", [$id]);
            q("UPDATE users SET status = 'suspended' WHERE id = ? AND role <> 'admin'", [$r['requester_id']]);
            q("UPDATE reports SET status = 'actioned' WHERE request_id = ? AND status = 'open'", [$id]);
        }
        flash('Request removed and account suspended.');
        redirect('admin.php?tab=reports');
    }

    if ($action === 'toggle_user') {
        q("UPDATE users SET status = IF(status = 'suspended', 'active', 'suspended')
           WHERE id = ? AND role <> 'admin' AND status <> 'pending'", [$id]);
        flash('User status updated.');
        redirect('admin.php?tab=users');
    }

    if ($action === 'event') {
        foreach ($ev as $k => $_) {
            $ev[$k] = input($k);
        }
        if (mb_strlen($ev['title']) < 3 || mb_strlen($ev['title']) > 100) $errors['title'] = 'Enter a title (3 to 100 characters).';
        if (mb_strlen($ev['venue']) < 3 || mb_strlen($ev['venue']) > 100) $errors['venue'] = 'Enter the venue.';
        if (mb_strlen($ev['organiser']) < 3 || mb_strlen($ev['organiser']) > 100) $errors['organiser'] = 'Enter the organiser.';
        $date = DateTime::createFromFormat('!Y-m-d', $ev['event_date']);
        if (!$date || $ev['event_date'] < date('Y-m-d')) $errors['event_date'] = 'Choose today or a future date.';
        if (!preg_match('/^\d{2}:\d{2}$/', $ev['start_time'])) $errors['start_time'] = 'Choose a start time.';
        if (!preg_match('/^\d{2}:\d{2}$/', $ev['end_time']) || $ev['end_time'] <= $ev['start_time']) $errors['end_time'] = 'End time must be after the start time.';
        if (!$errors) {
            q('INSERT INTO events (title, venue, event_date, start_time, end_time, organiser, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$ev['title'], $ev['venue'], $ev['event_date'], $ev['start_time'], $ev['end_time'], $ev['organiser'], $admin['id']]);
            flash('Blood drive posted to the calendar.');
            redirect('admin.php?tab=events');
        }
        http_response_code(422);
        $tab = 'events';
    }

    if ($action === 'delete_event') {
        q('DELETE FROM events WHERE id = ?', [$id]);
        flash('Blood drive deleted.');
        redirect('admin.php?tab=events');
    }
}

// Success metrics from the proposal (Section 7).
$stats = q("SELECT
    (SELECT COUNT(*) FROM users WHERE is_donor = 1 AND status = 'active') AS donors,
    (SELECT COUNT(*) FROM requests WHERE status = 'approved' AND deadline > NOW()) AS live,
    (SELECT COUNT(*) FROM requests WHERE status = 'fulfilled') AS fulfilled,
    (SELECT COUNT(*) FROM requests WHERE status IN ('fulfilled','approved') AND (status = 'fulfilled' OR deadline <= NOW())) AS closed,
    (SELECT COUNT(*) FROM donor_profiles d JOIN users u ON u.id = d.user_id
       WHERE u.status = 'active' AND u.is_donor = 1 AND d.confirmed_at >= NOW() - INTERVAL 90 DAY) AS confirmed")->fetch();
$fulfilRate = $stats['closed'] ? round(100 * $stats['fulfilled'] / $stats['closed']) . '%' : '–';
$activeRate = $stats['donors'] ? round(100 * $stats['confirmed'] / $stats['donors']) . '%' : '–';
$counts = q("SELECT (SELECT COUNT(*) FROM requests WHERE status = 'pending') AS pending,
                    (SELECT COUNT(DISTINCT request_id) FROM reports WHERE status = 'open') AS reports")->fetch();

page_header('Admin panel', 'admin.php');
?>
<h1 class="page-title">Admin panel</h1>
<div class="stats">
  <div class="stat"><b><?= (int)$stats['donors'] ?></b><span>Registered donors</span></div>
  <div class="stat"><b><?= (int)$stats['live'] ?></b><span>Live requests</span></div>
  <div class="stat"><b><?= e($fulfilRate) ?></b><span>Requests fulfilled</span></div>
  <div class="stat"><b><?= e($activeRate) ?></b><span>Donors confirmed in 90 days</span></div>
</div>

<nav class="tabs" aria-label="Admin sections">
  <?php foreach ($tabs as $k => $label):
      $n = $k === 'pending' ? $counts['pending'] : ($k === 'reports' ? $counts['reports'] : 0); ?>
    <a href="admin.php?tab=<?= $k ?>"<?= $tab === $k ? ' class="on" aria-current="page"' : '' ?>><?= $label ?><?= $n ? " ($n)" : '' ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'pending' || $tab === 'live'):
    $rows = $tab === 'pending'
        ? q("SELECT r.*, u.name FROM requests r JOIN users u ON u.id = r.requester_id WHERE r.status = 'pending' ORDER BY r.deadline")->fetchAll()
        : q("SELECT r.*, u.name FROM requests r JOIN users u ON u.id = r.requester_id WHERE r.status = 'approved' AND r.deadline > NOW() ORDER BY r.deadline")->fetchAll(); ?>
  <?php foreach ($rows as $r): ?>
    <div class="item">
      <?= bg_badge($r['patient_blood_group']) ?>
      <div class="grow"><b><?= e($r['hospital']) ?>, <?= plural((int)$r['units'], 'unit') ?></b>
        <span class="muted">Deadline <?= e(fmt_when($r['deadline'])) ?> &middot; <?= e($r['area'] ?: 'All areas') ?> &middot; posted by <?= e($r['name']) ?> &middot; <?= e($r['contact_phone']) ?></span></div>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <?php if ($tab === 'pending'): ?>
          <button class="btn sm" name="action" value="approve" type="submit">Approve</button>
          <button class="btn sm ghost" name="action" value="reject" type="submit">Reject</button>
        <?php else: ?>
          <button class="btn sm ghost" name="action" value="remove" type="submit">Remove</button>
        <?php endif; ?>
      </form>
    </div>
  <?php endforeach; ?>
  <?php if (!$rows): ?><div class="card"><?= $tab === 'pending' ? 'All caught up. No requests are waiting.' : 'No live requests.' ?></div><?php endif; ?>

<?php elseif ($tab === 'reports'):
    $reports = q("SELECT rp.request_id, r.patient_blood_group, r.hospital, u.name AS poster,
                         COUNT(*) AS n, GROUP_CONCAT(DISTINCT rp.reason SEPARATOR ', ') AS reasons,
                         GROUP_CONCAT(rp.details SEPARATOR ' | ') AS details
                  FROM reports rp JOIN requests r ON r.id = rp.request_id JOIN users u ON u.id = r.requester_id
                  WHERE rp.status = 'open' GROUP BY rp.request_id, r.patient_blood_group, r.hospital, u.name ORDER BY n DESC")->fetchAll(); ?>
  <?php foreach ($reports as $r): ?>
    <div class="item">
      <?= bg_badge($r['patient_blood_group']) ?>
      <div class="grow"><b><?= e($r['patient_blood_group']) ?> request, <?= e($r['hospital']) ?></b>
        <span class="muted"><?= e($r['reasons']) ?><?= $r['details'] ? ': ' . e($r['details']) : '' ?> &middot; Reported by <?= plural((int)$r['n'], 'user') ?> &middot; posted by <?= e($r['poster']) ?></span></div>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['request_id'] ?>">
        <button class="btn sm ghost" name="action" value="dismiss" type="submit">Dismiss</button>
        <button class="btn sm" name="action" value="suspend_poster" type="submit">Remove &amp; suspend</button></form>
    </div>
  <?php endforeach; ?>
  <?php if (!$reports): ?><div class="card">No open reports.</div><?php endif; ?>

<?php elseif ($tab === 'users'):
    $search = input('q', $_GET);
    $users = q("SELECT u.id, u.name, u.email, u.role, u.is_donor, u.status, u.last_login_at,
                       (SELECT COUNT(*) FROM activity_log a WHERE a.user_id = u.id AND a.action = 'contact_request' AND a.created_at > NOW() - INTERVAL 1 DAY) AS contacts
                FROM users u WHERE (? = '' OR u.name LIKE ? OR u.email LIKE ?) ORDER BY u.created_at DESC LIMIT 200",
               [$search, "%$search%", "%$search%"])->fetchAll(); ?>
  <form class="actions" method="get" role="search">
    <input type="hidden" name="tab" value="users">
    <label for="uq" class="sr-only">Search users</label>
    <input id="uq" name="q" placeholder="Search by name or email" value="<?= e($search) ?>" class="grow-input">
    <button class="btn sm navy" type="submit">Search</button>
  </form>
  <div class="table-wrap mt">
    <table>
      <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Contacts (24h)</th><th scope="col">Status</th><th scope="col"><span class="sr-only">Action</span></th></tr></thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= e($u['name']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= $u['role'] === 'admin' ? 'Admin' : ($u['is_donor'] ? 'Donor, requester' : 'Requester') ?></td>
          <td><?= (int)$u['contacts'] ?></td>
          <td><?= state_chip($u['status'] === 'pending' ? 'Pending' : ucfirst($u['status'])) ?></td>
          <td><?php if ($u['role'] !== 'admin' && $u['status'] !== 'pending'): ?>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_user"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <button class="btn sm ghost" type="submit"><?= $u['status'] === 'active' ? 'Suspend' : 'Restore' ?></button></form>
          <?php endif; ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php else:
    $events = q('SELECT e.*, (SELECT COUNT(*) FROM event_attendees a WHERE a.event_id = e.id) AS going FROM events e
                 WHERE e.event_date >= CURDATE() ORDER BY e.event_date')->fetchAll(); ?>
  <form class="card grid2" method="post" novalidate>
    <?= csrf_field() ?><input type="hidden" name="action" value="event">
    <div><label for="title">Event title</label><input id="title" name="title" placeholder="Winter blood drive" value="<?= e($ev['title']) ?>"<?= bad($errors, 'title') ?>><?= field_error($errors, 'title') ?></div>
    <div><label for="venue">Venue</label><input id="venue" name="venue" value="<?= e($ev['venue']) ?>"<?= bad($errors, 'venue') ?>><?= field_error($errors, 'venue') ?></div>
    <div><label for="event_date">Date</label><input id="event_date" name="event_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= e($ev['event_date']) ?>"<?= bad($errors, 'event_date') ?>><?= field_error($errors, 'event_date') ?></div>
    <div><label for="organiser">Organiser</label><input id="organiser" name="organiser" value="<?= e($ev['organiser']) ?>"<?= bad($errors, 'organiser') ?>><?= field_error($errors, 'organiser') ?></div>
    <div><label for="start_time">Start time</label><input id="start_time" name="start_time" type="time" value="<?= e($ev['start_time']) ?>"<?= bad($errors, 'start_time') ?>><?= field_error($errors, 'start_time') ?></div>
    <div><label for="end_time">End time</label><input id="end_time" name="end_time" type="time" value="<?= e($ev['end_time']) ?>"<?= bad($errors, 'end_time') ?>><?= field_error($errors, 'end_time') ?></div>
    <div><button class="btn" type="submit">Post blood drive</button></div>
  </form>
  <h2 class="mt2">Upcoming drives</h2>
  <?php foreach ($events as $d): ?>
    <div class="item">
      <div class="date-badge"><?= e(date('j M', strtotime($d['event_date']))) ?></div>
      <div class="grow"><b><?= e($d['title']) ?>, <?= e($d['venue']) ?></b><span class="muted"><?= (int)$d['going'] ?> going &middot; <?= e($d['organiser']) ?></span></div>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete_event"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
        <button class="btn sm ghost" type="submit">Delete</button></form>
    </div>
  <?php endforeach; ?>
<?php endif; ?>
<?php page_footer();
