<?php
/**
 * Login page for customers. admin/login.php opens the same page for the hotel team.
 * It has four states: login, forgot password, reset password, change password.
 */
require __DIR__ . '/includes/bootstrap.php';

$page = 'login';
$layout = 'form';
$user = current_user();
$errors = [];
$username = '';
$state = 'login';
$team = $team ?? false;                                   // true on admin/login.php
$login_page = $team ? 'admin/login.php' : 'login.php';

/** Only pages of this project are accepted as the next page. */
$next = (string) ($_POST['next'] ?? $_GET['next'] ?? '');
if (!preg_match('#^(rooms|customer/index)\.php(\?[A-Za-z0-9_=&%.\-]*)?$#', $next)) {
    $next = '';
}

// Which state is it?
$reset_token = (string) ($_POST['reset'] ?? $_GET['reset'] ?? '');
$reset_user = null;
if ($reset_token !== '') {
    $reset_user = query(
        "SELECT * FROM users WHERE password_reset_token_hash = ? AND password_reset_expires_at > ? AND status = 'Active'",
        [hash('sha256', $reset_token), date('Y-m-d H:i:s')]
    )->fetch();
    $state = $reset_user ? 'reset' : 'forgot';
    if (!$reset_user) {
        $errors['email'] = 'This link was already used or is too old. Ask for a new one.';
    }
} elseif ($user && isset($_GET['change'])) {
    $state = 'change';
} elseif ($user) {
    redirect($user['must_change_password'] ? 'login.php?change=1' : home_of($user));
} elseif (isset($_GET['forgot'])) {
    $state = 'forgot';
}

if (is_post()) {
    check_csrf($login_page . ($state === 'change' ? '?change=1' : ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($state === 'login') {
        $username = post('username');
        if ($username === '' || $password === '') {
            $errors['username'] = 'Enter your username and your password.';
        } else {
            $result = attempt_login($username, $password);
            if (isset($result['user']) && $team && !is_team($result['user'])) {
                $result = ['error' => 'This page is for the hotel team. Customers use the customer login.'];
            }
            if (isset($result['user'])) {
                login_user($result['user']);
                if (isset($_POST['remember'])) {
                    create_remember_cookie((int) $result['user']['id']);
                }
                if ($result['user']['must_change_password']) {
                    redirect('login.php?change=1');
                }
                redirect($next !== '' && $result['user']['role'] === 'Customer' ? $next : home_of($result['user']));
            }
            $errors['username'] = $result['error'];
        }
    } elseif ($state === 'forgot') {
        $email = post('email');
        $key = 'forgot|' . client_ip();
        if (!is_email_address($email)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif (!mail_is_ready()) {
            $errors['email'] = 'Email is not set up on this server yet. Please ask the hotel for a new password.';
        } elseif (too_many_attempts($key, 5, 3600)) {
            $errors['email'] = 'You asked several times already. Please try again in one hour.';
        } else {
            add_attempt($key);
            $found = query("SELECT * FROM users WHERE email = ? AND status = 'Active'", [$email])->fetch();
            if ($found) {
                send_password_reset($found);
            }
            // The answer is always the same, so nobody can find out who has an account.
            flash('success', 'If this email has an account, a link was sent to it. It works for 30 minutes.');
            redirect('login.php');
        }
    } else {
        $owner = $state === 'reset' ? $reset_user : $user;
        if ($state === 'change' && !password_verify((string) ($_POST['old_password'] ?? ''), $owner['password_hash'])) {
            $errors['old_password'] = 'The present password is not correct.';
        }
        if ($error = password_error($password)) {
            $errors['password'] = $error;
        } elseif (password_verify($password, $owner['password_hash'])) {
            $errors['password'] = 'Choose a password that is different from the old one.';
        }
        if ($password !== ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'The two passwords are not the same.';
        }
        if (!$errors) {
            save_password((int) $owner['id'], $password);
            if ($state === 'change') {
                login_user(query('SELECT * FROM users WHERE id = ?', [$owner['id']])->fetch());
                flash('success', 'Your password was changed.');
                redirect(home_of($owner));
            }
            flash('success', 'Your new password is saved. Please log in.');
            redirect(login_page_of($owner));
        }
    }
}

// One notice above the login form.
$notice = '';
if (isset($_GET['expired']) || !empty($GLOBALS['session_expired'])) {
    $notice = EXPIRED_TEXT;
} elseif (isset($_GET['inactive']) || !empty($GLOBALS['account_inactive'])) {
    $notice = 'Your account is not active. Please contact the hotel.';
} elseif (isset($_GET['required']) || $next !== '') {
    $notice = 'Please log in first.';
} elseif (isset($_GET['logged_out'])) {
    $notice = 'You are logged out.';
}
$titles = [
    'login' => $team ? 'Hotel team login' : content('login', 'login_title', 'Log in to your account'),
    'forgot' => 'Forgot your password?',
    'reset' => 'Choose a new password',
    'change' => 'Change your password',
];
$page_title = $titles[$state];
include __DIR__ . '/includes/header.php';
?>
<main id="content" class="auth">
  <div class="auth-photo">
    <img src="<?= image_url(content('home', 'hero_image')) ?>" alt="">
    <div>
      <p class="auth-name"><?= e($hotel_name) ?></p>
      <p><?= e(content('global', 'footer_about')) ?></p>
    </div>
  </div>
  <div class="auth-form">
    <?php if ($state === 'login'): ?>
      <nav class="tabs auth-tabs" aria-label="Kind of login">
        <a href="<?= url('login.php') ?>"<?= $team ? '' : ' class="active" aria-current="page"' ?>><?= icon('user') ?>Customer</a>
        <a href="<?= url('admin/login.php') ?>"<?= $team ? ' class="active" aria-current="page"' : '' ?>><?= icon('shield') ?>Hotel team</a>
      </nav>
    <?php endif; ?>
    <h1><?= e($page_title) ?></h1>

    <?php if ($state === 'login'): ?>
      <p class="lead"><?= e($team ? 'For administrators and staff of the hotel.' : content('login', 'login_intro')) ?></p>
      <?php if ($notice && !$errors): ?><p class="notice" role="status"><?= e($notice) ?></p><?php endif; ?>
      <form method="post" action="<?= url($login_page) ?>" class="stack" data-validate>
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <?= isset($errors['username']) ? '<p class="notice notice-error" role="alert">' . e($errors['username']) . '</p>' : '' ?>
        <label>Username <input name="username" required maxlength="30" autocomplete="username" autofocus value="<?= e($username) ?>"></label>
        <label>Password <input type="password" name="password" required maxlength="72" autocomplete="current-password"></label>
        <div class="row-between">
          <label class="check"><input type="checkbox" name="remember" value="1"> Remember me</label>
          <a href="<?= url('login.php?forgot=1') ?>">Forgot password?</a>
        </div>
        <button class="button button-large">Log in</button>
      </form>
      <?php if ($team): ?>
        <p>An administrator creates the accounts of the team.</p>
      <?php else: ?>
        <p>No account yet? <a href="<?= url('register.php') ?>">Sign up</a></p>
      <?php endif; ?>

    <?php elseif ($state === 'forgot'): ?>
      <p class="lead">Write the email address of your account. We will send you a link to choose a new password.</p>
      <form method="post" action="<?= url('login.php?forgot=1') ?>" class="stack" data-validate>
        <?= csrf_field() ?>
        <label>Email <input type="email" name="email" required maxlength="120" autocomplete="email" value="<?= e(post('email')) ?>"><?= field_error($errors, 'email') ?></label>
        <button class="button">Send the link</button>
      </form>
      <p><a href="<?= url('login.php') ?>">Back to login</a></p>

    <?php else: ?>
      <?php if ($state === 'change' && $user['must_change_password']): ?>
        <p class="notice">You are using a temporary password. Please choose your own password to continue.</p>
      <?php endif; ?>
      <form method="post" action="<?= url('login.php' . ($state === 'change' ? '?change=1' : '')) ?>" class="stack" data-validate>
        <?= csrf_field() ?>
        <?php if ($state === 'reset'): ?>
          <input type="hidden" name="reset" value="<?= e($reset_token) ?>">
        <?php else: ?>
          <label>Present password <input type="password" name="old_password" required maxlength="72" autocomplete="current-password"><?= field_error($errors, 'old_password') ?></label>
        <?php endif; ?>
        <label>New password <input type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"><?= field_error($errors, 'password') ?>
          <small class="hint">At least 8 characters with a letter and a number.</small></label>
        <label>Confirm the new password <input type="password" name="confirm_password" required data-same-as="password" autocomplete="new-password"><?= field_error($errors, 'confirm_password') ?></label>
        <button class="button">Save the password</button>
      </form>
      <?php if ($state === 'change' && !$user['must_change_password']): ?><p><a href="<?= url(home_of($user)) ?>">Back to the dashboard</a></p><?php endif; ?>
    <?php endif; ?>
  </div>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
