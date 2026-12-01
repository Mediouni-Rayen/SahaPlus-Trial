<?php
declare(strict_types=1);

/**
 * Guided reflection prompt (table `reflection_prompt`).
 * Relationship: 1 ReflectionPrompt -> N Recordings (via `recording.prompt_id`).
 */
final class ReflectionPrompt
{
    public const CATEGORIES = [
        'anxiety' => 'Anxiety',
        'stress' => 'Stress',
        'gratitude' => 'Gratitude',
        'weekly_check' => 'Weekly check-in',
        'sleep' => 'Sleep & rest',
        'general' => 'General',
    ];

    public const MIN_SECONDS = 30;
    public const MAX_SECONDS = 180;

    private int $id = 0;
    private ?int $createdBy = null;
    private string $title = '';
    private string $question = '';
    private string $category = 'general';
    private string $recommendedMode = 'video';
    private int $suggestedSeconds = 120;
    private bool $isActive = true;
    private string $createdAt = '';
    private ?string $updatedAt = null;
    // JOIN fields
    private ?string $authorName = null;
    private int $usageCount = 0;

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getCreatedBy(): ?int { return $this->createdBy; }
    public function setCreatedBy(?int $createdBy): void { $this->createdBy = $createdBy; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getQuestion(): string { return $this->question; }
    public function setQuestion(string $question): void { $this->question = $question; }

    public function getCategory(): string { return $this->category; }
    public function setCategory(string $category): void { $this->category = $category; }

    public function getRecommendedMode(): string { return $this->recommendedMode; }
    public function setRecommendedMode(string $recommendedMode): void { $this->recommendedMode = $recommendedMode; }

    public function getSuggestedSeconds(): int { return $this->suggestedSeconds; }
    public function setSuggestedSeconds(int $suggestedSeconds): void { $this->suggestedSeconds = $suggestedSeconds; }

    public function isActive(): bool { return $this->isActive; }
    public function setIsActive(bool $isActive): void { $this->isActive = $isActive; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getUpdatedAt(): ?string { return $this->updatedAt; }
    public function setUpdatedAt(?string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getAuthorName(): ?string { return $this->authorName; }
    public function setAuthorName(?string $authorName): void { $this->authorName = $authorName; }

    public function getUsageCount(): int { return $this->usageCount; }
    public function setUsageCount(int $usageCount): void { $this->usageCount = $usageCount; }

    public function getCategoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function getModeLabel(): string
    {
        return Recording::MODES[$this->recommendedMode] ?? $this->recommendedMode;
    }

    public function getSuggestedLabel(): string
    {
        return intdiv($this->suggestedSeconds, 60) . ':' . str_pad((string)($this->suggestedSeconds % 60), 2, '0', STR_PAD_LEFT);
    }

    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int)$row['id']);
        $p->setCreatedBy($row['created_by'] !== null ? (int)$row['created_by'] : null);
        $p->setTitle((string)$row['title']);
        $p->setQuestion((string)$row['question']);
        $p->setCategory((string)$row['category']);
        $p->setRecommendedMode((string)$row['recommended_mode']);
        $p->setSuggestedSeconds((int)$row['suggested_seconds']);
        $p->setIsActive((bool)$row['is_active']);
        $p->setCreatedAt((string)$row['created_at']);
        $p->setUpdatedAt($row['updated_at'] !== null ? (string)$row['updated_at'] : null);
        $author = trim((string)($row['author_first_name'] ?? '') . ' ' . (string)($row['author_last_name'] ?? ''));
        $p->setAuthorName($author !== '' ? $author : null);
        $p->setUsageCount((int)($row['usage_count'] ?? 0));
        return $p;
    }
}
