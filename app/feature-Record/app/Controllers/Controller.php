<?php
declare(strict_types=1);

/**
 * Base controller of SafeSpace (workshop pattern, same idea as the other Saha+ modules).
 *
 * - render() runs the page view, keeps its HTML in $content, then includes the layout.
 * - It holds the SQL used by several pages (Models contain no SQL).
 */
abstract class Controller
{
    /** Page key, used by the sidebars to highlight the active link. */
    protected string $page = 'mental-health';
    protected string $title = 'SafeSpace';
    /** Layout file in app/Views/: 'layout_front' = Front Office, 'layout' = Back Office. */
    protected string $layout = 'layout_front';
    protected array $stylesheets = ['assets/css/record.css'];
    protected array $scripts = [];

    /** Folder of the audio / video files. Not reachable from the browser (.htaccess), files are sent by file(). */
    protected const STORAGE = __DIR__ . '/../../storage/recordings';

    /** Columns of a recording + names of its patient and therapist (table `user`). */
    protected const SELECT = 'SELECT r.*, p.first_name AS patient_first_name, p.last_name AS patient_last_name, p.email AS patient_email,
                                     t.first_name AS therapist_first_name, t.last_name AS therapist_last_name
                              FROM recording r
                              JOIN user p ON p.id = r.patient_id
                              LEFT JOIN user t ON t.id = r.therapist_id';

    /**
     * @param string $view view name without .php, relative to app/Views/pages (e.g. 'front/record')
     * @param array  $data variables made available to the view
     */
    protected function render(string $view, array $data = []): void
    {
        $title = $this->title;
        $currentPage = $this->page;
        $stylesheets = $this->stylesheets;
        $scripts = $this->scripts;
        $GLOBALS['currentPage'] = $currentPage;   // read by navActive() in shared/helpers.php
        $me = saha_current_user();
        $canReview = saha_can('recordings.review');
        $isAdmin = ($me['role'] ?? '') === 'admin';
        $csrf = $this->csrfToken();

        extract($data, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/../Views/pages/' . $view . '.php';
        $content = (string)ob_get_clean();

        $flash = $this->takeFlash();
        require __DIR__ . '/../Views/' . $this->layout . '.php';
    }

    /* ---------- Database (the SQL lives in the controllers) ---------- */

    protected function db(): PDO
    {
        return Database::getConnexion();
    }

    protected function findRecording(int $id): ?Recording
    {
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

    /** Deletes the database row AND the file of a recording. */
    protected function deleteRecording(Recording $recording): void
    {
        $statement = $this->db()->prepare('DELETE FROM recording WHERE id = :id');
        $statement->execute(['id' => $recording->getId()]);
        $file = self::STORAGE . '/' . basename($recording->getFileName());
        if (is_file($file)) {
            unlink($file);
        }
    }

    /**
     * Who may open a recording: its patient, an administrator, the therapist it was sent to,
     * or any therapist when it was sent to "the first available therapist".
     */
    protected function canAccess(array $user, Recording $recording): bool
    {
        return $user['id'] === $recording->getPatientId()
            || $user['role'] === 'admin'
            || ($user['role'] === 'therapist' && in_array($recording->getTherapistId(), [null, $user['id']], true));
    }

    /* ---------- Helpers ---------- */

    protected function redirect(string $page): never
    {
        header('Location: ' . base_url('index.php?page=' . $page));
        exit;
    }

    /** Stores a message shown once on the next page ($type: 'success' or 'danger'). */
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

    /** Secret value placed in every form, so that only our own forms can change the data (CSRF protection). */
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

    /** Accepts only a POST request coming from one of our forms; otherwise goes back to $page. */
    protected function requirePost(string $page): void
    {
        if (!$this->validCsrf()) {
            $this->flash('danger', 'The form has expired. Please try again.');
            $this->redirect($page);
        }
    }

    /** JSON answer (used by the recorder page, which sends the file with fetch()). */
    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
