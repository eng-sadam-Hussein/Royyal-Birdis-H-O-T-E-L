<?php
/**
 * Emails through Gmail with PHPMailer.
 * A failed email never cancels a booking: the result is only written in the booking.
 */
use PHPMailer\PHPMailer\PHPMailer;

/**
 * The Google App Password that the administrator saved in the dashboard (Website Management, Email).
 * It is in its own file, which Git ignores and Apache never shows.
 */
function mail_password_file(): string
{
    return dirname(__DIR__) . '/config/mail.' . (config('app_env') === 'test' ? 'test' : 'local') . '.php';
}

function mail_password(): string
{
    $file = mail_password_file();
    return str_replace(' ', '', (string) (is_file($file) ? require $file : config('mail_password')));
}

/** Save the App Password. An empty text removes it. */
function save_mail_password(string $password): bool
{
    $file = mail_password_file();
    if ($password === '') {
        $done = !is_file($file) || unlink($file);
    } else {
        $done = (bool) file_put_contents($file, "<?php\n// Google App Password, saved from the dashboard. Never share this file.\nreturn " . var_export($password, true) . ";\n", LOCK_EX);
    }
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($file, true);
    }
    return $done;
}

/** Is an App Password filled in on this computer? */
function mail_is_ready(): bool
{
    return config('mail_mode') === 'file'
        || (mail_password() !== '' && is_file(dirname(__DIR__) . '/vendor/autoload.php'));
}

/** Why the last email failed, in plain words. */
function mail_error(?string $technical = null): string
{
    static $text = '';
    if ($technical !== null) {
        $text = $technical === '' ? '' : 'The mail server did not accept the email. Please try again later.';
        if (stripos($technical, 'authenticate') !== false) {
            $text = 'Google did not accept the App Password. Make a new one for ' . config('mail_username') . ' and paste all 16 letters.';
        } elseif (stripos($technical, 'connect') !== false) {
            $text = 'Gmail could not be reached. Check the internet connection and try again.';
        } elseif ($technical === 'example') {
            $text = 'This is an example address (example.com), so nothing was sent.';
        } elseif ($technical === 'setup') {
            $text = 'Email is not set up yet: an administrator does this in Website Management, Email.';
        }
    }
    return $text;
}

/** Send one HTML email. Returns true only when the mail server accepted it. */
function send_mail(string $to, string $name, string $subject, string $html, string $reply_to = ''): bool
{
    static $mail = null;
    mail_error('');
    if (!mail_is_ready()) {
        mail_error('setup');
        error_log('Email not sent: no App Password is set on this computer');
        return false;
    }
    // The automatic tests write emails to a folder instead of sending them.
    if (config('mail_mode') === 'file') {
        $folder = dirname(__DIR__) . '/storage/test-mail';
        @mkdir($folder, 0700, true);
        $data = ['to' => $to, 'subject' => $subject, 'html' => $html, 'reply_to' => $reply_to];
        return (bool) file_put_contents($folder . '/' . sprintf('%.6f', microtime(true)) . '-' . bin2hex(random_bytes(3)) . '.json', json_encode($data));
    }
    // Nobody can receive mail at example.com. Gmail would only send back an error letter.
    if (preg_match('/@example\.(com|org|net)$/i', $to)) {
        mail_error('example');
        return false;
    }
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    try {
        if ($mail === null) { // two emails of one page use the same connection
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = config('mail_host');
            $mail->Port = (int) config('mail_port');
            $mail->SMTPAuth = true;
            $mail->SMTPSecure = config('mail_encryption');
            $mail->SMTPKeepAlive = true;
            $mail->Username = config('mail_username');
            $mail->Timeout = 10;
            $mail->CharSet = 'UTF-8';
        }
        $mail->Password = mail_password();
        $mail->clearAllRecipients();
        $mail->clearReplyTos();
        $mail->clearAttachments();
        $mail->setFrom(config('mail_username'), config('mail_from_name'));
        $mail->addAddress($to, $name);
        if ($reply_to !== '') {
            $mail->addReplyTo($reply_to);
        }
        $logo = project_file('assets/images/logo-email.png');
        if (is_file($logo)) {
            $mail->addEmbeddedImage($logo, 'logo', 'logo.png');
        }
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = trim(html_entity_decode(strip_tags(str_replace(['</tr>', '</p>', '</h1>'], "\n", $html)), ENT_QUOTES));
        $mail->send();
        return true;
    } catch (Throwable $error) {
        $mail = null;
        mail_error($error->getMessage() ?: 'unknown');
        // Only the kind of problem is written, never the password.
        error_log('Email not sent: ' . preg_replace('/\s+/', ' ', $error->getMessage()));
        return false;
    }
}

/** Frame with the hotel colours around the text of an email. */
function mail_layout(string $title, string $body): string
{
    $hotel = e(content('global', 'hotel_name', 'Royyal Birdis Hotel'));
    return '<div style="background:#EFF6FF;padding:24px;font-family:Arial,sans-serif;color:#0F172A">'
        . '<div style="max-width:600px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">'
        . '<div style="background:#0F172A;color:#fff;padding:18px 24px;font-size:20px;font-weight:bold">'
        . '<img src="cid:logo" alt="" width="40" height="40" style="vertical-align:middle;margin-right:12px">' . $hotel . '</div>'
        . '<div style="padding:24px"><h1 style="font-size:20px;margin:0 0 16px">' . e($title) . '</h1>' . $body . '</div>'
        . '<div style="padding:16px 24px;background:#F8FAFC;color:#475569;font-size:12px">' . $hotel . ' | '
        . e(content('global', 'company_email')) . '</div></div></div>';
}

/** Table with all details of a booking. */
function booking_table(array $booking): string
{
    $rows = [
        'Booking reference' => $booking['booking_reference'],
        'Customer' => $booking['customer_name'],
        'Email' => $booking['customer_email'],
        'Phone' => $booking['customer_phone'],
        'Room' => $booking['room_name'] . ' (No. ' . $booking['room_number'] . ')',
        'Check-in' => show_date($booking['check_in']),
        'Check-out' => show_date($booking['check_out']),
        'Guests' => $booking['number_of_guests'],
        'Total nights' => $booking['total_nights'],
        'Price per night' => money($booking['price_per_night']),
        'Total amount' => money($booking['total_price']) . ' (' . $booking['payment_method'] . ')',
        'Status' => $booking['status'],
        'Submitted' => date('d M Y H:i', strtotime($booking['created_at'])),
    ];
    $html = '<table style="width:100%;border-collapse:collapse;font-size:14px">';
    foreach ($rows as $label => $value) {
        $html .= '<tr><td style="padding:8px 0;border-bottom:1px solid #E2E8F0;color:#475569">' . e($label)
            . '</td><td style="padding:8px 0;border-bottom:1px solid #E2E8F0;font-weight:bold">' . e($value) . '</td></tr>';
    }
    return $html . '</table>';
}

/** One email about a booking, to the hotel or to the customer. The answer goes to the other side. */
function mail_about_booking(array $booking, bool $to_hotel, string $subject, string $title, string $text): bool
{
    $hello = $to_hotel ? '' : 'Dear ' . $booking['customer_name'] . ', ';
    $html = mail_layout($title, '<p>' . e($hello . $text) . '</p>' . booking_table($booking));
    $subject .= ' ' . $booking['booking_reference'];
    return $to_hotel
        ? send_mail(config('hotel_email'), config('mail_from_name'), $subject, $html, $booking['customer_email'])
        : send_mail($booking['customer_email'], $booking['customer_name'], $subject, $html, config('hotel_email'));
}

/**
 * Send the emails that belong to the status of a booking and save the result.
 * Pending: hotel and customer. Confirmed: customer.
 * Cancelled: the other side, so the hotel when the customer cancelled, and the customer when the hotel did.
 */
function send_booking_mail(int $booking_id, bool $by_customer = false): bool
{
    $booking = find_booking($booking_id);
    if (!$booking || !in_array($booking['status'], ['Pending', 'Confirmed', 'Cancelled'], true)) {
        return false;
    }
    if ($booking['status'] === 'Pending') {
        $sent = mail_about_booking($booking, true, 'New booking', 'New booking request', 'A customer has sent a new booking. Please approve it in the dashboard.');
        if ($sent) {
            mail_about_booking($booking, false, 'Booking received', 'We received your booking', 'thank you for your booking. We check it and send you a second email when it is confirmed.');
        }
    } elseif ($booking['status'] === 'Confirmed') {
        $sent = mail_about_booking($booking, false, 'Booking confirmed', 'Your booking is confirmed', 'we look forward to your stay. You pay at the hotel.');
    } elseif ($by_customer) {
        $sent = mail_about_booking($booking, true, 'Booking cancelled', 'A customer cancelled a booking', 'The room is free again for these dates.');
    } else {
        $sent = mail_about_booking($booking, false, 'Booking cancelled', 'Your booking was cancelled', 'your booking was cancelled. Please write to us when you have a question or want other dates.');
    }
    query('UPDATE bookings SET email_notification_status = ? WHERE id = ?', [$sent ? 'Sent' : 'Failed', $booking_id]);
    return $sent;
}

/**
 * Save a message to the hotel and email it. Used by the contact page and by the customer dashboard.
 * Returns a list of errors, empty when the message was saved.
 */
function save_message(array $form, ?array $user): array
{
    $errors = validate_message($form);
    $key = 'contact|' . client_ip();
    if (!$errors && too_many_attempts($key, 5, 3600)) {
        $errors['message'] = 'You sent several messages already. Please try again in one hour.';
    }
    if ($errors) {
        return $errors;
    }
    add_attempt($key);
    // A message of a logged-in customer is connected to the account, so the answer is also in the dashboard.
    query(
        'INSERT INTO messages (full_name, email, subject, message, user_id) VALUES (?, ?, ?, ?, ?)',
        [$form['full_name'], $form['email'], $form['subject'], $form['message'], $user && $user['role'] === 'Customer' ? $user['id'] : null]
    );
    send_mail(
        config('hotel_email'),
        config('mail_from_name'),
        'New message: ' . $form['subject'],
        mail_layout('New message from the website', '<p>From ' . e($form['full_name']) . ' (' . e($form['email']) . ')</p><p>' . nl2br(e($form['message'])) . '</p>'),
        $form['email']
    );
    return [];
}

/** Create a reset link that works once, for 30 minutes. Only its hash is saved. */
function send_password_reset(array $user): bool
{
    $token = bin2hex(random_bytes(32));
    query(
        'UPDATE users SET password_reset_token_hash = ?, password_reset_expires_at = ? WHERE id = ?',
        [hash('sha256', $token), date('Y-m-d H:i:s', time() + 1800), $user['id']]
    );
    $link = rtrim(config('app_url'), '/') . '/login.php?reset=' . $token;
    $html = mail_layout('Choose a new password', '<p>Dear ' . e($user['first_name']) . ', use this button to choose a new password. It works for 30 minutes.</p>'
        . '<p><a href="' . e($link) . '" style="display:inline-block;background:#2563EB;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none">Choose a new password</a></p>'
        . '<p style="color:#475569">If you did not ask for this, you can ignore this email.</p>');
    return send_mail($user['email'], $user['first_name'] . ' ' . $user['last_name'], 'Reset your password', $html);
}
