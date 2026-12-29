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
        if (!$error) {
            send_booking_mail((int) post('id'), true);
        }
        flash($error ? 'error' : 'success', $error ?? 'Your booking was cancelled.');
        redirect('customer/index.php');
    }
    if (post('action') === 'dates') { // Pending: new dates at once. The hotel still has to approve the booking.
        $id = (int) post('id');
        $problems = change_own_dates($id, $user_id, post('check_in'), post('check_out'), post('number_of_guests'));
        if (!$problems) {
            mail_about_booking(find_booking($id), true, 'Booking changed', 'A customer changed the dates', 'Please approve the new dates in the dashboard.');
        }
        flash($problems ? 'error' : 'success', $problems ? implode(' ', $problems) : 'Your booking has new dates. The hotel will confirm it soon.');
        redirect('customer/index.php');
    }
    if (post('action') === 'longer') { // Confirmed: ask for more nights
        $id = (int) post('id');
        $error = ask_to_stay_longer($id, $user_id, post('check_out'));
        if (!$error) {
            $booking = find_booking($id);
            mail_about_booking($booking, true, 'More nights requested', 'A guest wants to stay longer', 'The guest asks to stay until ' . show_date($booking['requested_check_out']) . '. Please approve or decline it in the dashboard.');
        }
        flash($error ? 'error' : 'success', $error ?? 'Your request was sent. The hotel will answer soon.');
        redirect('customer/index.php');
    }
    if (post('action') === 'message') {
        $problems = save_message(['full_name' => $user['first_name'] . ' ' . $user['last_name'], 'email' => $user['email'], 'subject' => post('subject'), 'message' => post('message')], $user);
        flash($problems ? 'error' : 'success', $problems ? implode(' ', $problems) : 'Your message was sent. The answer comes here and by email.');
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
    'b.*, r.room_name, r.room_number, r.room_type, r.image, r.guest_capacity',
    'FROM bookings b JOIN rooms r ON r.id = b.room_id WHERE b.user_id = ?',
    [$user_id],
    'b.created_at DESC, b.id DESC',
    8
);

// Only messages written while logged in: an email address alone does not prove who wrote them.
$letters = query('SELECT subject, message, status, admin_reply FROM messages WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$user_id])->fetchAll();

$page = 'dashboard';
$page_title = 'My bookings';
$page_intro = 'Your stays at the hotel, and your profile.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<div class="stats">
  <div class="tone-blue"><?= icon('calendar') ?><strong><?= (int) $totals['total'] ?></strong>Total bookings</div>
  <div class="tone-orange"><?= icon('hourglass') ?><strong><?= (int) $totals['pending'] ?></strong>Pending</div>
  <div class="tone-green"><?= icon('calendar-check') ?><strong><?= (int) $totals['confirmed'] ?></strong>Confirmed</div>
</div>
<p class="toolbar">
  <a class="button button-orange" href="<?= url('rooms.php') ?>">Book another room</a>
  <button type="button" class="button" data-open="message-dialog">Write to the hotel</button>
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
    <div class="booking-actions">
    <a href="<?= url('rooms.php?room=' . $booking['room_id']) ?>"><?= in_array($booking['status'], ['Completed', 'Cancelled'], true) ? 'Book again' : 'View room' ?></a>
    <?php if ($booking['status'] === 'Pending'): ?>
      <?= action_button('cancel', (int) $booking['id'], 'Cancel booking', 'danger', 'Cancel booking ' . $booking['booking_reference'] . '?') ?>
    <?php endif; ?>
    </div>
    <?php if ($booking['status'] === 'Pending'): ?>
      <details class="booking-change">
        <summary>Change dates</summary>
        <form method="post" class="form-grid">
          <?= csrf_field() ?><input type="hidden" name="action" value="dates"><input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
          <label>Check-in <input type="date" name="check_in" required min="<?= date('Y-m-d') ?>" value="<?= e($booking['check_in']) ?>"></label>
          <label>Check-out <input type="date" name="check_out" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($booking['check_out']) ?>"></label>
          <label>Guests <input type="number" name="number_of_guests" required min="1" max="<?= (int) $booking['guest_capacity'] ?>" value="<?= (int) $booking['number_of_guests'] ?>"></label>
          <button class="button">Save new dates</button>
        </form>
      </details>
    <?php elseif ($booking['status'] === 'Confirmed' && $booking['requested_check_out']): ?>
      <p class="booking-change notice notice-warning"><?= icon('hourglass') ?><span>You asked to stay until <?= show_date($booking['requested_check_out']) ?>. The hotel will answer soon.</span></p>
    <?php elseif ($booking['status'] === 'Confirmed' && $booking['check_out'] >= date('Y-m-d')): ?>
      <details class="booking-change">
        <summary>Stay longer</summary>
        <form method="post" class="form-grid">
          <?= csrf_field() ?><input type="hidden" name="action" value="longer"><input type="hidden" name="id" value="<?= (int) $booking['id'] ?>">
          <label>New check-out <input type="date" name="check_out" required min="<?= date('Y-m-d', strtotime($booking['check_out'] . ' +1 day')) ?>"></label>
          <button class="button">Ask for more nights</button>
          <p class="wide hint">Each extra night is <?= money($booking['price_per_night']) ?>. Your confirmed days stay safe while the hotel decides.</p>
        </form>
      </details>
    <?php endif; ?>
  </article>
<?php endforeach; ?>
<?php if (!$list['rows']): ?><p class="empty"><?= icon('bed') ?>You have no bookings yet. Choose a room to make your first one.</p><?php endif; ?>
<?= $list['links'] ?>

<?php if ($letters): ?>
  <section class="panel letters">
    <div class="section-head"><h2>My messages</h2><button type="button" class="link-button" data-open="message-dialog">Write again</button></div>
    <?php foreach ($letters as $letter): ?>
      <details<?= $letter['status'] === 'Replied' ? ' open' : '' ?>>
        <summary><?= e($letter['subject']) ?> <?= badge($letter['status'] === 'Replied' ? 'Answered' : 'Waiting') ?></summary>
        <p><?= nl2br(e($letter['message'])) ?></p>
        <?php if ($letter['admin_reply']): ?><p class="notice"><?= icon('message') ?><span><?= nl2br(e($letter['admin_reply'])) ?></span></p><?php endif; ?>
      </details>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<dialog id="profile-dialog"<?= $errors ? ' data-open-now' : '' ?> aria-labelledby="profile-title">
  <form method="post" enctype="multipart/form-data" class="form-grid" data-validate>
    <h2 id="profile-title" class="wide">Edit profile</h2>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <?php include __DIR__ . '/../includes/person_fields.php'; ?>
    <div class="wide form-actions"><button class="button">Save</button><button type="button" class="button button-light" data-close>Close</button></div>
  </form>
</dialog>
<dialog id="message-dialog" aria-labelledby="message-title">
  <form method="post" class="stack" data-validate>
    <h2 id="message-title">Write to the hotel</h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="message">
    <label>Subject <input name="subject" required minlength="3" maxlength="150"></label>
    <label>Message <textarea name="message" rows="5" required minlength="10" maxlength="2000"></textarea></label>
    <div class="form-actions"><button class="button">Send message</button><button type="button" class="button button-light" data-close>Close</button></div>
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
