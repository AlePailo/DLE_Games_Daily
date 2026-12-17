<?php declare(strict_types = 1);

namespace App\Core;

use PHPMailer\PHPMailer\PHPMailer;

class Mailer {
    private PHPMailer $mailer;

    public function __construct()
    {
        $this->mailer = new PHPMailer(true);
        $this->mailer->isSMTP();
        $this->mailer->Host       = $_ENV['MAIL_HOST'];
        $this->mailer->SMTPAuth   = true;
        $this->mailer->Username   = $_ENV['MAIL_USERNAME'];
        $this->mailer->Password   = $_ENV['MAIL_PASSWORD'];
        $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $this->mailer->Port       = (int) $_ENV['MAIL_PORT'];
        $this->mailer->CharSet    = 'UTF-8';
        $this->mailer->setFrom($_ENV['MAIL_FROM'], $_ENV['MAIL_FROM_NAME']);
    }

    public function sendVerification(string $toEmail, string $rawToken) : void {
        $link = $this->buildLink('verify', $rawToken);

        $this->mailer->clearAddresses();
        $this->mailer->addAddress($toEmail);
        $this->mailer->isHTML(true);
        $this->mailer->Subject = 'Verify your account - DLE Games Daily';
        $this->mailer->Body = "<h2>Welcome to DLE Games Daily!</h2>
            <p>Click the link to verify your account:</p>
            <p><a href='{$link}'>{$link}</a></p>
            <p>Link will expire 24 hours after verification email sending.</p>
        ";
        $this->mailer->AltBody = "Verify your account: {$link}";

        $this->mailer->send();
    }

    public function sendPasswordReset(string $toEmail, string $rawToken) : void {
        $link = $this->buildLink('reset-password', $rawToken);

        $this->mailer->clearAddresses();
        $this->mailer->addAddress($toEmail);
        $this->mailer->isHTML(true);
        $this->mailer->Subject = 'Reset your password - DLE Games Daily';
        $this->mailer->Body = "<h2>Password reset</h2>
            <p>Click the link to choose a new password:</p>
            <p><a href='{$link}'>{$link}</a></p>
            <p>The link expires in 1 hour. If you did not request it, you can ignore this email.</p>
        ";
        $this->mailer->AltBody = "Reset your password: {$link}";

        $this->mailer->send();
    }

    public function sendPasswordChanged(string $toEmail) : void {
        $link = sprintf('%s%s/forgot-password', rtrim($_ENV['APP_URL'], '/'), BASE_URL);

        $this->mailer->clearAddresses();
        $this->mailer->addAddress($toEmail);
        $this->mailer->isHTML(true);
        $this->mailer->Subject = 'Your password was changed - DLE Games Daily';
        $this->mailer->Body = "<h2>Password changed</h2>
            <p>The password of your account was just changed.</p>
            <p>If it was you, no action is needed. If it wasn't you, <a href='{$link}'>reset your password</a> right away.</p>
        ";
        $this->mailer->AltBody = "Your password was changed. If it wasn't you, reset it here: {$link}";

        $this->mailer->send();
    }

    private function buildLink(string $path, string $rawToken) : string {
        $link = sprintf('%s%s/%s?token=%s', rtrim($_ENV['APP_URL'], '/'), BASE_URL, $path, urlencode($rawToken));

        // Link contains the token, logs show it only in development
        if(($_ENV['APP_ENV'] ?? 'production') === 'development') {
            error_log($path . ' link: ' . $link);
        }

        return $link;
    }
}