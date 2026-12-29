<?php
/**
 * Dashboard frame for administrators, staff and customers.
 * Set $page, $page_title and $user (from require_role) before including it.
 */
$layout = 'dashboard';
include __DIR__ . '/header.php';
$menu = [
    'Admin' => [
        'dashboard' => ['admin/index.php', 'Dashboard', 'dashboard'],
        'bookings' => ['admin/bookings.php', 'Bookings', 'calendar'],
        'rooms' => ['admin/rooms.php', 'Rooms', 'bed'],
        'users' => ['admin/users.php', 'Users', 'users'],
        'website' => ['admin/website.php', 'Website Management', 'globe'],
    ],
    'Staff' => [
        'dashboard' => ['admin/index.php', 'Dashboard', 'dashboard'],
        'bookings' => ['admin/bookings.php', 'Bookings', 'calendar'],
        'rooms' => ['admin/rooms.php', 'Rooms', 'bed'],
    ],
    'Customer' => [
        'dashboard' => ['customer/index.php', 'My bookings', 'calendar'],
        'book' => ['rooms.php', 'Book a room', 'bed'],
    ],
][$user['role']];
$area = ['Admin' => 'Administration', 'Staff' => 'Staff area', 'Customer' => 'My account'][$user['role']];
?>
<div class="dashboard">
  <aside class="dash-side">
    <a class="dash-brand" href="<?= url('index.php') ?>">
      <img src="<?= url('assets/images/logo-light.svg') ?>" alt="<?= e($hotel_name) ?>" height="50">
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="dash-menu">Menu</button>
    <nav id="dash-menu" aria-label="Dashboard">
      <p class="dash-area"><?= e($area) ?></p>
      <?php foreach ($menu as $name => [$file, $label, $icon]): ?>
        <a href="<?= url($file) ?>"<?= $page === $name ? ' class="active" aria-current="page"' : '' ?>><?= icon($icon) ?><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="dash-more">
        <a href="<?= url('index.php') ?>"><?= icon('external') ?>View website</a>
        <a href="<?= url('login.php?change=1') ?>"><?= icon('key') ?>Change password</a>
        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button><?= icon('logout') ?>Log out</button></form>
      </div>
    </nav>
  </aside>
  <main id="content" class="dash-main">
    <header class="dash-head">
      <div>
        <h1><?= e($page_title) ?></h1>
        <?php if (!empty($page_intro)): ?><p><?= e($page_intro) ?></p><?php endif; ?>
      </div>
      <div class="dash-user">
        <img src="<?= image_url($user['profile_picture'] ?: 'assets/images/person.svg') ?>" alt="" width="44" height="44">
        <span><?= e($user['first_name'] . ' ' . $user['last_name']) ?><small><?= e(['Admin' => 'Administrator, full access', 'Staff' => 'Staff, limited access', 'Customer' => 'Customer'][$user['role']]) ?></small></span>
      </div>
    </header>
