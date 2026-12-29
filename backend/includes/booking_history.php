<?php /** Table with the latest bookings of one customer or one room. Needs $history from booking_history(). */ ?>
<div class="table-wrap">
  <table>
    <thead><tr><th>Reference</th><th>Customer</th><th>Room</th><th>Dates</th><th>Total</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($history as $booking): ?>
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
  <?php if (!$history): ?><p class="empty">No bookings yet.</p><?php endif; ?>
</div>
