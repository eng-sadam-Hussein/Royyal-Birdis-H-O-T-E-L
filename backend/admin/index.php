<?php
/** Dashboard of the hotel team. Every number is counted in the database. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin', 'Staff');
$today = date('Y-m-d');
$totals = query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Pending'), 0) AS pending,
                 COALESCE(SUM(status = 'Confirmed'), 0) AS confirmed FROM bookings")->fetch();
$numbers = [
    ['Total rooms', query('SELECT COUNT(*) FROM rooms')->fetchColumn(), 'admin/rooms.php', 'bed'],
    ['Available rooms today', count(array_filter(find_rooms(), fn ($room) => $room['available'])), 'admin/rooms.php', 'door'],
    ['Total bookings', $totals['total'], 'admin/bookings.php', 'calendar'],
    ['Pending bookings', $totals['pending'], 'admin/bookings.php?status=Pending', 'hourglass'],
    ['Confirmed bookings', $totals['confirmed'], 'admin/bookings.php?status=Confirmed', 'calendar-check'],
];
if (is_admin($user)) {
    $numbers[] = ['Total customers', query("SELECT COUNT(*) FROM users WHERE role = 'Customer'")->fetchColumn(), 'admin/users.php?role=Customer', 'users'];
}
$history = booking_history('', 0, 6);
$by_type = query("SELECT r.room_type AS label, COUNT(b.id) AS value FROM rooms r
                  LEFT JOIN bookings b ON b.room_id = r.id AND b.status <> 'Cancelled'
                  GROUP BY r.room_type ORDER BY MIN(r.price_per_night)")->fetchAll();
$today_list = query("SELECT b.id, b.check_in, b.check_out, b.status, CONCAT(u.first_name, ' ', u.last_name) AS customer_name, r.room_number, r.room_name
                     FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id
                     WHERE b.status IN ('Pending', 'Confirmed') AND (b.check_in = ? OR b.check_out = ?) ORDER BY r.room_number", [$today, $today])->fetchAll();
$new_messages = is_admin($user) ? (int) query("SELECT COUNT(*) FROM messages WHERE status = 'New'")->fetchColumn() : 0;

$page = 'dashboard';
$page_title = 'Dashboard';
$page_intro = 'Bookings, rooms and guests on ' . date('l, d F Y') . '.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="stats">
  <?php foreach ($numbers as [$label, $value, $link, $icon]): ?>
    <a href="<?= url($link) ?>"><?= icon($icon) ?><strong><?= (int) $value ?></strong><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<?php if ($new_messages): ?>
  <p class="notice"><?= icon('message') ?><a href="<?= url('admin/website.php?tab=messages') ?>"><?= $new_messages ?> new contact message(s)</a></p>
<?php endif; ?>
<?php if (is_admin($user) && !mail_is_ready()): ?>
  <p class="notice"><?= icon('mail') ?><span>Emails are not sent yet. <a href="<?= url('admin/website.php?tab=email') ?>">Set up Gmail</a></span></p>
<?php endif; ?>
<div class="dash-columns">
  <section class="panel">
    <div class="section-head"><h2>Recent bookings</h2><a class="more" href="<?= url('admin/bookings.php') ?>">See all bookings <?= icon('arrow') ?></a></div>
    <?php include __DIR__ . '/../includes/booking_history.php'; ?>
  </section>
  <div>
  <section class="panel">
    <h2>Arrivals and departures today</h2>
    <?php foreach ($today_list as $stay): ?>
      <a class="today" href="<?= url('admin/bookings.php?view=' . $stay['id']) ?>">
        <?= badge($stay['check_in'] === $today ? 'Arrives' : 'Leaves') ?>
        <span><?= e($stay['customer_name']) ?><small>Room <?= e($stay['room_number'] . ' ' . $stay['room_name']) ?></small></span>
      </a>
    <?php endforeach; ?>
    <?php if (!$today_list): ?><p class="hint">Nobody arrives or leaves today.</p><?php endif; ?>
  </section>
  <section class="panel">
    <h2>Bookings by room type</h2>
    <script type="application/json" id="chart-data"><?= json_encode($by_type, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <div id="chart-app">
      <ul><?php foreach ($by_type as $row): ?><li><?= e($row['label']) ?>: <?= (int) $row['value'] ?></li><?php endforeach; ?></ul>
    </div>
    <p class="hint">Cancelled bookings are not counted.</p>
  </section>
  </div>
</div>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
