<?php
declare(strict_types=1);

/** Front Office: record a session, send it to a therapist, follow my sessions. Logged-in users only. */
final class RecordController extends Controller
{
    /** Longest session (seconds), a few seconds of margin are accepted for the upload. */
    public const MAX_SECONDS = 180;
    /** Biggest file accepted (bytes). The recorder uses a bit rate that gives about 20 MB for 3 minutes. */
    public const MAX_BYTES = 35 * 1024 * 1024;
    /** Real file type (read from the file content, not from the browser) => extension. */
    private const FILE_TYPES = [
        'video/webm' => 'webm', 'audio/webm' => 'webm', 'video/x-matroska' => 'webm',
        'video/mp4' => 'mp4', 'audio/mp4' => 'mp4', 'audio/x-m4a' => 'mp4', 'audio/ogg' => 'ogg', 'video/ogg' => 'ogg',
    ];
    /** The shared sidebar links: module key => folder of the module. */
    private const MODULES = [
        'home' => 'feature-BodyAtlas', 'body-atlas' => 'feature-BodyAtlas', 'health-map' => 'feature-MedicalMap',
        'blood-donation' => 'feature-Sang', 'health-guide' => 'feature-AI',
    ];

    /** The recorder (her original page, now connected to the server). */
    public function index(): void
    {
        $me = saha_require_login();
        $this->title = 'SafeSpace';
        $this->render('front/record', [
            'tab' => 'record',
            'therapists' => $this->therapists(),
            'myCount' => $this->countMine($me['id']),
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
        // A body bigger than post_max_size arrives EMPTY in PHP: say it clearly instead of "form expired".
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

        // Mood overview computed HERE from the averages (the browser only sends measurements).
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

        // Store the file under a random name (never the name chosen by the browser).
        if (!is_dir(self::STORAGE) && !mkdir(self::STORAGE, 0775, true)) {
            $this->json(['ok' => false, 'message' => 'The server cannot store recordings (storage folder).'], 500);
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $data['extension'];
        if (!move_uploaded_file($data['tmpFile'], self::STORAGE . '/' . $fileName)) {
            $this->json(['ok' => false, 'message' => 'The recording could not be saved. Try again.'], 500);
        }

        try {
            $statement = $this->db()->prepare(
                'INSERT INTO recording (patient_id, therapist_id, mode, prompt, file_name, mime_type, file_size, duration_seconds,
                                        expressions, face_ratio, frames, timeline, dominant_mood, attention)
                 VALUES (:patient_id, :therapist_id, :mode, :prompt, :file_name, :mime_type, :file_size, :duration_seconds,
                         :expressions, :face_ratio, :frames, :timeline, :dominant_mood, :attention)'
            );
            $statement->execute([
                'patient_id' => $me['id'],
                'therapist_id' => $data['therapistId'],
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
            unlink(self::STORAGE . '/' . $fileName);   // no file without its row
            throw $exception;
        }
        $id = (int)$this->db()->lastInsertId();

        $to = $data['therapistId'] !== null ? $this->therapists()[$data['therapistId']] : 'the first available therapist';
        $this->flash('success', 'Your session was sent to ' . $to . '. You will see the reply here.');
        $this->json(['ok' => true, 'redirect' => base_url('index.php?page=my-recording&id=' . $id)]);
    }

    /** My sent sessions. */
    public function mine(): void
    {
        $me = saha_require_login();
        $statement = $this->db()->prepare(self::SELECT . ' WHERE r.patient_id = :id ORDER BY r.created_at DESC, r.id DESC');
        $statement->execute(['id' => $me['id']]);
        $this->title = 'My sessions';
        $this->render('front/mine', [
            'tab' => 'mine',
            'recordings' => array_map([Recording::class, 'fromArray'], $statement->fetchAll()),
            'pageScripts' => ['assets/js/forms.js'],
        ]);
    }

    /** One of my sessions, with the therapist's reply. */
    public function show(): void
    {
        $me = saha_require_login();
        $recording = $this->findRecording((int)($_GET['id'] ?? 0));
        if ($recording !== null && $recording->getPatientId() !== $me['id'] && $this->canAccess($me, $recording)) {
            $this->redirect('admin-recording&id=' . $recording->getId());   // a therapist / admin opens the review page
        }
        if ($recording === null || $recording->getPatientId() !== $me['id']) {
            $this->flash('danger', 'This session does not exist.');
            $this->redirect('my-recordings');
        }
        $this->title = 'My session';
        $this->render('front/show', ['tab' => 'mine', 'recording' => $recording, 'pageScripts' => ['assets/js/forms.js']]);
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
            if ($m[1] === '') {                       // "bytes=-500": the last 500 bytes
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

    /** The shared sidebar links to index.php?page=coming-soon&module=KEY: open the right Saha+ module. */
    public function comingSoon(): void
    {
        $module = (string)($_GET['module'] ?? '');
        if (!isset(self::MODULES[$module])) {
            $this->redirect('record');           // "mental-health" = this module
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

    /**
     * Checks every field sent by the recorder page.
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    private function validateUpload(array $input, mixed $file): array
    {
        $errors = [];
        $data = [
            'mode' => (string)($input['mode'] ?? ''),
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

        // Measurements of the expression analysis
        $maxFrames = (self::MAX_SECONDS + 5) * 2;    // one detection every 500 ms
        if ($data['frames'] === false || $data['frames'] < 0 || $data['frames'] > $maxFrames
            || $data['faceRatio'] === false || $data['faceRatio'] < 0 || $data['faceRatio'] > 1) {
            $errors['analysis'] = 'The expression analysis is invalid. Record the session again.';
        } else {
            $expressions = json_decode((string)($input['expressions'] ?? ''), true);
            $timeline = json_decode((string)($input['timeline'] ?? ''), true);
            $moods = array_keys(Recording::MOODS);
            // exactly the 7 expressions, each a number between 0 and 1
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

        // The file itself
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
