<?php
// send_mail.php — sends Mind Lab emails.
// Uses authenticated SMTP when the server-only mail_config.php exists (never committed),
// otherwise falls back to PHP mail().
//
// mail_config.php (on the server only) defines:
//   MINDLAB_SMTP_HOST, MINDLAB_SMTP_PORT, MINDLAB_SMTP_USER, MINDLAB_SMTP_PASS,
//   MINDLAB_MAIL_FROM_NAME, MINDLAB_MAIL_REPLY_TO

use PHPMailer\PHPMailer\PHPMailer;

if (is_file(__DIR__ . '/mail_config.php')) {
    require_once __DIR__ . '/mail_config.php';
}

function mindlab_send_mail($to, $toName, $subject, $body, $attachment = null, $attachmentName = null) {
    if (defined('MINDLAB_SMTP_USER') && class_exists(PHPMailer::class)) {
        return mindlab_send_smtp($to, $toName, $subject, $body, $attachment, $attachmentName);
    }
    return mindlab_send_phpmail($to, $subject, $body, $attachment, $attachmentName);
}

function mindlab_send_smtp($to, $toName, $subject, $body, $attachment, $attachmentName) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MINDLAB_SMTP_HOST;
        $mail->Port       = (int)MINDLAB_SMTP_PORT;
        $mail->SMTPAuth   = true;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Username   = MINDLAB_SMTP_USER;
        $mail->Password   = MINDLAB_SMTP_PASS;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 20;

        $mail->setFrom(MINDLAB_SMTP_USER, defined('MINDLAB_MAIL_FROM_NAME') ? MINDLAB_MAIL_FROM_NAME : 'Anubandh Life');
        if (defined('MINDLAB_MAIL_REPLY_TO') && MINDLAB_MAIL_REPLY_TO !== '') {
            $mail->addReplyTo(MINDLAB_MAIL_REPLY_TO, 'Anubandh Life');
        }
        $mail->addAddress($to, $toName);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        if ($attachment !== null) {
            $mail->addStringAttachment($attachment, $attachmentName, PHPMailer::ENCODING_BASE64, 'application/pdf');
        }
        return $mail->send();
    } catch (\Throwable $e) {
        error_log('Mind Lab SMTP send failed: ' . $mail->ErrorInfo);
        return false;
    }
}

function mindlab_send_phpmail($to, $subject, $body, $attachment, $attachmentName) {
    $boundary = md5(uniqid('', true));
    $headers  = "From: Anubandh Life <noreply@anubandhlife.org>\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    $message  = "--$boundary\r\n";
    $message .= "Content-Type: text/plain; charset=\"UTF-8\"\r\n";
    $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
    $message .= $body . "\r\n";
    if ($attachment !== null) {
        $message .= "--$boundary\r\n";
        $message .= "Content-Type: application/pdf; name=\"$attachmentName\"\r\n";
        $message .= "Content-Disposition: attachment; filename=\"$attachmentName\"\r\n";
        $message .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $message .= chunk_split(base64_encode($attachment)) . "\r\n";
    }
    $message .= "--$boundary--";
    return mail($to, $subject, $message, $headers);
}
