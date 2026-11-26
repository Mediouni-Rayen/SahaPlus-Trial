<?php
declare(strict_types=1);

/**
 * Back Office: therapists review the sessions sent to them and reply; administrators see everything and can delete.
 * Permission `recordings.review` (therapist, admin) – defined in app/feature-User/config/permissions.php.
 */
final class ReviewController extends Controller
{
    protected string $page = 'admin-recordings';
    protected string $title = 'SafeSpace sessions';
    protected string $layout = 'layout';
    protected array $stylesheets = ['assets/css/record.css'];
    protected array $scripts = ['assets/js/forms.js'];

    public const NOTE_MIN = 2;
    public const NOTE_MAX = 2000;

    /** List with statistics, search and filters. */
    public function index(): void
    {
        $me = saha_require_permission('recordings.review');
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'status' => (string)($_GET['status'] ?? ''),
            'mood' => (string)($_GET['mood'] ?? ''),
            'attention' => ($_GET['attention'] ?? '') === '1',
        ];
        [$scopeSql, $scopeParams] = $this->scope($me);

        $this->render('back/recordings', [
            'recordings' => $this->search($filters, $scopeSql, $scopeParams),
            'stats' => $this->stats($scopeSql, $scopeParams),
            'filters' => $filters,
        ]);
    }

    /** One session: player, mood overview, reply form. */
    public function show(?Recording $recording = null, array $values = [], array $errors = []): void
    {
        $me = saha_require_permission('recordings.review');
        $recording ??= $this->findRecording((int)($_GET['id'] ?? 0));
        if ($recording === null || !$this->canAccess($me, $recording)) {
            $this->flash('danger', 'This session does not exist or was sent to another therapist.');
            $this->redirect('admin-recordings');
        }
        $this->title = 'Session of ' . $recording->getPatientName();
        $this->render('back/recording', [
            'recording' => $recording,
            'values' => $values + ['note' => (string)$recording->getTherapistNote()],
            'errors' => $errors,
            'noteMin' => self::NOTE_MIN,
            'noteMax' => self::NOTE_MAX,
        ]);
    }

    /** Saves the therapist's reply: the session becomes "Reviewed" and the patient sees the reply. */
    public function reply(): void
    {
        $me = saha_require_permission('recordings.review');
        $this->requirePost('admin-recordings');
        $recording = $this->findRecording((int)($_POST['id'] ?? 0));
        if ($recording === null || !$this->canAccess($me, $recording)) {
            $this->flash('danger', 'This session does not exist or was sent to another therapist.');
            $this->redirect('admin-recordings');
        }

        $note = trim(str_replace("\r\n", "\n", (string)($_POST['note'] ?? '')));
        $length = text_length($note);
        if ($length < self::NOTE_MIN || $length > self::NOTE_MAX) {
            http_response_code(422);
            $this->show($recording, ['note' => $note],
                ['note' => 'Write a reply between ' . self::NOTE_MIN . ' and ' . self::NOTE_MAX . ' characters.']);
            return;
        }

        // A session sent to "the first available therapist" is assigned to the therapist who answers it.
        $therapistId = $recording->getTherapistId() ?? ($me['role'] === 'therapist' ? $me['id'] : null);
        $statement = $this->db()->prepare(
            "UPDATE recording SET therapist_note = :note, therapist_id = :therapist_id, status = 'reviewed', reviewed_at = NOW()
             WHERE id = :id"
        );
        $statement->execute(['note' => $note, 'therapist_id' => $therapistId, 'id' => $recording->getId()]);

        $this->flash('success', 'Your reply was saved. ' . $recording->getPatientName() . ' can read it in SafeSpace.');
        $this->redirect('admin-recording&id=' . $recording->getId());
    }

    /** Administrators only: deletes a session (row + file). */
    public function delete(): void
    {
        saha_require_role('admin');
        $this->requirePost('admin-recordings');
        $recording = $this->findRecording((int)($_POST['id'] ?? 0));
        if ($recording === null) {
            $this->flash('danger', 'This session does not exist.');
            $this->redirect('admin-recordings');
        }
        $this->deleteRecording($recording);
        $this->flash('success', 'The session of ' . $recording->getPatientName() . ' (' . format_date($recording->getCreatedAt()) . ') was deleted.');
        $this->redirect('admin-recordings');
    }

    /* ---------- SQL ---------- */

    /**
     * What this user may see: everything for an administrator,
     * for a therapist the sessions sent to him + those sent to "the first available therapist".
     * @return array{0: string, 1: array<string, int>}
     */
    private function scope(array $me): array
    {
        return $me['role'] === 'admin'
            ? ['1 = 1', []]
            : ['(r.therapist_id = :me OR r.therapist_id IS NULL)', ['me' => $me['id']]];
    }

    /** @return list<Recording> */
    private function search(array $filters, string $scopeSql, array $scopeParams): array
    {
        $where = [$scopeSql];
        $params = $scopeParams;
        if ($filters['q'] !== '') {
            // Same value under several names: real prepared statements do not allow reusing a name.
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(p.first_name LIKE :q1 OR p.last_name LIKE :q2 OR p.email LIKE :q3 OR CONCAT(p.first_name, \' \', p.last_name) LIKE :q4 OR r.prompt LIKE :q5)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like];
        }
        if (isset(Recording::STATUSES[$filters['status']])) {
            $where[] = 'r.status = :status';
            $params['status'] = $filters['status'];
        }
        if (isset(Recording::MOODS[$filters['mood']])) {
            $where[] = 'r.dominant_mood = :mood';
            $params['mood'] = $filters['mood'];
        }
        if ($filters['attention']) {
            $where[] = 'r.attention = 1';
        }
        // Waiting sessions first, those with elevated indicators on top, then the newest.
        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where)
            . " ORDER BY r.status = 'reviewed', r.attention DESC, r.created_at DESC, r.id DESC LIMIT 200";
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Recording::class, 'fromArray'], $statement->fetchAll());
    }

    /** @return array{total: int, waiting: int, reviewed: int, attention: int} */
    private function stats(string $scopeSql, array $scopeParams): array
    {
        $statement = $this->db()->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(r.status = 'sent'), 0) AS waiting,
                    COALESCE(SUM(r.status = 'reviewed'), 0) AS reviewed, COALESCE(SUM(r.attention = 1 AND r.status = 'sent'), 0) AS attention
             FROM recording r WHERE $scopeSql"
        );
        $statement->execute($scopeParams);
        return array_map('intval', (array)$statement->fetch());
    }
}
