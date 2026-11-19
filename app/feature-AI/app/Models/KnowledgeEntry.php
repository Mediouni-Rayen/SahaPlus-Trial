<?php
declare(strict_types=1);

/**
 * An entry of the knowledge base (table `ai_knowledge_entry`).
 * An entry is backed by one or more Sources (table `ai_knowledge_entry_source`).
 */
final class KnowledgeEntry
{
    private ?int $id;
    private string $topic;
    private string $summary;
    private string $tier;
    /** @var list<string> words typed by the user that make the assistant pick this entry */
    private array $terms;
    private string $updated;
    /** @var list<Source> */
    private array $sources;

    /**
     * @param list<string> $terms
     * @param list<Source> $sources
     */
    public function __construct(
        ?int $id = null,
        string $topic = '',
        string $summary = '',
        string $tier = 'informational',
        array $terms = [],
        string $updated = '',
        array $sources = []
    ) {
        $this->id = $id;
        $this->topic = $topic;
        $this->summary = $summary;
        $this->tier = $tier;
        $this->terms = $terms;
        $this->updated = $updated;
        $this->sources = $sources;
    }

    public function getId(): ?int { return $this->id; }
    public function getTopic(): string { return $this->topic; }
    public function getSummary(): string { return $this->summary; }
    public function getTier(): string { return $this->tier; }
    /** @return list<string> */
    public function getTerms(): array { return $this->terms; }
    public function getUpdated(): string { return $this->updated; }
    /** @return list<Source> */
    public function getSources(): array { return $this->sources; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setTopic(string $topic): void { $this->topic = $topic; }
    public function setSummary(string $summary): void { $this->summary = $summary; }
    public function setTier(string $tier): void { $this->tier = $tier; }
    /** @param list<string> $terms */
    public function setTerms(array $terms): void { $this->terms = $terms; }
    public function setUpdated(string $updated): void { $this->updated = $updated; }
    /** @param list<Source> $sources */
    public function setSources(array $sources): void { $this->sources = $sources; }

    /** "World Health Organization, Mayo Clinic" - handy for the admin table. */
    public function getSourceLabels(): string
    {
        return implode(', ', array_map(static fn (Source $source): string => $source->getLabel(), $this->sources));
    }
}
