<?php
/**
 * Rooms, room details and the booking form, all on one page.
 * PHP prints everything. React then adds the details window and the live price.
 */
require __DIR__ . '/includes/bootstrap.php';

$page = 'rooms';
$page_title = content('rooms', 'rooms_title', 'Our rooms');
$user = current_user();
$errors = [];

// Booking sent without JavaScript. React uses api/bookings.php with the same function.
if (is_post()) {
    $room_id = (int) post('room_id');
    $back = 'rooms.php?room=' . $room_id;
    check_csrf($back);
    $user = require_role('Customer');
    $result = save_booking(0, (int) $user['id'], $room_id, post('check_in'), post('check_out'), post('number_of_guests'));
    if (isset($result['id'])) {
        send_booking_mail($result['id']);
        flash('success', 'Your booking was saved. The hotel will confirm it soon.');
        redirect('customer/index.php');
    }
    $errors = $result['errors'];
    $_GET = ['room' => (string) $room_id, 'check_in' => post('check_in'), 'check_out' => post('check_out'), 'guests' => post('number_of_guests')];
}

$filter = ['check_in' => get('check_in'), 'check_out' => get('check_out'), 'type' => get('type'), 'guests' => $errors ? '' : get('guests'), 'q' => get('q')];
$date_error = '';
if ($filter['check_in'] !== '' && $filter['check_out'] !== '' && !$errors) {
    $date_error = implode(' ', validate_booking($filter['check_in'], $filter['check_out'], '1'));
}
$rooms = find_rooms($filter);
$selected = null;
foreach (find_rooms(['check_in' => $filter['check_in'], 'check_out' => $filter['check_out']]) as $room) {
    if ((string) $room['id'] === get('room')) {
        $selected = $room;
    }
}
$react_data = [
    'rooms' => array_map('room_for_browser', $rooms),
    'selected' => $selected ? room_for_browser($selected) : null,
    'filter' => $filter,
    'today' => date('Y-m-d'),
    'customer' => $user ? [
        'name' => $user['first_name'] . ' ' . $user['last_name'],
        'email' => $user['email'],
        'phone' => $user['phone'],
        'canBook' => $user['role'] === 'Customer',
    ] : null,
];

include __DIR__ . '/includes/header.php';
?>
<main id="content">
<header class="page-head">
  <div class="wrap">
    <h1><?= e($page_title) ?></h1>
    <p class="lead"><?= e(content('rooms', 'rooms_intro')) ?></p>
  </div>
</header>
<div class="wrap page-grid">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="page-main">
    <?php if ($date_error): ?><p class="notice notice-error" role="alert"><?= e($date_error) ?></p><?php endif; ?>

    <script type="application/json" id="rooms-data"><?= json_encode($react_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
    <div id="rooms-app"<?= $errors ? ' data-keep-php="1"' : '' ?>>
      <?php if ($selected): ?>
        <section class="room-details" id="room-details">
          <img src="<?= image_url($selected['image']) ?>" alt="<?= e($selected['room_name']) ?>">
          <div>
            <p class="room-type"><?= e($selected['room_type']) ?>, room <?= e($selected['room_number']) ?></p>
            <h2><?= e($selected['room_name']) ?></h2>
            <p><?= e($selected['description']) ?></p>
            <p><strong>Facilities:</strong> <?= e($selected['facilities']) ?></p>
            <p><strong><?= money($selected['price_per_night']) ?></strong> per night, up to <?= (int) $selected['guest_capacity'] ?> guest(s)</p>
          </div>
          <?php if ($user && $user['role'] === 'Customer'): ?>
            <form method="post" action="<?= url('rooms.php') ?>" class="form-grid">
              <?= csrf_field() ?>
              <input type="hidden" name="room_id" value="<?= (int) $selected['id'] ?>">
              <p class="wide">Booking for <strong><?= e($user['first_name'] . ' ' . $user['last_name']) ?></strong> (<?= e($user['email']) ?>, <?= e($user['phone']) ?>)</p>
              <?= isset($errors['room_id']) ? '<p class="wide notice notice-error">' . e($errors['room_id']) . '</p>' : '' ?>
              <label>Check-in
                <input type="date" name="check_in" required min="<?= date('Y-m-d') ?>" value="<?= e(get('check_in')) ?>"><?= field_error($errors, 'check_in') ?>
              </label>
              <label>Check-out
                <input type="date" name="check_out" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e(get('check_out')) ?>"><?= field_error($errors, 'check_out') ?>
              </label>
              <label>Guests
                <input type="number" name="number_of_guests" required min="1" max="<?= (int) $selected['guest_capacity'] ?>" value="<?= e(get('guests', '1')) ?>"><?= field_error($errors, 'number_of_guests') ?>
              </label>
              <label>Payment method <input value="Pay at Hotel" readonly></label>
              <p class="wide hint">Total price = nights &times; <?= money($selected['price_per_night']) ?>. The hotel calculates it when you submit.</p>
              <button class="button wide">Submit Booking</button>
            </form>
          <?php elseif ($user): ?>
            <p class="wide"><a class="button" href="<?= url('admin/bookings.php?new=1&room=' . $selected['id']) ?>">Create a booking for a customer</a></p>
          <?php else: ?>
            <p class="wide">
              <a class="button" href="<?= url('login.php?next=' . urlencode('rooms.php?room=' . $selected['id'])) ?>">Log in to book this room</a>
              <a class="button button-light" href="<?= url('register.php') ?>">Create an account</a>
            </p>
          <?php endif; ?>
        </section>
      <?php endif; ?>
      <div class="room-grid">
        <?php foreach ($rooms as $room): ?>
          <?php include __DIR__ . '/includes/room_card.php'; ?>
        <?php endforeach; ?>
      </div>
      <?php if (!$rooms): ?><p class="empty">No room matches your search. Try other dates or another type.</p><?php endif; ?>
    </div>
  </div>
</div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
