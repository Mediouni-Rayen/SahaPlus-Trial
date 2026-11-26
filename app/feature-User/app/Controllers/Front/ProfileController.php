<?php
declare(strict_types=1);

/** "My account": view / edit profile, verify phone by SMS, delete own account. */
final class ProfileController extends Controller
{
    public function show(): void
    {
        $user = AuthController::requirePermission('profile.view');
        $this->render('profile/show', [
            'title' => 'My account', 'currentPage' => 'account', 'breadcrumb' => ['Saha+', 'My account'],
            'user' => $user, 'activity' => $this->latestActivity(8, $user->getId()), 'smsReady' => (new Sms())->isConfigured(),
            // SafeSpace (Record module): patients follow their sessions, therapists / admins review them
            'safeSpaceUrl' => dirname(module_path()) . '/feature-Record/index.php',
            'canReview' => AuthController::can('recordings.review'),
        ]);
    }

    public function edit(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        if (!is_post()) {
            $this->render('profile/edit', [
                'title' => 'Edit profile', 'currentPage' => 'account', 'breadcrumb' => ['My account', 'Edit profile'],
                'user' => $user, 'bloodTypes' => Validator::BLOOD_TYPES, 'smsReady' => (new Sms())->isConfigured(),
            ]);
            return;
        }
        $this->verifyCsrf();
        $v = new Validator($_POST);
        $v->required('first_name', 'First name')->name('first_name', 'First name')
          ->required('last_name', 'Last name')->name('last_name', 'Last name')
          ->phone('phone')->in('blood_type', Validator::BLOOD_TYPES, 'blood type')->birthDate('birth_date');
        $phone = $v->value('phone') === '' ? null : Validator::normalizePhone($v->value('phone'));
        if (!$v->fails() && $phone !== null && $this->phoneExists($phone, $user->getId())) {
            $v->addError('phone', 'This phone number is already used by another account.');
        }
        if ($v->fails()) {
            $this->backWithErrors(url('profile-edit'), $v->errors());
        }
        $phoneChanged = $phone !== $user->getPhone();
        $user->setFirstName($v->value('first_name'));
        $user->setLastName($v->value('last_name'));
        $user->setPhone($phone);
        if ($phoneChanged) {
            $user->setPhoneVerifiedAt(null);        // a new number must be verified again
        }
        $user->setBloodType($v->value('blood_type') ?: null);
        $user->setBirthDate($v->value('birth_date') ?: null);
        $this->updateUser($user);
        $_SESSION['user_name'] = $user->getFullName();
        $this->logActivity($user->getId(), 'profile_updated');
        Session::flash('success', 'Your profile was updated.'
            . ($phone !== null && $phoneChanged && (new Sms())->isConfigured() ? ' Please verify your new phone number.' : ''));
        redirect(url('profile'));
    }

    /** Sends a 6-digit SMS code to the phone of the logged-in user. */
    public function sendPhoneCode(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        $this->verifyCsrf();
        if ($user->getPhone() === null) {
            Session::flash('error', 'Add a phone number to your profile first.');
            redirect(url('profile-edit'));
        }
        if (!(new Sms())->isConfigured()) {
            Session::flash('info', 'SMS verification is not available yet.');
            redirect(url('verify-phone'));
        }
        $wait = $this->codeCooldown($user->getId(), UserToken::PHONE_VERIFY);
        if ($wait > 0) {
            Session::flash('warning', "Please wait $wait seconds before asking for a new code.");
            redirect(url('verify-phone'));
        }
        $code = $this->issueCode($user->getId(), UserToken::PHONE_VERIFY, 'sms');
        $notifier = new Notifier();
        if ($notifier->phoneVerificationSms($user, $code)) {
            Session::flash('success', 'We sent a 6-digit code by SMS to ' . phone_display($user->getPhone()) . '.');
        } else {
            Session::flash('error', 'The SMS could not be sent: ' . $notifier->lastError());
        }
        redirect(url('verify-phone'));
    }

    public function verifyPhone(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        if ($user->getPhone() === null) {
            Session::flash('error', 'Add a phone number to your profile first.');
            redirect(url('profile-edit'));
        }
        if (!is_post()) {
            $this->render('profile/verify_phone', ['title' => 'Verify my phone', 'currentPage' => 'account',
                'breadcrumb' => ['My account', 'Verify phone'], 'user' => $user, 'smsReady' => (new Sms())->isConfigured()]);
            return;
        }
        $this->verifyCsrf();
        $v = (new Validator($_POST))->code('code');
        if ($v->fails()) {
            $this->backWithErrors(url('verify-phone'), $v->errors());
        }
        $result = $this->consumeCode($user->getId(), UserToken::PHONE_VERIFY, $v->value('code'));
        if ($result !== 'ok') {
            $this->backWithErrors(url('verify-phone'), ['code' => UserToken::message($result)], UserToken::message($result));
        }
        $this->markPhoneVerified($user);
        $this->logActivity($user->getId(), 'phone_verified');
        Session::flash('success', 'Your phone number is verified. You can now reset your password by SMS.');
        redirect(url('profile'));
    }

    /** Deleting your own account requires your password (and is refused for the last admin). */
    public function delete(): void
    {
        $user = AuthController::requirePermission('profile.edit');
        $this->verifyCsrf();
        if (!$this->verifyPassword($user, (string)($_POST['password'] ?? ''))) {
            $this->backWithErrors(url('profile'), ['delete_password' => 'Incorrect password.'], 'Incorrect password: your account was not deleted.');
        }
        if ($user->getRole() === 'admin' && $this->countActiveAdmins() <= 1) {
            Session::flash('error', 'You are the last administrator: give the admin role to someone else first.');
            redirect(url('profile'));
        }
        $this->logActivity(null, 'account_deleted', null, $user->getEmail());
        $this->deleteUser($user);
        AuthController::closeSession();
        Session::start();
        Session::flash('success', 'Your account and your data were deleted.');
        redirect(url('login'));
    }
}
