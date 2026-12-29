<?php
/** Website management: texts, pictures, facilities and contact messages in one page with tabs. */
require __DIR__ . '/../includes/bootstrap.php';

$user = require_role('Admin');
$tabs = ['texts' => 'Texts', 'pictures' => 'Logo and pictures', 'facilities' => 'Facilities', 'messages' => 'Contact messages', 'email' => 'Email'];
$tab = isset($tabs[get('tab')]) ? get('tab') : 'texts';
$back = 'admin/website.php?tab=' . $tab;

if (is_post()) {
    check_csrf($back);
    $id = (int) post('id');
    $value = post('content_value');

    switch (post('action')) {
        case 'save_texts': // UPDATE all changed texts of one group
            $values = is_array($_POST['texts'] ?? null) ? $_POST['texts'] : [];
            $bad = 0;
            foreach ($values as $text_id => $text) {
                $text = is_string($text) ? trim($text) : '';
                if ($text === '' || mb_strlen($text) > 2000) {
                    $bad++;
                    continue;
                }
                query("UPDATE website_content SET content_value = ? WHERE id = ? AND content_type IN ('text', 'textarea')", [$text, (int) $text_id]);
            }
            flash($bad ? 'warning' : 'success', $bad ? "Saved, but $bad empty or too long text(s) kept the old value." : 'The texts were saved.');
            break;

        case 'save_picture':
            $row = query("SELECT * FROM website_content WHERE id = ? AND content_type = 'image'", [$id])->fetch();
            $error = !$row || !has_upload('picture') ? 'Choose a picture first.' : upload_error('picture');
            if ($error) {
                flash('error', $error);
                break;
            }
            $path = save_upload('picture', 'site');
            query('UPDATE website_content SET content_value = ? WHERE id = ?', [$path, $id]);
            delete_upload($row['content_value']);
            flash('success', 'The picture was changed.');
            break;

        case 'add_facility': // INSERT
            if ($value === '' || mb_strlen($value) > 100) {
                flash('error', 'Write a facility with 1 to 100 characters.');
                break;
            }
            $order = (int) query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM website_content WHERE content_type = 'facility'")->fetchColumn();
            query(
                "INSERT INTO website_content (page_name, section_name, content_key, content_value, content_type, sort_order)
                 VALUES ('home', 'facilities', ?, ?, 'facility', ?)",
                ['facility_' . bin2hex(random_bytes(5)), $value, $order]
            );
            flash('success', 'The facility was added.');
            break;

        case 'save_facility':
            if ($value === '' || mb_strlen($value) > 100 || !in_array(post('status'), ['Active', 'Inactive'], true)) {
                flash('error', 'Write a facility with 1 to 100 characters.');
                break;
            }
            query("UPDATE website_content SET content_value = ?, status = ? WHERE id = ? AND content_type = 'facility'", [$value, post('status'), $id]);
            flash('success', 'The facility was saved.');
            break;

        case 'delete_facility': // DELETE
            query("DELETE FROM website_content WHERE id = ? AND content_type = 'facility'", [$id]);
            flash('success', 'The facility was deleted.');
            break;

        case 'read_message':
            query("UPDATE messages SET status = IF(status = 'New', 'Read', IF(status = 'Read', 'New', status)) WHERE id = ?", [$id]);
            break;

        case 'reply_message':
            $message = query('SELECT * FROM messages WHERE id = ?', [$id])->fetch();
            $reply = post('admin_reply');
            if (!$message || mb_strlen($reply) < 2 || mb_strlen($reply) > 2000) {
                flash('error', 'Write a reply with 2 to 2000 characters.');
                break;
            }
            query("UPDATE messages SET admin_reply = ?, status = 'Replied' WHERE id = ?", [$reply, $id]);
            $sent = send_mail(
                $message['email'],
                $message['full_name'],
                'Re: ' . $message['subject'],
                mail_layout('Answer to your message', '<p>Dear ' . e($message['full_name']) . ',</p><p>' . nl2br(e($reply)) . '</p><p style="color:#475569">Your message: ' . nl2br(e($message['message'])) . '</p>')
            );
            flash($sent ? 'success' : 'warning', $sent ? 'The reply was sent by email.' : 'The reply was saved, but not emailed. ' . mail_error());
            break;

        case 'save_email': // The password is kept only when Gmail accepts it
            $password = preg_replace('/\s+/', '', (string) ($_POST['app_password'] ?? ''));
            if (!preg_match('/^[a-z]{16}$/i', $password)) {
                flash('error', 'An App Password has 16 letters. Copy it again from the Google page.');
                break;
            }
            $old_password = is_file(mail_password_file()) ? mail_password() : '';
            if (!save_mail_password($password)) {
                flash('error', 'The password could not be saved on this computer.');
                break;
            }
            // no break: a test email follows at once
        case 'test_email':
            $sent = send_mail(config('hotel_email'), config('mail_from_name'), 'Test email from the website',
                mail_layout('Email works', '<p>This test was sent from the dashboard on ' . date('d M Y H:i') . '. Booking emails are sent the same way.</p>'));
            if (!$sent && isset($old_password)) {
                save_mail_password($old_password);
            }
            flash($sent ? 'success' : 'error', $sent ? 'Gmail accepted the test email. Look in the inbox of ' . config('hotel_email') . '.' : mail_error());
            break;

        case 'remove_email':
            save_mail_password('');
            flash('success', 'The App Password was removed from this computer.');
            break;

        case 'delete_message':
            query('DELETE FROM messages WHERE id = ?', [$id]);
            flash('success', 'The message was deleted.');
            break;
    }
    redirect(post('back') === 'dashboard' ? 'admin/index.php' : $back);
}

$labels = ['global' => 'All pages', 'home' => 'Home', 'rooms' => 'Rooms', 'contact' => 'Contact Us', 'login' => 'Login', 'register' => 'Register'];
$page = $tab === 'messages' ? 'messages' : 'website';
$page_title = $tab === 'messages' ? 'Messages' : 'Website Management';
$page_intro = $tab === 'messages' ? 'Read what guests write and answer them.' : 'Everything visitors read and see on the public website.';
include __DIR__ . '/../includes/dashboard_header.php';
?>
<nav class="tabs" aria-label="Website sections">
  <?php foreach ($tabs as $name => $label): ?>
    <a href="<?= url('admin/website.php?tab=' . $name) ?>"<?= $tab === $name ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'texts'): ?>
  <?php
  $groups = [];
  foreach (query("SELECT * FROM website_content WHERE content_type IN ('text', 'textarea') ORDER BY FIELD(page_name, 'global', 'home', 'rooms', 'contact', 'login', 'register'), section_name, sort_order") as $row) {
      $groups[$row['page_name']][] = $row;
  }
  ?>
  <?php foreach ($groups as $group => $rows): ?>
    <details class="panel"<?= $group === 'global' ? ' open' : '' ?>>
      <summary><?= e($labels[$group] ?? $group) ?></summary>
      <form method="post" class="form-grid" data-validate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save_texts">
        <?php foreach ($rows as $row): ?>
          <label<?= $row['content_type'] === 'textarea' ? ' class="wide"' : '' ?>><?= e(ucfirst(str_replace('_', ' ', preg_replace('/^nav_/', 'menu_', $row['content_key'])))) ?>
            <?php if ($row['content_type'] === 'textarea'): ?>
              <textarea name="texts[<?= (int) $row['id'] ?>]" rows="3" required maxlength="2000"><?= e($row['content_value']) ?></textarea>
            <?php else: ?>
              <input name="texts[<?= (int) $row['id'] ?>]" required maxlength="2000" value="<?= e($row['content_value']) ?>">
            <?php endif; ?>
          </label>
        <?php endforeach; ?>
        <button class="button">Save texts</button>
      </form>
    </details>
  <?php endforeach; ?>

<?php elseif ($tab === 'pictures'): ?>
  <?php foreach (query("SELECT * FROM website_content WHERE content_type = 'image' ORDER BY page_name, sort_order") as $row): ?>
    <section class="panel">
      <h2><?= $row['content_key'] === 'logo' ? 'Logo' : 'Home page picture' ?></h2>
      <img class="preview" src="<?= image_url($row['content_value']) ?>" alt="Present picture">
      <form method="post" enctype="multipart/form-data" class="toolbar">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_picture"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <input type="file" name="picture" required accept="image/jpeg,image/png,image/webp" aria-label="New picture">
        <button class="button">Change picture</button>
      </form>
      <p class="hint">JPG, PNG or WebP, up to 2 MB.</p>
    </section>
  <?php endforeach; ?>

<?php elseif ($tab === 'facilities'): ?>
  <section class="panel">
    <form method="post" class="toolbar">
      <?= csrf_field() ?><input type="hidden" name="action" value="add_facility">
      <input name="content_value" required maxlength="100" placeholder="New facility, for example Swimming pool" aria-label="New facility">
      <button class="button">Add facility</button>
    </form>
    <?php foreach (query("SELECT * FROM website_content WHERE content_type = 'facility' ORDER BY sort_order, id") as $row): ?>
      <div class="line">
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="save_facility"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
          <input name="content_value" required maxlength="100" aria-label="Facility" value="<?= e($row['content_value']) ?>">
          <select name="status" aria-label="Status"><?= options(['Active', 'Inactive'], $row['status']) ?></select>
          <button class="button button-light">Save</button>
        </form>
        <?= action_button('delete_facility', (int) $row['id'], 'Delete', 'danger', 'Delete this facility?') ?>
      </div>
    <?php endforeach; ?>
  </section>

<?php elseif ($tab === 'email'): ?>
  <?php $ready = mail_is_ready(); ?>
  <section class="panel">
    <h2>Gmail <?= $ready ? badge('Ready') : badge('Not set up') ?></h2>
    <p class="lead">The website sends booking, answer and password emails from <strong><?= e(config('mail_username')) ?></strong>.</p>
    <?php if ($ready): ?>
      <div class="toolbar">
        <?= action_button('test_email', 0, 'Send a test email', 'button') ?>
        <?= action_button('remove_email', 0, 'Remove the password', 'button button-light', 'Remove the App Password? The website then sends no emails.') ?>
      </div>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h2><?= $ready ? 'Use another App Password' : 'Set up Gmail' ?></h2>
    <ol class="setup-steps">
      <li>Turn on <a href="https://myaccount.google.com/signinoptions/twosv" target="_blank" rel="noopener">2-Step Verification</a> for <?= e(config('mail_username')) ?>.</li>
      <li>Open <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener">App passwords</a>, write the name "Hotel" and choose Create.</li>
      <li>Copy the 16 letters, paste them here and save. A test email is sent to <?= e(config('hotel_email')) ?>.</li>
    </ol>
    <form method="post" class="stack narrow">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_email">
      <label>Google App Password
        <input type="password" name="app_password" required maxlength="40" autocomplete="off" spellcheck="false">
        <small class="hint">Not your normal Gmail password. It stays in a private file on this computer and never goes to GitHub.</small>
      </label>
      <button class="button">Save and send a test email</button>
    </form>
  </section>

<?php else: ?>
  <?php $list = paginate('*', 'FROM messages', [], "FIELD(status, 'New', 'Read', 'Replied'), created_at DESC", 10); ?>
  <?php foreach ($list['rows'] as $row): ?>
    <article class="panel">
      <h2><?= e($row['subject']) ?> <?= badge($row['status']) ?></h2>
      <p class="hint"><?php if ($row['user_id']): ?><a href="<?= url('admin/users.php?view=' . $row['user_id']) ?>"><?= e($row['full_name']) ?></a><?php else: ?><?= e($row['full_name']) ?><?php endif; ?>, <a href="mailto:<?= e($row['email']) ?>"><?= e($row['email']) ?></a>, <?= date('d M Y H:i', strtotime($row['created_at'])) ?></p>
      <p><?= nl2br(e($row['message'])) ?></p>
      <form method="post" class="stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="reply_message"><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <label>Your reply <textarea name="admin_reply" rows="3" required minlength="2" maxlength="2000"><?= e($row['admin_reply']) ?></textarea></label>
        <button class="button button-green">Send reply</button>
      </form>
      <div class="toolbar">
        <?php if ($row['status'] !== 'Replied'): ?><?= action_button('read_message', (int) $row['id'], $row['status'] === 'New' ? 'Mark as read' : 'Mark as new') ?><?php endif; ?>
        <?= action_button('delete_message', (int) $row['id'], 'Delete', 'danger', 'Delete this message? This cannot be undone.') ?>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (!$list['rows']): ?><p class="empty">No messages yet.</p><?php endif; ?>
  <?= $list['links'] ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/dashboard_footer.php'; ?>
