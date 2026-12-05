<?php
declare(strict_types=1);

/**
 * Base controller of SafeSpace (MVC pattern: SQL and validation live in controllers, Models hold data only).
 */
abstract class Controller
{
    protected string $page = 'mental-health';
    protected string $title = 'SafeSpace';
    protected string $layout = 'layout_front';
    protected array $stylesheets = ['assets/css/record.css'];
    protected array $scripts = [];

    protected const STORAGE = __DIR__ . '/../../storage/recordings';

    /** Recording query joined with patient, therapist, reflection_prompt, and child counts. */
    protected const SELECT = 'SELECT r.*,
                                     p.first_name AS patient_first_name, p.last_name AS patient_last_name, p.email AS patient_email,
                                     t.first_name AS therapist_first_name, t.last_name AS therapist_last_name,
                                     rp.title AS prompt_title, rp.category AS prompt_category,
                                     (SELECT COUNT(*) FROM session_followup sf WHERE sf.recording_id = r.id) AS followup_count,
                                     (SELECT COUNT(*) FROM session_followup sf WHERE sf.recording_id = r.id AND sf.status = \'completed\') AS followup_done_count,
                                     (SELECT COUNT(*) FROM session_checkin sc WHERE sc.recording_id = r.id) AS checkin_count
                              FROM recording r
                              JOIN user p ON p.id = r.patient_id
                              LEFT JOIN user t ON t.id = r.therapist_id
                              LEFT JOIN reflection_prompt rp ON rp.id = r.prompt_id';

    protected const SELECT_FOLLOWUP = 'SELECT sf.*,
                                              a.first_name AS author_first_name, a.last_name AS author_last_name,
                                              p.first_name AS patient_first_name, p.last_name AS patient_last_name,
                                              r.patient_id, r.prompt AS session_prompt, r.dominant_mood AS session_mood, r.created_at AS session_created_at
                                       FROM session_followup sf
                                       JOIN recording r ON r.id = sf.recording_id
                                       JOIN user p ON p.id = r.patient_id
                                       LEFT JOIN user a ON a.id = sf.author_id';

    protected const SELECT_CHECKIN = 'SELECT sc.*,
                                             p.first_name AS patient_first_name, p.last_name AS patient_last_name,
                                             r.prompt AS session_prompt, r.created_at AS session_created_at
                                      FROM session_checkin sc
                                      JOIN recording r ON r.id = sc.recording_id
                                      JOIN user p ON p.id = sc.patient_id';

    protected function render(string $view, array $data = []): void
    {
        $title = $this->title;
        $currentPage = $this->page;
        $stylesheets = $this->stylesheets;
        $scripts = $this->scripts;
        $GLOBALS['currentPage'] = $currentPage;
        $me = saha_current_user();
        $canReview = saha_can('recordings.review');
        $isAdmin = ($me['role'] ?? '') === 'admin';
        $csrf = $this->csrfToken();
        $unreadAlertCount = $me !== null ? $this->unreadAlertCount((int)$me['id']) : 0;

        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/pages/' . $view . '.php';
        $content = (string)ob_get_clean();

        $flash = $this->takeFlash();
        require __DIR__ . '/../Views/' . $this->layout . '.php';
    }

    /* ---------- Database ---------- */

    protected function db(): PDO
    {
        return Database::getConnexion();
    }

    protected function sms(): SmsNotifier
    {
        return new SmsNotifier($this->db());
    }

    protected function findRecording(int $id): ?Recording
    {
        if ($id <= 0) {
            return null;
        }
        $statement = $this->db()->prepare(self::SELECT . ' WHERE r.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Recording::fromArray($row);
    }

    /** @return array<int, string> active therapists: id => "First Last" */
    protected function therapists(): array
    {
        $rows = $this->db()->query("SELECT id, first_name, last_name FROM user
                                    WHERE role = 'therapist' AND status = 'active' ORDER BY last_name, first_name")->fetchAll();
        $list = [];
        foreach ($rows as $row) {
            $list[(int)$row['id']] = $row['first_name'] . ' ' . $row['last_name'];
        }
        return $list;
    }

    /** @return list<ReflectionPrompt> */
    protected function activePrompts(): array
    {
        $rows = $this->db()->query(
            'SELECT rp.*, u.first_name AS author_first_name, u.last_name AS author_last_name,
                    (SELECT COUNT(*) FROM recording r WHERE r.prompt_id = rp.id) AS usage_count
             FROM reflection_prompt rp
             LEFT JOIN user u ON u.id = rp.created_by
             WHERE rp.is_active = 1
             ORDER BY rp.category ASC, rp.id ASC'
        )->fetchAll();
        return array_map([ReflectionPrompt::class, 'fromArray'], $rows);
    }

    protected function findPrompt(int $id): ?ReflectionPrompt
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db()->prepare(
            'SELECT rp.*, u.first_name AS author_first_name, u.last_name AS author_last_name,
                    (SELECT COUNT(*) FROM recording r WHERE r.prompt_id = rp.id) AS usage_count
             FROM reflection_prompt rp
             LEFT JOIN user u ON u.id = rp.created_by
             WHERE rp.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : ReflectionPrompt::fromArray($row);
    }

    protected function findFollowUp(int $id): ?SessionFollowUp
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db()->prepare(self::SELECT_FOLLOWUP . ' WHERE sf.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : SessionFollowUp::fromArray($row);
    }

    /** @return list<SessionFollowUp> */
    protected function followUpsForRecording(int $recordingId): array
    {
        $stmt = $this->db()->prepare(
            self::SELECT_FOLLOWUP . " WHERE sf.recording_id = :id ORDER BY sf.status = 'completed', FIELD(sf.priority, 'high', 'medium', 'low'), sf.due_date ASC, sf.id DESC"
        );
        $stmt->execute(['id' => $recordingId]);
        return array_map([SessionFollowUp::class, 'fromArray'], $stmt->fetchAll());
    }

    protected function findCheckin(int $id): ?SessionCheckin
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db()->prepare(self::SELECT_CHECKIN . ' WHERE sc.id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : SessionCheckin::fromArray($row);
    }

    /** @return list<SessionCheckin> */
    protected function checkinsForRecording(int $recordingId): array
    {
        $stmt = $this->db()->prepare(self::SELECT_CHECKIN . ' WHERE sc.recording_id = :id ORDER BY sc.created_at DESC, sc.id DESC');
        $stmt->execute(['id' => $recordingId]);
        return array_map([SessionCheckin::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return list<SmsNotification> */
    protected function notificationsForRecording(int $recordingId): array
    {
        $stmt = $this->db()->prepare(
            'SELECT s.*, u.first_name AS recipient_first_name, u.last_name AS recipient_last_name
             FROM sms_notification s
             LEFT JOIN user u ON u.id = s.recipient_id
             WHERE s.recording_id = :id
             ORDER BY s.created_at DESC, s.id DESC'
        );
        $stmt->execute(['id' => $recordingId]);
        return array_map([SmsNotification::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return list<Recording> */
    protected function recentRecordingsForPatient(int $patientId, int $limit = 5): array
    {
        $stmt = $this->db()->prepare(self::SELECT . ' WHERE r.patient_id = :pid ORDER BY r.created_at DESC, r.id DESC LIMIT ' . max(1, min(20, $limit)));
        $stmt->execute(['pid' => $patientId]);
        return array_map([Recording::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return list<SessionCheckin> */
    protected function recentCheckinsForPatient(int $patientId, int $limit = 10): array
    {
        $stmt = $this->db()->prepare(self::SELECT_CHECKIN . ' WHERE sc.patient_id = :pid ORDER BY sc.created_at DESC, sc.id DESC LIMIT ' . max(1, min(50, $limit)));
        $stmt->execute(['pid' => $patientId]);
        return array_map([SessionCheckin::class, 'fromArray'], $stmt->fetchAll());
    }

    protected function unreadAlertCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            $stmt = $this->db()->prepare('SELECT COUNT(*) FROM sms_notification WHERE recipient_id = :uid AND is_read = 0');
            $stmt->execute(['uid' => $userId]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }

    protected function deleteRecording(Recording $recording): void
    {
        $statement = $this->db()->prepare('DELETE FROM recording WHERE id = :id');
        $statement->execute(['id' => $recording->getId()]);
        $file = self::STORAGE . '/' . basename($recording->getFileName());
        if (is_file($file)) {
            unlink($file);
        }
    }

    protected function canAccess(array $user, Recording $recording): bool
    {
        return $user['id'] === $recording->getPatientId()
            || $user['role'] === 'admin'
            || ($user['role'] === 'therapist' && in_array($recording->getTherapistId(), [null, $user['id']], true));
    }

    /** @return array{0: string, 1: array<string, int>} */
    protected function reviewScope(array $me, string $alias = 'r'): array
    {
        return $me['role'] === 'admin'
            ? ['1 = 1', []]
            : ["($alias.therapist_id = :me OR $alias.therapist_id IS NULL)", ['me' => (int)$me['id']]];
    }

    /* ---------- Shared Validation (JS + PHP double verification) ---------- */

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    protected function validatePromptInput(array $input, bool $allowActiveToggle = true): array
    {
        $errors = [];
        $title = trim(preg_replace('/\s+/u', ' ', (string)($input['title'] ?? '')) ?? '');
        $question = trim(preg_replace('/\s+/u', ' ', (string)($input['question'] ?? '')) ?? '');
        $category = (string)($input['category'] ?? 'general');
        $mode = (string)($input['recommended_mode'] ?? 'video');
        $seconds = filter_var($input['suggested_seconds'] ?? 120, FILTER_VALIDATE_INT);
        $isActive = $allowActiveToggle ? (($input['is_active'] ?? '0') === '1' ? 1 : 0) : 1;

        if (text_length($title) < 3 || text_length($title) > 80) {
            $errors['title'] = 'Title must be between 3 and 80 characters.';
        }
        if (text_length($question) < 8 || text_length($question) > 200) {
            $errors['question'] = 'Prompt question must be between 8 and 200 characters.';
        }
        if (!isset(ReflectionPrompt::CATEGORIES[$category])) {
            $errors['category'] = 'Select a valid category.';
        }
        if (!isset(Recording::MODES[$mode])) {
            $errors['recommended_mode'] = 'Select a valid recording mode.';
        }
        if ($seconds === false || $seconds < ReflectionPrompt::MIN_SECONDS || $seconds > ReflectionPrompt::MAX_SECONDS) {
            $errors['suggested_seconds'] = 'Suggested duration must be between 30 and 180 seconds.';
        }

        return [[
            'title' => $title,
            'question' => $question,
            'category' => $category,
            'recommended_mode' => $mode,
            'suggested_seconds' => $seconds === false ? 120 : (int)$seconds,
            'is_active' => $isActive,
        ], $errors];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    protected function validateFollowUpInput(array $input, bool $isCreating, bool $canManagePriority): array
    {
        $errors = [];
        $title = trim(preg_replace('/\s+/u', ' ', (string)($input['title'] ?? '')) ?? '');
        $instructions = trim(str_replace("\r\n", "\n", (string)($input['instructions'] ?? '')));
        $category = (string)($input['category'] ?? 'breathing');
        $priority = (string)($input['priority'] ?? 'medium');
        $dueDate = trim((string)($input['due_date'] ?? ''));
        $status = (string)($input['status'] ?? 'pending');
        $patientNote = trim(str_replace("\r\n", "\n", (string)($input['patient_note'] ?? '')));

        if (text_length($title) < 3 || text_length($title) > 100) {
            $errors['title'] = 'Action title must be between 3 and 100 characters.';
        }
        if (text_length($instructions) > 1000) {
            $errors['instructions'] = 'Instructions are limited to 1000 characters.';
        }
        if (!isset(SessionFollowUp::CATEGORIES[$category])) {
            $errors['category'] = 'Select a valid category.';
        }
        if ($canManagePriority && !isset(SessionFollowUp::PRIORITIES[$priority])) {
            $errors['priority'] = 'Select a valid priority.';
        }
        if (!isset(SessionFollowUp::STATUSES[$status])) {
            $errors['status'] = 'Select a valid status.';
        }

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $dueDate);
        if (!$parsedDate || $parsedDate->format('Y-m-d') !== $dueDate) {
            $errors['due_date'] = 'Enter a valid due date (YYYY-MM-DD).';
        } elseif ($isCreating && $dueDate < date('Y-m-d')) {
            // Coherence rule: a newly created follow-up cannot have a due date in the past.
            $errors['due_date'] = 'Due date cannot be in the past for a new follow-up action.';
        }

        // Coherence rule: completing a follow-up requires a short patient reflection (unless therapist sets it).
        if (text_length($patientNote) > 500) {
            $errors['patient_note'] = 'Reflection note is limited to 500 characters.';
        } elseif ($status === 'completed' && !$canManagePriority && text_length($patientNote) < 3) {
            $errors['patient_note'] = 'Write a short reflection (at least 3 characters) when marking an action completed.';
        }

        return [[
            'title' => $title,
            'instructions' => $instructions !== '' ? $instructions : null,
            'category' => $category,
            'priority' => $priority,
            'due_date' => $dueDate,
            'status' => $status,
            'patient_note' => $patientNote !== '' ? $patientNote : null,
        ], $errors];
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    protected function validateCheckinInput(array $input): array
    {
        $errors = [];
        $moodScore = filter_var($input['mood_score'] ?? null, FILTER_VALIDATE_INT);
        $energyLevel = filter_var($input['energy_level'] ?? null, FILTER_VALIDATE_INT);
        $triggers = trim(preg_replace('/\s+/u', ' ', (string)($input['triggers'] ?? '')) ?? '');
        $note = trim(str_replace("\r\n", "\n", (string)($input['note'] ?? '')));

        if ($moodScore === false || $moodScore < 1 || $moodScore > 5) {
            $errors['mood_score'] = 'Choose a mood score from 1 to 5.';
        }
        if ($energyLevel === false || $energyLevel < 1 || $energyLevel > 5) {
            $errors['energy_level'] = 'Choose an energy level from 1 to 5.';
        }
        if (text_length($triggers) > 150) {
            $errors['triggers'] = 'Triggers are limited to 150 characters.';
        }
        if (text_length($note) < 5 || text_length($note) > 500) {
            $errors['note'] = 'Write a check-in note between 5 and 500 characters.';
        }

        return [[
            'mood_score' => $moodScore === false ? 3 : (int)$moodScore,
            'energy_level' => $energyLevel === false ? 3 : (int)$energyLevel,
            'triggers' => $triggers !== '' ? $triggers : null,
            'note' => $note,
        ], $errors];
    }

    /* ---------- Helpers ---------- */

    protected function redirect(string $page): never
    {
        header('Location: ' . base_url('index.php?page=' . $page));
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['record_flash'] = ['type' => $type, 'message' => $message];
    }

    private function takeFlash(): ?array
    {
        $flash = $_SESSION['record_flash'] ?? null;
        unset($_SESSION['record_flash']);
        return $flash;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['record_csrf'])) {
            $_SESSION['record_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['record_csrf'];
    }

    protected function validCsrf(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && hash_equals($this->csrfToken(), (string)($_POST['csrf'] ?? ''));
    }

    protected function requirePost(string $page): void
    {
        if (!$this->validCsrf()) {
            $this->flash('danger', 'The form has expired. Please try again.');
            $this->redirect($page);
        }
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
