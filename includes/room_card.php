<?php
/** One room card. Needs $room from find_rooms(). */
$dates = array_filter(['check_in' => get('check_in'), 'check_out' => get('check_out'), 'guests' => get('guests')]);
$room_link = url('rooms.php?' . http_build_query(['room' => $room['id']] + $dates)) . '#room-details';
?>
<article class="room-card" data-type="<?= e($room['room_type']) ?>">
  <img src="<?= image_url($room['image']) ?>" alt="<?= e($room['room_name']) ?>" loading="lazy" width="400" height="260">
  <div class="room-body">
    <p class="room-type"><?= e($room['room_type']) ?>, room <?= e($room['room_number']) ?></p>
    <h3><?= e($room['room_name']) ?></h3>
    <p><?= e($room['description']) ?></p>
    <p class="room-facts">
      <strong><?= money($room['price_per_night']) ?></strong> per night, up to <?= (int) $room['guest_capacity'] ?> guest(s)
    </p>
    <p class="<?= $room['available'] ? 'is-free' : 'is-booked' ?>">
      <?= $room['available'] ? 'Available' : 'Booked' ?> <?= $dates && get('check_out') ? 'for your dates' : 'today' ?>
    </p>
    <div class="room-actions">
      <a class="button button-light" href="<?= e($room_link) ?>">View Details</a>
      <a class="button" href="<?= e($room_link) ?>">Book Now</a>
    </div>
  </div>
</article>
