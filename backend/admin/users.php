<?php
/** Users management: add, view, edit, activate, deactivate and delete accounts. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin');
$errors = [];
$form = null;
$empty = ['id' => 0, 'first_name' => '', 'last_name' => '', 'sex' => '', 'username' => '', 'phone' => '', 'email' => '',
          'profile_picture' => null, 'role' => 'Customer', 'status' => 'Active'];

/**
 * True when this account is the only active administrator.
 * Call it inside a transaction: the administrators are locked until the change is saved.
 */
function is_last_admin(int $id): bool
{
    $admins = query("SELECT id FROM users WHERE role = 'Admin' AND status = 'Active' FOR UPDATE")->fetchAll(PDO::FETCH_COLUMN);
    return count($admins) === 1 && (int) $admins[0] === $id;
}

if (is_post()) {
    check_csrf('admin/users.php');
    $id = (int) post('id');
    $old = $id ? query('SELECT * FROM users WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$old) {
        flash('error', 'The user was not found.');
        redirect('admin/users.php');
    }
    $action = post('action');

    if ($action === 'toggle' && $old) {
        $new_status = $old['status'] === 'Active' ? 'Not Active' : 'Active';
        db()->beginTransaction();
        if ($new_status === 'Not Active' && ($id === (int) $user['id'] || is_last_admin($id))) {
            flash('error', 'You cannot deactivate your own account or the last active administrator.');
        } else {
            query('UPDATE users SET status = ?, remember_token_hash = NULL WHERE id = ?', [$new_status, $id]);
            flash('success', 'The account is now ' . strtolower($new_status) . '.');
        }
        db()->commit();
        redirect('admin/users.php');
    }

    if ($action === 'delete' && $old) {
        db()->beginTransaction();
        if ($id === (int) $user['id'] || is_last_admin($id)) {
            flash('error', 'You cannot delete your own account or the last active administrator.');
        } elseif (query('SELECT 1 FROM bookings WHERE user_id = ? LIMIT 1', [$id])->fetchColumn()) {
            flash('error', 'This customer has bookings, so the history must stay. Deactivate the account instead.');
        } else {
            query('DELETE FROM users WHERE id = ?', [$id]);
            delete_upload($old['profile_picture']);
            flash('success', 'The user was deleted.');
        }
        db()->commit();
        redirect('admin/users.php');
    }

    if ($action === 'write' && $old) { // An email from the hotel to this person
        $subject = post('subject');
        $text = post('text');
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 150 || mb_strlen($text) < 2 || mb_strlen($text) > 2000) {
            flash('error', 'Write a subject and a text.');
        } else {
            $sent = send_mail($old['email'], $old['first_name'] . ' ' . $old['last_name'], $subject,
                mail_layout($subject, '<p>Dear ' . e($old['first_name']) . ',</p><p>' . nl2br(e($text)) . '</p>'), config('hotel_email'));
            flash($sent ? 'success' : 'error', $sent ? 'The email was sent to ' . $old['email'] . '.' : 'The email was not sent. ' . mail_error());
        }
        redirect('admin/users.php?view=' . $id);
    }

    if ($action === 'save') {
        $form = $old ?: $empty;
        foreach (['first_name', 'last_name', 'sex', 'username', 'phone', 'email', 'role', 'status'] as $field) {
            $form[$field] = post($field);
        }
        $password = (string) ($_POST['password'] ?? '');
        $errors = validate_person($form, $id);
        if ($error = validate_username($form['username'], $id)) {
            $errors['username'] = $error;
        }
        if (!in_array($form['role'], USER_ROLES, true)) {
            $errors['role'] = 'Choose a user type.';
        }
        if (!in_array($form['status'], USER_STATUSES, true)) {
            $errors['status'] = 'Choose a status.';
        }
        // A new user needs a password. For an existing user an empty field keeps the old one.
        if ((!$id || $password !== '') && $error = password_error($password)) {
            $errors['password'] = $error;
        }
        if ($error = upload_error('profile_picture')) {
            $errors['profile_picture'] = $error;
        }
        if (!$errors) {
            db()->beginTransaction();
            $loses_admin = $form['role'] !== 'Admin' || $form['status'] !== 'Active';
            if ($id && $loses_admin && $old['role'] === 'Admin' && ($id === (int) $user['id'] || is_last_admin($id))) {
                $errors['role'] = 'Your own account and the last active administrator must stay an active administrator.';
                db()->rollBack();
            } else {
                $picture = save_upload('profile_picture', 'profiles');
                $values = [$form['first_name'], $form['last_name'], $form['sex'], $form['username'], $form['phone'],
                           $form['email'], $form['role'], $form['status'], $picture ?? $form['profile_picture']];
                if ($id) {
                    query('UPDATE users SET first_name = ?, last_name = ?, sex = ?, username = ?, phone = ?, email = ?,
                           role = ?, status = ?, profile_picture = ? WHERE id = ?', array_merge($values, [$id]));
                } else {
                    query('INSERT INTO users (first_name, last_name, sex, username, phone, email, role, status, profile_picture, password_hash)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($values, ['']));
                    $id = (int) db()->lastInsertId();
                }
                if ($password !== '') {
                    save_password($id, $password);
                    // Another person's new password is temporary: they must choose their own.
                    if ($id !== (int) $user['id']) {
                        query('UPDATE users SET must_change_password = 1 WHERE id = ?', [$id]);
                    }
                }
                db()->commit();
                if ($picture && $old) {
                    delete_upload($old['profile_picture']);
                }
                if ($id === (int) $user['id']) {
                    login_user(query('SELECT * FROM users WHERE id = ?', [$id])->fetch());
                }
                flash('success', 'The user was saved.');
                redirect('admin/users.php');
            }
        }
    }
} elseif (isset($_GET['new'])) {
    $form = $empty;
} elseif (isset($_GET['edit'])) {
    $form = query('SELECT * FROM users WHERE id = ?', [(int) get('edit')])->fetch() ?: null;
}

$view = isset($_GET['view']) ? query('SELECT * FROM users WHERE id = ?', [(int) get('view')])->fetch() : null;

$where = 'FROM users WHERE 1 = 1';
$params = [];
if (get('q') !== '') {
    $where .= " AND (CONCAT(first_name, ' ', last_name) LIKE ? OR username LIKE ? OR email LIKE ? OR phone LIKE ?)";
    $params = array_fill(0, 4, like(get('q')));
}
if (in_array(get('role'), USER_ROLES, true)) {
    $where .= ' AND role = ?';
    $params[] = get('role');
}
if (in_array(get('status'), USER_STATUSES, true)) {
    $where .= ' AND status = ?';
    $params[] = get('status');
}
// Password hashes and tokens are never read for this list.
$list = paginate('id, first_name, last_name, sex, username, phone, email, profile_picture, role, status, created_at', $where, $params, 'id DESC');

$page = 'users';
$page_title = 'Users';
$page_intro = 'Administrators, staff and customers.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<?php if ($form): ?>
  <section class="panel">
    <h2><?= $form['id'] ? 'Edit ' . e($form['first_name'] . ' ' . $form['last_name']) : 'Add a user' ?></h2>
    <form method="post" enctype="multipart/form-data" class="form-grid" data-validate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
      <?php include __DIR__ . '/../includes/person_fields.php'; ?>
      <label>Username <input name="username" required minlength="3" maxlength="30" autocomplete="off" value="<?= e($form['username']) ?>"><?= field_error($errors, 'username') ?></label>
      <label><?= $form['id'] ? 'New password (leave empty to keep the old one)' : 'First password' ?>
        <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password"<?= $form['id'] ? '' : ' required' ?>><?= field_error($errors, 'password') ?>
      </label>
      <label>User type <select name="role"><?= options(USER_ROLES, $form['role']) ?></select><?= field_error($errors, 'role') ?>
        <small class="hint">Admin: full access. Staff: dashboard, bookings and the list of rooms. Customer: own bookings.</small></label>
      <label>User status <select name="status"><?= options(USER_STATUSES, $form['status']) ?></select><?= field_error($errors, 'status') ?></label>
      <div class="wide form-actions"><button class="button">Save user</button><a class="button button-light" href="<?= url('admin/users.php') ?>">Close</a></div>
    </form>
  </section>
<?php elseif ($view): ?>
  <section class="panel">
    <h2><?= e($view['first_name'] . ' ' . $view['last_name']) ?> <?= badge($view['role']) ?> <?= badge($view['status']) ?></h2>
    <dl class="facts">
      <?php foreach (['Username' => $view['username'], 'Email' => $view['email'], 'Phone' => $view['phone'], 'Sex' => $view['sex'], 'Registered' => date('d M Y', strtotime($view['created_at']))] as $label => $value): ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($value) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <?php if ($view['role'] === 'Customer'): ?>
      <h3>Bookings</h3>
      <?php $history = booking_history('user_id', (int) $view['id']); include __DIR__ . '/../includes/booking_history.php'; ?>
      <?php if ($letters = query('SELECT subject, status, created_at FROM messages WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$view['id']])->fetchAll()): ?>
        <h3>Messages</h3>
        <?php foreach ($letters as $letter): ?>
          <p><a href="<?= url('admin/website.php?tab=messages') ?>"><?= e($letter['subject']) ?></a>, <?= date('d M Y', strtotime($letter['created_at'])) ?> <?= badge($letter['status']) ?></p>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endif; ?>
    <details class="write-email">
      <summary>Write an email</summary>
      <form method="post" class="stack narrow">
        <?= csrf_field() ?><input type="hidden" name="action" value="write"><input type="hidden" name="id" value="<?= (int) $view['id'] ?>">
        <label>Subject <input name="subject" required minlength="3" maxlength="150"></label>
        <label>Text <textarea name="text" rows="4" required minlength="2" maxlength="2000"></textarea></label>
        <button class="button">Send email</button>
      </form>
    </details>
    <div class="toolbar">
      <?php if ($view['role'] === 'Customer' && $view['status'] === 'Active'): ?><a class="button" href="<?= url('admin/bookings.php?new=1&user=' . $view['id']) ?>">Create booking</a><?php endif; ?>
      <a class="button button-light" href="<?= url('admin/users.php?edit=' . $view['id']) ?>">Edit</a>
      <a class="button button-light" href="<?= url('admin/users.php') ?>">Close</a>
    </div>
  </section>
<?php endif; ?>
<form class="toolbar" method="get">
  <input type="search" name="q" placeholder="Name, username, email or phone" aria-label="Search users" value="<?= e(get('q')) ?>">
  <select name="role" aria-label="User type"><option value="">All types</option><?= options(USER_ROLES, get('role')) ?></select>
  <select name="status" aria-label="Status"><option value="">All statuses</option><?= options(USER_STATUSES, get('status')) ?></select>
  <button class="button button-light">Search</button>
  <a class="button" href="<?= url('admin/users.php?new=1') ?>">Add user</a>
</form>
<div class="table-wrap panel">
  <table>
    <thead><tr><th>ID</th><th>Name</th><th>Username</th><th>Contact</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
      <?php foreach ($list['rows'] as $row): ?>
        <tr>
          <td><?= (int) $row['id'] ?></td>
          <td class="person"><img class="avatar" src="<?= image_url($row['profile_picture'] ?: 'assets/images/person.svg') ?>" alt=""><a href="<?= url('admin/users.php?view=' . $row['id']) ?>"><?= e($row['first_name'] . ' ' . $row['last_name']) ?></a></td>
          <td><?= e($row['username']) ?></td>
          <td><?= e($row['email']) ?><small><?= e($row['phone']) ?></small></td>
          <td><?= badge($row['role']) ?></td>
          <td><?= badge($row['status']) ?></td>
          <td class="actions">
            <a href="<?= url('admin/users.php?edit=' . $row['id']) ?>">Edit</a>
            <?= action_button('toggle', (int) $row['id'], $row['status'] === 'Active' ? 'Deactivate' : 'Activate') ?>
            <?= action_button('delete', (int) $row['id'], 'Delete', 'danger', 'Delete the account ' . $row['username'] . '? This cannot be undone.') ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <?php if (!$list['rows']): ?><p class="empty">No user found.</p><?php endif; ?>
</div>
<?= $list['links'] ?>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
