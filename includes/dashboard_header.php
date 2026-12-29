<?php
/**
 * Dashboard frame for administrators and customers.
 * Set $page, $page_title and $user (from require_role) before including it.
 */
$layout = 'dashboard';
include __DIR__ . '/header.php';
$menu = $user['role'] === 'Admin' ? [
    'dashboard' => ['admin/index.php', 'Dashboard'],
    'rooms' => ['admin/rooms.php', 'Rooms'],
    'bookings' => ['admin/bookings.php', 'Bookings'],
    'users' => ['admin/users.php', 'Users'],
    'website' => ['admin/website.php', 'Website Management'],
] : [
    'dashboard' => ['customer/index.php', 'My bookings'],
];
?>
<div class="dashboard">
  <aside class="dash-side">
    <a class="dash-brand" href="<?= url('index.php') ?>">
      <img src="<?= url('assets/images/logo-light.svg') ?>" alt="<?= e($hotel_name) ?>" height="50">
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="dash-menu">Menu</button>
    <nav id="dash-menu" aria-label="Dashboard">
      <?php foreach ($menu as $name => [$file, $label]): ?>
        <a href="<?= url($file) ?>"<?= $page === $name ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('index.php') ?>">View website</a>
      <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button>Log out</button></form>
    </nav>
  </aside>
  <main id="content" class="dash-main">
    <header class="dash-head">
      <h1><?= e($page_title) ?></h1>
      <div class="dash-user">
        <img src="<?= image_url($user['profile_picture'] ?: 'assets/images/person.svg') ?>" alt="" width="40" height="40">
        <span><?= e($user['first_name'] . ' ' . $user['last_name']) ?><small><?= e($user['role']) ?></small></span>
        <a href="<?= url('login.php?change=1') ?>">Change password</a>
      </div>
    </header>
