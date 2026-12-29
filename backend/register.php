<?php
/** User registration. New accounts are always customers; the server decides that. */
require __DIR__ . '/includes/bootstrap.php';

if ($user = current_user()) {
    redirect(home_of($user));
}
$page = 'register';
$layout = 'form';
$page_title = content('register', 'register_title', 'Create your account');
$errors = [];
$form = array_fill_keys(['first_name', 'last_name', 'sex', 'username', 'phone', 'email'], '');

if (is_post()) {
    check_csrf('register.php');
    foreach ($form as $field => $value) {
        $form[$field] = post($field);
    }
    $password = (string) ($_POST['password'] ?? '');
    $errors = validate_person($form);
    if ($error = validate_username($form['username'])) {
        $errors['username'] = $error;
    }
    if ($error = password_error($password)) {
        $errors['password'] = $error;
    }
    if ($password !== ($_POST['confirm_password'] ?? '')) {
        $errors['confirm_password'] = 'The two passwords are not the same.';
    }
    if ($error = upload_error('profile_picture')) {
        $errors['profile_picture'] = $error;
    }
    $key = 'register|' . client_ip();
    if (!$errors && too_many_attempts($key, 10, 3600)) {
        $errors['username'] = 'Too many new accounts from this connection. Please try again later.';
    }
    if (!$errors) {
        $picture = save_upload('profile_picture', 'profiles');
        try {
            query(
                "INSERT INTO users (first_name, last_name, sex, username, password_hash, phone, email, profile_picture, role, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Customer', 'Active')",
                [$form['first_name'], $form['last_name'], $form['sex'], $form['username'],
                 password_hash($password, PASSWORD_DEFAULT), $form['phone'], $form['email'], $picture]
            );
            add_attempt($key);
            flash('success', 'Your account is ready. Please log in.');
            redirect('login.php');
        } catch (PDOException $error) {
            delete_upload($picture);
            if ($error->getCode() !== '23000') {
                throw $error;
            }
            $errors['username'] = 'This username or email was just registered by someone else.';
        }
    }
}
$next_id = (int) query('SELECT COALESCE(MAX(id), 0) + 1 FROM users')->fetchColumn();

include __DIR__ . '/includes/header.php';
?>
<main id="content" class="auth auth-wide">
  <div class="auth-photo">
    <img src="<?= image_url(content('home', 'hero_image')) ?>" alt="">
    <div>
      <p class="auth-name"><?= e($hotel_name) ?></p>
      <p><?= e(content('global', 'footer_about')) ?></p>
    </div>
  </div>
  <div class="auth-form">
    <h1><?= e($page_title) ?></h1>
    <p class="lead"><?= e(content('register', 'register_intro')) ?></p>
    <form method="post" enctype="multipart/form-data" class="form-grid" data-validate>
      <?= csrf_field() ?>
      <h2 class="wide">About you</h2>
      <label>First name
        <input name="first_name" required minlength="2" maxlength="50" autocomplete="given-name" value="<?= e($form['first_name']) ?>"><?= field_error($errors, 'first_name') ?>
      </label>
      <label>Last name
        <input name="last_name" required minlength="2" maxlength="50" autocomplete="family-name" value="<?= e($form['last_name']) ?>"><?= field_error($errors, 'last_name') ?>
      </label>
      <label>Sex
        <select name="sex" required><option value="">Choose</option><?= options(SEXES, $form['sex']) ?></select><?= field_error($errors, 'sex') ?>
      </label>
      <label>Phone
        <input type="tel" name="phone" required maxlength="20" autocomplete="tel" placeholder="+252 61 1234567" value="<?= e($form['phone']) ?>"><?= field_error($errors, 'phone') ?>
      </label>
      <label>Email
        <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e($form['email']) ?>"><?= field_error($errors, 'email') ?>
      </label>
      <label>Profile picture (JPG, PNG or WebP, up to 2 MB)
        <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'profile_picture') ?>
      </label>
      <h2 class="wide">Your login</h2>
      <label>Username
        <input name="username" required minlength="3" maxlength="30" pattern="[A-Za-z][A-Za-z0-9_.]{2,29}" title="3 to 30 letters, numbers, dots or underscores" autocomplete="username" value="<?= e($form['username']) ?>"><?= field_error($errors, 'username') ?>
      </label>
      <label>Password
        <input type="password" name="password" id="password" required minlength="8" maxlength="72" autocomplete="new-password"><?= field_error($errors, 'password') ?>
        <small class="hint">At least 8 characters with a letter and a number.</small>
      </label>
      <label>Confirm password
        <input type="password" name="confirm_password" required data-same-as="password" autocomplete="new-password"><?= field_error($errors, 'confirm_password') ?>
      </label>
      <h2 class="wide">Account</h2>
      <label>User ID
        <input value="<?= $next_id ?> (given automatically)" readonly tabindex="-1">
      </label>
      <label>User type <input value="Customer" readonly tabindex="-1"></label>
      <label>User status <input value="Active" readonly tabindex="-1"></label>
      <div class="wide form-actions">
        <button class="button">Submit</button>
        <button class="button button-light" type="reset">Reset</button>
      </div>
    </form>
    <p>Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
