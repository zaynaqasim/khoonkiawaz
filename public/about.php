<?php
require __DIR__ . '/../includes/bootstrap.php';

$faqs = [
    ['Who can donate?', 'Healthy adults aged 18 to 60 who weigh at least 50 kg. The hospital performs the final medical screening before every donation.'],
    ['How long must I wait between donations?', 'Men must wait 3 months and women 4 months. KhoonKiAwaz hides you automatically until you are eligible again.'],
    ['Will my phone number be public?', 'Never. Your number is shared only with a requester whose request you accept, or when you press "I can donate" on a request.'],
    ['What does "Contact donor" do?', 'It sends the donor a private request. The donor can accept (sharing their number with you only) or decline. Each member can send up to 10 contact requests a day.'],
    ['Why do I get an email every 90 days?', 'We ask donors to confirm they are still available so the list stays current. If you do not reply within 14 days you are marked unavailable until you confirm again.'],
    ['Why a university email?', 'It keeps the network a verified, trusted community instead of anonymous strangers.'],
    ['What should I expect when I donate?', 'Bring your university card, eat a light meal and drink water beforehand. The donation itself takes about 10 minutes; plan for 45 minutes in total including screening and rest.'],
];

page_header('About & FAQs', 'about.php');
?>
<h1 class="page-title">About &amp; FAQs</h1>
<p class="lead">KhoonKiAwaz replaces forwarded WhatsApp messages with one verified, up-to-date place for emergency blood requests in the university community.</p>

<h2>Who can receive from whom</h2>
<div class="table-wrap">
  <table>
    <caption class="muted">Red-cell compatibility used for every search and notification</caption>
    <thead><tr><th scope="col">Patient group</th><th scope="col">Compatible donor groups</th></tr></thead>
    <tbody>
      <?php foreach (COMPAT as $patient => $donors): ?>
        <tr><td><b><?= e($patient) ?></b></td><td><?= e(implode(', ', $donors)) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 class="mt2">Frequently asked questions</h2>
<?php foreach ($faqs as [$question, $answer]): ?>
  <details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details>
<?php endforeach; ?>
<?php page_footer();
