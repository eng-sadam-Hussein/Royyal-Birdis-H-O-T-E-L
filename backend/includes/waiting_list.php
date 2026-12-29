<?php /** New bookings and requests for more nights, each with Approve. Needs $waiting_list from waiting_bookings(). */ ?>
<?php foreach ($waiting_list as $row): ?>
  <?php
  $id = (int) $row['id'];
  $more = $row['requested_check_out'];
  $extra = $more ? count_nights($row['check_out'], $more) : 0;
  ?>
  <article class="waiting">
    <div>
      <h3><?= e($row['customer_name']) ?> <?= badge($more ? 'More nights' : 'New booking') ?></h3>
      <p>
        <a href="<?= url('admin/bookings.php?view=' . $id) ?>"><?= e($row['booking_reference']) ?></a>,
        room <?= e($row['room_number'] . ' ' . $row['room_name']) ?>, <?= e($row['customer_phone']) ?>
      </p>
      <?php if ($more): ?>
        <p>Stays until <?= show_date($row['check_out']) ?> and asks for <strong><?= $extra ?> more night(s), until <?= show_date($more) ?></strong> (+<?= money($extra * $row['price_per_night']) ?>)</p>
      <?php else: ?>
        <p><strong><?= show_date($row['check_in']) ?> to <?= show_date($row['check_out']) ?></strong>, <?= (int) $row['total_nights'] ?> night(s), <?= (int) $row['number_of_guests'] ?> guest(s), <?= money($row['total_price']) ?></p>
      <?php endif; ?>
    </div>
    <div class="waiting-actions">
      <?php if ($more): ?>
        <?= action_button('approve_nights', $id, 'Approve', 'button button-green', '', 'admin/bookings.php', $waiting_back ?? '') ?>
        <?= action_button('decline_nights', $id, 'Decline', 'button button-light', 'Decline the extra nights? The confirmed stay does not change.', 'admin/bookings.php', $waiting_back ?? '') ?>
      <?php else: ?>
        <?= action_button('confirm', $id, 'Approve', 'button button-green', '', 'admin/bookings.php', $waiting_back ?? '') ?>
        <?= action_button('cancel', $id, 'Reject', 'button button-light', 'Reject booking ' . $row['booking_reference'] . '?', 'admin/bookings.php', $waiting_back ?? '') ?>
      <?php endif; ?>
    </div>
  </article>
<?php endforeach; ?>
