<?php
declare(strict_types=1);

/**
 * The rule of one triage tier: a label and the keywords that put a message in this tier
 * (tables `ai_triage_tier` and `ai_triage_keyword`).
 */
final class TriageRule
{
    /** The three tiers. They must match the rows of table `ai_triage_tier`. */
    public const TIER_LABELS = [
        'informational' => 'Informational',
        'consult' => 'Consult a professional',
        'urgent' => 'Urgent',
    ];

    private string $tier;
    private string $label;
    /** @var array<int, string> keywords indexed by their id in `ai_triage_keyword` (needed to delete one) */
    private array $keywords;

    /** @param array<int, string> $keywords */
    public function __construct(string $tier = '', string $label = '', array $keywords = [])
    {
        $this->tier = $tier;
        $this->label = $label;
        $this->keywords = $keywords;
    }

    public function getTier(): string { return $this->tier; }
    public function getLabel(): string { return $this->label; }
    /** @return array<int, string> */
    public function getKeywords(): array { return $this->keywords; }

    public function setTier(string $tier): void { $this->tier = $tier; }
    public function setLabel(string $label): void { $this->label = $label; }
    /** @param array<int, string> $keywords */
    public function setKeywords(array $keywords): void { $this->keywords = $keywords; }

    /** Display name of a tier code ("consult" -> "Consult a professional"). */
    public static function labelFor(string $tier): string
    {
        return self::TIER_LABELS[$tier] ?? ucfirst($tier);
    }
}
