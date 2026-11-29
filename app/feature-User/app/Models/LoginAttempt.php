<?php
declare(strict_types=1);

/**
 * Model = ONE login attempt (table `login_attempt`), used against brute force.
 * No SQL here (see AuthController).
 */
final class LoginAttempt
{
    private int $id = 0;
    private string $email = '';
    private string $ipAddress = '';
    private bool $success = false;
    private string $method = 'password';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getEmail(): string { return $this->email; }
    public function getIpAddress(): string { return $this->ipAddress; }
    public function isSuccess(): bool { return $this->success; }
    public function getMethod(): string { return $this->method; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $id): void { $this->id = $id; }
    public function setEmail(string $email): void { $this->email = mb_strtolower(trim($email)); }
    public function setIpAddress(string $ipAddress): void { $this->ipAddress = $ipAddress; }
    public function setSuccess(bool $success): void { $this->success = $success; }
    public function setMethod(string $method): void { $this->method = $method; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    /** @param array<string, mixed> $row */
    public static function fromArray(array $row): self
    {
        $attempt = new self();
        $attempt->setId((int)($row['id'] ?? 0));
        $attempt->setEmail((string)($row['email'] ?? ''));
        $attempt->setIpAddress((string)($row['ip_address'] ?? ''));
        $attempt->setSuccess((bool)($row['success'] ?? false));
        $attempt->setMethod((string)($row['method'] ?? 'password'));
        $attempt->setCreatedAt((string)($row['created_at'] ?? ''));
        return $attempt;
    }
}
