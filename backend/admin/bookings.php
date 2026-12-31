<?php
/** Bookings management: create, view, edit, confirm, cancel and complete. Only an administrator deletes. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin', 'Staff');
complete_finished_stays();
$errors = [];
$form = null;

if (is_post()) {
    check_csrf('admin/bookings.php');
    $id = (int) post('id');
    $action = post('action');
    $next = post('back') === 'dashboard' ? 'admin/index.php' : 'admin/bookings.php?view=' . $id;
    $statuses = ['confirm' => 'Confirmed', 'cancel' => 'Cancelled', 'complete' => 'Completed'];

    if (isset($statuses[$action])) {
        $error = change_booking_status($id, $statuses[$action]);
        if ($error) {
            flash('error', $error);
        } elseif ($action === 'confirm') {
            // The booking stays confirmed even when the email fails.
            $sent = send_booking_mail($id);
            flash($sent ? 'success' : 'warning', $sent
                ? 'The booking is approved and the customer received an email.'
                : 'The booking is approved, but the customer got no email. ' . mail_error());
        } elseif ($action === 'cancel') {
            $sent = send_booking_mail($id);
            flash('success', 'The booking is now cancelled.' . ($sent ? ' The customer received an email.' : ''));
        } else {
            flash('success', 'The booking is now completed.');
        }
        redirect($next);
    }
    if ($action === 'approve_nights' || $action === 'decline_nights') {
        $approve = $action === 'approve_nights';
        $error = answer_longer_stay($id, $approve);
        if ($error) {
            flash('error', $error);
        } else {
            $sent = mail_about_booking(find_booking($id), false, $approve ? 'Longer stay approved' : 'Longer stay not possible', $approve ? 'You can stay longer' : 'We cannot extend your stay',
                $approve ? 'your extra nights are approved. These are the new dates and the new total.' : 'sorry, the extra nights are not possible. Your confirmed booking does not change.');
            flash('success', ($approve ? 'The extra nights are approved and the total is updated.' : 'The extra nights were declined.') . ($sent ? ' The customer received an email.' : ' The customer got no email. ' . mail_error()));
        }
        redirect($next);
    }
    if ($action === 'email') {
        $sent = send_booking_mail($id);
        flash($sent ? 'success' : 'error', $sent ? 'The email was sent.' : 'The email was not sent. ' . mail_error());
        redirect('admin/bookings.php?view=' . $id);
    }
    if ($action === 'delete') {
        require_role('Admin');
        $deleted = query("DELETE FROM bookings WHERE id = ? AND status = 'Cancelled'", [$id])->rowCount();
        flash($deleted ? 'success' : 'error', $deleted ? 'The booking was deleted.' : 'Only cancelled bookings can be deleted. Cancel it first.');
        redirect('admin/bookings.php');
    }
    if ($action === 'save') {
        $form = ['id' => $id];
        foreach (['user_id', 'room_id', 'check_in', 'check_out', 'number_of_guests'] as $field) {
            $form[$field] = post($field);
        }
        $customer = query("SELECT id FROM users WHERE id = ? AND role = 'Customer' AND status = 'Active'", [(int) $form['user_id']])->fetch();
        if (!$id && !$customer) {
            $errors['user_id'] = 'Choose an active customer.';
        } else {
            $result = save_booking($id, (int) $form['user_id'], (int) $form['room_id'], $form['check_in'], $form['check_out'], $form['number_of_guests']);
            if (isset($result['id'])) {
                if (!$id) {
                    send_booking_mail($result['id']);
                }
                flash('success', 'The booking was saved.');
                redirect('admin/bookings.php?view=' . $result['id']);
            }
            $errors = $result['errors'];
        }
    }
} elseif (isset($_GET['new'])) {
    // The links "Create booking" of a customer and of a room fill in the form.
    $form = ['id' => 0, 'user_id' => get('user'), 'room_id' => get('room'), 'check_in' => get('check_in'), 'check_out' => get('check_out'), 'number_of_guests' => '1'];
} elseif (isset($_GET['edit'])) {
    $form = find_booking((int) get('edit'));
    if ($form && !in_array($form['status'], ['Pending', 'Confirmed'], true)) {
        flash('error', 'Only pending and confirmed bookings can be changed.');
        redirect('admin/bookings.php?view=' . $form['id']);
    }
}
$view = isset($_GET['view']) ? find_booking((int) get('view')) : null;

$where = "FROM bookings b JOIN users u ON u.id = b.user_id JOIN rooms r ON r.id = b.room_id WHERE 1 = 1";
$params = [];
if (get('q') !== '') {
    $where .= " AND (b.booking_reference LIKE ? OR CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR r.room_number LIKE ? OR r.room_name LIKE ?)";
    $params = array_fill(0, 6, like(get('q')));
}
if (in_array(get('status'), BOOKING_STATUSES, true)) {
    $where .= ' AND b.status = ?';
    $params[] = get('status');
}
// Date filter: every stay that touches these days.
if (parse_date(get('from'))) {
    $where .= ' AND b.check_out >= ?';
    $params[] = get('from');
}
if (parse_date(get('to'))) {
    $where .= ' AND b.check_in <= ?';
    $params[] = get('to');
}
$list = paginate(
    "b.*, CONCAT(u.first_name, ' ', u.last_name) AS customer_name, u.email AS customer_email, u.phone AS customer_phone, r.room_name, r.room_number",
    $where,
    $params,
    // What waits for an answer is always on top.
    "(b.status = 'Pending' OR b.requested_check_out IS NOT NULL) DESC, b.created_at DESC, b.id DESC"
);

$page = 'bookings';
$page_title = 'Bookings';
$page_intro = 'Search, create, approve and cancel the bookings of all guests.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<?php if ($form): ?>
  <?php
  $customers = query("SELECT id, first_name, last_name, email FROM users WHERE role = 'Customer' AND status = 'Active' ORDER BY first_name, last_name")->fetchAll();
  $rooms = query("SELECT id, room_number, room_name, price_per_night, guest_capacity FROM rooms WHERE status = 'Active' OR id = ? ORDER BY room_number", [(int) $form['room_id']])->fetchAll();
  ?>
  <section class="panel">
    <h2><?= $form['id'] ? 'Edit booking' : 'Create a booking for a customer' ?></h2>
    <form method="post" class="form-grid" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
      <?php if ($form['id']): ?>
        <input type="hidden" name="user_id" value="<?= (int) $form['user_id'] ?>">
      <?php else: ?>
        <label class="wide">Customer
          <select name="user_id" required><option value="">Choose</option>
            <?php foreach ($customers as $customer): ?>
              <option value="<?= (int) $customer['id'] ?>"<?= (string) $customer['id'] === (string) $form['user_id'] ? ' selected' : '' ?>><?= e($customer['first_name'] . ' ' . $customer['last_name'] . ' - ' . $customer['email']) ?></option>
            <?php endforeach; ?>
          </select><?= field_error($errors, 'user_id') ?>
        </label>
      <?php endif; ?>
      <label class="wide">Room
        <select name="room_id" required><option value="">Choose</option>
          <?php foreach ($rooms as $room): ?>
            <option value="<?= (int) $room['id'] ?>"<?= (string) $room['id'] === (string) $form['room_id'] ? ' selected' : '' ?>><?= e($room['room_number'] . ' ' . $room['room_name'] . ' - ' . money($room['price_per_night']) . ', up to ' . $room['guest_capacity'] . ' guest(s)') ?></option>
          <?php endforeach; ?>
        </select><?= field_error($errors, 'room_id') ?>
      </label>
      <label>Check-in <input type="date" name="check_in" required value="<?= e($form['check_in']) ?>"><?= field_error($errors, 'check_in') ?></label>
      <label>Check-out <input type="date" name="check_out" required value="<?= e($form['check_out']) ?>"><?= field_error($errors, 'check_out') ?></label>
      <label>Guests <input type="number" name="number_of_guests" min="1" max="10" required value="<?= e($form['number_of_guests']) ?>"><?= field_error($errors, 'number_of_guests') ?></label>
      <div class="wide form-actions"><button class="button">Save booking</button><a class="button button-light" href="<?= url('admin/bookings.php') ?>">Close</a></div>
    </form>
  </section>
<?php elseif ($view): ?>
  <section class="panel">
    <h2>Booking <?= e($view['booking_reference']) ?> <?= badge($view['status']) ?></h2>
    <dl class="facts">
      <div><dt>Customer</dt><dd><?php if (is_admin($user)): ?><a href="<?= url('admin/users.php?view=' . $view['user_id']) ?>"><?= e($view['customer_name']) ?></a><?php else: ?><?= e($view['customer_name']) ?><?php endif; ?></dd></div>
      <div><dt>Room</dt><dd><a href="<?= url('admin/rooms.php?view=' . $view['room_id']) ?>"><?= e($view['room_number'] . ' ' . $view['room_name']) ?></a> (<?= e($view['room_type']) ?>)</dd></div>
      <?php foreach ([
          'Email' => $view['customer_email'], 'Phone' => $view['customer_phone'],
          'Check-in' => show_date($view['check_in']), 'Check-out' => show_date($view['check_out']),
          'Guests' => $view['number_of_guests'], 'Total nights' => $view['total_nights'],
          'Price per night' => money($view['price_per_night']), 'Total price' => money($view['total_price']),
          'Payment' => $view['payment_method'], 'Created' => date('d M Y H:i', strtotime($view['created_at'])),
          'Email notification' => $view['email_notification_status'],
      ] as $label => $value): ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <?php if ($view['requested_check_out']): ?>
      <?php $waiting_list = [$view]; include __DIR__ . '/../includes/waiting_list.php'; ?>
    <?php endif; ?>
    <div class="toolbar">
      <?php $id = (int) $view['id']; ?>
      <?php if ($view['status'] === 'Pending'): ?><?= action_button('confirm', $id, 'Approve', 'button button-green') ?><?php endif; ?>
      <?php if ($view['status'] === 'Confirmed'): ?><?= action_button('complete', $id, 'Mark completed', 'button') ?><?php endif; ?>
      <?php if (in_array($view['status'], ['Pending', 'Confirmed'], true)): ?>
        <a class="button button-light" href="<?= url('admin/bookings.php?edit=' . $id) ?>">Edit</a>
        <?= action_button('email', $id, 'Send email again', 'button button-light') ?>
        <?= action_button('cancel', $id, $view['status'] === 'Pending' ? 'Reject' : 'Cancel booking', 'button button-danger', 'Cancel booking ' . $view['booking_reference'] . '?') ?>
      <?php endif; ?>
      <?php if ($view['status'] === 'Cancelled' && is_admin($user)): ?><?= action_button('delete', $id, 'Delete', 'button button-danger', 'Delete this booking? This cannot be undone.') ?><?php endif; ?>
      <a class="button button-light" href="<?= url('admin/bookings.php') ?>">Close</a>
    </div>
  </section>
<?php endif; ?>
<form class="toolbar" method="get">
  <input type="search" name="q" placeholder="Reference, customer or room" aria-label="Search bookings" value="<?= e(get('q')) ?>">
  <select name="status" aria-label="Status"><option value="">All statuses</option><?= options(BOOKING_STATUSES, get('status')) ?></select>
  <label>From <input type="date" name="from" value="<?= e(get('from')) ?>"></label>
  <label>To <input type="date" name="to" value="<?= e(get('to')) ?>"></label>
  <button class="button button-light">Search</button>
  <a class="button" href="<?= url('admin/bookings.php?new=1') ?>">Create booking</a>
</form>
<div class="table-wrap panel">
  <table>
    <thead><tr><th>Reference</th><th>Customer</th><th>Room</th><th>Check-in</th><th>Check-out</th><th>Nights</th><th>Total</th><th>Status</th><th class="extra">Created</th><th class="extra">Email</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($list['rows'] as $booking): ?>
        <tr>
          <td><a href="<?= url('admin/bookings.php?view=' . $booking['id']) ?>"><?= e($booking['booking_reference']) ?></a></td>
          <td><?php if (is_admin($user)): ?><a href="<?= url('admin/users.php?view=' . $booking['user_id']) ?>"><?= e($booking['customer_name']) ?></a><?php else: ?><?= e($booking['customer_name']) ?><?php endif; ?><small><?= e($booking['customer_email']) ?></small><small><?= e($booking['customer_phone']) ?></small></td>
          <td><a href="<?= url('admin/rooms.php?view=' . $booking['room_id']) ?>"><?= e($booking['room_number'] . ' ' . $booking['room_name']) ?></a></td>
          <td><?= show_date($booking['check_in']) ?></td>
          <td><?= show_date($booking['check_out']) ?></td>
          <td><?= (int) $booking['total_nights'] ?></td>
          <td><?= money($booking['total_price']) ?></td>
          <td><?= badge($booking['status']) ?></td>
          <td class="extra"><?= date('d M Y', strtotime($booking['created_at'])) ?></td>
          <td class="extra"><?= badge($booking['email_notification_status']) ?></td>
          <td class="actions">
            <?php if ($booking['status'] === 'Pending'): ?><?= action_button('confirm', (int) $booking['id'], 'Approve', 'button button-green button-small') ?>
            <?php elseif ($booking['requested_check_out']): ?><?= action_button('approve_nights', (int) $booking['id'], 'Approve nights', 'button button-green button-small') ?>
            <?php else: ?><a href="<?= url('admin/bookings.php?view=' . $booking['id']) ?>">Open</a><?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$list['rows']): ?><p class="empty">No booking found.</p><?php endif; ?>
</div>
<?= $list['links'] ?>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
