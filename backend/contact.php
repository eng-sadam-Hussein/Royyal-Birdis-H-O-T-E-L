<?php
/** Contact page. Messages are saved in the table "messages". */
require __DIR__ . '/includes/bootstrap.php';

$page = 'contact';
$page_title = content('contact', 'contact_title', 'Contact us');
$user = current_user();
$errors = [];
$form = [
    'full_name' => $user ? $user['first_name'] . ' ' . $user['last_name'] : '',
    'email' => $user['email'] ?? '',
    'subject' => '',
    'message' => '',
];

if (is_post()) {
    check_csrf('contact.php');
    foreach ($form as $field => $value) {
        $form[$field] = post($field);
    }
    $errors = validate_message($form);
    $key = 'contact|' . client_ip();
    if (!$errors && too_many_attempts($key, 5, 3600)) {
        $errors['message'] = 'You sent several messages already. Please try again in one hour.';
    }
    if (!$errors) {
        add_attempt($key);
        // A message of a logged-in customer is connected to the account, so the answer is also in the dashboard.
        $customer_id = $user && $user['role'] === 'Customer' ? $user['id'] : null;
        query('INSERT INTO messages (full_name, email, subject, message, user_id) VALUES (?, ?, ?, ?, ?)', array_merge(array_values($form), [$customer_id]));
        send_mail(
            config('hotel_email'),
            config('mail_from_name'),
            'New message: ' . $form['subject'],
            mail_layout('New message from the website', '<p>From ' . e($form['full_name']) . ' (' . e($form['email']) . ')</p><p>' . nl2br(e($form['message'])) . '</p>'),
            $form['email']
        );
        flash('success', 'Thank you. Your message was sent to the hotel.');
        redirect('contact.php');
    }
}

include __DIR__ . '/includes/header.php';
?>
<main id="content">
<header class="page-head">
  <div class="wrap">
    <h1><?= e($page_title) ?></h1>
    <p class="lead"><?= e(content('contact', 'contact_intro')) ?></p>
  </div>
</header>
<div class="wrap page-grid">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="page-main">
    <dl class="contact-facts">
      <div><?= icon('phone') ?><dt>Phone</dt><dd><?= e(content('global', 'phone')) ?></dd></div>
      <div><?= icon('mail') ?><dt>Email</dt><dd><a href="mailto:<?= e(content('global', 'company_email')) ?>"><?= e(content('global', 'company_email')) ?></a></dd></div>
      <div><?= icon('pin') ?><dt>Address</dt><dd><?= e($hotel_name) ?>, <?= e(content('global', 'address')) ?></dd></div>
      <div><?= icon('clock') ?><dt>Opening hours</dt><dd><?= e(content('global', 'opening_hours')) ?></dd></div>
    </dl>
    <section class="panel form-panel">
      <h2>Send us a message</h2>
      <form method="post" class="form-grid" data-validate>
        <?= csrf_field() ?>
        <label>Full name
          <input name="full_name" required minlength="2" maxlength="50" autocomplete="name" value="<?= e($form['full_name']) ?>"><?= field_error($errors, 'full_name') ?>
        </label>
        <label>Email
          <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e($form['email']) ?>"><?= field_error($errors, 'email') ?>
        </label>
        <label class="wide">Subject
          <input name="subject" required minlength="3" maxlength="150" value="<?= e($form['subject']) ?>"><?= field_error($errors, 'subject') ?>
        </label>
        <label class="wide">Message
          <textarea name="message" rows="6" required minlength="10" maxlength="2000"><?= e($form['message']) ?></textarea><?= field_error($errors, 'message') ?>
        </label>
        <button class="button">Send Message</button>
      </form>
    </section>
  </div>
</div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
