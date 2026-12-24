<?php
declare(strict_types=1);

/**
 * Therapeutic follow-up action linked to a recorded session (table `session_followup`).
 * Relationship: N SessionFollowUp -> 1 Recording (via `recording_id`).
 */
final class SessionFollowUp
{
    public const CATEGORIES = [
        'breathing' => 'Breathing & grounding',
        'journaling' => 'Journaling',
        'sleep' => 'Sleep routine',
        'social' => 'Support & connection',
        'consultation' => 'Live consultation',
    ];

    public const PRIORITIES = [
        'low' => 'Low',
        'medium' => 'Medium',
        'high' => 'High',
    ];

    public const STATUSES = [
        'pending' => 'To do',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
    ];

    private int $id = 0;
    private int $recordingId = 0;
    private ?int $authorId = null;
    private string $title = '';
    private ?string $instructions = null;
    private string $category = 'breathing';
    private string $priority = 'medium';
    private string $dueDate = '';
    private string $status = 'pending';
    private ?string $patientNote = null;
    private ?string $completedAt = null;
    private string $createdAt = '';
    private ?string $updatedAt = null;
    // JOIN fields
    private ?string $authorName = null;
    private string $patientName = '';
    private ?string $sessionPrompt = null;
    private ?string $sessionMood = null;
    private string $sessionCreatedAt = '';
    private int $patientId = 0;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getRecordingId(): int { return $this->recordingId; }
    public function setRecordingId(int $recordingId): void { $this->recordingId = $recordingId; }

    public function getAuthorId(): ?int { return $this->authorId; }
    public function setAuthorId(?int $authorId): void { $this->authorId = $authorId; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getInstructions(): ?string { return $this->instructions; }
    public function setInstructions(?string $instructions): void { $this->instructions = $instructions; }

    public function getCategory(): string { return $this->category; }
    public function setCategory(string $category): void { $this->category = $category; }

    public function getPriority(): string { return $this->priority; }
    public function setPriority(string $priority): void { $this->priority = $priority; }

    public function getDueDate(): string { return $this->dueDate; }
    public function setDueDate(string $dueDate): void { $this->dueDate = $dueDate; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getPatientNote(): ?string { return $this->patientNote; }
    public function setPatientNote(?string $patientNote): void { $this->patientNote = $patientNote; }

    public function getCompletedAt(): ?string { return $this->completedAt; }
    public function setCompletedAt(?string $completedAt): void { $this->completedAt = $completedAt; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function setUpdatedAt(?string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getAuthorName(): ?string { return $this->authorName; }
    public function setAuthorName(?string $authorName): void { $this->authorName = $authorName; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getSessionPrompt(): ?string { return $this->sessionPrompt; }
    public function setSessionPrompt(?string $sessionPrompt): void { $this->sessionPrompt = $sessionPrompt; }

    public function getSessionMood(): ?string { return $this->sessionMood; }
    public function setSessionMood(?string $sessionMood): void { $this->sessionMood = $sessionMood; }

    public function getSessionCreatedAt(): string { return $this->sessionCreatedAt; }
    public function setSessionCreatedAt(string $sessionCreatedAt): void { $this->sessionCreatedAt = $sessionCreatedAt; }

    public function getPatientId(): int { return $this->patientId; }
    public function setPatientId(int $patientId): void { $this->patientId = $patientId; }

    public function isCompleted(): bool { return $this->status === 'completed'; }
    public function isOverdue(): bool { return !$this->isCompleted() && $this->dueDate !== '' && $this->dueDate < date('Y-m-d'); }
    public function getCategoryLabel(): string { return self::CATEGORIES[$this->category] ?? ucfirst($this->category); }
    public function getPriorityLabel(): string { return self::PRIORITIES[$this->priority] ?? ucfirst($this->priority); }
    public function getStatusLabel(): string { return self::STATUSES[$this->status] ?? ucfirst($this->status); }

    public static function fromArray(array $row): self
    {
        $f = new self();
        $f->setId((int)$row['id']);
        $f->setRecordingId((int)$row['recording_id']);
        $f->setAuthorId($row['author_id'] !== null ? (int)$row['author_id'] : null);
        $f->setTitle((string)$row['title']);
        $f->setInstructions($row['instructions'] !== null ? (string)$row['instructions'] : null);
        $f->setCategory((string)$row['category']);
        $f->setPriority((string)$row['priority']);
        $f->setDueDate((string)$row['due_date']);
        $f->setStatus((string)$row['status']);
        $f->setPatientNote($row['patient_note'] !== null ? (string)$row['patient_note'] : null);
        $f->setCompletedAt($row['completed_at'] !== null ? (string)$row['completed_at'] : null);
        $f->setCreatedAt((string)$row['created_at']);
        $f->setUpdatedAt($row['updated_at'] !== null ? (string)$row['updated_at'] : null);
        $author = trim((string)($row['author_first_name'] ?? '') . ' ' . (string)($row['author_last_name'] ?? ''));
        $f->setAuthorName($author !== '' ? $author : null);
        $f->setPatientName(trim((string)($row['patient_first_name'] ?? '') . ' ' . (string)($row['patient_last_name'] ?? '')));
        $f->setSessionPrompt(isset($row['session_prompt']) && $row['session_prompt'] !== null ? (string)$row['session_prompt'] : null);
        $f->setSessionMood(isset($row['session_mood']) && $row['session_mood'] !== null ? (string)$row['session_mood'] : null);
        $f->setSessionCreatedAt((string)($row['session_created_at'] ?? ''));
        $f->setPatientId((int)($row['patient_id'] ?? 0));
        return $f;
    }
}
