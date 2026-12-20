<?php

namespace App\Services;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

class EmailService
{
    /**
     * Envía un email HTML via SMTP autenticado.
     * Retorna true si se envió, false si falló (loguea el error).
     */
    public static function send(string $to, string $subject, string $htmlBody, ?string $replyTo = null): bool
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = env('email.SMTPHost', 'c2851534.ferozo.com');
            $mail->SMTPAuth   = true;
            $mail->Username   = env('email.SMTPUser', 'hola@acces.com.ar');
            $mail->Password   = env('email.SMTPPass', '');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = (int) env('email.SMTPPort', 465);

            $mail->setFrom(
                env('email.fromEmail', 'hola@acces.com.ar'),
                env('email.fromName',  'Acces')
            );
            $mail->addAddress($to);
            if ($replyTo) {
                $mail->addReplyTo($replyTo);
            }
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;

            $mail->send();
            return true;
        } catch (PHPMailerException $e) {
            log_message('error', '[EmailService] Error enviando a ' . $to . ': ' . $e->getMessage());
            return false;
        }
    }
}
