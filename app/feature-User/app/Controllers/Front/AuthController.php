<?php
declare(strict_types=1);

/**
 * Authentication (WHO is the user) and authorization (WHAT he may do).
 *
 * Static part – used by every controller (and readable by the other Saha+ modules through the session):
 *   AuthController::isAuthenticated()        is someone logged in?
 *   AuthController::requireAuth()            otherwise -> login page
 *   AuthController::requireRole('admin')     otherwise -> 403
 *   AuthController::can('users.manage')      permission check
 * Pages: register, e-mail confirmation, login (password), logout.
 */
final class AuthController extends Controller
{
    /** @return array<string, list<string>> permission => roles allowed (config/permissions.php, shared with the other modules) */
    public static function permissions(): array
    {
        static $rules = null;
        return $rules ??= require __DIR__ . '/../../../config/permissions.php';
    }

    private static ?User $current = null;
    private static bool $loaded = false;

    // ================================================================== SESSION STATE (static)

    /**
     * The logged-in user, RE-READ FROM THE DATABASE on every request:
     * a role change, a block or a deletion applies immediately (the role is never trusted from the session alone).
     */
    public static function currentUser(): ?User
    {
        if (self::$loaded) {
            return self::$current;
        }
        self::$loaded = true;
        $id = $_SESSION['user_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare('SELECT * FROM user WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        $user = $row ? User::fromArray($row) : null;
        if ($user === null || $user->getStatus() !== 'active') {
            self::closeSession();
            Session::start();
            if ($user !== null && $user->getStatus() === 'blocked') {
                Session::flash('error', 'Your account has been blocked. Contact an administrator.');
            }
            return null;
        }
        $_SESSION['user_role'] = $user->getRole();
        return self::$current = $user;
    }

    public static function isAuthenticated(): bool
    {
        return self::currentUser() !== null;
    }

    public static function can(string $permission): bool
    {
        $user = self::currentUser();
        return $user !== null && in_array($user->getRole(), self::permissions()[$permission] ?? [], true);
    }

    /** Not logged in -> login page (then back to the requested page). */
    public static function requireAuth(): User
    {
        $user = self::currentUser();
        if ($user === null) {
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? url('profile');
            Session::flash('info', 'Please log in to continue.');
            redirect(url('login'));
        }
        return $user;
    }

    /** Logged in but with another role -> 403 Forbidden. */
    public static function requireRole(string ...$roles): User
    {
        $user = self::requireAuth();
        if (!in_array($user->getRole(), $roles, true)) {
            self::forbidden($user);
        }
        return $user;
    }

    public static function requirePermission(string $permission): User
    {
        $user = self::requireAuth();
        if (!self::can($permission)) {
            self::forbidden($user);
        }
        return $user;
    }

    /** Login / register pages are only for visitors. */
    public static function requireGuest(): void
    {
        $user = self::currentUser();
        if ($user !== null) {
            redirect(url(self::homeFor($user)));
        }
    }

    /** Admin -> Back Office, everybody else -> Front Office. */
    public static function homeFor(User $user): string
    {
        return $user->getRole() === 'admin' ? 'admin-dashboard' : 'profile';
    }

    /** Opens the session of a user whose password (or face) was just checked. */
    public static function openSession(User $user): void
    {
        session_regenerate_id(true);                // new session id -> no session fixation
        unset($_SESSION['_csrf']);                  // new CSRF token too
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['user_role'] = $user->getRole();  // also read by the other Saha+ modules
        $_SESSION['user_name'] = $user->getFullName();
        $_SESSION['last_activity'] = time();
        Database::getConnexion()->prepare('UPDATE user SET last_login_at = NOW() WHERE id = :id')->execute(['id' => $user->getId()]);
        self::$current = $user;
        self::$loaded = true;
    }

    /** Empties the session, deletes its cookie and destroys it on the server. */
    public static function closeSession(): void
    {
        self::$current = null;
        self::$loaded = true;
        Session::destroy();
    }

    /** After login: the page that was requested (local paths only), otherwise the role's home page. */
    private static function intendedUrl(User $user): string
    {
        $intended = $_SESSION['_intended'] ?? null;
        unset($_SESSION['_intended']);
        if (is_string($intended) && str_starts_with($intended, '/') && !str_starts_with($intended, '//')) {
            return $intended;
        }
        return url(self::homeFor($user));
    }

    public static function forbidden(?User $authUser = null): never
    {
        http_response_code(403);
        require __DIR__ . '/../../Views/errors/403.php';
        exit;
    }

    // ================================================================== REGISTER

    public function register(): void
    {
        self::requireGuest();
        if (!is_post()) {
            $this->render('auth/register', ['title' => 'Create your account', 'recaptchaAction' => 'register',
                'bloodTypes' => Validator::BLOOD_TYPES], 'auth');
            return;
        }
        $this->verifyCsrf();
        $this->verifyRecaptcha('register', url('register'));

        $v = new Validator($_POST);
        $v->required('first_name', 'First name')->name('first_name', 'First name')
          ->required('last_name', 'Last name')->name('last_name', 'Last name')
          ->required('email', 'E-mail')->email('email')
          ->phone('phone')
          ->in('blood_type', Validator::BLOOD_TYPES, 'blood type')
          ->birthDate('birth_date')
          ->required('password', 'Password')->strongPassword('password')
          ->matches('password_confirm', 'password', 'The two passwords do not match.');
        if (($_POST['terms'] ?? '') !== '1') {
            $v->addError('terms', 'You must accept the terms of use.');
        }
        $email = mb_strtolower($v->value('email'));
        $phone = $v->value('phone') === '' ? null : Validator::normalizePhone($v->value('phone'));
        if (!$v->fails() && $this->emailExists($email)) {
            $v->addError('email', 'An account already uses this e-mail. Log in or reset your password.');
        }
        if (!$v->fails() && $phone !== null && $this->phoneExists($phone)) {
            $v->addError('phone', 'This phone number is already used by another account.');
        }
        if ($v->fails()) {
            $this->backWithErrors(url('register'), $v->errors());
        }

        $user = new User();
        $user->setFirstName($v->value('first_name'));
        $user->setLastName($v->value('last_name'));
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setPasswordHash(password_hash((string)$_POST['password'], PASSWORD_DEFAULT));
        $user->setRole('patient');      // forced: the public form can never create a therapist or an admin
        $user->setStatus('pending');    // active once the e-mail is confirmed
        $user->setBloodType($v->value('blood_type') ?: null);
        $user->setBirthDate($v->value('birth_date') ?: null);
        $user->setId($this->insertUser($user));

        $this->logActivity($user->getId(), 'register');
        $this->sendVerificationCode($user);
        redirect(url('verify-email', ['email' => $email]));
    }

    // ================================================================== E-MAIL CONFIRMATION

    public function verifyEmail(): void
    {
        $email = mb_strtolower($this->input('email'));
        if (!is_post()) {
            $this->render('auth/verify_email', ['title' => 'Confirm your e-mail', 'email' => $email,
                'codeTtl' => (int)Config::get('security.code_ttl_minutes')], 'auth');
            return;
        }
        $this->verifyCsrf();
        $back = url('verify-email', ['email' => $email]);
        $v = (new Validator($_POST))->code('code');
        if ($v->fails()) {
            $this->backWithErrors($back, $v->errors());
        }
        $user = $this->findUserByEmail($email);
        if ($user === null || $user->getEmailVerifiedAt() !== null) {
            Session::flash('info', 'This account is already confirmed or does not exist. Try to log in.');
            redirect(url('login'));
        }
        $result = $this->consumeCode($user->getId(), UserToken::EMAIL_VERIFY, $v->value('code'));
        if ($result !== 'ok') {
            $this->backWithErrors($back, ['code' => UserToken::message($result)], UserToken::message($result));
        }
        $this->markEmailVerified($user);
        $this->logActivity($user->getId(), 'email_verified');
        Session::flash('success', 'Your e-mail is confirmed. Welcome to Saha+!');
        self::openSession($this->findUserById($user->getId()));
        redirect(url('profile'));
    }

    public function resendVerification(): void
    {
        $this->verifyCsrf();
        $email = mb_strtolower($this->input('email'));
        $user = $this->findUserByEmail($email);
        if ($user !== null && $user->getEmailVerifiedAt() === null) {
            $wait = $this->codeCooldown($user->getId(), UserToken::EMAIL_VERIFY);
            if ($wait > 0) {
                Session::flash('warning', "Please wait $wait seconds before asking for a new code.");
            } else {
                $this->sendVerificationCode($user);
            }
        } else {
            Session::flash('info', 'If this account still needs confirmation, a new code was sent.');
        }
        redirect(url('verify-email', ['email' => $email]));
    }

    private function sendVerificationCode(User $user): void
    {
        $code = $this->issueCode($user->getId(), UserToken::EMAIL_VERIFY);
        $notifier = new Notifier();
        if ($notifier->emailVerification($user, $code)) {
            Session::flash('success', 'We sent a 6-digit code to ' . $user->getEmail() . '. Check your inbox (and spam folder).');
        } else {
            Session::flash('error', 'The confirmation e-mail could not be sent: ' . $notifier->lastError());
        }
    }

    // ================================================================== LOGIN / LOGOUT

    public function login(): void
    {
        self::requireGuest();
        if (!is_post()) {
            $this->render('auth/login', ['title' => 'Log in', 'recaptchaAction' => 'login'], 'auth');
            return;
        }
        $this->verifyCsrf();
        $this->verifyRecaptcha('login', url('login'));

        $v = new Validator($_POST);
        $v->required('email', 'E-mail')->email('email')->required('password', 'Password');
        if ($v->fails()) {
            $this->backWithErrors(url('login'), $v->errors());
        }
        $email = mb_strtolower($v->value('email'));
        $password = (string)$_POST['password'];

        $locked = $this->lockedMinutes($email);
        if ($locked > 0) {
            Session::keepOldInput($_POST);
            Session::flash('error', "Too many failed attempts. Try again in $locked minute" . ($locked > 1 ? 's' : '') . ' or reset your password.');
            redirect(url('login'));
        }

        $user = $this->findUserByEmail($email);
        // same message whether the e-mail exists or not -> nobody can discover which e-mails have an account
        if ($user === null || !$this->verifyPassword($user, $password)) {
            $this->recordLoginAttempt($email, false);
            $this->logActivity($user?->getId(), 'login_failed', null, 'wrong password');
            $left = $this->remainingTries($email);
            $this->backWithErrors(url('login'), ['password' => 'Incorrect e-mail or password.'],
                'Incorrect e-mail or password.' . ($left > 0 && $left <= 3 ? " $left attempt" . ($left > 1 ? 's' : '') . ' left.' : ''));
        }
        if ($user->getStatus() === 'blocked') {
            Session::flash('error', 'Your account has been blocked. Contact an administrator.');
            redirect(url('login'));
        }
        if ($user->getStatus() === 'pending' || $user->getEmailVerifiedAt() === null) {
            Session::flash('warning', 'Please confirm your e-mail address first.');
            redirect(url('verify-email', ['email' => $user->getEmail()]));
        }

        $this->recordLoginAttempt($email, true);
        if (password_needs_rehash($user->getPasswordHash(), PASSWORD_DEFAULT)) {
            $this->updatePassword($user, $password);    // old hashes are upgraded automatically
        }
        self::openSession($user);
        $this->logActivity($user->getId(), 'login');
        Session::flash('success', 'Welcome back, ' . $user->getFirstName() . '!');
        redirect(self::intendedUrl($user));
    }

    /** Face login (FaceController) ends the same way as a password login. */
    public static function finishLogin(User $user): string
    {
        self::openSession($user);
        return self::intendedUrl($user);
    }

    public function logout(): void
    {
        $this->verifyCsrf();
        $user = self::currentUser();
        if ($user !== null) {
            $this->logActivity($user->getId(), 'logout');
        }
        self::closeSession();
        Session::start();
        Session::flash('success', 'You are logged out. See you soon!');
        redirect(url('login'));
    }
}
