<?php
/**
 * Emails through Gmail with PHPMailer.
 * A failed email never cancels a booking: the result is only written in the booking.
 */
use PHPMailer\PHPMailer\PHPMailer;

/** Is a Google App Password filled in on this computer? */
function mail_is_ready(): bool
{
    return config('mail_mode') === 'file'
        || (config('mail_password') !== '' && is_file(dirname(__DIR__) . '/vendor/autoload.php'));
}

/** Send one HTML email. Returns true only when the mail server accepted it. */
function send_mail(string $to, string $name, string $subject, string $html, string $reply_to = ''): bool
{
    if (!mail_is_ready()) {
        error_log('Email not sent: no App Password is set on this computer');
        return false;
    }
    // The automatic tests write emails to a folder instead of sending them.
    if (config('mail_mode') === 'file') {
        $folder = dirname(__DIR__) . '/storage/test-mail';
        @mkdir($folder, 0700, true);
        $data = ['to' => $to, 'subject' => $subject, 'html' => $html, 'reply_to' => $reply_to];
        return (bool) file_put_contents($folder . '/' . microtime(true) . '-' . bin2hex(random_bytes(3)) . '.json', json_encode($data));
    }
    require_once dirname(__DIR__) . '/vendor/autoload.php';
    try {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = config('mail_host');
        $mail->Port = (int) config('mail_port');
        $mail->SMTPAuth = true;
        $mail->SMTPSecure = config('mail_encryption');
        $mail->Username = config('mail_username');
        $mail->Password = str_replace(' ', '', config('mail_password'));
        $mail->Timeout = 15;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom(config('mail_username'), config('mail_from_name'));
        $mail->addAddress($to, $name);
        if ($reply_to !== '') {
            $mail->addReplyTo($reply_to);
        }
        $logo = dirname(__DIR__) . '/assets/images/logo-email.png';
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

/**
 * Send the email that belongs to the status of a booking and save the result:
 * Pending = message to the hotel, Confirmed = message to the customer.
 */
function send_booking_mail(int $booking_id): bool
{
    $booking = find_booking($booking_id);
    if (!$booking || !in_array($booking['status'], ['Pending', 'Confirmed'], true)) {
        return false;
    }
    if ($booking['status'] === 'Pending') {
        $html = mail_layout('New booking request', '<p>A customer has sent a new booking. Please review it in the dashboard.</p>' . booking_table($booking));
        $sent = send_mail(config('hotel_email'), config('mail_from_name'), 'New booking ' . $booking['booking_reference'], $html, $booking['customer_email']);
    } else {
        $html = mail_layout('Your booking is confirmed', '<p>Dear ' . e($booking['customer_name']) . ', we look forward to your stay. You pay at the hotel.</p>' . booking_table($booking));
        $sent = send_mail($booking['customer_email'], $booking['customer_name'], 'Booking confirmed ' . $booking['booking_reference'], $html);
    }
    query('UPDATE bookings SET email_notification_status = ? WHERE id = ?', [$sent ? 'Sent' : 'Failed', $booking_id]);
    return $sent;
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
