<?php
declare(strict_types=1);

/** One message of a conversation (table `ai_message`). */
final class Message
{
    private ?int $id;
    private string $role;      // 'user' or 'assistant'
    private string $text;
    private string $sentAt;    // 'YYYY-MM-DD HH:MM:SS'

    public function __construct(?int $id = null, string $role = 'user', string $text = '', string $sentAt = '')
    {
        $this->id = $id;
        $this->role = $role;
        $this->text = $text;
        $this->sentAt = $sentAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getRole(): string { return $this->role; }
    public function getText(): string { return $this->text; }
    public function getSentAt(): string { return $this->sentAt; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setRole(string $role): void { $this->role = $role; }
    public function setText(string $text): void { $this->text = $text; }
    public function setSentAt(string $sentAt): void { $this->sentAt = $sentAt; }

    /** "09:15" - the time part of the date. */
    public function getTime(): string
    {
        return substr($this->sentAt, 11, 5);
    }
}
