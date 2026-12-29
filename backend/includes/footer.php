<?php /** Bottom of every page. */ ?>
<?php if (($layout ?? 'public') !== 'dashboard'): ?>
<footer class="site-footer">
  <div class="wrap">
    <div class="footer-about">
      <img src="<?= url('assets/images/logo-light.svg') ?>" alt="<?= e($hotel_name) ?>" height="56" loading="lazy">
      <p><?= e(content('global', 'footer_about')) ?></p>
    </div>
    <div>
      <h2>Pages</h2>
      <a href="<?= url('index.php') ?>"><?= e(content('global', 'nav_home', 'Home')) ?></a>
      <a href="<?= url('rooms.php') ?>"><?= e(content('global', 'nav_rooms', 'Rooms')) ?></a>
      <a href="<?= url('contact.php') ?>"><?= e(content('global', 'nav_contact', 'Contact Us')) ?></a>
    </div>
    <div>
      <h2>Account</h2>
      <a href="<?= url('login.php') ?>">Customer login</a>
      <a href="<?= url('register.php') ?>"><?= e(content('global', 'nav_register', 'Register')) ?></a>
      <a href="<?= url('admin/login.php') ?>">Hotel team login</a>
    </div>
    <div>
      <h2>Contact</h2>
      <span><?= icon('pin') ?><?= e(content('global', 'address')) ?></span>
      <span><?= icon('phone') ?><?= e(content('global', 'phone')) ?></span>
      <a href="mailto:<?= e(content('global', 'company_email')) ?>"><?= icon('mail') ?><?= e(content('global', 'company_email')) ?></a>
    </div>
  </div>
  <p class="copyright">&copy; <?= date('Y') ?> <?= e(content('global', 'footer_copyright')) ?></p>
</footer>
<?php endif; ?>
<div id="react-tools"></div>
</body>
</html>
