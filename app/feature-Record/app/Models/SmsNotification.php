<?php
declare(strict_types=1);

/**
 * SMS notification log entry (table `sms_notification`).
 */
final class SmsNotification
{
    public const EVENTS = [
        'attention_alert' => 'Elevated indicator alert',
        'session_reviewed' => 'Therapist review ready',
        'followup_assigned' => 'High-priority follow-up',
        'checkin_urgent' => 'Low-mood check-in alert',
        'trend_warning' => 'Mood trend deterioration alert',
        'followup_overdue' => 'Overdue care plan reminder',
    ];

    public const CHANNELS = [
        'sent_twilio' => 'Sent via Twilio',
        'simulated_local' => 'Simulated (local log)',
        'failed' => 'Delivery failed',
    ];

    private int $id = 0;
    private ?int $recordingId = null;
    private ?int $recipientId = null;
    private ?string $recipientPhone = null;
    private string $eventType = 'attention_alert';
    private string $message = '';
    private string $channelStatus = 'simulated_local';
    private ?string $providerNote = null;
    private bool $isRead = false;
    private string $createdAt = '';
    private ?string $recipientName = null;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getRecordingId(): ?int { return $this->recordingId; }
    public function setRecordingId(?int $recordingId): void { $this->recordingId = $recordingId; }

    public function getRecipientId(): ?int { return $this->recipientId; }
    public function setRecipientId(?int $recipientId): void { $this->recipientId = $recipientId; }

    public function getRecipientPhone(): ?string { return $this->recipientPhone; }
    public function setRecipientPhone(?string $recipientPhone): void { $this->recipientPhone = $recipientPhone; }

    public function getEventType(): string { return $this->eventType; }
    public function setEventType(string $eventType): void { $this->eventType = $eventType; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): void { $this->message = $message; }

    public function getChannelStatus(): string { return $this->channelStatus; }
    public function setChannelStatus(string $channelStatus): void { $this->channelStatus = $channelStatus; }

    public function getProviderNote(): ?string { return $this->providerNote; }
    public function setProviderNote(?string $providerNote): void { $this->providerNote = $providerNote; }

    public function isRead(): bool { return $this->isRead; }
    public function setIsRead(bool $isRead): void { $this->isRead = $isRead; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getRecipientName(): ?string { return $this->recipientName; }
    public function setRecipientName(?string $recipientName): void { $this->recipientName = $recipientName; }

    public function getEventLabel(): string { return self::EVENTS[$this->eventType] ?? $this->eventType; }
    public function getChannelLabel(): string { return self::CHANNELS[$this->channelStatus] ?? $this->channelStatus; }

    public static function fromArray(array $row): self
    {
        $n = new self();
        $n->setId((int)$row['id']);
        $n->setRecordingId($row['recording_id'] !== null ? (int)$row['recording_id'] : null);
        $n->setRecipientId($row['recipient_id'] !== null ? (int)$row['recipient_id'] : null);
        $n->setRecipientPhone($row['recipient_phone'] !== null ? (string)$row['recipient_phone'] : null);
        $n->setEventType((string)$row['event_type']);
        $n->setMessage((string)$row['message']);
        $n->setChannelStatus((string)$row['channel_status']);
        $n->setProviderNote($row['provider_note'] !== null ? (string)$row['provider_note'] : null);
        $n->setIsRead((bool)($row['is_read'] ?? false));
        $n->setCreatedAt((string)$row['created_at']);
        $name = trim((string)($row['recipient_first_name'] ?? '') . ' ' . (string)($row['recipient_last_name'] ?? ''));
        $n->setRecipientName($name !== '' ? $name : null);
        return $n;
    }
}
