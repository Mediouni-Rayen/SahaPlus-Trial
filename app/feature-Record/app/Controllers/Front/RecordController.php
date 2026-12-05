<?php
declare(strict_types=1);

/**
 * Front Office: record a session, manage my sessions, guided prompts, follow-up actions,
 * post-session mood check-ins, and printable wellbeing reports.
 */
final class RecordController extends Controller
{
    public const MAX_SECONDS = 180;
    public const MAX_BYTES = 35 * 1024 * 1024;

    private const FILE_TYPES = [
        'video/webm' => 'webm', 'audio/webm' => 'webm', 'video/x-matroska' => 'webm',
        'video/mp4' => 'mp4', 'audio/mp4' => 'mp4', 'audio/x-m4a' => 'mp4', 'audio/ogg' => 'ogg', 'video/ogg' => 'ogg',
    ];

    private const MODULES = [
        'home' => 'feature-BodyAtlas', 'body-atlas' => 'feature-BodyAtlas', 'health-map' => 'feature-MedicalMap',
        'blood-donation' => 'feature-Sang', 'health-guide' => 'feature-AI',
    ];

    private const SORTS = [
        'newest' => 'Newest first',
        'oldest' => 'Oldest first',
        'duration_desc' => 'Longest duration',
        'duration_asc' => 'Shortest duration',
        'mood' => 'Dominant mood',
    ];

    /** The recorder page connected to guided prompts (`reflection_prompt`) and therapists (`user`). */
    public function index(): void
    {
        $me = saha_require_login();
        $this->title = 'SafeSpace';
        $this->render('front/record', [
            'tab' => 'record',
            'therapists' => $this->therapists(),
            'prompts' => $this->activePrompts(),
            'myCount' => $this->countMine((int)$me['id']),
            'maxSeconds' => self::MAX_SECONDS,
            'maxBytes' => self::MAX_BYTES,
            'externalScripts' => ['https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js'],
            'pageScripts' => ['assets/js/record.js'],
        ]);
    }

    /** Receives a session sent with fetch() (multipart form). Answers in JSON. */
    public function upload(): void
    {
        $me = saha_current_user();
        if ($me === null) {
            $this->json(['ok' => false, 'message' => 'Your session has expired. Log in again, then send the recording.'], 401);
        }
        if ($_POST === [] && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->json(['ok' => false, 'message' => 'The recording is too big to be sent. Record a shorter session.'], 413);
        }
        if (!$this->validCsrf()) {
            $this->json(['ok' => false, 'message' => 'The page has expired. Reload it and try again.'], 403);
        }

        [$data, $errors] = $this->validateUpload($_POST, $_FILES['recording'] ?? null);
        if ($errors !== []) {
            $this->json(['ok' => false, 'message' => reset($errors), 'errors' => $errors], 422);
        }

        $enoughData = $data['frames'] >= Recording::MIN_FRAMES && $data['faceRatio'] >= Recording::MIN_FACE_RATIO;
        $dominant = null;
        $attention = false;
        if ($enoughData) {
            $sorted = $data['expressions'];
            arsort($sorted);
            $dominant = (string)array_key_first($sorted);
            foreach (Recording::indicatorsFor($data['expressions']) as $indicator) {
                $attention = $attention || $indicator['level'] === 'high';
            }
        }

        if (!is_dir(self::STORAGE) && !mkdir(self::STORAGE, 0775, true)) {
            $this->json(['ok' => false, 'message' => 'The server cannot store recordings (storage folder).'], 500);
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $data['extension'];
        if (!move_uploaded_file($data['tmpFile'], self::STORAGE . '/' . $fileName)) {
            $this->json(['ok' => false, 'message' => 'The recording could not be saved. Try again.'], 500);
        }

        try {
            $statement = $this->db()->prepare(
                'INSERT INTO recording (patient_id, therapist_id, prompt_id, mode, prompt, file_name, mime_type, file_size, duration_seconds,
                                        expressions, face_ratio, frames, timeline, dominant_mood, attention)
                 VALUES (:patient_id, :therapist_id, :prompt_id, :mode, :prompt, :file_name, :mime_type, :file_size, :duration_seconds,
                         :expressions, :face_ratio, :frames, :timeline, :dominant_mood, :attention)'
            );
            $statement->execute([
                'patient_id' => $me['id'],
                'therapist_id' => $data['therapistId'],
                'prompt_id' => $data['promptId'],
                'mode' => $data['mode'],
                'prompt' => $data['prompt'] !== '' ? $data['prompt'] : null,
                'file_name' => $fileName,
                'mime_type' => $data['mimeType'],
                'file_size' => $data['fileSize'],
                'duration_seconds' => $data['duration'],
                'expressions' => json_encode($data['expressions']),
                'face_ratio' => round($data['faceRatio'], 3),
                'frames' => $data['frames'],
                'timeline' => json_encode($data['timeline']),
                'dominant_mood' => $dominant,
                'attention' => $attention ? 1 : 0,
            ]);
        } catch (PDOException $exception) {
            unlink(self::STORAGE . '/' . $fileName);
            throw $exception;
        }
        $id = (int)$this->db()->lastInsertId();

        // Business Rule + SMS Alert: elevated wellbeing indicators notify the therapist.
        if ($attention) {
            $patientLabel = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));
            $this->sms()->notifyTherapistOrPool(
                $data['therapistId'],
                'attention_alert',
                "Saha+ SafeSpace Alert: Session #$id from $patientLabel has elevated wellbeing indicators and needs priority review.",
                $id
            );
        }

        // Intelligent Business Rule: detect consecutive distress or declining mood trend across recent sessions.
        $trend = WellbeingInsight::analyzePatientTrend(
            $this->recentRecordingsForPatient((int)$me['id'], 5),
            $this->recentCheckinsForPatient((int)$me['id'], 10)
        );
        if ($trend['should_alert'] && !$this->hasTrendAlertToday((int)$me['id'])) {
            $patientLabel = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));
            $this->sms()->notifyTherapistOrPool(
                $data['therapistId'],
                'trend_warning',
                "Saha+ Trend Alert: $patientLabel shows a {$trend['label']} ({$trend['attention_streak']} consecutive signals). Proactive check-in recommended.",
                $id
            );
        }

        $to = $data['therapistId'] !== null ? $this->therapists()[$data['therapistId']] : 'the first available therapist';
        $this->flash('success', 'Your session was sent to ' . $to . '. You will see the reply here.');
        $this->json(['ok' => true, 'redirect' => base_url('index.php?page=my-recording&id=' . $id)]);
    }

    /** My sent sessions with server-side search, filter, and sort. */
    public function mine(): void
    {
        $me = saha_require_login();
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'status' => (string)($_GET['status'] ?? ''),
            'mood' => (string)($_GET['mood'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'newest'),
        ];
        if (!isset(self::SORTS[$filters['sort']])) {
            $filters['sort'] = 'newest';
        }

        $where = ['r.patient_id = :id'];
        $params = ['id' => (int)$me['id']];
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(r.prompt LIKE :q1 OR rp.title LIKE :q2 OR t.first_name LIKE :q3 OR t.last_name LIKE :q4)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        if (isset(Recording::STATUSES[$filters['status']])) {
            $where[] = 'r.status = :status';
            $params['status'] = $filters['status'];
        }
        if (isset(Recording::MOODS[$filters['mood']])) {
            $where[] = 'r.dominant_mood = :mood';
            $params['mood'] = $filters['mood'];
        }

        $orderBy = match ($filters['sort']) {
            'oldest' => 'r.created_at ASC, r.id ASC',
            'duration_desc' => 'r.duration_seconds DESC, r.created_at DESC',
            'duration_asc' => 'r.duration_seconds ASC, r.created_at DESC',
            'mood' => 'r.dominant_mood IS NULL, r.dominant_mood ASC, r.created_at DESC',
            default => 'r.created_at DESC, r.id DESC',
        };

        $stmt = $this->db()->prepare(self::SELECT . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy);
        $stmt->execute($params);
        $recordings = array_map([Recording::class, 'fromArray'], $stmt->fetchAll());

        $trend = WellbeingInsight::analyzePatientTrend(
            $this->recentRecordingsForPatient((int)$me['id'], 5),
            $this->recentCheckinsForPatient((int)$me['id'], 10)
        );

        $this->title = 'My sessions';
        $this->render('front/mine', [
            'tab' => 'mine',
            'recordings' => $recordings,
            'filters' => $filters,
            'sorts' => self::SORTS,
            'totalMine' => $this->countMine((int)$me['id']),
            'trend' => $trend,
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    /** One of my sessions: summary, edit before review, follow-ups CRUD, and check-ins CRUD. */
    public function show(): void
    {
        $me = saha_require_login();
        $recording = $this->findRecording((int)($_GET['id'] ?? 0));
        if ($recording !== null && $recording->getPatientId() !== $me['id'] && $this->canAccess($me, $recording)) {
            $this->redirect('admin-recording&id=' . $recording->getId());
        }
        if ($recording === null || $recording->getPatientId() !== $me['id']) {
            $this->flash('danger', 'This session does not exist.');
            $this->redirect('my-recordings');
        }

        $editFollowUpId = (int)($_GET['edit_followup'] ?? 0);
        $editFollowUp = $editFollowUpId > 0 ? $this->findFollowUp($editFollowUpId) : null;
        if ($editFollowUp !== null && $editFollowUp->getRecordingId() !== $recording->getId()) {
            $editFollowUp = null;
        }

        $editCheckinId = (int)($_GET['edit_checkin'] ?? 0);
        $editCheckin = $editCheckinId > 0 ? $this->findCheckin($editCheckinId) : null;
        if ($editCheckin !== null && $editCheckin->getRecordingId() !== $recording->getId()) {
            $editCheckin = null;
        }

        $followups = $this->followUpsForRecording($recording->getId());
        $checkins = $this->checkinsForRecording($recording->getId());
        $insight = WellbeingInsight::analyzeSession($recording, $checkins, $followups);
        $trend = WellbeingInsight::analyzePatientTrend(
            $this->recentRecordingsForPatient((int)$me['id'], 5),
            $this->recentCheckinsForPatient((int)$me['id'], 10)
        );

        $this->title = 'My session';
        $this->render('front/show', [
            'tab' => 'mine',
            'recording' => $recording,
            'therapists' => $this->therapists(),
            'prompts' => $this->activePrompts(),
            'followups' => $followups,
            'checkins' => $checkins,
            'insight' => $insight,
            'trend' => $trend,
            'editFollowUp' => $editFollowUp,
            'editCheckin' => $editCheckin,
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    /** Front Office UPDATE on Recording (prompt + target therapist) while status = 'sent'. */
    public function update(): void
    {
        $me = saha_require_login();
        $this->requirePost('my-recordings');
        $recording = $this->findRecording((int)($_POST['id'] ?? 0));
        if ($recording === null || $recording->getPatientId() !== $me['id']) {
            $this->flash('danger', 'This session does not exist.');
            $this->redirect('my-recordings');
        }
        // Business rule: reviewed sessions are locked so clinical context cannot be altered post-review.
        if ($recording->isReviewed()) {
            $this->flash('danger', 'This session has already been reviewed by a therapist and is now locked.');
            $this->redirect('my-recording&id=' . $recording->getId());
        }

        $promptText = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($_POST['prompt'] ?? '')) ?? '');
        if (text_length($promptText) > 200) {
            $this->flash('danger', 'Reflection prompt cannot exceed 200 characters.');
            $this->redirect('my-recording&id=' . $recording->getId());
        }

        $promptId = null;
        $rawPromptId = (string)($_POST['prompt_id'] ?? '');
        if ($rawPromptId !== '') {
            $candidate = $this->findPrompt((int)$rawPromptId);
            if ($candidate === null) {
                $this->flash('danger', 'Selected guided prompt was not found.');
                $this->redirect('my-recording&id=' . $recording->getId());
            }
            $promptId = $candidate->getId();
        }

        $therapistId = null;
        $rawTherapist = (string)($_POST['therapist_id'] ?? 'any');
        if ($rawTherapist !== '' && $rawTherapist !== 'any') {
            $tid = (int)$rawTherapist;
            if (!isset($this->therapists()[$tid])) {
                $this->flash('danger', 'This therapist is not available.');
                $this->redirect('my-recording&id=' . $recording->getId());
            }
            $therapistId = $tid;
        }

        $stmt = $this->db()->prepare(
            'UPDATE recording SET prompt = :prompt, prompt_id = :prompt_id, therapist_id = :therapist_id WHERE id = :id AND patient_id = :patient_id'
        );
        $stmt->execute([
            'prompt' => $promptText !== '' ? $promptText : null,
            'prompt_id' => $promptId,
            'therapist_id' => $therapistId,
            'id' => $recording->getId(),
            'patient_id' => $me['id'],
        ]);

        $this->flash('success', 'Session details updated.');
        $this->redirect('my-recording&id=' . $recording->getId());
    }

    /** Deletes one of my sessions (row + file). */
    public function delete(): void
    {
        $me = saha_require_login();
        $this->requirePost('my-recordings');
        $recording = $this->findRecording((int)($_POST['id'] ?? 0));
        if ($recording === null || $recording->getPatientId() !== $me['id']) {
            $this->flash('danger', 'This session does not exist.');
            $this->redirect('my-recordings');
        }
        $this->deleteRecording($recording);
        $this->flash('success', 'The session of ' . format_date($recording->getCreatedAt()) . ' was deleted.');
        $this->redirect('my-recordings');
    }

    /** Printable / PDF-ready Session Wellbeing Report (Front & Back accessible). */
    public function report(): void
    {
        $me = saha_require_login();
        $recording = $this->findRecording((int)($_GET['id'] ?? 0));
        if ($recording === null || !$this->canAccess($me, $recording)) {
            $this->flash('danger', 'You cannot view this session report.');
            $this->redirect('my-recordings');
        }
        $followups = $this->followUpsForRecording($recording->getId());
        $checkins = $this->checkinsForRecording($recording->getId());
        require __DIR__ . '/../../Views/pages/front/report.php';
    }

    /* ---------- Front Office CRUD: Guided Prompts (`reflection_prompt`) ---------- */

    public function prompts(): void
    {
        $me = saha_require_login();
        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'category' => (string)($_GET['category'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'popular'),
        ];

        $where = ['(rp.is_active = 1 OR rp.created_by = :me)'];
        $params = ['me' => (int)$me['id']];
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(rp.title LIKE :q1 OR rp.question LIKE :q2)';
            $params += ['q1' => $like, 'q2' => $like];
        }
        if (isset(ReflectionPrompt::CATEGORIES[$filters['category']])) {
            $where[] = 'rp.category = :category';
            $params['category'] = $filters['category'];
        }
        $orderBy = match ($filters['sort']) {
            'newest' => 'rp.created_at DESC, rp.id DESC',
            'title' => 'rp.title ASC',
            'duration' => 'rp.suggested_seconds ASC',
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
        if ($editPrompt !== null && $editPrompt->getCreatedBy() !== (int)$me['id']) {
            $editPrompt = null;
        }

        $this->title = 'Guided prompts';
        $this->render('front/prompts', [
            'tab' => 'prompts',
            'prompts' => $prompts,
            'editPrompt' => $editPrompt,
            'filters' => $filters,
            'meId' => (int)$me['id'],
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    public function promptSave(): void
    {
        $me = saha_require_login();
        $this->requirePost('my-prompts');
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            $existing = $this->findPrompt($id);
            if ($existing === null || $existing->getCreatedBy() !== (int)$me['id']) {
                $this->flash('danger', 'You can only edit prompts you created.');
                $this->redirect('my-prompts');
            }
        }

        [$data, $errors] = $this->validatePromptInput($_POST, false);
        if ($errors !== []) {
            $this->flash('danger', reset($errors));
            $this->redirect('my-prompts' . ($id > 0 ? '&edit=' . $id : ''));
        }

        if ($id > 0) {
            $stmt = $this->db()->prepare(
                'UPDATE reflection_prompt SET title = :title, question = :question, category = :category,
                        recommended_mode = :mode, suggested_seconds = :seconds WHERE id = :id AND created_by = :me'
            );
            $stmt->execute([
                'title' => $data['title'],
                'question' => $data['question'],
                'category' => $data['category'],
                'mode' => $data['recommended_mode'],
                'seconds' => $data['suggested_seconds'],
                'id' => $id,
                'me' => (int)$me['id'],
            ]);
            $this->flash('success', 'Your custom prompt was updated.');
        } else {
            $stmt = $this->db()->prepare(
                'INSERT INTO reflection_prompt (created_by, title, question, category, recommended_mode, suggested_seconds, is_active)
                 VALUES (:created_by, :title, :question, :category, :mode, :seconds, 1)'
            );
            $stmt->execute([
                'created_by' => (int)$me['id'],
                'title' => $data['title'],
                'question' => $data['question'],
                'category' => $data['category'],
                'mode' => $data['recommended_mode'],
                'seconds' => $data['suggested_seconds'],
            ]);
            $this->flash('success', 'Your custom guided prompt was created.');
        }
        $this->redirect('my-prompts');
    }

    public function promptDelete(): void
    {
        $me = saha_require_login();
        $this->requirePost('my-prompts');
        $prompt = $this->findPrompt((int)($_POST['id'] ?? 0));
        if ($prompt === null || $prompt->getCreatedBy() !== (int)$me['id']) {
            $this->flash('danger', 'You can only delete prompts you created.');
            $this->redirect('my-prompts');
        }
        $stmt = $this->db()->prepare('DELETE FROM reflection_prompt WHERE id = :id AND created_by = :me');
        $stmt->execute(['id' => $prompt->getId(), 'me' => (int)$me['id']]);
        $this->flash('success', 'Prompt deleted.');
        $this->redirect('my-prompts');
    }

    /* ---------- Front Office CRUD: Care Plan (`session_followup`) & Check-ins (`session_checkin`) ---------- */

    public function care(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];

        $filters = [
            'q' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 80),
            'status' => (string)($_GET['status'] ?? ''),
            'priority' => (string)($_GET['priority'] ?? ''),
            'sort' => (string)($_GET['sort'] ?? 'due_asc'),
        ];

        // Load patient's recordings for dropdown when creating a follow-up / check-in
        $recStmt = $this->db()->prepare(self::SELECT . ' WHERE r.patient_id = :me ORDER BY r.created_at DESC');
        $recStmt->execute(['me' => $meId]);
        $myRecordings = array_map([Recording::class, 'fromArray'], $recStmt->fetchAll());

        // Follow-ups with search + filter + sort
        $where = ['r.patient_id = :me'];
        $params = ['me' => $meId];
        if ($filters['q'] !== '') {
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(sf.title LIKE :q1 OR sf.instructions LIKE :q2 OR r.prompt LIKE :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if (isset(SessionFollowUp::STATUSES[$filters['status']])) {
            $where[] = 'sf.status = :status';
            $params['status'] = $filters['status'];
        }
        if (isset(SessionFollowUp::PRIORITIES[$filters['priority']])) {
            $where[] = 'sf.priority = :priority';
            $params['priority'] = $filters['priority'];
        }
        $orderBy = match ($filters['sort']) {
            'due_desc' => 'sf.due_date DESC, sf.id DESC',
            'priority' => "FIELD(sf.priority, 'high', 'medium', 'low'), sf.due_date ASC",
            'newest' => 'sf.created_at DESC, sf.id DESC',
            default => "sf.status = 'completed', sf.due_date ASC, FIELD(sf.priority, 'high', 'medium', 'low')",
        };
        $fStmt = $this->db()->prepare(self::SELECT_FOLLOWUP . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy);
        $fStmt->execute($params);
        $followups = array_map([SessionFollowUp::class, 'fromArray'], $fStmt->fetchAll());

        $cStmt = $this->db()->prepare(self::SELECT_CHECKIN . ' WHERE sc.patient_id = :me ORDER BY sc.created_at DESC, sc.id DESC');
        $cStmt->execute(['me' => $meId]);
        $checkins = array_map([SessionCheckin::class, 'fromArray'], $cStmt->fetchAll());

        $trend = WellbeingInsight::analyzePatientTrend($myRecordings, $checkins);

        $this->title = 'Care & Check-ins';
        $this->render('front/care', [
            'tab' => 'care',
            'recordings' => $myRecordings,
            'followups' => $followups,
            'checkins' => $checkins,
            'trend' => $trend,
            'filters' => $filters,
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    public function followupSave(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'care');
        $recordingId = (int)($_POST['recording_id'] ?? 0);

        $fallbackPage = $returnTo === 'session' && $recordingId > 0 ? 'my-recording&id=' . $recordingId : 'my-care';
        $this->requirePost($fallbackPage);

        $recording = $this->findRecording($recordingId);
        if ($recording === null || $recording->getPatientId() !== $meId) {
            $this->flash('danger', 'This session does not belong to your account.');
            $this->redirect('my-care');
        }

        if ($id > 0) {
            $existing = $this->findFollowUp($id);
            if ($existing === null || $existing->getRecordingId() !== $recording->getId()) {
                $this->flash('danger', 'Follow-up action not found.');
                $this->redirect($fallbackPage);
            }
        }

        [$data, $errors] = $this->validateFollowUpInput($_POST, $id === 0, true);
        if ($errors !== []) {
            $this->flash('danger', reset($errors));
            $this->redirect($fallbackPage);
        }

        // Business rule: if session has elevated attention, default high priority when creating.
        $priority = ($id === 0 && $recording->needsAttention() && $data['priority'] === 'medium') ? 'high' : $data['priority'];
        $completedAt = $data['status'] === 'completed' ? date('Y-m-d H:i:s') : null;

        if ($id > 0) {
            $stmt = $this->db()->prepare(
                'UPDATE session_followup SET title = :title, instructions = :instructions, category = :category,
                        priority = :priority, due_date = :due_date, status = :status, patient_note = :patient_note,
                        completed_at = :completed_at WHERE id = :id AND recording_id = :recording_id'
            );
            $stmt->execute([
                'title' => $data['title'],
                'instructions' => $data['instructions'],
                'category' => $data['category'],
                'priority' => $priority,
                'due_date' => $data['due_date'],
                'status' => $data['status'],
                'patient_note' => $data['patient_note'],
                'completed_at' => $completedAt,
                'id' => $id,
                'recording_id' => $recording->getId(),
            ]);
            $this->flash('success', 'Follow-up action updated.');
        } else {
            $stmt = $this->db()->prepare(
                'INSERT INTO session_followup (recording_id, author_id, title, instructions, category, priority, due_date, status, patient_note, completed_at)
                 VALUES (:recording_id, :author_id, :title, :instructions, :category, :priority, :due_date, :status, :patient_note, :completed_at)'
            );
            $stmt->execute([
                'recording_id' => $recording->getId(),
                'author_id' => $meId,
                'title' => $data['title'],
                'instructions' => $data['instructions'],
                'category' => $data['category'],
                'priority' => $priority,
                'due_date' => $data['due_date'],
                'status' => $data['status'],
                'patient_note' => $data['patient_note'],
                'completed_at' => $completedAt,
            ]);
            $this->flash('success', 'Follow-up action added to your care plan.');
        }

        $this->redirect($returnTo === 'session' ? 'my-recording&id=' . $recording->getId() : 'my-care');
    }

    public function followupDelete(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'care');

        $existing = $this->findFollowUp($id);
        $fallbackPage = $existing !== null && $returnTo === 'session' ? 'my-recording&id=' . $existing->getRecordingId() : 'my-care';
        $this->requirePost($fallbackPage);

        if ($existing === null || $existing->getPatientId() !== $meId) {
            $this->flash('danger', 'Follow-up action not found.');
            $this->redirect('my-care');
        }
        // Business rule: therapist-prescribed actions cannot be deleted by patient (only updated/completed).
        if ($existing->getAuthorId() !== null && $existing->getAuthorId() !== $meId) {
            $this->flash('danger', 'Actions prescribed by your therapist cannot be deleted—update their status instead.');
            $this->redirect($fallbackPage);
        }

        $stmt = $this->db()->prepare('DELETE FROM session_followup WHERE id = :id');
        $stmt->execute(['id' => $existing->getId()]);
        $this->flash('success', 'Follow-up action removed.');
        $this->redirect($fallbackPage);
    }

    public function checkinSave(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'care');
        $recordingId = (int)($_POST['recording_id'] ?? 0);

        $fallbackPage = $returnTo === 'session' && $recordingId > 0 ? 'my-recording&id=' . $recordingId : 'my-care';
        $this->requirePost($fallbackPage);

        $recording = $this->findRecording($recordingId);
        if ($recording === null || $recording->getPatientId() !== $meId) {
            $this->flash('danger', 'This session does not belong to your account.');
            $this->redirect('my-care');
        }

        if ($id > 0) {
            $existing = $this->findCheckin($id);
            if ($existing === null || $existing->getPatientId() !== $meId) {
                $this->flash('danger', 'Check-in entry not found.');
                $this->redirect($fallbackPage);
            }
        }

        [$data, $errors] = $this->validateCheckinInput($_POST);
        if ($errors !== []) {
            $this->flash('danger', reset($errors));
            $this->redirect($fallbackPage);
        }

        // Business rule: mood <= 2 automatically flags for monitoring / urgent alert.
        $flag = $data['mood_score'] === 1 ? 'urgent' : ($data['mood_score'] === 2 ? 'monitor' : 'none');

        if ($id > 0) {
            $stmt = $this->db()->prepare(
                'UPDATE session_checkin SET mood_score = :mood_score, energy_level = :energy_level, triggers = :triggers,
                        note = :note, therapist_flag = :flag WHERE id = :id AND patient_id = :patient_id'
            );
            $stmt->execute([
                'mood_score' => $data['mood_score'],
                'energy_level' => $data['energy_level'],
                'triggers' => $data['triggers'],
                'note' => $data['note'],
                'flag' => $flag,
                'id' => $id,
                'patient_id' => $meId,
            ]);
            $this->flash('success', 'Mood check-in updated.');
        } else {
            $stmt = $this->db()->prepare(
                'INSERT INTO session_checkin (recording_id, patient_id, mood_score, energy_level, triggers, note, therapist_flag)
                 VALUES (:recording_id, :patient_id, :mood_score, :energy_level, :triggers, :note, :flag)'
            );
            $stmt->execute([
                'recording_id' => $recording->getId(),
                'patient_id' => $meId,
                'mood_score' => $data['mood_score'],
                'energy_level' => $data['energy_level'],
                'triggers' => $data['triggers'],
                'note' => $data['note'],
                'flag' => $flag,
            ]);
            if ($data['mood_score'] <= 2) {
                $patientName = trim(($me['first_name'] ?? '') . ' ' . ($me['last_name'] ?? ''));
                $this->sms()->notifyTherapistOrPool(
                    $recording->getTherapistId(),
                    'checkin_urgent',
                    "Saha+ Check-in Alert: $patientName logged a low mood ({$data['mood_score']}/5) after session #{$recording->getId()}.",
                    $recording->getId()
                );

                $trend = WellbeingInsight::analyzePatientTrend(
                    $this->recentRecordingsForPatient($meId, 5),
                    $this->recentCheckinsForPatient($meId, 10)
                );
                if ($trend['should_alert'] && !$this->hasTrendAlertToday($meId)) {
                    $this->sms()->notifyTherapistOrPool(
                        $recording->getTherapistId(),
                        'trend_warning',
                        "Saha+ Trend Alert: $patientName has recurring low mood signals ({$trend['label']}). Priority check-in advised.",
                        $recording->getId()
                    );
                }
            }
            $this->flash('success', 'Post-session mood check-in saved.');
        }
        $this->redirect($returnTo === 'session' ? 'my-recording&id=' . $recording->getId() : 'my-care');
    }

    public function checkinDelete(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];
        $id = (int)($_POST['id'] ?? 0);
        $returnTo = (string)($_POST['return_to'] ?? 'care');

        $existing = $this->findCheckin($id);
        $fallbackPage = $existing !== null && $returnTo === 'session' ? 'my-recording&id=' . $existing->getRecordingId() : 'my-care';
        $this->requirePost($fallbackPage);

        if ($existing === null || $existing->getPatientId() !== $meId) {
            $this->flash('danger', 'Check-in entry not found.');
            $this->redirect('my-care');
        }
        $stmt = $this->db()->prepare('DELETE FROM session_checkin WHERE id = :id AND patient_id = :me');
        $stmt->execute(['id' => $existing->getId(), 'me' => $meId]);
        $this->flash('success', 'Check-in deleted.');
        $this->redirect($fallbackPage);
    }

    /* ---------- Front Office: In-App Notifications & SMS Alert Inbox ---------- */

    public function notifications(): void
    {
        $me = saha_require_login();
        $meId = (int)$me['id'];

        $stmt = $this->db()->prepare(
            'SELECT s.*, u.first_name AS recipient_first_name, u.last_name AS recipient_last_name
             FROM sms_notification s
             LEFT JOIN user u ON u.id = s.recipient_id
             WHERE s.recipient_id = :uid
             ORDER BY s.is_read ASC, s.created_at DESC, s.id DESC
             LIMIT 100'
        );
        $stmt->execute(['uid' => $meId]);
        $alerts = array_map([SmsNotification::class, 'fromArray'], $stmt->fetchAll());

        $this->title = 'My SafeSpace alerts';
        $this->render('front/notifications', [
            'tab' => 'alerts',
            'alerts' => $alerts,
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    public function notificationsRead(): void
    {
        $me = saha_require_login();
        $this->requirePost('my-notifications');
        $stmt = $this->db()->prepare('UPDATE sms_notification SET is_read = 1 WHERE recipient_id = :uid AND is_read = 0');
        $stmt->execute(['uid' => (int)$me['id']]);
        $this->flash('success', 'All alerts marked as read.');
        $this->redirect('my-notifications');
    }

    /** Sends the audio / video file, only to its patient, its therapist or an administrator. Supports seeking (Range). */
    public function file(): void
    {
        $me = saha_require_login();
        $recording = $this->findRecording((int)($_GET['id'] ?? 0));
        $path = $recording !== null ? self::STORAGE . '/' . basename($recording->getFileName()) : '';
        if ($recording === null || !$this->canAccess($me, $recording)) {
            http_response_code(403);
            exit('Access denied.');
        }
        if (!is_file($path)) {
            http_response_code(404);
            exit('File not found.');
        }

        $size = (int)filesize($path);
        $start = 0;
        $end = $size - 1;
        if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {
                $start = max(0, $size - (int)$m[2]);
            } else {
                $start = (int)$m[1];
                $end = $m[2] !== '' ? min((int)$m[2], $end) : $end;
            }
            if ($start > $end || $start >= $size) {
                http_response_code(416);
                header('Content-Range: bytes */' . $size);
                exit;
            }
            http_response_code(206);
            header("Content-Range: bytes $start-$end/$size");
        }
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        header('Content-Type: ' . ($recording->isAudio() ? 'audio/' : 'video/') . $extension);
        header('Content-Length: ' . ($end - $start + 1));
        header('Accept-Ranges: bytes');
        header('Cache-Control: private, no-store');
        header('Content-Disposition: inline; filename="safespace-session-' . $recording->getId() . '.' . $extension . '"');

        $handle = fopen($path, 'rb');
        fseek($handle, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($handle)) {
            $chunk = (string)fread($handle, min(65536, $left));
            echo $chunk;
            $left -= strlen($chunk);
        }
        fclose($handle);
    }

    public function comingSoon(): void
    {
        $module = (string)($_GET['module'] ?? '');
        if (!isset(self::MODULES[$module])) {
            $this->redirect('record');
        }
        header('Location: ' . base_url('../' . self::MODULES[$module] . '/index.php'));
        exit;
    }

    /* ---------- Validation and SQL ---------- */

    private function countMine(int $patientId): int
    {
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM recording WHERE patient_id = :id');
        $statement->execute(['id' => $patientId]);
        return (int)$statement->fetchColumn();
    }

    private function hasTrendAlertToday(int $patientId): bool
    {
        $stmt = $this->db()->prepare(
            "SELECT COUNT(*) FROM sms_notification sn
             JOIN recording r ON r.id = sn.recording_id
             WHERE r.patient_id = :pid AND sn.event_type = 'trend_warning' AND DATE(sn.created_at) = CURDATE()"
        );
        $stmt->execute(['pid' => $patientId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /** @return array{0: array<string, mixed>, 1: array<string, string>} */
    private function validateUpload(array $input, mixed $file): array
    {
        $errors = [];
        $data = [
            'mode' => (string)($input['mode'] ?? ''),
            'promptId' => null,
            'prompt' => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($input['prompt'] ?? '')) ?? ''),
            'therapistId' => null,
            'duration' => filter_var($input['duration'] ?? null, FILTER_VALIDATE_INT),
            'frames' => filter_var($input['frames'] ?? null, FILTER_VALIDATE_INT),
            'faceRatio' => filter_var($input['face_ratio'] ?? null, FILTER_VALIDATE_FLOAT),
            'expressions' => [],
            'timeline' => [],
        ];

        if (!isset(Recording::MODES[$data['mode']])) {
            $errors['mode'] = 'Choose a recording mode.';
        }
        if (text_length($data['prompt']) > 200) {
            $errors['prompt'] = 'The prompt is limited to 200 characters.';
        }
        $rawPromptId = trim((string)($input['prompt_id'] ?? ''));
        if ($rawPromptId !== '') {
            $pid = (int)$rawPromptId;
            if ($this->findPrompt($pid) !== null) {
                $data['promptId'] = $pid;
            }
        }

        $therapist = (string)($input['therapist_id'] ?? '');
        if ($therapist === '') {
            $errors['therapist_id'] = 'Choose who receives your session.';
        } elseif ($therapist !== 'any') {
            $id = (int)$therapist;
            if (!isset($this->therapists()[$id])) {
                $errors['therapist_id'] = 'This therapist is not available. Choose another one.';
            }
            $data['therapistId'] = $id;
        }
        if (($input['consent'] ?? '') !== '1') {
            $errors['consent'] = 'Tick the box to agree to share this recording with the therapist.';
        }
        if ($data['duration'] === false || $data['duration'] < 1 || $data['duration'] > self::MAX_SECONDS + 5) {
            $errors['duration'] = 'The session must last between 1 second and 3 minutes.';
        }

        $maxFrames = (self::MAX_SECONDS + 5) * 2;
        if ($data['frames'] === false || $data['frames'] < 0 || $data['frames'] > $maxFrames
            || $data['faceRatio'] === false || $data['faceRatio'] < 0 || $data['faceRatio'] > 1) {
            $errors['analysis'] = 'The expression analysis is invalid. Record the session again.';
        } else {
            $expressions = json_decode((string)($input['expressions'] ?? ''), true);
            $timeline = json_decode((string)($input['timeline'] ?? ''), true);
            $moods = array_keys(Recording::MOODS);
            $validExpressions = is_array($expressions) && count($expressions) === count($moods)
                && array_diff($moods, array_keys($expressions)) === [];
            if ($validExpressions) {
                foreach ($moods as $mood) {
                    $value = $expressions[$mood];
                    if (!is_int($value) && !is_float($value) || $value < 0 || $value > 1) {
                        $validExpressions = false;
                        break;
                    }
                    $data['expressions'][$mood] = round((float)$value, 4);
                }
            }
            $validTimeline = is_array($timeline) && array_is_list($timeline) && count($timeline) <= intdiv(self::MAX_SECONDS + 5, 10) + 1;
            if ($validTimeline) {
                foreach ($timeline as $slice) {
                    $validTimeline = $validTimeline && ($slice === null || in_array($slice, $moods, true));
                }
                $data['timeline'] = $timeline;
            }
            if (!$validExpressions || !$validTimeline) {
                $errors['analysis'] = 'The expression analysis is invalid. Record the session again.';
            }
        }

        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors['recording'] = 'No recording was received.';
        } elseif (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > self::MAX_BYTES) {
            $errors['recording'] = 'The recording is too big (' . format_size(self::MAX_BYTES) . ' maximum). Record a shorter session.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size'] < 1) {
            $errors['recording'] = 'The recording was not received correctly. Try again.';
        } else {
            $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            if (!isset(self::FILE_TYPES[$mime])) {
                $errors['recording'] = 'This file is not an audio or video recording.';
            }
            $data += ['tmpFile' => $file['tmp_name'], 'mimeType' => $mime, 'fileSize' => (int)$file['size'],
                      'extension' => self::FILE_TYPES[$mime] ?? ''];
        }

        return [$data, $errors];
    }
}
