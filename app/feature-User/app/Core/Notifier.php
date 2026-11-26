<?php
declare(strict_types=1);

/** Builds and sends the e-mails / SMS of the module. Returns true when the message left. */
final class Notifier
{
    private Mailer $mailer;
    private Sms $sms;
    private string $lastError = '';

    public function __construct()
    {
        $this->mailer = new Mailer();
        $this->sms = new Sms();
    }

    public function lastError(): string
    {
        return $this->lastError;
    }

    public function emailVerification(User $user, string $code): bool
    {
        return $this->email($user, 'Confirm your Saha+ account', 'verify', [
            'code' => $code,
            'link' => absolute_url('verify-email', ['email' => $user->getEmail()]),
        ]);
    }

    public function passwordResetEmail(User $user, string $code): bool
    {
        return $this->email($user, 'Your Saha+ password reset code', 'reset', [
            'code' => $code,
            'link' => absolute_url('reset-password', ['email' => $user->getEmail()]),
        ]);
    }

    public function accountCreatedByAdmin(User $user, string $code): bool
    {
        return $this->email($user, 'A Saha+ account was created for you', 'invite', [
            'code' => $code,
            'link' => absolute_url('reset-password', ['email' => $user->getEmail()]),
        ]);
    }

    public function passwordChanged(User $user): bool
    {
        return $this->email($user, 'Your Saha+ password was changed', 'password_changed', [
            'link' => absolute_url('forgot-password'),
        ]);
    }

    public function passwordResetSms(User $user, string $code): bool
    {
        return $this->sendSms($user, "Saha+: your password reset code is $code. It expires in "
            . Config::get('security.code_ttl_minutes') . ' min. Never share it.');
    }

    public function phoneVerificationSms(User $user, string $code): bool
    {
        return $this->sendSms($user, "Saha+: your phone verification code is $code. It expires in "
            . Config::get('security.code_ttl_minutes') . ' min.');
    }

    /** @param array<string, string> $data */
    private function email(User $user, string $subject, string $template, array $data): bool
    {
        $data += ['name' => $user->getFirstName(), 'ttl' => (string)Config::get('security.code_ttl_minutes'), 'appName' => 'Saha+'];
        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/emails/' . $template . '.php';
        $html = (string)ob_get_clean();
        $text = trim(html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</h1>', '</li>'], "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $text = preg_replace("/\n\s*\n+/", "\n\n", $text) ?? $text;

        if ($this->mailer->send($user->getEmail(), $user->getFullName(), $subject, $html, $text)) {
            return true;
        }
        $this->lastError = $this->mailer->lastError();
        return false;
    }

    private function sendSms(User $user, string $message): bool
    {
        if ($user->getPhone() === null) {
            $this->lastError = 'No phone number on this account.';
            return false;
        }
        if ($this->sms->send($user->getPhone(), $message)) {
            return true;
        }
        $this->lastError = $this->sms->lastError();
        return false;
    }
}
