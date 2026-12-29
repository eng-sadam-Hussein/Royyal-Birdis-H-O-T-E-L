<?php /** Personal fields used by the profile window and by user management. Needs $form and $errors. */ ?>
<label>First name
  <input name="first_name" required minlength="2" maxlength="50" value="<?= e($form['first_name']) ?>"><?= field_error($errors, 'first_name') ?>
</label>
<label>Last name
  <input name="last_name" required minlength="2" maxlength="50" value="<?= e($form['last_name']) ?>"><?= field_error($errors, 'last_name') ?>
</label>
<label>Sex
  <select name="sex" required><option value="">Choose</option><?= options(SEXES, $form['sex']) ?></select><?= field_error($errors, 'sex') ?>
</label>
<label>Phone
  <input type="tel" name="phone" required maxlength="20" value="<?= e($form['phone']) ?>"><?= field_error($errors, 'phone') ?>
</label>
<label>Email
  <input type="email" name="email" required maxlength="120" value="<?= e($form['email']) ?>"><?= field_error($errors, 'email') ?>
</label>
<label>Profile picture (up to 2 MB)
  <input type="file" name="profile_picture" accept="image/jpeg,image/png,image/webp"><?= field_error($errors, 'profile_picture') ?>
</label>
