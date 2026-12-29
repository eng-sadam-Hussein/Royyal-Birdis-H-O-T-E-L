<?php
/** Administrator dashboard. Every number is counted in the database. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin');
$today = date('Y-m-d');
$totals = query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Pending'), 0) AS pending,
                 COALESCE(SUM(status = 'Confirmed'), 0) AS confirmed FROM bookings")->fetch();
$numbers = [
    ['Total rooms', query('SELECT COUNT(*) FROM rooms')->fetchColumn(), 'admin/rooms.php'],
    ['Available rooms today', count(array_filter(find_rooms(), fn ($room) => $room['available'])), 'admin/rooms.php'],
    ['Total bookings', $totals['total'], 'admin/bookings.php'],
    ['Pending bookings', $totals['pending'], 'admin/bookings.php?status=Pending'],
    ['Confirmed bookings', $totals['confirmed'], 'admin/bookings.php?status=Confirmed'],
    ['Total customers', query("SELECT COUNT(*) FROM users WHERE role = 'Customer'")->fetchColumn(), 'admin/users.php?role=Customer'],
];
$recent = query("SELECT b.id, b.booking_reference, b.check_in, b.check_out, b.total_price, b.status,
                 CONCAT(u.first_name, ' ', u.last_name) AS customer_name, r.room_name
                 FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id
                 ORDER BY b.created_at DESC, b.id DESC LIMIT 6")->fetchAll();
$by_type = query("SELECT r.room_type AS label, COUNT(b.id) AS value FROM rooms r
                  LEFT JOIN bookings b ON b.room_id = r.id AND b.status <> 'Cancelled'
                  GROUP BY r.room_type ORDER BY MIN(r.price_per_night)")->fetchAll();
$new_messages = (int) query("SELECT COUNT(*) FROM messages WHERE status = 'New'")->fetchColumn();

$page = 'dashboard';
$page_title = 'Dashboard';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="stats">
  <?php foreach ($numbers as [$label, $value, $link]): ?>
    <a href="<?= url($link) ?>"><strong><?= (int) $value ?></strong><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<?php if ($new_messages): ?>
  <p class="notice"><a href="<?= url('admin/website.php?tab=messages') ?>"><?= $new_messages ?> new contact message(s)</a></p>
<?php endif; ?>
<div class="dash-columns">
  <section class="panel">
    <h2>Recent bookings</h2>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Reference</th><th>Customer</th><th>Room</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $booking): ?>
            <tr>
              <td><a href="<?= url('admin/bookings.php?view=' . $booking['id']) ?>"><?= e($booking['booking_reference']) ?></a></td>
              <td><?= e($booking['customer_name']) ?></td>
              <td><?= e($booking['room_name']) ?></td>
              <td><?= show_date($booking['check_in']) ?> to <?= show_date($booking['check_out']) ?></td>
              <td><?= money($booking['total_price']) ?></td>
              <td><?= badge($booking['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if (!$recent): ?><p class="empty">No bookings yet.</p><?php endif; ?>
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
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
