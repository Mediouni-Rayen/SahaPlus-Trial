<?php
declare(strict_types=1);

/** Turns text into embedding vectors (through LlmClient) - for the knowledge chunks and for the user's question. */
final class Embedder
{
    private LlmClient $client;
    private int $batchSize;

    public function __construct(LlmClient $client, int $batchSize = 16)
    {
        $this->client = $client;
        $this->batchSize = max(1, $batchSize);
    }

    public function model(): string
    {
        return $this->client->embeddingModel();
    }

    /** @return list<float> */
    public function embedText(string $text): array
    {
        $text = trim($text);
        if ($text === '') {
            throw new RagException(RagException::BAD_RESPONSE, 'There is nothing to analyse in this message.', 'embedText: empty text');
        }
        return $this->client->embeddings([$text])[0];
    }

    /**
     * Fills the embedding and the model of every chunk (several texts per API request).
     * @param list<KnowledgeChunk> $chunks
     * @return list<KnowledgeChunk> the same chunks
     */
    public function embedChunks(array $chunks): array
    {
        foreach (array_chunk($chunks, $this->batchSize) as $batch) {
            $vectors = $this->client->embeddings(array_map(
                static fn (KnowledgeChunk $chunk): string => $chunk->getContent(),
                $batch
            ));
            foreach ($batch as $position => $chunk) {
                $chunk->setEmbedding($vectors[$position]);
                $chunk->setEmbeddingModel($this->model());
            }
        }
        return $chunks;
    }
}
