<?php
declare(strict_types=1);

/** Forgot password (code by e-mail or SMS), reset, and change password when logged in. */
final class PasswordController extends Controller
{
    public function forgot(): void
    {
        AuthController::requireGuest();
        $smsReady = (new Sms())->isConfigured();
        if (!is_post()) {
            $this->render('auth/forgot_password', ['title' => 'Forgot your password?', 'recaptchaAction' => 'forgot', 'smsReady' => $smsReady], 'auth');
            return;
        }
        $this->verifyCsrf();
        $this->verifyRecaptcha('forgot', url('forgot-password'));

        $v = new Validator($_POST);
        $v->required('email', 'E-mail')->email('email')->in('channel', ['email', 'sms'], 'way to receive the code');
        if ($v->fails()) {
            $this->backWithErrors(url('forgot-password'), $v->errors());
        }
        $email = mb_strtolower($v->value('email'));
        $channel = $v->value('channel') === 'sms' && $smsReady ? 'sms' : 'email';
        $user = $this->findUserByEmail($email);

        // The answer is the same whether the account exists or not (no account discovery).
        $message = $channel === 'sms'
            ? 'If an account with a verified phone number matches this e-mail, we sent a code by SMS.'
            : 'If an account matches this e-mail, we sent a 6-digit code to it.';

        if ($user !== null && $user->getStatus() !== 'blocked') {
            $wait = $this->codeCooldown($user->getId(), UserToken::PASSWORD_RESET);
            if ($wait > 0) {
                Session::flash('warning', "Please wait $wait seconds before asking for a new code.");
                redirect(url('reset-password', ['email' => $email]));
            }
            $notifier = new Notifier();
            if ($channel === 'sms') {
                if ($user->getPhone() !== null && $user->getPhoneVerifiedAt() !== null) {
                    $code = $this->issueCode($user->getId(), UserToken::PASSWORD_RESET, 'sms');
                    if (!$notifier->passwordResetSms($user, $code)) {
                        Session::flash('error', 'The SMS could not be sent: ' . $notifier->lastError());
                        redirect(url('forgot-password'));
                    }
                    $message = 'We sent a 6-digit code by SMS to ' . phone_masked($user->getPhone()) . '.';
                }
            } else {
                $code = $this->issueCode($user->getId(), UserToken::PASSWORD_RESET);
                if (!$notifier->passwordResetEmail($user, $code)) {
                    Session::flash('error', 'The e-mail could not be sent: ' . $notifier->lastError());
                    redirect(url('forgot-password'));
                }
            }
        }
        Session::flash('success', $message);
        redirect(url('reset-password', ['email' => $email]));
    }

    public function reset(): void
    {
        $email = mb_strtolower($this->input('email'));
        if (!is_post()) {
            $this->render('auth/reset_password', ['title' => 'Choose a new password', 'email' => $email], 'auth');
            return;
        }
        $this->verifyCsrf();
        $back = url('reset-password', ['email' => $email]);
        $v = new Validator($_POST);
        $v->code('code')->required('password', 'New password')->strongPassword('password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');
        if ($v->fails()) {
            $this->backWithErrors($back, $v->errors());
        }
        $user = $this->findUserByEmail($email);
        $result = $user === null ? 'invalid' : $this->consumeCode($user->getId(), UserToken::PASSWORD_RESET, $v->value('code'));
        if ($result !== 'ok') {
            $this->backWithErrors($back, ['code' => UserToken::message($result)], UserToken::message($result));
        }
        $this->updatePassword($user, (string)$_POST['password']);
        // receiving the code by e-mail proves the address -> an invited/pending account becomes active
        if ($user->getEmailVerifiedAt() === null) {
            $this->markEmailVerified($user);
        }
        $this->logActivity($user->getId(), 'password_reset');
        (new Notifier())->passwordChanged($user);
        Session::flash('success', 'Your password was changed. You can now log in.');
        redirect(url('login'));
    }

    public function change(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        if (!is_post()) {
            $this->render('profile/change_password', ['title' => 'Change password', 'currentPage' => 'account',
                'breadcrumb' => ['My account', 'Change password'], 'smsReady' => (new Sms())->isConfigured()]);
            return;
        }
        $this->verifyCsrf();
        $v = new Validator($_POST);
        $v->required('current_password', 'Current password')
          ->required('password', 'New password')->strongPassword('password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');
        if (!$v->fails() && !$this->verifyPassword($user, (string)$_POST['current_password'])) {
            $v->addError('current_password', 'Your current password is incorrect.');
        }
        if (!$v->fails() && $this->verifyPassword($user, (string)$_POST['password'])) {
            $v->addError('password', 'The new password must be different from the current one.');
        }
        if ($v->fails()) {
            $this->backWithErrors(url('change-password'), $v->errors());
        }
        $this->updatePassword($user, (string)$_POST['password']);
        session_regenerate_id(true);
        $this->logActivity($user->getId(), 'password_changed');
        (new Notifier())->passwordChanged($user);
        Session::flash('success', 'Your password was changed.');
        redirect(url('profile'));
    }
}
