<?php
/** Customer dashboard: own bookings and own profile only. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Customer');
$user_id = (int) $user['id'];
$errors = [];
$form = $user;

if (is_post()) {
    check_csrf('customer/index.php');
    if (post('action') === 'cancel') {
        // The user id is part of the check: nobody can cancel the booking of another customer.
        $error = change_booking_status((int) post('id'), 'Cancelled', $user_id);
        flash($error ? 'error' : 'success', $error ?? 'Your booking was cancelled.');
        redirect('customer/index.php');
    }
    if (post('action') === 'profile') {
        foreach (['first_name', 'last_name', 'sex', 'phone', 'email'] as $field) {
            $form[$field] = post($field);
        }
        $errors = validate_person($form, $user_id);
        if ($error = upload_error('profile_picture')) {
            $errors['profile_picture'] = $error;
        }
        if (!$errors) {
            $picture = save_upload('profile_picture', 'profiles');
            query(
                'UPDATE users SET first_name = ?, last_name = ?, sex = ?, phone = ?, email = ?, profile_picture = ? WHERE id = ?',
                [$form['first_name'], $form['last_name'], $form['sex'], $form['phone'], $form['email'], $picture ?? $user['profile_picture'], $user_id]
            );
            if ($picture) {
                delete_upload($user['profile_picture']);
            }
            flash('success', 'Your profile was saved.');
            redirect('customer/index.php');
        }
    }
}

$totals = query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'Pending'), 0) AS pending, COALESCE(SUM(status = 'Confirmed'), 0) AS confirmed
     FROM bookings WHERE user_id = ?",
    [$user_id]
)->fetch();
$list = paginate(
    'b.*, r.room_name, r.room_number, r.room_type, r.image',
    'FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.user_id = ?',
    [$user_id],
    'b.created_at DESC, b.id DESC',
    8
);

$page = 'dashboard';
$page_title = 'My bookings';
$page_intro = 'Your stays at the hotel, and your profile.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="stats">
  <div><?= icon('calendar') ?><strong><?= (int) $totals['total'] ?></strong>Total bookings</div>
  <div><?= icon('hourglass') ?><strong><?= (int) $totals['pending'] ?></strong>Pending</div>
  <div><?= icon('calendar-check') ?><strong><?= (int) $totals['confirmed'] ?></strong>Confirmed</div>
</div>
<p class="toolbar">
  <a class="button" href="<?= url('rooms.php') ?>">Book another room</a>
  <button type="button" class="button button-light" data-open="profile-dialog">Edit profile</button>
  <button type="button" class="button button-light" data-open="password-dialog">Change password</button>
</p>

<?php foreach ($list['rows'] as $booking): ?>
  <article class="booking">
    <img src="<?= image_url($booking['image']) ?>" alt="" loading="lazy">
    <div>
      <h2><?= e($booking['room_name']) ?> <?= badge($booking['status']) ?></h2>
      <p><?= e($booking['room_type']) ?>, room <?= e($booking['room_number']) ?>. Reference <strong><?= e($booking['booking_reference']) ?></strong></p>
      <p><?= show_date($booking['check_in']) ?> to <?= show_date($booking['check_out']) ?>, <?= (int) $booking['total_nights'] ?> night(s), <?= (int) $booking['number_of_guests'] ?> guest(s)</p>
      <p><?= money($booking['price_per_night']) ?> per night, total <strong><?= money($booking['total_price']) ?></strong> (<?= e($booking['payment_method']) ?>)</p>
    </div>
    <?php if ($booking['status'] === 'Pending'): ?>
      <?= action_button('cancel', (int) $booking['id'], 'Cancel booking', 'danger', 'Cancel booking ' . $booking['booking_reference'] . '?') ?>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php if (!$list['rows']): ?><p class="empty"><?= icon('bed') ?>You have no bookings yet. Choose a room to make your first one.</p><?php endif; ?>
<?= $list['links'] ?>

<dialog id="profile-dialog"<?= $errors ? ' data-open-now' : '' ?> aria-labelledby="profile-title">
  <form method="post" enctype="multipart/form-data" class="form-grid" data-validate>
    <h2 id="profile-title" class="wide">Edit profile</h2>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <?php include __DIR__ . '/../includes/person_fields.php'; ?>
    <div class="wide form-actions"><button class="button">Save</button><button type="button" class="button button-light" data-close>Close</button></div>
  </form>
</dialog>
<dialog id="password-dialog" aria-labelledby="password-title">
  <form method="post" action="<?= url('login.php?change=1') ?>" class="stack" data-validate>
    <h2 id="password-title">Change password</h2>
    <?= csrf_field() ?>
    <label>Present password <input type="password" name="old_password" required maxlength="72" autocomplete="current-password"></label>
    <label>New password <input type="password" id="new-password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
      <small class="hint">At least 8 characters with a letter and a number.</small></label>
    <label>Confirm the new password <input type="password" name="confirm_password" required data-same-as="new-password" autocomplete="new-password"></label>
    <div class="form-actions"><button class="button">Save</button><button type="button" class="button button-light" data-close>Close</button></div>
  </form>
</dialog>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
