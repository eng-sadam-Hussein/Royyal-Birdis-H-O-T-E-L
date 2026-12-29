<?php
/** Proper logout: session variables, session, cookies and the saved token are all removed. */
require __DIR__ . '/includes/bootstrap.php';

if (is_post() && csrf_is_valid()) {
    $login = login_page_of(current_user());
    destroy_session();
    redirect($login . '?logged_out=1');
}
redirect('index.php');
