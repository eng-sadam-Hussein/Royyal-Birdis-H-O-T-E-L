<?php
/** Rooms management: add, view, edit and delete rooms. Staff can only read the list. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin', 'Staff');
$can_edit = is_admin($user);
if (!$can_edit && (is_post() || isset($_GET['new']) || isset($_GET['edit']))) {
    require_role('Admin');
}
$errors = [];
$form = null;
$empty = ['id' => 0, 'room_number' => '', 'room_name' => '', 'room_type' => '', 'price_per_night' => '',
          'guest_capacity' => '', 'description' => '', 'facilities' => '', 'image' => null, 'status' => 'Active'];

if (is_post()) {
    check_csrf('admin/rooms.php');
    $id = (int) post('id');
    $old = $id ? query('SELECT * FROM rooms WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$old) {
        flash('error', 'The room was not found.');
        redirect('admin/rooms.php');
    }
    if (post('action') === 'delete' && $old) {
        if (query('SELECT 1 FROM bookings WHERE room_id = ? LIMIT 1', [$id])->fetchColumn()) {
            flash('error', 'This room has bookings, so its history must stay. Set it to Inactive instead.');
        } else {
            query('DELETE FROM rooms WHERE id = ?', [$id]);
            delete_upload($old['image']);
            flash('success', 'The room was deleted.');
        }
        redirect('admin/rooms.php');
    }
    if (post('action') === 'save') {
        $form = $old ?: $empty;
        foreach (['room_number', 'room_name', 'room_type', 'price_per_night', 'guest_capacity', 'description', 'facilities', 'status'] as $field) {
            $form[$field] = post($field);
        }
        $errors = validate_room($form, $id);
        if ($error = upload_error('image')) {
            $errors['image'] = $error;
        }
        if (!$errors) {
            $image = save_upload('image', 'rooms');
            $values = [$form['room_number'], $form['room_name'], $form['room_type'], $form['price_per_night'], (int) $form['guest_capacity'],
                       $form['description'], $form['facilities'], $image ?? $form['image'], $form['status']];
            if ($id) {
                query('UPDATE rooms SET room_number = ?, room_name = ?, room_type = ?, price_per_night = ?, guest_capacity = ?,
                       description = ?, facilities = ?, image = ?, status = ? WHERE id = ?', array_merge($values, [$id]));
                if ($image) {
                    delete_upload($old['image']);
                }
            } else {
                query('INSERT INTO rooms (room_number, room_name, room_type, price_per_night, guest_capacity, description, facilities, image, status)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', $values);
            }
            flash('success', 'The room was saved.');
            redirect('admin/rooms.php');
        }
    }
} elseif (isset($_GET['new'])) {
    $form = $empty;
} elseif (isset($_GET['edit'])) {
    $form = query('SELECT * FROM rooms WHERE id = ?', [(int) get('edit')])->fetch() ?: null;
}

$view = isset($_GET['view']) ? query('SELECT * FROM rooms WHERE id = ?', [(int) get('view')])->fetch() : null;

$where = 'FROM rooms WHERE 1 = 1';
$params = [];
if (get('q') !== '') {
    $where .= ' AND (room_number LIKE ? OR room_name LIKE ? OR facilities LIKE ?)';
    $params = array_fill(0, 3, like(get('q')));
}
if (in_array(get('type'), ROOM_TYPES, true)) {
    $where .= ' AND room_type = ?';
    $params[] = get('type');
}
if (in_array(get('status'), ROOM_STATUSES, true)) {
    $where .= ' AND status = ?';
    $params[] = get('status');
}
$list = paginate('*', $where, $params, 'room_number');

$page = 'rooms';
$page_title = 'Rooms';
$page_intro = $can_edit ? 'Add rooms and change prices, pictures and status.' : 'Prices, guests and status of every room.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<?php if ($form): ?>
  <section class="panel">
    <h2><?= $form['id'] ? 'Room ' . e($form['room_number']) : 'Add a room' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
      <label>Room number <input name="room_number" required maxlength="10" value="<?= e($form['room_number']) ?>"><?= field_error($errors, 'room_number') ?></label>
      <label>Room name <input name="room_name" required minlength="2" maxlength="80" value="<?= e($form['room_name']) ?>"><?= field_error($errors, 'room_name') ?></label>
      <label>Room type <select name="room_type" required><option value="">Choose</option><?= options(ROOM_TYPES, $form['room_type']) ?></select><?= field_error($errors, 'room_type') ?></label>
      <label>Price per night ($) <input name="price_per_night" type="number" step="0.01" min="0.01" required value="<?= e($form['price_per_night']) ?>"><?= field_error($errors, 'price_per_night') ?></label>
      <label>Guest capacity <input name="guest_capacity" type="number" min="1" max="10" required value="<?= e($form['guest_capacity']) ?>"><?= field_error($errors, 'guest_capacity') ?></label>
      <label>Status <select name="status"><?= options(ROOM_STATUSES, $form['status']) ?></select><?= field_error($errors, 'status') ?></label>
      <label class="wide">Description <textarea name="description" rows="3" required minlength="10" maxlength="1000"><?= e($form['description']) ?></textarea><?= field_error($errors, 'description') ?></label>
      <label class="wide">Facilities (put a comma between them) <input name="facilities" maxlength="500" value="<?= e($form['facilities']) ?>"><?= field_error($errors, 'facilities') ?></label>
      <label class="wide">Picture (JPG, PNG or WebP, up to 2 MB) <input type="file" name="image" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'image') ?></label>
      <?php if ($form['image']): ?><img class="preview" src="<?= image_url($form['image']) ?>" alt="Present picture"><?php endif; ?>
      <div class="wide form-actions"><button class="button">Save room</button><a class="button button-light" href="<?= url('admin/rooms.php') ?>">Close</a></div>
    </form>
  </section>
<?php elseif ($view): ?>
  <section class="panel">
    <h2>Room <?= e($view['room_number'] . ' ' . $view['room_name']) ?> <?= badge($view['status']) ?></h2>
    <div class="room-view">
      <img src="<?= image_url($view['image']) ?>" alt="<?= e($view['room_name']) ?>">
      <dl class="facts">
        <?php foreach (['Type' => $view['room_type'], 'Price per night' => money($view['price_per_night']), 'Guests' => 'up to ' . $view['guest_capacity'],
            'Today' => room_is_free((int) $view['id'], date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))) ? 'Free' : 'Booked', 'Facilities' => $view['facilities']] as $label => $value): ?>
          <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
        <?php endforeach; ?>
      </dl>
    </div>
    <h3>Bookings of this room</h3>
    <?php $history = booking_history('room_id', (int) $view['id']); include __DIR__ . '/../includes/booking_history.php'; ?>
    <div class="toolbar">
      <?php if ($view['status'] === 'Active'): ?>
        <a class="button" href="<?= url('admin/bookings.php?new=1&room=' . $view['id']) ?>">Create booking</a>
        <a class="button button-light" href="<?= url('rooms.php?room=' . $view['id']) ?>">View on the website</a>
      <?php endif; ?>
      <?php if ($can_edit): ?><a class="button button-light" href="<?= url('admin/rooms.php?edit=' . $view['id']) ?>">Edit</a><?php endif; ?>
      <a class="button button-light" href="<?= url('admin/rooms.php') ?>">Close</a>
    </div>
  </section>
<?php endif; ?>
<form class="toolbar" method="get">
  <input type="search" name="q" placeholder="Search number, name or facility" aria-label="Search rooms" value="<?= e(get('q')) ?>">
  <select name="type" aria-label="Room type"><option value="">All types</option><?= options(ROOM_TYPES, get('type')) ?></select>
  <select name="status" aria-label="Status"><option value="">All statuses</option><?= options(ROOM_STATUSES, get('status')) ?></select>
  <button class="button button-light">Search</button>
  <?php if ($can_edit): ?><a class="button" href="<?= url('admin/rooms.php?new=1') ?>">Add room</a><?php endif; ?>
</form>
<div class="table-wrap panel">
  <table>
    <thead><tr><th></th><th>Room</th><th>Type</th><th>Price</th><th>Guests</th><th>Status</th><?= $can_edit ? '<th>Actions</th>' : '' ?></tr></thead>
    <tbody>
      <?php foreach ($list['rows'] as $room): ?>
        <tr>
          <td><img class="thumb" src="<?= image_url($room['image']) ?>" alt=""></td>
          <td><a href="<?= url('admin/rooms.php?view=' . $room['id']) ?>"><?= e($room['room_number'] . ' ' . $room['room_name']) ?></a></td>
          <td><?= e($room['room_type']) ?></td>
          <td><?= money($room['price_per_night']) ?></td>
          <td><?= (int) $room['guest_capacity'] ?></td>
          <td><?= badge($room['status']) ?></td>
          <?php if ($can_edit): ?>
          <td class="actions">
            <a href="<?= url('admin/rooms.php?edit=' . $room['id']) ?>">Edit</a>
            <?= action_button('delete', (int) $room['id'], 'Delete', 'danger', 'Delete room ' . $room['room_number'] . '? This cannot be undone.') ?>
          </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$list['rows']): ?><p class="empty">No room found.</p><?php endif; ?>
</div>
<?= $list['links'] ?>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
