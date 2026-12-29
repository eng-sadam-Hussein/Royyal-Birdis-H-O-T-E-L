<?php
/**
 * Top of every page. Set before including it:
 * $page_title, $page (name of the page) and $layout: "public", "form" or "dashboard".
 */
$user = current_user();
$layout = $layout ?? 'public';
$hotel_name = content('global', 'hotel_name', 'Royyal Birdis Hotel');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title) ?> | <?= e($hotel_name) ?></title>
  <meta name="description" content="<?= e(content('home', 'hero_description')) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= asset('assets/images/favicon.svg') ?>">
  <link rel="stylesheet" href="<?= asset('assets/build/app.css') ?>">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
  <script src="<?= asset('assets/js/app.js') ?>" defer></script>
  <script type="module" src="<?= asset('assets/build/app.js') ?>"></script>
</head>
<body class="layout-<?= e($layout) ?>"
      data-base="<?= e(url('')) ?>"
      data-csrf="<?= e(csrf_token()) ?>"
      data-user="<?= $user ? '1' : '' ?>"
      data-login="<?= e(login_page_of($user)) ?>"
      data-session-limit="<?= SESSION_LIMIT ?>">
<a class="skip-link" href="#content">Skip to the content</a>
<?php if ($layout !== 'dashboard'): ?>
<header class="site-header">
  <div class="top-bar">
    <div class="wrap">
      <span><?= e(content('global', 'phone')) ?></span>
      <a href="mailto:<?= e(content('global', 'company_email')) ?>"><?= e(content('global', 'company_email')) ?></a>
      <span class="top-hours"><?= e(content('global', 'opening_hours')) ?></span>
    </div>
  </div>
  <?php include __DIR__ . '/navigation.php'; ?>
</header>
<?php endif; ?>
<?php include __DIR__ . '/messages.php'; ?>
