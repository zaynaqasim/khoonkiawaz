<?php
// FR-7: run once a day (cron or Windows Task Scheduler):  php cron/reminders.php
//  1. Donors who have not confirmed availability for 90 days get a reminder email.
//  2. Donors who ignored the reminder for 14 days are marked unavailable (hidden from search).
require __DIR__ . '/../includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Run this script from the command line.');
}

$due = q("SELECT u.id, u.name, u.email FROM donor_profiles d JOIN users u ON u.id = d.user_id
          WHERE u.status = 'active' AND u.is_donor = 1 AND d.is_available = 1
            AND d.confirmed_at < NOW() - INTERVAL 90 DAY AND d.reminder_sent_at IS NULL")->fetchAll();
foreach ($due as $d) {
    send_mail($d['email'], 'Are you still available to donate blood?',
        "Hi {$d['name']},\n\nIt has been 90 days since you last confirmed your availability on KhoonKiAwaz.\n"
        . "Please confirm within 14 days so patients can keep finding you:\n" . app_link('donor.php?tab=availability')
        . "\n\nIf we do not hear from you, you will be hidden from search until you confirm.");
    q('UPDATE donor_profiles SET reminder_sent_at = NOW() WHERE user_id = ?', [$d['id']]);
}

$inactive = q("UPDATE donor_profiles SET is_available = 0
               WHERE is_available = 1 AND reminder_sent_at IS NOT NULL
                 AND reminder_sent_at < NOW() - INTERVAL 14 DAY AND confirmed_at < reminder_sent_at")->rowCount();

echo date('Y-m-d H:i') . ': ' . count($due) . " reminder(s) sent, $inactive donor(s) marked unavailable.\n";
