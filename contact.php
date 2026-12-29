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
        query('INSERT INTO messages (full_name, email, subject, message) VALUES (?, ?, ?, ?)', array_values($form));
        flash('success', 'Thank you. Your message was sent to the hotel.');
        redirect('contact.php');
    }
}

include __DIR__ . '/includes/header.php';
?>
<div class="wrap page-grid">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <main id="content">
    <h1><?= e($page_title) ?></h1>
    <p class="lead"><?= e(content('contact', 'contact_intro')) ?></p>
    <div class="contact-grid">
      <dl class="contact-facts">
        <dt>Hotel</dt><dd><?= e($hotel_name) ?></dd>
        <dt>Email</dt><dd><a href="mailto:<?= e(content('global', 'company_email')) ?>"><?= e(content('global', 'company_email')) ?></a></dd>
        <dt>Phone</dt><dd><?= e(content('global', 'phone')) ?></dd>
        <dt>Address</dt><dd><?= e(content('global', 'address')) ?></dd>
        <dt>Opening hours</dt><dd><?= e(content('global', 'opening_hours')) ?></dd>
      </dl>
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
    </div>
  </main>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
