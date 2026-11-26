<?php
declare(strict_types=1);

/**
 * Parent of every controller.
 *
 * MVC rule of the workshop: the CONTROLLERS contain all the logic (SQL, hashing,
 * sessions, CSRF, roles); the Models only hold data; the Views only display.
 * This class holds what every controller needs:
 *   - render()      : puts a view inside a layout (auth / front / back)
 *   - verifyCsrf()  : anti-CSRF check of POST forms
 *   - data access   : the SQL shared by several controllers (users, codes, activity log, login attempts)
 */
abstract class Controller
{
    protected PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ================================================================== DISPLAY

    /** @param array<string, mixed> $data */
    protected function render(string $view, array $data = [], string $layout = 'front'): void
    {
        $GLOBALS['_old_input'] = Session::takeOldInput();
        $GLOBALS['_errors'] = Session::takeErrors();
        $flashes = Session::takeFlashes();
        $authUser = AuthController::currentUser();
        $canBackOffice = AuthController::can('backoffice.access');

        $data += ['title' => 'Saha+', 'currentPage' => '', 'stylesheets' => [], 'scripts' => []];
        $data['stylesheets'] = array_merge(['assets/css/user.css'], $data['stylesheets']);
        $data['scripts'] = array_merge(['assets/js/validation.js'], $data['scripts']);
        if (Recaptcha::isEnabled() && !empty($data['recaptchaAction'])) {
            $data['scripts'][] = 'assets/js/recaptcha.js';
        }
        extract($data, EXTR_SKIP);

        ob_start();
        require __DIR__ . '/../Views/partials/flashes.php';
        require __DIR__ . '/../Views/pages/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../Views/layouts/' . $layout . '.php';
    }

    /** Stops the request if the CSRF token of a POST form is missing or wrong. */
    protected function verifyCsrf(): void
    {
        if (!Csrf::isValid($_POST['_csrf'] ?? null)) {
            Session::flash('error', 'Your session expired or the form was sent twice. Please try again.');
            redirect($_SERVER['HTTP_REFERER'] ?? url('login'));
        }
    }

    /** Back to the form with the errors and the values that were typed. @param array<string, string> $errors */
    protected function backWithErrors(string $to, array $errors, ?string $message = null): never
    {
        Session::keepErrors($errors);
        Session::keepOldInput($_POST);
        Session::flash('error', $message ?? 'Please correct the highlighted fields.');
        redirect($to);
    }

    /** Checks Google reCAPTCHA v3 for a form; on failure goes back to the form. */
    protected function verifyRecaptcha(string $action, string $backTo): void
    {
        $recaptcha = new Recaptcha();
        if (!$recaptcha->verify($_POST['recaptcha_token'] ?? null, $action)) {
            Session::keepOldInput($_POST);
            Session::flash('error', $recaptcha->lastError());
            redirect($backTo);
        }
    }

    /** @param array<string, mixed> $payload */
    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    protected function input(string $key): string
    {
        $value = $_POST[$key] ?? $_GET[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    // ================================================================== DATA ACCESS – users
    // Every query is a prepared statement: user input is always sent as DATA, never as SQL code.

    protected function findUserById(int $id): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM user WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    protected function findUserByEmail(string $email): ?User
    {
        $stmt = $this->db->prepare('SELECT * FROM user WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => mb_strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ? User::fromArray($row) : null;
    }

    protected function emailExists(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM user WHERE email = :email AND id <> :id');
        $stmt->execute(['email' => mb_strtolower(trim($email)), 'id' => $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    protected function phoneExists(string $phone, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM user WHERE phone = :phone AND id <> :id');
        $stmt->execute(['phone' => $phone, 'id' => $exceptId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** Inserts a new account. The password must already be hashed with password_hash(). Returns the new id. */
    protected function insertUser(User $user): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO user (first_name, last_name, email, phone, password_hash, role, status, blood_type, birth_date, email_verified_at)
             VALUES (:first_name, :last_name, :email, :phone, :password_hash, :role, :status, :blood_type, :birth_date, :email_verified_at)'
        );
        $stmt->execute([
            'first_name' => $user->getFirstName(), 'last_name' => $user->getLastName(), 'email' => $user->getEmail(),
            'phone' => $user->getPhone(), 'password_hash' => $user->getPasswordHash(), 'role' => $user->getRole(),
            'status' => $user->getStatus(), 'blood_type' => $user->getBloodType(), 'birth_date' => $user->getBirthDate(),
            'email_verified_at' => $user->getEmailVerifiedAt(),
        ]);
        return (int)$this->db->lastInsertId();
    }

    /** Saves the profile fields and the account fields of a User object (after its setters were called). */
    protected function updateUser(User $user): void
    {
        $stmt = $this->db->prepare(
            'UPDATE user SET first_name = :first_name, last_name = :last_name, email = :email, phone = :phone,
                    role = :role, status = :status, blood_type = :blood_type, birth_date = :birth_date,
                    email_verified_at = :email_verified_at, phone_verified_at = :phone_verified_at
             WHERE id = :id'
        );
        $stmt->execute([
            'first_name' => $user->getFirstName(), 'last_name' => $user->getLastName(), 'email' => $user->getEmail(),
            'phone' => $user->getPhone(), 'role' => $user->getRole(), 'status' => $user->getStatus(),
            'blood_type' => $user->getBloodType(), 'birth_date' => $user->getBirthDate(),
            'email_verified_at' => $user->getEmailVerifiedAt(), 'phone_verified_at' => $user->getPhoneVerifiedAt(),
            'id' => $user->getId(),
        ]);
    }

    /** Hashes (bcrypt, random salt) and saves a new password. */
    protected function updatePassword(User $user, string $plainPassword): void
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $this->db->prepare('UPDATE user SET password_hash = :hash WHERE id = :id')->execute(['hash' => $hash, 'id' => $user->getId()]);
        $user->setPasswordHash($hash);
    }

    protected function verifyPassword(User $user, string $plainPassword): bool
    {
        return password_verify($plainPassword, $user->getPasswordHash());
    }

    /** E-mail proven -> a pending account becomes active. */
    protected function markEmailVerified(User $user): void
    {
        $this->db->prepare("UPDATE user SET email_verified_at = NOW(), status = IF(status = 'pending', 'active', status) WHERE id = :id")
            ->execute(['id' => $user->getId()]);
    }

    protected function markPhoneVerified(User $user): void
    {
        $this->db->prepare('UPDATE user SET phone_verified_at = NOW() WHERE id = :id')->execute(['id' => $user->getId()]);
    }

    protected function updateStatus(User $user, string $status): void
    {
        $this->db->prepare('UPDATE user SET status = :status WHERE id = :id')->execute(['status' => $status, 'id' => $user->getId()]);
        $user->setStatus($status);
    }

    /** @param list<float>|null $descriptor  null = remove face login */
    protected function saveFaceDescriptor(User $user, ?array $descriptor): void
    {
        $this->db->prepare('UPDATE user SET face_descriptor = :descriptor, face_enrolled_at = :enrolled WHERE id = :id')->execute([
            'descriptor' => $descriptor === null ? null : json_encode($descriptor),
            'enrolled' => $descriptor === null ? null : date('Y-m-d H:i:s'),
            'id' => $user->getId(),
        ]);
    }

    protected function deleteUser(User $user): void
    {
        // SafeSpace (Record module): the sessions are deleted with the account (ON DELETE CASCADE),
        // their audio / video files are removed here.
        try {
            $stmt = $this->db->prepare('SELECT file_name FROM recording WHERE patient_id = :id');
            $stmt->execute(['id' => $user->getId()]);
            $files = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException) {
            $files = [];                                 // SafeSpace not installed
        }
        $this->db->prepare('DELETE FROM user WHERE id = :id')->execute(['id' => $user->getId()]);
        foreach ($files as $file) {
            $path = dirname(__DIR__, 3) . '/feature-Record/storage/recordings/' . basename((string)$file);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    protected function countActiveAdmins(): int
    {
        return (int)$this->db->query("SELECT COUNT(*) FROM user WHERE role = 'admin' AND status = 'active'")->fetchColumn();
    }

    // ================================================================== DATA ACCESS – 6-digit codes (table user_token)

    /** Creates a new code (older unused codes of the same type are cancelled). Returns the plain code to send. */
    protected function issueCode(int $userId, string $type, string $channel = 'email'): string
    {
        $this->db->prepare('UPDATE user_token SET used_at = NOW() WHERE user_id = :user AND type = :type AND used_at IS NULL')
            ->execute(['user' => $userId, 'type' => $type]);
        $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $this->db->prepare(
            'INSERT INTO user_token (user_id, type, channel, code_hash, expires_at)
             VALUES (:user, :type, :channel, :hash, NOW() + INTERVAL :ttl MINUTE)'
        )->execute([
            'user' => $userId, 'type' => $type, 'channel' => $channel,
            'hash' => hash('sha256', $code),                       // only the hash is stored
            'ttl' => (int)Config::get('security.code_ttl_minutes', 15),
        ]);
        return $code;
    }

    /** Seconds to wait before another code can be sent (anti-spam). 0 = can send now. */
    protected function codeCooldown(int $userId, string $type): int
    {
        $stmt = $this->db->prepare('SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM user_token WHERE user_id = :user AND type = :type');
        $stmt->execute(['user' => $userId, 'type' => $type]);
        $elapsed = $stmt->fetchColumn();
        return $elapsed === null ? 0 : max(0, (int)Config::get('security.resend_cooldown_seconds', 60) - (int)$elapsed);
    }

    /** Checks a code: 'ok', 'invalid', 'expired' or 'too_many'. A correct code is consumed (single use). */
    protected function consumeCode(int $userId, string $type, string $code): string
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM user_token WHERE user_id = :user AND type = :type AND used_at IS NULL ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['user' => $userId, 'type' => $type]);
        $row = $stmt->fetch();
        if (!$row) {
            return 'expired';
        }
        $token = UserToken::fromArray($row);
        if ($token->isExpired()) {
            return 'expired';
        }
        $max = (int)Config::get('security.max_code_attempts', 5);
        if ($token->getAttempts() >= $max) {
            return 'too_many';
        }
        if (!hash_equals($token->getCodeHash(), hash('sha256', $code))) {
            $this->db->prepare('UPDATE user_token SET attempts = attempts + 1 WHERE id = :id')->execute(['id' => $token->getId()]);
            return $token->getAttempts() + 1 >= $max ? 'too_many' : 'invalid';
        }
        $this->db->prepare('UPDATE user_token SET used_at = NOW() WHERE id = :id')->execute(['id' => $token->getId()]);
        return 'ok';
    }

    // ================================================================== DATA ACCESS – activity log

    protected function logActivity(?int $userId, string $action, ?int $targetId = null, ?string $details = null): void
    {
        $this->db->prepare(
            'INSERT INTO activity_log (user_id, target_id, action, details, ip_address) VALUES (:user, :target, :action, :details, :ip)'
        )->execute([
            'user' => $userId, 'target' => $targetId, 'action' => $action,
            'details' => $details === null ? null : mb_substr($details, 0, 255), 'ip' => client_ip(),
        ]);
    }

    /** @return list<ActivityLog> */
    protected function latestActivity(int $limit = 15, ?int $userId = null): array
    {
        $sql = "SELECT l.*, CONCAT_WS(' ', a.first_name, a.last_name) AS actor, CONCAT_WS(' ', t.first_name, t.last_name) AS target
                FROM activity_log l
                LEFT JOIN user a ON a.id = l.user_id
                LEFT JOIN user t ON t.id = l.target_id";
        $params = [];
        if ($userId !== null) {
            $sql .= ' WHERE l.user_id = :u1 OR l.target_id = :u2';
            $params = ['u1' => $userId, 'u2' => $userId];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY l.id DESC LIMIT ' . max(1, min(100, $limit)));
        $stmt->execute($params);
        return array_map([ActivityLog::class, 'fromArray'], $stmt->fetchAll());
    }

    // ================================================================== DATA ACCESS – login attempts (anti brute force)

    protected function recordLoginAttempt(string $email, bool $success, string $method = 'password'): void
    {
        $attempt = new LoginAttempt();
        $attempt->setEmail($email);
        $attempt->setIpAddress(client_ip());
        $attempt->setSuccess($success);
        $attempt->setMethod($method);
        $this->db->prepare('INSERT INTO login_attempt (email, ip_address, success, method) VALUES (:email, :ip, :success, :method)')
            ->execute(['email' => $attempt->getEmail(), 'ip' => $attempt->getIpAddress(), 'success' => (int)$attempt->isSuccess(), 'method' => $attempt->getMethod()]);
        if ($success) {
            // a successful login clears the previous failures of this account
            $this->db->prepare('DELETE FROM login_attempt WHERE email = :email AND success = 0')->execute(['email' => $attempt->getEmail()]);
        }
    }

    /** Minutes before a new attempt is allowed (0 = allowed now). 5 failures per e-mail or 20 per IP. */
    protected function lockedMinutes(string $email): int
    {
        $window = (int)Config::get('security.lockout_minutes', 15);
        $max = (int)Config::get('security.max_login_failures', 5);
        $checks = [
            ['email = :value', mb_strtolower(trim($email)), $max],
            ['ip_address = :value', client_ip(), $max * 4],
        ];
        foreach ($checks as [$condition, $value, $limit]) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) AS failures, MAX(created_at) AS last_failure FROM login_attempt
                 WHERE $condition AND success = 0 AND created_at >= NOW() - INTERVAL :window MINUTE"
            );
            $stmt->execute(['value' => $value, 'window' => $window]);
            $row = $stmt->fetch();
            if ((int)$row['failures'] >= $limit) {
                $remaining = $window * 60 - (time() - strtotime((string)$row['last_failure']));
                return max(1, (int)ceil($remaining / 60));
            }
        }
        return 0;
    }

    protected function remainingTries(string $email): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempt WHERE email = :email AND success = 0 AND created_at >= NOW() - INTERVAL :window MINUTE'
        );
        $stmt->execute(['email' => mb_strtolower(trim($email)), 'window' => (int)Config::get('security.lockout_minutes', 15)]);
        return max(0, (int)Config::get('security.max_login_failures', 5) - (int)$stmt->fetchColumn());
    }
}
