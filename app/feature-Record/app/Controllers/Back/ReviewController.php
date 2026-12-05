<?php
declare(strict_types=1);

/**
 * Back Office: therapists review sessions, manage attached follow-ups/check-ins,
 * search & sort, export CSV, and trigger SMS alerts.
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

    public const SORTS = [
        'priority' => 'Needs review & attention first',
        'newest' => 'Date (newest first)',
        'oldest' => 'Date (oldest first)',
        'duration_desc' => 'Duration (longest first)',
        'duration_asc' => 'Duration (shortest first)',
        'patient_asc' => 'Patient name (A–Z)',
        'status' => 'Status (awaiting first)',
    ];

    /** List with statistics, search, filters, and sort. */
    public function index(): void
    {
        $me = saha_require_permission('recordings.review');
        $filters = $this->readFilters();
        [$scopeSql, $scopeParams] = $this->reviewScope($me);

        $this->render('back/recordings', [
            'recordings' => $this->search($filters, $scopeSql, $scopeParams),
            'stats' => $this->stats($scopeSql, $scopeParams),
            'filters' => $filters,
            'sorts' => self::SORTS,
        ]);
    }

    /** CSV export of filtered + sorted sessions (Advanced feature). */
    public function exportCsv(): void
    {
        $me = saha_require_permission('recordings.review');
        $filters = $this->readFilters();
        [$scopeSql, $scopeParams] = $this->reviewScope($me);
        $recordings = $this->search($filters, $scopeSql, $scopeParams);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="safespace-sessions-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, ['ID', 'Date', 'Patient', 'Email', 'Mode', 'Duration (s)', 'Dominant mood', 'Attention', 'Status', 'Therapist', 'Prompt', 'Follow-ups', 'Check-ins']);
        foreach ($recordings as $r) {
            fputcsv($out, [
                $r->getId(),
                $r->getCreatedAt(),
                $r->getPatientName(),
                $r->getPatientEmail(),
                $r->getModeLabel(),
                $r->getDurationSeconds(),
                $r->getMoodLabel(),
                $r->needsAttention() ? 'Yes' : 'No',
                $r->getStatusLabel(),
                $r->getTherapistName() ?? 'First available',
                $r->getPrompt() ?? ($r->getPromptTitle() ?? ''),
                $r->getFollowupDoneCount() . '/' . $r->getFollowupCount(),
                $r->getCheckinCount(),
            ]);
        }
        fclose($out);
        exit;
    }

    /** One session: player, mood overview, reply form, attached follow-ups CRUD, check-ins, and SMS alerts. */
    public function show(?Recording $recording = null, array $values = [], array $errors = []): void
    {
        $me = saha_require_permission('recordings.review');
        $recording ??= $this->findRecording((int)($_GET['id'] ?? 0));
        if ($recording === null || !$this->canAccess($me, $recording)) {
            $this->flash('danger', 'This session does not exist or was sent to another therapist.');
            $this->redirect('admin-recordings');
        }

        $editFollowUpId = (int)($_GET['edit_followup'] ?? 0);
        $editFollowUp = $editFollowUpId > 0 ? $this->findFollowUp($editFollowUpId) : null;
        if ($editFollowUp !== null && $editFollowUp->getRecordingId() !== $recording->getId()) {
            $editFollowUp = null;
        }

        $followups = $this->followUpsForRecording($recording->getId());
        $checkins = $this->checkinsForRecording($recording->getId());
        $insight = WellbeingInsight::analyzeSession($recording, $checkins, $followups);
        $trend = WellbeingInsight::analyzePatientTrend(
            $this->recentRecordingsForPatient($recording->getPatientId(), 5),
            $this->recentCheckinsForPatient($recording->getPatientId(), 10)
        );
        $aiDraft = WellbeingInsight::buildTherapistDraft($recording, $checkins, $followups, $trend);

        $this->title = 'Session of ' . $recording->getPatientName();
        $this->render('back/recording', [
            'recording' => $recording,
            'followups' => $followups,
            'checkins' => $checkins,
            'smsLogs' => $this->notificationsForRecording($recording->getId()),
            'insight' => $insight,
            'trend' => $trend,
            'aiDraft' => $aiDraft,
            'editFollowUp' => $editFollowUp,
            'values' => $values + ['note' => (string)$recording->getTherapistNote()],
            'errors' => $errors,
            'noteMin' => self::NOTE_MIN,
            'noteMax' => self::NOTE_MAX,
        ]);
    }

    /** Saves the therapist's reply and notifies the patient via SMS. */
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

        $therapistId = $recording->getTherapistId() ?? ($me['role'] === 'therapist' ? $me['id'] : null);
        $statement = $this->db()->prepare(
            "UPDATE recording SET therapist_note = :note, therapist_id = :therapist_id, status = 'reviewed', reviewed_at = NOW()
             WHERE id = :id"
        );
        $statement->execute(['note' => $note, 'therapist_id' => $therapistId, 'id' => $recording->getId()]);

        // Advanced feature: send SMS notification to patient when session is reviewed.
        $therapistLabel = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));
        $sms = $this->sms()->notifyUser(
            $recording->getPatientId(),
            'session_reviewed',
            "Saha+ SafeSpace: $therapistLabel reviewed your session from " . format_date($recording->getCreatedAt(), false) . '. Log in to read their reply.',
            $recording->getId()
        );

        $this->flash('success', 'Your reply was saved and an SMS alert (' . $sms->getChannelLabel() . ') was triggered for ' . $recording->getPatientName() . '.');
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

    /** @return array{q: string, status: string, mood: string, attention: bool, sort: string} */
    private function readFilters(): array
    {
        $sort = (string)($_GET['sort'] ?? 'priority');
        if (!isset(self::SORTS[$sort])) {
            $sort = 'priority';
        }
        return [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'status' => (string)($_GET['status'] ?? ''),
            'mood' => (string)($_GET['mood'] ?? ''),
            'attention' => ($_GET['attention'] ?? '') === '1',
            'sort' => $sort,
        ];
    }

    /** @return list<Recording> */
    private function search(array $filters, string $scopeSql, array $scopeParams): array
    {
        $where = [$scopeSql];
        $params = $scopeParams;
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(p.first_name LIKE :q1 OR p.last_name LIKE :q2 OR p.email LIKE :q3 OR CONCAT(p.first_name, \' \', p.last_name) LIKE :q4 OR r.prompt LIKE :q5 OR rp.title LIKE :q6)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like, 'q5' => $like, 'q6' => $like];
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

        $orderBy = match ($filters['sort']) {
            'newest' => 'r.created_at DESC, r.id DESC',
            'oldest' => 'r.created_at ASC, r.id ASC',
            'duration_desc' => 'r.duration_seconds DESC, r.created_at DESC',
            'duration_asc' => 'r.duration_seconds ASC, r.created_at DESC',
            'patient_asc' => 'p.last_name ASC, p.first_name ASC, r.created_at DESC',
            'status' => "r.status = 'reviewed', r.created_at DESC",
            default => "r.status = 'reviewed', r.attention DESC, r.created_at DESC, r.id DESC",
        };

        $sql = self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' LIMIT 200';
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
