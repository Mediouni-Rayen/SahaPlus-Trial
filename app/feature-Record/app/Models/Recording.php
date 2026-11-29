<?php
declare(strict_types=1);

/**
 * A SafeSpace session sent by a patient to a therapist (table `recording`).
 * Relationships: each Recording belongs to ONE patient (user) and is reviewed by 0..1 therapist (user).
 *
 * Model = the data only (workshop MVC): private attributes, getters/setters, fromArray(). No SQL here.
 * The queries are in the controllers (Controller.php, RecordController, ReviewController).
 */
final class Recording
{
    /** Recording modes chosen by the patient: value => label. */
    public const MODES = ['video' => 'Video', 'blur' => 'Blurred video', 'voice' => 'Voice only'];

    /** The 7 expressions measured by face-api.js, with their emoji. */
    public const MOODS = [
        'neutral' => '😐', 'happy' => '😄', 'sad' => '😢', 'angry' => '😠',
        'fearful' => '😨', 'disgusted' => '🤢', 'surprised' => '😮',
    ];

    public const STATUSES = ['sent' => 'Awaiting review', 'reviewed' => 'Reviewed'];

    /** Minimum data for a mood overview (same rule as the recorder page). */
    public const MIN_FRAMES = 10;
    public const MIN_FACE_RATIO = 0.3;

    private int $id = 0;
    private int $patientId = 0;
    private ?int $therapistId = null;
    private string $mode = 'video';
    private ?string $prompt = null;
    private string $fileName = '';
    private string $mimeType = '';
    private int $fileSize = 0;
    private int $durationSeconds = 0;
    /** @var array<string, float> average of each expression (0..1) */
    private array $expressions = [];
    private ?float $faceRatio = null;
    private int $frames = 0;
    /** @var list<string|null> dominant mood of each 10-second slice (null = no face) */
    private array $timeline = [];
    private ?string $dominantMood = null;
    private bool $attention = false;
    private string $status = 'sent';
    private ?string $therapistNote = null;
    private ?string $reviewedAt = null;
    private string $createdAt = '';
    // read from the `user` table (JOIN), for display
    private string $patientName = '';
    private string $patientEmail = '';
    private ?string $therapistName = null;

    /* ---------- Getters / setters ---------- */

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getPatientId(): int { return $this->patientId; }
    public function setPatientId(int $patientId): void { $this->patientId = $patientId; }

    public function getTherapistId(): ?int { return $this->therapistId; }
    public function setTherapistId(?int $therapistId): void { $this->therapistId = $therapistId; }

    public function getMode(): string { return $this->mode; }
    public function setMode(string $mode): void { $this->mode = $mode; }

    public function getPrompt(): ?string { return $this->prompt; }
    public function setPrompt(?string $prompt): void { $this->prompt = $prompt; }

    public function getFileName(): string { return $this->fileName; }
    public function setFileName(string $fileName): void { $this->fileName = $fileName; }

    public function getMimeType(): string { return $this->mimeType; }
    public function setMimeType(string $mimeType): void { $this->mimeType = $mimeType; }

    public function getFileSize(): int { return $this->fileSize; }
    public function setFileSize(int $fileSize): void { $this->fileSize = $fileSize; }

    public function getDurationSeconds(): int { return $this->durationSeconds; }
    public function setDurationSeconds(int $durationSeconds): void { $this->durationSeconds = $durationSeconds; }

    /** @return array<string, float> */
    public function getExpressions(): array { return $this->expressions; }
    /** @param array<string, float> $expressions */
    public function setExpressions(array $expressions): void { $this->expressions = $expressions; }

    public function getFaceRatio(): ?float { return $this->faceRatio; }
    public function setFaceRatio(?float $faceRatio): void { $this->faceRatio = $faceRatio; }

    public function getFrames(): int { return $this->frames; }
    public function setFrames(int $frames): void { $this->frames = $frames; }

    /** @return list<string|null> */
    public function getTimeline(): array { return $this->timeline; }
    /** @param list<string|null> $timeline */
    public function setTimeline(array $timeline): void { $this->timeline = $timeline; }

    public function getDominantMood(): ?string { return $this->dominantMood; }
    public function setDominantMood(?string $dominantMood): void { $this->dominantMood = $dominantMood; }

    public function needsAttention(): bool { return $this->attention; }
    public function setAttention(bool $attention): void { $this->attention = $attention; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getTherapistNote(): ?string { return $this->therapistNote; }
    public function setTherapistNote(?string $therapistNote): void { $this->therapistNote = $therapistNote; }

    public function getReviewedAt(): ?string { return $this->reviewedAt; }
    public function setReviewedAt(?string $reviewedAt): void { $this->reviewedAt = $reviewedAt; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getPatientEmail(): string { return $this->patientEmail; }
    public function setPatientEmail(string $patientEmail): void { $this->patientEmail = $patientEmail; }

    public function getTherapistName(): ?string { return $this->therapistName; }
    public function setTherapistName(?string $therapistName): void { $this->therapistName = $therapistName; }

    /* ---------- Values computed from the attributes (for the views) ---------- */

    public function getModeLabel(): string { return self::MODES[$this->mode] ?? $this->mode; }
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
    public function isReviewed(): bool { return $this->status === 'reviewed'; }
    public function isAudio(): bool { return $this->mode === 'voice'; }
    public function hasMood(): bool { return $this->dominantMood !== null; }
    public function getMoodEmoji(): string { return self::MOODS[$this->dominantMood ?? ''] ?? '❓'; }
    public function getMoodLabel(): string { return $this->dominantMood !== null ? ucfirst($this->dominantMood) : 'Not enough data'; }

    /** "2:05" */
    public function getDurationLabel(): string
    {
        return intdiv($this->durationSeconds, 60) . ':' . str_pad((string)($this->durationSeconds % 60), 2, '0', STR_PAD_LEFT);
    }

    /** @return array<string, float> expressions sorted from the strongest to the weakest */
    public function getSortedExpressions(): array
    {
        $sorted = $this->expressions;
        arsort($sorted);
        return $sorted;
    }

    /** @return list<array{title: string, desc: string, level: string}> */
    public function getIndicators(): array
    {
        return $this->dominantMood === null ? [] : self::indicatorsFor($this->expressions);
    }

    /**
     * Wellbeing indicators (rule-based, NOT a diagnosis) – the same rules as the recorder page.
     * @param array<string, float> $avg average of each expression (0..1)
     * @return list<array{title: string, desc: string, level: string}> level: low | medium | high
     */
    public static function indicatorsFor(array $avg): array
    {
        $v = static fn (string $k): float => (float)($avg[$k] ?? 0);
        $level = static fn (float $x, float $lo, float $hi): string => $x >= $hi ? 'high' : ($x >= $lo ? 'medium' : 'low');
        $negative = $v('sad') + $v('fearful') + $v('angry') + $v('disgusted');
        return [
            ['title' => 'Low mood signs', 'desc' => 'Frequent sad expressions across the session.',
             'level' => $level($v('sad'), 0.15, 0.35)],
            ['title' => 'Stress / anxiety signs', 'desc' => 'Frequent fearful or surprised expressions.',
             'level' => $level($v('fearful') + $v('surprised') * 0.5, 0.12, 0.3)],
            ['title' => 'Irritability signs', 'desc' => 'Frequent angry or disgusted expressions.',
             'level' => $level($v('angry') + $v('disgusted'), 0.15, 0.35)],
            ['title' => 'Flat expression (little emotion shown)', 'desc' => 'Mostly neutral face with very little variation.',
             'level' => $level($v('neutral') - (1 - $v('neutral')) * 0.2, 0.75, 0.9)],
            ['title' => 'Overall negative emotion', 'desc' => 'Combined share of negative expressions.',
             'level' => $level($negative, 0.25, 0.5)],
        ];
    }

    /** Converts one database row (snake_case columns, + joined names) into a Recording object. */
    public static function fromArray(array $row): self
    {
        $r = new self();
        $r->setId((int)$row['id']);
        $r->setPatientId((int)$row['patient_id']);
        $r->setTherapistId($row['therapist_id'] !== null ? (int)$row['therapist_id'] : null);
        $r->setMode((string)$row['mode']);
        $r->setPrompt($row['prompt'] !== null ? (string)$row['prompt'] : null);
        $r->setFileName((string)$row['file_name']);
        $r->setMimeType((string)$row['mime_type']);
        $r->setFileSize((int)$row['file_size']);
        $r->setDurationSeconds((int)$row['duration_seconds']);
        $r->setExpressions(array_map('floatval', (array)json_decode((string)($row['expressions'] ?? ''), true)));
        $r->setFaceRatio($row['face_ratio'] !== null ? (float)$row['face_ratio'] : null);
        $r->setFrames((int)$row['frames']);
        $r->setTimeline(array_values((array)json_decode((string)($row['timeline'] ?? ''), true)));
        $r->setDominantMood($row['dominant_mood'] !== null ? (string)$row['dominant_mood'] : null);
        $r->setAttention((bool)$row['attention']);
        $r->setStatus((string)$row['status']);
        $r->setTherapistNote($row['therapist_note'] !== null ? (string)$row['therapist_note'] : null);
        $r->setReviewedAt($row['reviewed_at'] !== null ? (string)$row['reviewed_at'] : null);
        $r->setCreatedAt((string)$row['created_at']);
        $r->setPatientName(trim((string)($row['patient_first_name'] ?? '') . ' ' . (string)($row['patient_last_name'] ?? '')));
        $r->setPatientEmail((string)($row['patient_email'] ?? ''));
        $therapist = trim((string)($row['therapist_first_name'] ?? '') . ' ' . (string)($row['therapist_last_name'] ?? ''));
        $r->setTherapistName($therapist !== '' ? $therapist : null);
        return $r;
    }
}
