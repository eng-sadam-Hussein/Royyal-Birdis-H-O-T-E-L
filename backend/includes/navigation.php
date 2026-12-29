<?php
/** Horizontal navigation. The labels come from the database. */
$links = [
    'home' => ['index.php', content('global', 'nav_home', 'Home')],
    'rooms' => ['rooms.php', content('global', 'nav_rooms', 'Rooms')],
    'contact' => ['contact.php', content('global', 'nav_contact', 'Contact Us')],
];
?>
<nav class="main-nav" aria-label="Main navigation">
  <div class="wrap">
    <a class="brand" href="<?= url('index.php') ?>">
      <img src="<?= image_url(content('global', 'logo', 'assets/images/logo.svg')) ?>" alt="<?= e($hotel_name) ?>" height="52">
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="nav-links">Menu</button>
    <div class="nav-links" id="nav-links">
      <?php foreach ($links as $name => [$file, $label]): ?>
        <a href="<?= url($file) ?>"<?= ($page ?? '') === $name ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <?php if ($user): ?>
        <a href="<?= url(home_of($user)) ?>"><?= is_team($user) ? 'Dashboard' : 'My bookings' ?></a>
        <form method="post" action="<?= url('logout.php') ?>"><?= csrf_field() ?><button class="button button-light">Log out</button></form>
      <?php else: ?>
        <a href="<?= url('login.php') ?>"<?= ($page ?? '') === 'login' ? ' class="active" aria-current="page"' : '' ?>><?= e(content('global', 'nav_login', 'Login')) ?></a>
        <a class="button button-orange" href="<?= url('register.php') ?>"><?= e(content('global', 'nav_register', 'Register')) ?></a>
      <?php endif; ?>
    </div>
  </div>
</nav>
