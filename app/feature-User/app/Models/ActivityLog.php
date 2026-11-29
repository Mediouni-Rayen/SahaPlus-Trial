<?php
declare(strict_types=1);

/**
 * Model = ONE line of the audit trail (table `activity_log`).
 * $actor / $target are the names joined by the query. No SQL here (see Controller.php).
 */
final class ActivityLog
{
    public const LABELS = [
        'register' => 'Created an account',
        'email_verified' => 'Confirmed e-mail',
        'login' => 'Logged in',
        'login_face' => 'Logged in with face',
        'login_failed' => 'Failed login',
        'logout' => 'Logged out',
        'password_changed' => 'Changed password',
        'password_reset' => 'Reset password',
        'profile_updated' => 'Updated profile',
        'phone_verified' => 'Verified phone',
        'face_enrolled' => 'Registered face',
        'face_removed' => 'Removed face',
        'user_created' => 'Created a user',
        'user_updated' => 'Updated a user',
        'user_deleted' => 'Deleted a user',
        'user_blocked' => 'Blocked a user',
        'user_unblocked' => 'Unblocked a user',
        'account_deleted' => 'Deleted own account',
    ];

    private int $id = 0;
    private ?int $userId = null;
    private ?int $targetId = null;
    private string $action = '';
    private ?string $details = null;
    private string $ipAddress = '';
    private string $createdAt = '';
    private string $actor = '';
    private string $target = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): ?int { return $this->userId; }
    public function getTargetId(): ?int { return $this->targetId; }
    public function getAction(): string { return $this->action; }
    public function getDetails(): ?string { return $this->details; }
    public function getIpAddress(): string { return $this->ipAddress; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getActor(): string { return $this->actor; }
    public function getTarget(): string { return $this->target; }
    public function getLabel(): string { return self::LABELS[$this->action] ?? $this->action; }
    public function isWarning(): bool
    {
        return str_contains($this->action, 'fail') || str_contains($this->action, 'delet') || str_contains($this->action, 'block');
    }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(?int $userId): void { $this->userId = $userId; }
    public function setTargetId(?int $targetId): void { $this->targetId = $targetId; }
    public function setAction(string $action): void { $this->action = $action; }
    public function setDetails(?string $details): void { $this->details = $details; }
    public function setIpAddress(string $ipAddress): void { $this->ipAddress = $ipAddress; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setActor(string $actor): void { $this->actor = $actor; }
    public function setTarget(string $target): void { $this->target = $target; }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $log = new self();
        $log->setId((int)($row['id'] ?? 0));
        $log->setUserId(isset($row['user_id']) ? (int)$row['user_id'] : null);
        $log->setTargetId(isset($row['target_id']) ? (int)$row['target_id'] : null);
        $log->setAction((string)($row['action'] ?? ''));
        $log->setDetails($row['details'] ?? null);
        $log->setIpAddress((string)($row['ip_address'] ?? ''));
        $log->setCreatedAt((string)($row['created_at'] ?? ''));
        $log->setActor((string)($row['actor'] ?? ''));
        $log->setTarget((string)($row['target'] ?? ''));
        return $log;
    }
}
