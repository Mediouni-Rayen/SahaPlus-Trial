<?php
declare(strict_types=1);

/**
 * Post-session mood check-in linked to a recorded session (table `session_checkin`).
 * Relationship: N SessionCheckin -> 1 Recording (via `recording_id`).
 */
final class SessionCheckin
{
    public const MOOD_LABELS = [
        1 => 'Very low',
        2 => 'Low',
        3 => 'Steady',
        4 => 'Good',
        5 => 'Calm & bright',
    ];

    public const MOOD_EMOJIS = [
        1 => '😣',
        2 => '😔',
        3 => '😐',
        4 => '🙂',
        5 => '😊',
    ];

    public const FLAGS = [
        'none' => 'Normal',
        'monitor' => 'Monitor',
        'urgent' => 'Urgent',
    ];

    private int $id = 0;
    private int $recordingId = 0;
    private int $patientId = 0;
    private int $moodScore = 3;
    private int $energyLevel = 3;
    private ?string $triggers = null;
    private string $note = '';
    private string $therapistFlag = 'none';
    private string $createdAt = '';
    private ?string $updatedAt = null;
    // JOIN fields
    private string $patientName = '';
    private ?string $sessionPrompt = null;
    private string $sessionCreatedAt = '';

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getRecordingId(): int { return $this->recordingId; }
    public function setRecordingId(int $recordingId): void { $this->recordingId = $recordingId; }

    public function getPatientId(): int { return $this->patientId; }
    public function setPatientId(int $patientId): void { $this->patientId = $patientId; }

    public function getMoodScore(): int { return $this->moodScore; }
    public function setMoodScore(int $moodScore): void { $this->moodScore = $moodScore; }

    public function getEnergyLevel(): int { return $this->energyLevel; }
    public function setEnergyLevel(int $energyLevel): void { $this->energyLevel = $energyLevel; }

    public function getTriggers(): ?string { return $this->triggers; }
    public function setTriggers(?string $triggers): void { $this->triggers = $triggers; }

    public function getNote(): string { return $this->note; }
    public function setNote(string $note): void { $this->note = $note; }

    public function getTherapistFlag(): string { return $this->therapistFlag; }
    public function setTherapistFlag(string $therapistFlag): void { $this->therapistFlag = $therapistFlag; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function setUpdatedAt(?string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getSessionPrompt(): ?string { return $this->sessionPrompt; }
    public function setSessionPrompt(?string $sessionPrompt): void { $this->sessionPrompt = $sessionPrompt; }

    public function getSessionCreatedAt(): string { return $this->sessionCreatedAt; }
    public function setSessionCreatedAt(string $sessionCreatedAt): void { $this->sessionCreatedAt = $sessionCreatedAt; }

    public function getMoodEmoji(): string { return self::MOOD_EMOJIS[$this->moodScore] ?? '😐'; }
    public function getMoodLabel(): string { return self::MOOD_LABELS[$this->moodScore] ?? 'Steady'; }
    public function getFlagLabel(): string { return self::FLAGS[$this->therapistFlag] ?? 'Normal'; }
    public function needsAlert(): bool { return $this->moodScore <= 2 || $this->therapistFlag === 'urgent'; }

    public static function fromArray(array $row): self
    {
        $c = new self();
        $c->setId((int)$row['id']);
        $c->setRecordingId((int)$row['recording_id']);
        $c->setPatientId((int)$row['patient_id']);
        $c->setMoodScore((int)$row['mood_score']);
        $c->setEnergyLevel((int)$row['energy_level']);
        $c->setTriggers($row['triggers'] !== null ? (string)$row['triggers'] : null);
        $c->setNote((string)$row['note']);
        $c->setTherapistFlag((string)$row['therapist_flag']);
        $c->setCreatedAt((string)$row['created_at']);
        $c->setUpdatedAt($row['updated_at'] !== null ? (string)$row['updated_at'] : null);
        $c->setPatientName(trim((string)($row['patient_first_name'] ?? '') . ' ' . (string)($row['patient_last_name'] ?? '')));
        $c->setSessionPrompt(isset($row['session_prompt']) && $row['session_prompt'] !== null ? (string)$row['session_prompt'] : null);
        $c->setSessionCreatedAt((string)($row['session_created_at'] ?? ''));
        return $c;
    }
}
