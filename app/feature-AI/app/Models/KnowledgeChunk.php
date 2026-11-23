<?php
declare(strict_types=1);

/**
 * A chunk of a knowledge entry with its embedding (table `ai_knowledge_chunk`).
 * Plain object like the other models: private attributes, getters/setters, no SQL
 * (the SQL is in Services/Rag/RagService.php for writing and Services/Rag/Retriever.php for reading).
 */
final class KnowledgeChunk
{
    private ?int $id;
    private int $entryId;
    private int $chunkIndex;
    private string $content;
    /** @var list<float> */
    private array $embedding;
    private string $embeddingModel;
    private string $createdAt;
    private string $updatedAt;

    /** @param list<float> $embedding */
    public function __construct(
        ?int $id = null,
        int $entryId = 0,
        int $chunkIndex = 0,
        string $content = '',
        array $embedding = [],
        string $embeddingModel = '',
        string $createdAt = '',
        string $updatedAt = ''
    ) {
        $this->id = $id;
        $this->entryId = $entryId;
        $this->chunkIndex = $chunkIndex;
        $this->content = $content;
        $this->embedding = $embedding;
        $this->embeddingModel = $embeddingModel;
        $this->createdAt = $createdAt;
        $this->updatedAt = $updatedAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getEntryId(): int { return $this->entryId; }
    public function getChunkIndex(): int { return $this->chunkIndex; }
    public function getContent(): string { return $this->content; }
    /** @return list<float> */
    public function getEmbedding(): array { return $this->embedding; }
    public function getEmbeddingModel(): string { return $this->embeddingModel; }
    public function getCreatedAt(): string { return $this->createdAt; }
    public function getUpdatedAt(): string { return $this->updatedAt; }

    public function setId(?int $id): void { $this->id = $id; }
    public function setEntryId(int $entryId): void { $this->entryId = $entryId; }
    public function setChunkIndex(int $chunkIndex): void { $this->chunkIndex = $chunkIndex; }
    public function setContent(string $content): void { $this->content = $content; }
    /** @param list<float> $embedding */
    public function setEmbedding(array $embedding): void { $this->embedding = $embedding; }
    public function setEmbeddingModel(string $embeddingModel): void { $this->embeddingModel = $embeddingModel; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }
    public function setUpdatedAt(string $updatedAt): void { $this->updatedAt = $updatedAt; }

    public function getDimension(): int { return count($this->embedding); }
}
