<?php

add_action('phpmailer_init', function ($mail) {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->Port = 587;
    $mail->SMTPSecure = 'tls';
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASSWORD;
});
