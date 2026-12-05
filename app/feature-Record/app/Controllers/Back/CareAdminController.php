<?php
declare(strict_types=1);

/**
 * Back Office CRUD + Search/Sort for SafeSpace supporting entities:
 *  - Guided Prompts (`reflection_prompt`)
 *  - Follow-up Action Plans (`session_followup`, JOIN `recording` + `user`)
 *  - Post-session Mood Check-ins (`session_checkin`, JOIN `recording` + `user`)
 *  - SMS Notifications Log (`sms_notification`, JOIN `user`)
 */
final class CareAdminController extends Controller
{
    protected string $page = 'admin-prompts';
    protected string $title = 'SafeSpace Care Management';
    protected string $layout = 'layout';
    protected array $stylesheets = ['assets/css/record.css'];
    protected array $scripts = ['assets/js/forms.js'];

    /* ---------- 1. Guided Prompts CRUD ---------- */

    public function prompts(): void
    {
        saha_require_permission('recordings.review');
        $this->page = 'admin-prompts';
        $this->title = 'Guided prompts';

        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'category' => (string)($_GET['category'] ?? ''),
            'active' => (string)($_GET['active'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'popular'),
        ];

        $where = ['1 = 1'];
        $params = [];
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(rp.title LIKE :q1 OR rp.question LIKE :q2)';
            $params += ['q1' => $like, 'q2' => $like];
        }
        if (isset(ReflectionPrompt::CATEGORIES[$filters['category']])) {
            $where[] = 'rp.category = :category';
            $params['category'] = $filters['category'];
        }
        if ($filters['active'] === '1' || $filters['active'] === '0') {
            $where[] = 'rp.is_active = :active';
            $params['active'] = (int)$filters['active'];
        }

        $orderBy = match ($filters['sort']) {
            'newest' => 'rp.created_at DESC, rp.id DESC',
            'title' => 'rp.title ASC',
            'duration' => 'rp.suggested_seconds DESC',
            default => 'usage_count DESC, rp.id ASC',
        };

        $stmt = $this->db()->prepare(
            'SELECT rp.*, u.first_name AS author_first_name, u.last_name AS author_last_name,
                    (SELECT COUNT(*) FROM recording r WHERE r.prompt_id = rp.id) AS usage_count
             FROM reflection_prompt rp
             LEFT JOIN user u ON u.id = rp.created_by
             WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy
        );
        $stmt->execute($params);
        $prompts = array_map([ReflectionPrompt::class, 'fromArray'], $stmt->fetchAll());

        $editId = (int)($_GET['edit'] ?? 0);
        $editPrompt = $editId > 0 ? $this->findPrompt($editId) : null;

        $this->render('back/prompts', [
            'prompts' => $prompts,
            'editPrompt' => $editPrompt,
            'filters' => $filters,
        ]);
    }

    public function promptSave(): void
    {
        $me = saha_require_permission('recordings.review');
        $this->requirePost('admin-prompts');
        $id = (int)($_POST['id'] ?? 0);

        [$data, $errors] = $this->validatePromptInput($_POST, true);
        if ($errors !== []) {
            $this->flash('danger', reset($errors));
            $this->redirect('admin-prompts' . ($id > 0 ? '&edit=' . $id : ''));
        }

        if ($id > 0) {
            $existing = $this->findPrompt($id);
            if ($existing === null) {
                $this->flash('danger', 'Prompt not found.');
                $this->redirect('admin-prompts');
            }
            $stmt = $this->db()->prepare(
                'UPDATE reflection_prompt SET title = :title, question = :question, category = :category,
                        recommended_mode = :mode, suggested_seconds = :seconds, is_active = :active WHERE id = :id'
            );
            $stmt->execute([
                'title' => $data['title'],
                'question' => $data['question'],
                'category' => $data['category'],
                'mode' => $data['recommended_mode'],
                'seconds' => $data['suggested_seconds'],
                'active' => $data['is_active'],
                'id' => $id,
            ]);
            $this->flash('success', 'Guided prompt updated.');
        } else {
            $stmt = $this->db()->prepare(
                'INSERT INTO reflection_prompt (created_by, title, question, category, recommended_mode, suggested_seconds, is_active)
                 VALUES (:created_by, :title, :question, :category, :mode, :seconds, :active)'
            );
            $stmt->execute([
                'created_by' => (int)$me['id'],
                'title' => $data['title'],
                'question' => $data['question'],
                'category' => $data['category'],
                'mode' => $data['recommended_mode'],
                'seconds' => $data['suggested_seconds'],
                'active' => $data['is_active'],
            ]);
            $this->flash('success', 'New guided prompt created.');
        }
        $this->redirect('admin-prompts');
    }

    public function promptDelete(): void
    {
        saha_require_permission('recordings.review');
        $this->requirePost('admin-prompts');
        $prompt = $this->findPrompt((int)($_POST['id'] ?? 0));
        if ($prompt === null) {
            $this->flash('danger', 'Prompt not found.');
            $this->redirect('admin-prompts');
        }
        $stmt = $this->db()->prepare('DELETE FROM reflection_prompt WHERE id = :id');
        $stmt->execute(['id' => $prompt->getId()]);
        $this->flash('success', 'Prompt "' . $prompt->getTitle() . '" deleted.');
        $this->redirect('admin-prompts');
    }

    /* ---------- 2. Follow-up Action Plans CRUD (JOIN `recording`) ---------- */

    public function followups(): void
    {
        $me = saha_require_permission('recordings.review');
        $this->page = 'admin-followups';
        $this->title = 'Follow-up plans';

        [$scopeSql, $scopeParams] = $this->reviewScope($me);
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'status' => (string)($_GET['status'] ?? ''),
            'priority' => (string)($_GET['priority'] ?? ''),
            'category' => (string)($_GET['category'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'due_asc'),
        ];

        $where = [$scopeSql];
        $params = $scopeParams;
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(sf.title LIKE :q1 OR sf.instructions LIKE :q2 OR p.first_name LIKE :q3 OR p.last_name LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (isset(SessionFollowUp::STATUSES[$filters['status']])) {
            $where[] = 'sf.status = :status';
            $params['status'] = $filters['status'];
        }
        if (isset(SessionFollowUp::PRIORITIES[$filters['priority']])) {
            $where[] = 'sf.priority = :priority';
            $params['priority'] = $filters['priority'];
        }
        if (isset(SessionFollowUp::CATEGORIES[$filters['category']])) {
            $where[] = 'sf.category = :category';
            $params['category'] = $filters['category'];
        }

        $orderBy = match ($filters['sort']) {
            'due_desc' => 'sf.due_date DESC, sf.id DESC',
            'priority' => "FIELD(sf.priority, 'high', 'medium', 'low'), sf.due_date ASC",
            'newest' => 'sf.created_at DESC, sf.id DESC',
            'patient' => 'p.last_name ASC, p.first_name ASC, sf.due_date ASC',
            default => "sf.status = 'completed', sf.due_date ASC, FIELD(sf.priority, 'high', 'medium', 'low')",
        };

        $stmt = $this->db()->prepare(self::SELECT_FOLLOWUP . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' LIMIT 200');
        $stmt->execute($params);
        $followups = array_map([SessionFollowUp::class, 'fromArray'], $stmt->fetchAll());

        // Recordings in scope for assigning new follow-ups
        $recStmt = $this->db()->prepare(self::SELECT . " WHERE $scopeSql ORDER BY r.created_at DESC LIMIT 100");
        $recStmt->execute($scopeParams);
        $recordings = array_map([Recording::class, 'fromArray'], $recStmt->fetchAll());

        $editId = (int)($_GET['edit'] ?? 0);
        $editFollowUp = $editId > 0 ? $this->findFollowUp($editId) : null;

        $statsStmt = $this->db()->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(sf.status != 'completed'), 0) AS open_count,
                    COALESCE(SUM(sf.status = 'completed'), 0) AS done_count,
                    COALESCE(SUM(sf.status != 'completed' AND sf.due_date < CURDATE()), 0) AS overdue_count
             FROM session_followup sf JOIN recording r ON r.id = sf.recording_id WHERE $scopeSql"
        );
        $statsStmt->execute($scopeParams);
        $stats = array_map('intval', (array)$statsStmt->fetch());

        $this->render('back/followups', [
            'followups' => $followups,
            'recordings' => $recordings,
            'editFollowUp' => $editFollowUp,
            'filters' => $filters,
            'stats' => $stats,
        ]);
    }

    public function followupSave(): void
    {
        $me = saha_require_permission('recordings.review');
        $id = (int)($_POST['id'] ?? 0);
        $recordingId = (int)($_POST['recording_id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'followups');
        $fallback = $returnTo === 'recording' && $recordingId > 0 ? 'admin-recording&id=' . $recordingId : 'admin-followups';
        $this->requirePost($fallback);

        $recording = $this->findRecording($recordingId);
        if ($recording === null || !$this->canAccess($me, $recording)) {
            $this->flash('danger', 'Recording not found or outside your access.');
            $this->redirect('admin-followups');
        }

        [$data, $errors] = $this->validateFollowUpInput($_POST, $id === 0, true);
        if ($errors !== []) {
            $this->flash('danger', reset($errors));
            $this->redirect($fallback . ($id > 0 && $returnTo !== 'recording' ? '&edit=' . $id : ''));
        }

        // Business rule: sessions with elevated attention default to high priority on creation.
        $priority = ($id === 0 && $recording->needsAttention() && $data['priority'] === 'medium') ? 'high' : $data['priority'];
        $completedAt = $data['status'] === 'completed' ? date('Y-m-d H:i:s') : null;

        if ($id > 0) {
            $existing = $this->findFollowUp($id);
            if ($existing === null) {
                $this->flash('danger', 'Follow-up action not found.');
                $this->redirect($fallback);
            }
            $stmt = $this->db()->prepare(
                'UPDATE session_followup SET recording_id = :recording_id, title = :title, instructions = :instructions,
                        category = :category, priority = :priority, due_date = :due_date, status = :status,
                        patient_note = :patient_note, completed_at = :completed_at WHERE id = :id'
            );
            $stmt->execute([
                'recording_id' => $recording->getId(),
                'title' => $data['title'],
                'instructions' => $data['instructions'],
                'category' => $data['category'],
                'priority' => $priority,
                'due_date' => $data['due_date'],
                'status' => $data['status'],
                'patient_note' => $data['patient_note'],
                'completed_at' => $completedAt,
                'id' => $id,
            ]);
            $this->flash('success', 'Follow-up action updated.');
        } else {
            $stmt = $this->db()->prepare(
                'INSERT INTO session_followup (recording_id, author_id, title, instructions, category, priority, due_date, status, patient_note, completed_at)
                 VALUES (:recording_id, :author_id, :title, :instructions, :category, :priority, :due_date, :status, :patient_note, :completed_at)'
            );
            $stmt->execute([
                'recording_id' => $recording->getId(),
                'author_id' => (int)$me['id'],
                'title' => $data['title'],
                'instructions' => $data['instructions'],
                'category' => $data['category'],
                'priority' => $priority,
                'due_date' => $data['due_date'],
                'status' => $data['status'],
                'patient_note' => $data['patient_note'],
                'completed_at' => $completedAt,
            ]);

            if ($priority === 'high') {
                $this->sms()->notifyUser(
                    $recording->getPatientId(),
                    'followup_assigned',
                    "Saha+ Care Plan: Your therapist added a high-priority follow-up ({$data['title']}) due {$data['due_date']}.",
                    $recording->getId()
                );
            }
            $this->flash('success', 'Follow-up action assigned to ' . $recording->getPatientName() . '.');
        }
        $this->redirect($returnTo === 'recording' ? 'admin-recording&id=' . $recording->getId() : 'admin-followups');
    }

    public function followupDelete(): void
    {
        $me = saha_require_permission('recordings.review');
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'followups');
        $existing = $this->findFollowUp($id);
        $fallback = $existing !== null && $returnTo === 'recording' ? 'admin-recording&id=' . $existing->getRecordingId() : 'admin-followups';
        $this->requirePost($fallback);

        if ($existing === null) {
            $this->flash('danger', 'Follow-up action not found.');
            $this->redirect('admin-followups');
        }
        $rec = $this->findRecording($existing->getRecordingId());
        if ($rec === null || !$this->canAccess($me, $rec)) {
            $this->flash('danger', 'Access denied.');
            $this->redirect('admin-followups');
        }
        $stmt = $this->db()->prepare('DELETE FROM session_followup WHERE id = :id');
        $stmt->execute(['id' => $existing->getId()]);
        $this->flash('success', 'Follow-up action deleted.');
        $this->redirect($fallback);
    }

    /* ---------- 3. Post-session Mood Check-ins (Back Office moderation / flagging) ---------- */

    public function checkins(): void
    {
        $me = saha_require_permission('recordings.review');
        $this->page = 'admin-checkins';
        $this->title = 'Mood check-ins';

        [$scopeSql, $scopeParams] = $this->reviewScope($me);
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'flag' => (string)($_GET['flag'] ?? ''),
            'mood_max' => (string)($_GET['mood_max'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'newest'),
        ];

        $where = [$scopeSql];
        $params = $scopeParams;
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(sc.note LIKE :q1 OR sc.triggers LIKE :q2 OR p.first_name LIKE :q3 OR p.last_name LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (isset(SessionCheckin::FLAGS[$filters['flag']])) {
            $where[] = 'sc.therapist_flag = :flag';
            $params['flag'] = $filters['flag'];
        }
        if (in_array($filters['mood_max'], ['1', '2', '3', '4', '5'], true)) {
            $where[] = 'sc.mood_score <= :mood_max';
            $params['mood_max'] = (int)$filters['mood_max'];
        }

        $orderBy = match ($filters['sort']) {
            'mood_asc' => 'sc.mood_score ASC, sc.created_at DESC',
            'mood_desc' => 'sc.mood_score DESC, sc.created_at DESC',
            'flag' => "FIELD(sc.therapist_flag, 'urgent', 'monitor', 'none'), sc.created_at DESC",
            default => 'sc.created_at DESC, sc.id DESC',
        };

        $stmt = $this->db()->prepare(self::SELECT_CHECKIN . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy . ' LIMIT 200');
        $stmt->execute($params);
        $checkins = array_map([SessionCheckin::class, 'fromArray'], $stmt->fetchAll());

        $this->render('back/checkins', [
            'checkins' => $checkins,
            'filters' => $filters,
        ]);
    }

    public function checkinFlag(): void
    {
        $me = saha_require_permission('recordings.review');
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'checkins');
        $existing = $this->findCheckin($id);
        $fallback = $existing !== null && $returnTo === 'recording' ? 'admin-recording&id=' . $existing->getRecordingId() : 'admin-checkins';
        $this->requirePost($fallback);

        if ($existing === null) {
            $this->flash('danger', 'Check-in not found.');
            $this->redirect('admin-checkins');
        }
        $rec = $this->findRecording($existing->getRecordingId());
        if ($rec === null || !$this->canAccess($me, $rec)) {
            $this->flash('danger', 'Access denied.');
            $this->redirect('admin-checkins');
        }
        $flag = (string)($_POST['therapist_flag'] ?? 'none');
        if (!isset(SessionCheckin::FLAGS[$flag])) {
            $this->flash('danger', 'Invalid clinical flag.');
            $this->redirect($fallback);
        }
        $stmt = $this->db()->prepare('UPDATE session_checkin SET therapist_flag = :flag WHERE id = :id');
        $stmt->execute(['flag' => $flag, 'id' => $existing->getId()]);
        $this->flash('success', 'Check-in flag updated to ' . SessionCheckin::FLAGS[$flag] . '.');
        $this->redirect($fallback);
    }

    public function checkinDelete(): void
    {
        saha_require_role('admin');
        $this->requirePost('admin-checkins');
        $existing = $this->findCheckin((int)($_POST['id'] ?? 0));
        if ($existing === null) {
            $this->flash('danger', 'Check-in not found.');
            $this->redirect('admin-checkins');
        }
        $stmt = $this->db()->prepare('DELETE FROM session_checkin WHERE id = :id');
        $stmt->execute(['id' => $existing->getId()]);
        $this->flash('success', 'Check-in deleted.');
        $this->redirect('admin-checkins');
    }

    /* ---------- 4. SMS Notification Center ---------- */

    public function notifications(): void
    {
        saha_require_permission('recordings.review');
        $this->page = 'admin-notifications';
        $this->title = 'SMS alerts log';

        $event = (string)($_GET['event'] ?? '');
        $channel = (string)($_GET['channel'] ?? '');
        $where = ['1 = 1'];
        $params = [];
        if (isset(SmsNotification::EVENTS[$event])) {
            $where[] = 's.event_type = :event';
            $params['event'] = $event;
        }
        if (isset(SmsNotification::CHANNELS[$channel])) {
            $where[] = 's.channel_status = :channel';
            $params['channel'] = $channel;
        }

        $stmt = $this->db()->prepare(
            'SELECT s.*, u.first_name AS recipient_first_name, u.last_name AS recipient_last_name
             FROM sms_notification s
             LEFT JOIN user u ON u.id = s.recipient_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY s.created_at DESC, s.id DESC LIMIT 150'
        );
        $stmt->execute($params);
        $logs = array_map([SmsNotification::class, 'fromArray'], $stmt->fetchAll());

        $stats = array_map('intval', (array)$this->db()->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(channel_status = 'sent_twilio'), 0) AS sent_twilio,
                    COALESCE(SUM(channel_status = 'simulated_local'), 0) AS simulated_local,
                    COALESCE(SUM(channel_status = 'failed'), 0) AS failed
             FROM sms_notification"
        )->fetch());

        $this->render('back/notifications', [
            'logs' => $logs,
            'stats' => $stats,
            'filters' => ['event' => $event, 'channel' => $channel],
        ]);
    }

    public function sendOverdueSms(): void
    {
        $me = saha_require_permission('recordings.review');
        $returnTo = (string)($_POST['return_to'] ?? 'notifications');
        $target = $returnTo === 'followups' ? 'admin-followups' : 'admin-notifications';
        $this->requirePost($target);

        $scopeId = ($me['role'] ?? '') === 'admin' ? null : (int)$me['id'];
        $sent = $this->sms()->sendOverdueReminders($scopeId);
        if ($sent > 0) {
            $this->flash('success', "Sent $sent overdue care-plan reminder SMS alert(s).");
        } else {
            $this->flash('success', 'No new overdue care-plan reminders needed today.');
        }
        $this->redirect($target);
    }
}
