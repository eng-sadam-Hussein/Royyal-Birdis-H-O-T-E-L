<?php
/** Left sidebar: room search (rooms page), room types and contact. */
$types = query("SELECT room_type, COUNT(*) AS total, MIN(price_per_night) AS price
                FROM rooms WHERE status = 'Active' GROUP BY room_type ORDER BY price")->fetchAll();
$type_icons = ['Single Room' => 'bed-single', 'Double Room' => 'bed', 'Deluxe Room' => 'sofa', 'VIP Suite' => 'crown'];
?>
<aside class="sidebar" aria-label="Sidebar">
  <?php if (($page ?? '') === 'rooms'): ?>
  <section>
    <h2><?= e(content('global', 'sidebar_search_title', 'Find a room')) ?></h2>
    <form id="room-search" class="stack" action="<?= url('rooms.php') ?>" method="get">
      <label>Check-in
        <input type="date" name="check_in" value="<?= e(get('check_in')) ?>" min="<?= date('Y-m-d') ?>">
      </label>
      <label>Check-out
        <input type="date" name="check_out" value="<?= e(get('check_out')) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
      </label>
      <label>Guests
        <input type="number" name="guests" min="1" max="10" value="<?= e(get('guests')) ?>" placeholder="Any">
      </label>
      <label>Room type
        <select name="type"><option value="">All types</option><?= options(ROOM_TYPES, get('type')) ?></select>
      </label>
      <label>Search word
        <input type="search" name="q" maxlength="60" value="<?= e(get('q')) ?>" placeholder="Balcony, sofa, 201...">
      </label>
      <button class="button">Search rooms</button>
    </form>
  </section>
  <?php endif; ?>
  <section class="sidebar-types">
    <h2><?= e(content('global', 'sidebar_types_title', 'Room types')) ?></h2>
    <ul>
      <?php foreach ($types as $type): ?>
        <li>
          <a href="<?= url('rooms.php?type=' . urlencode($type['room_type'])) ?>">
            <?= icon($type_icons[$type['room_type']] ?? 'bed') ?>
            <span><?= e($type['room_type']) ?><small>from <?= money($type['price']) ?> per night</small></span>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php if (($page ?? '') !== 'contact'): ?>
  <section class="sidebar-help">
    <h2><?= e(content('global', 'sidebar_help_title', 'Need help?')) ?></h2>
    <p><?= icon('phone') ?><?= e(content('global', 'phone')) ?></p>
    <p><?= icon('clock') ?><?= e(content('global', 'opening_hours')) ?></p>
    <a class="button button-light" href="<?= url('contact.php') ?>"><?= e(content('global', 'nav_contact', 'Contact Us')) ?></a>
  </section>
  <?php endif; ?>
</aside>
