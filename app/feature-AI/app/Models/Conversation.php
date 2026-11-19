<?php
declare(strict_types=1);

/** A conversation between a visitor and the assistant (table `ai_conversation`), shown in the logs. */
final class Conversation
{
    public const STATUSES = ['Open', 'Completed', 'Escalated'];

    private ?int $id;
    private string $user;
    private string $tier;
    private string $status;
    private string $createdAt;   // 'YYYY-MM-DD HH:MM:SS'
    /** @var list<Message> */
    private array $messages;

    /** @param list<Message> $messages */
    public function __construct(
        ?int $id = null,
        string $user = 'Anonymous',
        string $tier = 'informational',
        string $status = 'Open',
        string $createdAt = '',
        array $messages = []
    ) {
        $this->id = $id;
        $this->user = $user;
        $this->tier = $tier;
        $this->status = $status;
        $this->createdAt = $createdAt;
        $this->messages = $messages;
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): string { return $this->user; }
    public function getTier(): string { return $this->tier; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): string { return $this->createdAt; }
    /** @return list<Message> */
    public function getMessages(): array { return $this->messages; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setUser(string $user): void { $this->user = $user; }
    public function setTier(string $tier): void { $this->tier = $tier; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    /** @param list<Message> $messages */
    public function setMessages(array $messages): void { $this->messages = $messages; }

    /** "2026-11-19" - the date part. */
    public function getDate(): string
    {
        return substr($this->createdAt, 0, 10);
    }

    /** Text of the first message (the visitor's question), or '' when there is none. */
    public function getFirstMessage(): string
    {
        return isset($this->messages[0]) ? $this->messages[0]->getText() : '';
    }
}
