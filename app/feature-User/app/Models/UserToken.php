<?php
declare(strict_types=1);

/**
 * Model = ONE 6-digit code (table `user_token`): e-mail confirmation, password reset, phone verification.
 * Only the SHA-256 hash of the code is stored. No SQL here (see Controller.php).
 */
final class UserToken
{
    public const EMAIL_VERIFY = 'email_verify';
    public const PASSWORD_RESET = 'password_reset';
    public const PHONE_VERIFY = 'phone_verify';

    private int $id = 0;
    private int $userId = 0;
    private string $type = self::EMAIL_VERIFY;
    private string $channel = 'email';
    private string $codeHash = '';
    private string $expiresAt = '';
    private int $attempts = 0;
    private ?string $usedAt = null;
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getUserId(): int { return $this->userId; }
    public function getType(): string { return $this->type; }
    public function getChannel(): string { return $this->channel; }
    public function getCodeHash(): string { return $this->codeHash; }
    public function getExpiresAt(): string { return $this->expiresAt; }
    public function getAttempts(): int { return $this->attempts; }
    public function getUsedAt(): ?string { return $this->usedAt; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function isExpired(): bool { return strtotime($this->expiresAt) < time(); }

    public function setId(int $id): void { $this->id = $id; }
    public function setUserId(int $userId): void { $this->userId = $userId; }
    public function setType(string $type): void { $this->type = $type; }
    public function setChannel(string $channel): void { $this->channel = $channel; }
    public function setCodeHash(string $codeHash): void { $this->codeHash = $codeHash; }
    public function setExpiresAt(string $expiresAt): void { $this->expiresAt = $expiresAt; }
    public function setAttempts(int $attempts): void { $this->attempts = $attempts; }
    public function setUsedAt(?string $usedAt): void { $this->usedAt = $usedAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $token = new self();
        $token->setId((int)($row['id'] ?? 0));
        $token->setUserId((int)($row['user_id'] ?? 0));
        $token->setType((string)($row['type'] ?? self::EMAIL_VERIFY));
        $token->setChannel((string)($row['channel'] ?? 'email'));
        $token->setCodeHash((string)($row['code_hash'] ?? ''));
        $token->setExpiresAt((string)($row['expires_at'] ?? ''));
        $token->setAttempts((int)($row['attempts'] ?? 0));
        $token->setUsedAt($row['used_at'] ?? null);
        $token->setCreatedAt((string)($row['created_at'] ?? ''));
        return $token;
    }

    /** Message shown for each result of Controller::consumeCode(). */
    public static function message(string $result): string
    {
        return [
            'invalid' => 'This code is incorrect.',
            'expired' => 'This code has expired. Ask for a new one.',
            'too_many' => 'Too many wrong attempts. Ask for a new code.',
        ][$result] ?? 'This code cannot be used.';
    }
}
