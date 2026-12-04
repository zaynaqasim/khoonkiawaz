<?php
// Shared page header and navigation. Variables in scope: $title, $active (from page_header()).
try {
    $me = current_user();
} catch (Throwable $e) {
    $me = null; // database down: still show the error page
}
$links = [
    'index.php'  => 'Home',
    'search.php' => 'Search Donors',
    'feed.php'   => 'Request Feed',
    'drives.php' => 'Blood Drives',
    'about.php'  => 'About & FAQs',
];
if ($me) {
    if ($me['role'] === 'admin') {
        $links['admin.php'] = 'Admin Panel';
    } else {
        // One dashboard link; each dashboard links to the other (a member can be donor and requester, FR-2).
        $links[$me['is_donor'] ? 'donor.php' : 'requester.php'] = 'My Dashboard';
        if (in_array($active, ['donor.php', 'requester.php'], true)) {
            $active = $me['is_donor'] ? 'donor.php' : 'requester.php';
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | KhoonKiAwaz</title>
<meta name="description" content="KhoonKiAwaz connects patients who urgently need blood with compatible, eligible donors from the university community.">
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="preload" href="assets/fonts/Inter-Regular.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/Lora-Variable.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/style.css">
<script src="assets/js/main.js" defer></script>
</head>
<body>
<a class="skip" href="#main">Skip to main content</a>
<header>
  <div class="wrap bar">
    <a class="brand" href="index.php">
      <img src="assets/img/logo.svg" alt="" width="28" height="34">KhoonKiAwaz
    </a>
    <button class="burger" id="burger" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="nav">&#9776;</button>
    <nav id="nav" aria-label="Main">
      <?php foreach ($links as $href => $label): ?>
        <a href="<?= $href ?>"<?= $active === $href ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($me): ?>
        <form method="post" action="logout.php" class="inline">
          <?= csrf_field() ?>
          <button class="btn sm alt" type="submit">Log out</button>
        </form>
      <?php else: ?>
        <a href="login.php" class="btn sm<?= in_array($active, ['login.php', 'register.php'], true) ? ' alt' : '' ?>">Login / Register</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<?php foreach (take_flashes() as [$type, $msg]): ?>
  <div class="toast<?= $type === 'error' ? ' error' : '' ?>" role="status"><?= e($msg) ?></div>
<?php endforeach; ?>
<main id="main">
<div class="wrap">
