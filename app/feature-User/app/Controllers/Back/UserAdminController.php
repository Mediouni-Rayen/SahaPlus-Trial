<?php
declare(strict_types=1);

/** Back Office – full CRUD of users (admins only). */
final class UserAdminController extends Controller
{
    private const PER_PAGE = 10;
    /** ORDER BY columns cannot be bound as parameters -> strict whitelist. */
    private const SORTABLE = ['id', 'first_name', 'last_name', 'email', 'role', 'status', 'created_at', 'last_login_at'];

    // ================================================================== READ (list + detail)

    public function index(): void
    {
        AuthController::requirePermission('users.view');
        $filters = $this->filters('created_at', 'desc');
        $filters['q'] = mb_substr($filters['q'], 0, 100);
        $page = max(1, (int)$this->input('p'));
        [$users, $total] = $this->searchUsers($filters, $page, self::PER_PAGE);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            [$users, $total] = $this->searchUsers($filters, $page, self::PER_PAGE);
        }
        $this->render('admin/users/index', [
            'title' => 'Users', 'currentPage' => 'admin-users', 'filters' => $filters,
            'users' => $users, 'total' => $total, 'page' => $page, 'pages' => $pages,
        ], 'back');
    }

    public function show(): void
    {
        AuthController::requirePermission('users.view');
        $user = $this->findOrRedirect();
        $this->render('admin/users/show', [
            'title' => $user->getFullName(), 'currentPage' => 'admin-users', 'user' => $user,
            'activity' => $this->latestActivity(15, $user->getId()),
        ], 'back');
    }

    // ================================================================== CREATE

    public function create(): void
    {
        $admin = AuthController::requirePermission('users.manage');
        if (!is_post()) {
            $this->render('admin/users/form', ['title' => 'Add a user', 'currentPage' => 'admin-user-create', 'user' => null,
                'bloodTypes' => Validator::BLOOD_TYPES], 'back');
            return;
        }
        $this->verifyCsrf();
        $v = $this->validateForm(null);
        $sendInvite = ($_POST['password_mode'] ?? 'invite') === 'invite';
        if (!$sendInvite) {
            $v->required('password', 'Password')->strongPassword('password');
        }
        if ($v->fails()) {
            $this->backWithErrors(url('admin-user-create'), $v->errors());
        }
        $user = new User();
        $this->fillFromForm($user, $v);
        // with an invitation: random password + pending, the user chooses his own password with the e-mailed code
        $user->setPasswordHash(password_hash($sendInvite ? bin2hex(random_bytes(16)) : (string)$_POST['password'], PASSWORD_DEFAULT));
        $user->setStatus($sendInvite ? 'pending' : 'active');
        $user->setEmailVerifiedAt($sendInvite ? null : date('Y-m-d H:i:s'));
        $user->setId($this->insertUser($user));
        $this->logActivity($admin->getId(), 'user_created', $user->getId(), $user->getEmail() . ' (' . $user->getRole() . ')');

        if ($sendInvite) {
            $code = $this->issueCode($user->getId(), UserToken::PASSWORD_RESET);
            $notifier = new Notifier();
            if ($notifier->accountCreatedByAdmin($user, $code)) {
                Session::flash('success', 'User created. An invitation e-mail was sent to ' . $user->getEmail() . '.');
            } else {
                Session::flash('warning', 'User created, but the invitation e-mail failed: ' . $notifier->lastError());
            }
        } else {
            Session::flash('success', 'User ' . $user->getFullName() . ' was created.');
        }
        redirect(url('admin-user-show', ['id' => $user->getId()]));
    }

    // ================================================================== UPDATE

    public function edit(): void
    {
        $admin = AuthController::requirePermission('users.manage');
        $user = $this->findOrRedirect();
        if (!is_post()) {
            $this->render('admin/users/form', ['title' => 'Edit ' . $user->getFullName(), 'currentPage' => 'admin-users',
                'user' => $user, 'bloodTypes' => Validator::BLOOD_TYPES], 'back');
            return;
        }
        $this->verifyCsrf();
        $back = url('admin-user-edit', ['id' => $user->getId()]);
        $v = $this->validateForm($user);
        $newRole = $v->value('role');
        $newStatus = $v->value('status');
        if ($user->getId() === $admin->getId() && ($newRole !== 'admin' || $newStatus !== 'active')) {
            $v->addError('role', 'You cannot remove your own admin rights or block yourself.');
        }
        if ($user->getRole() === 'admin' && $newRole !== 'admin' && $this->countActiveAdmins() <= 1) {
            $v->addError('role', 'This is the last administrator: the platform needs at least one.');
        }
        $newPassword = (string)($_POST['new_password'] ?? '');
        if ($newPassword !== '') {
            $v->strongPassword('new_password');
        }
        if ($v->fails()) {
            $this->backWithErrors($back, $v->errors());
        }
        $this->fillFromForm($user, $v);
        $this->updateUser($user);
        if ($newPassword !== '') {
            $this->updatePassword($user, $newPassword);
        }
        $this->logActivity($admin->getId(), 'user_updated', $user->getId(), 'role=' . $user->getRole() . ', status=' . $user->getStatus());
        Session::flash('success', 'The changes were saved.');
        redirect(url('admin-user-show', ['id' => $user->getId()]));
    }

    public function toggleBlock(): void
    {
        $admin = AuthController::requirePermission('users.manage');
        $this->verifyCsrf();
        $user = $this->findOrRedirect();
        $back = $_SERVER['HTTP_REFERER'] ?? url('admin-users');
        if ($user->getId() === $admin->getId()) {
            Session::flash('error', 'You cannot block your own account.');
        } elseif ($user->getStatus() === 'blocked') {
            $this->updateStatus($user, $user->getEmailVerifiedAt() === null ? 'pending' : 'active');
            $this->logActivity($admin->getId(), 'user_unblocked', $user->getId());
            Session::flash('success', $user->getFullName() . ' was unblocked.');
        } elseif ($user->getRole() === 'admin' && $this->countActiveAdmins() <= 1) {
            Session::flash('error', 'This is the last administrator: it cannot be blocked.');
        } else {
            $this->updateStatus($user, 'blocked');
            $this->logActivity($admin->getId(), 'user_blocked', $user->getId());
            Session::flash('success', $user->getFullName() . ' was blocked and can no longer log in.');
        }
        redirect($back);
    }

    // ================================================================== DELETE

    public function delete(): void
    {
        $admin = AuthController::requirePermission('users.manage');
        $this->verifyCsrf();
        $user = $this->findOrRedirect();
        if ($user->getId() === $admin->getId()) {
            Session::flash('error', 'You cannot delete your own account from here (use "My account").');
            redirect(url('admin-users'));
        }
        if ($user->getRole() === 'admin' && $user->getStatus() === 'active' && $this->countActiveAdmins() <= 1) {
            Session::flash('error', 'This is the last administrator: it cannot be deleted.');
            redirect(url('admin-users'));
        }
        $this->logActivity($admin->getId(), 'user_deleted', null, $user->getFullName() . ' <' . $user->getEmail() . '>');
        $this->deleteUser($user);
        Session::flash('success', $user->getFullName() . ' was deleted.');
        redirect(url('admin-users'));
    }

    // ================================================================== EXPORT

    /** Downloads the filtered list as a CSV file (opens in Excel). */
    public function export(): void
    {
        AuthController::requirePermission('users.view');
        [$users] = $this->searchUsers($this->filters('id', 'asc'), 1, 10000);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="saha-users-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel shows accents correctly
        fputcsv($out, ['ID', 'First name', 'Last name', 'E-mail', 'Phone', 'Role', 'Status', 'Blood type', 'Birth date',
            'E-mail verified', 'Phone verified', 'Face login', 'Last login', 'Created']);
        // a cell starting with = + - @ would be run as a formula by Excel -> neutralised
        $safe = fn (?string $s): string => $s !== null && preg_match('/^[=+\-@]/', $s) ? "'" . $s : (string)$s;
        foreach ($users as $u) {
            fputcsv($out, [$u->getId(), $safe($u->getFirstName()), $safe($u->getLastName()), $u->getEmail(), $u->getPhone(),
                $u->getRole(), $u->getStatus(), $u->getBloodType(), $u->getBirthDate(),
                $u->getEmailVerifiedAt() ? 'yes' : 'no', $u->getPhoneVerifiedAt() ? 'yes' : 'no', $u->hasFace() ? 'yes' : 'no',
                $u->getLastLoginAt(), $u->getCreatedAt()]);
        }
        fclose($out);
        exit;
    }

    // ================================================================== DATA ACCESS

    /**
     * Search with filters, sorting and pagination.
     * @param array{q: string, role: string, status: string, sort: string, dir: string} $filters
     * @return array{0: list<User>, 1: int}  [users of the page, total]
     */
    private function searchUsers(array $filters, int $page, int $perPage): array
    {
        $where = [];
        $params = [];
        if ($filters['q'] !== '') {
            // with real prepared statements a named placeholder can be used only once -> q1..q5
            $where[] = "(first_name LIKE :q1 OR last_name LIKE :q2 OR email LIKE :q3 OR phone LIKE :q4 OR CONCAT(first_name, ' ', last_name) LIKE :q5)";
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';   // % and _ typed by the user are literal characters
            foreach (['q1', 'q2', 'q3', 'q4', 'q5'] as $key) {
                $params[$key] = $like;
            }
        }
        if (in_array($filters['role'], Validator::ROLES, true)) {
            $where[] = 'role = :role';
            $params['role'] = $filters['role'];
        }
        if (in_array($filters['status'], Validator::STATUSES, true)) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }
        $sql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $sort = in_array($filters['sort'], self::SORTABLE, true) ? $filters['sort'] : 'created_at';
        $dir = $filters['dir'] === 'asc' ? 'ASC' : 'DESC';

        $count = $this->db->prepare('SELECT COUNT(*) FROM user' . $sql);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $stmt = $this->db->prepare("SELECT * FROM user$sql ORDER BY $sort $dir, id DESC LIMIT :limit OFFSET :offset");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, ($page - 1) * $perPage), PDO::PARAM_INT);
        $stmt->execute();
        return [array_map([User::class, 'fromArray'], $stmt->fetchAll()), $total];
    }

    // ================================================================== HELPERS

    /** @return array{q: string, role: string, status: string, sort: string, dir: string} */
    private function filters(string $defaultSort, string $defaultDir): array
    {
        $dir = $this->input('dir');
        return [
            'q' => $this->input('q'),
            'role' => $this->input('role'),
            'status' => $this->input('status'),
            'sort' => $this->input('sort') ?: $defaultSort,
            'dir' => in_array($dir, ['asc', 'desc'], true) ? $dir : $defaultDir,
        ];
    }

    private function findOrRedirect(): User
    {
        $user = $this->findUserById((int)$this->input('id'));
        if ($user === null) {
            Session::flash('error', 'This user does not exist (it may have been deleted).');
            redirect(url('admin-users'));
        }
        return $user;
    }

    private function validateForm(?User $existing): Validator
    {
        $v = new Validator($_POST);
        $v->required('first_name', 'First name')->name('first_name', 'First name')
          ->required('last_name', 'Last name')->name('last_name', 'Last name')
          ->required('email', 'E-mail')->email('email')
          ->phone('phone')
          ->required('role', 'Role')->in('role', Validator::ROLES, 'role')
          ->in('blood_type', Validator::BLOOD_TYPES, 'blood type')
          ->birthDate('birth_date');
        if ($existing !== null) {
            $v->required('status', 'Status')->in('status', Validator::STATUSES, 'status');
        }
        $exceptId = $existing?->getId() ?? 0;
        if (!$v->fails() && $this->emailExists($v->value('email'), $exceptId)) {
            $v->addError('email', 'Another account already uses this e-mail.');
        }
        $phone = $v->value('phone') === '' ? null : Validator::normalizePhone($v->value('phone'));
        if (!$v->fails() && $phone !== null && $this->phoneExists($phone, $exceptId)) {
            $v->addError('phone', 'Another account already uses this phone number.');
        }
        return $v;
    }

    /** Copies the validated form into the User object (changed e-mail / phone must be verified again). */
    private function fillFromForm(User $user, Validator $v): void
    {
        $email = mb_strtolower($v->value('email'));
        $phone = $v->value('phone') === '' ? null : Validator::normalizePhone($v->value('phone'));
        if ($user->getId() !== 0 && $email !== $user->getEmail()) {
            $user->setEmailVerifiedAt(null);
        }
        if ($phone !== $user->getPhone()) {
            $user->setPhoneVerifiedAt(null);
        }
        $user->setFirstName($v->value('first_name'));
        $user->setLastName($v->value('last_name'));
        $user->setEmail($email);
        $user->setPhone($phone);
        $user->setRole($v->value('role'));
        if ($v->value('status') !== '') {
            $user->setStatus($v->value('status'));
        }
        $user->setBloodType($v->value('blood_type') ?: null);
        $user->setBirthDate($v->value('birth_date') ?: null);
    }
}
