<?php
/** Proper logout: session variables, session, cookies and the saved token are all removed. */
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && csrf_is_valid()) {
    destroy_session();
    redirect('login.php?logged_out=1');
}
redirect('index.php');
