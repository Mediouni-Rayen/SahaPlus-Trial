<?php
declare(strict_types=1);

/**
 * Finds the knowledge chunks closest to a question: cosine similarity computed in PHP
 * (the knowledge base is small: a few hundred chunks at most; no vector database needed).
 *
 * Selection, in this order:
 *   1. score >= similarity_threshold                (unrelated chunks are never returned)
 *   2. score >= best score - score_margin           (weak tail dropped)
 *   3. skip a chunk that is a near-duplicate (cosine >= dedupe_threshold) of one already selected
 *   4. at most max_chunks_per_entry per entry, at most top_k in total
 * Only chunks made with the CURRENT embedding model are compared (vectors of different models are not comparable).
 */
final class Retriever
{
    /** @var array<string, mixed> */
    private array $config;

    /** @param array<string, mixed> $config see config/rag.php */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * @param list<float> $queryVector
     * @return list<array{chunk: KnowledgeChunk, score: float, topic: string, tier: string, sources: list<Source>}> best first
     * @throws RagException when no chunk at all is indexed for $embeddingModel
     */
    public function retrieve(array $queryVector, string $embeddingModel): array
    {
        $statement = Database::connection()->prepare(
            'SELECT c.id, c.entry_id, c.chunk_index, c.content, c.embedding, c.embedding_model, c.created_at, c.updated_at,
                    e.topic, e.tier
             FROM ai_knowledge_chunk c
             JOIN ai_knowledge_entry e ON e.id = c.entry_id
             WHERE c.embedding_model = :model'
        );
        $statement->execute(['model' => $embeddingModel]);
        $rows = $statement->fetchAll();
        if ($rows === []) {
            throw new RagException(
                RagException::NOT_CONFIGURED,
                'The assistant’s knowledge base is not ready yet. Please try again later.',
                'ai_knowledge_chunk has no chunk for embedding model "' . $embeddingModel . '": use Back Office > Knowledge Base > Rebuild index'
            );
        }

        // 1) score every chunk
        $scored = [];
        foreach ($rows as $row) {
            $vector = json_decode((string)$row['embedding'], true);
            if (!is_array($vector) || count($vector) !== count($queryVector)) {
                continue;   // corrupted row or another dimension: ignore it
            }
            $vector = array_map('floatval', $vector);
            $score = self::cosine($queryVector, $vector);
            if ($score >= (float)$this->config['similarity_threshold']) {
                $scored[] = [
                    'chunk' => new KnowledgeChunk(
                        (int)$row['id'], (int)$row['entry_id'], (int)$row['chunk_index'], (string)$row['content'],
                        $vector, (string)$row['embedding_model'], (string)$row['created_at'], (string)$row['updated_at']
                    ),
                    'score' => $score,
                    'topic' => (string)$row['topic'],
                    'tier' => (string)$row['tier'],
                    'sources' => [],
                ];
            }
        }
        if ($scored === []) {
            return [];
        }
        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        // 2-4) margin, duplicates, per-entry and total limits
        $floor = $scored[0]['score'] - (float)$this->config['score_margin'];
        $selected = [];
        $perEntry = [];
        foreach ($scored as $candidate) {
            if ($candidate['score'] < $floor) {
                break;
            }
            $entryId = $candidate['chunk']->getEntryId();
            if (($perEntry[$entryId] ?? 0) >= (int)$this->config['max_chunks_per_entry']) {
                continue;
            }
            foreach ($selected as $kept) {
                if (self::cosine($candidate['chunk']->getEmbedding(), $kept['chunk']->getEmbedding()) >= (float)$this->config['dedupe_threshold']) {
                    continue 2;
                }
            }
            $selected[] = $candidate;
            $perEntry[$entryId] = ($perEntry[$entryId] ?? 0) + 1;
            if (count($selected) >= (int)$this->config['top_k']) {
                break;
            }
        }

        return $this->withSources($selected);
    }

    /** Cosine similarity of two vectors of the same size, between -1 and 1 (0 if one vector is null). */
    public static function cosine(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        foreach ($a as $i => $x) {
            $y = $b[$i] ?? 0.0;
            $dot += $x * $y;
            $normA += $x * $x;
            $normB += $y * $y;
        }
        if ($normA <= 0.0 || $normB <= 0.0) {
            return 0.0;
        }
        return $dot / (sqrt($normA) * sqrt($normB));
    }

    /**
     * Adds the sources (label + url) of each selected entry, with ONE query.
     * @param list<array{chunk: KnowledgeChunk, score: float, topic: string, tier: string, sources: list<Source>}> $selected
     * @return list<array{chunk: KnowledgeChunk, score: float, topic: string, tier: string, sources: list<Source>}>
     */
    private function withSources(array $selected): array
    {
        $ids = array_values(array_unique(array_map(static fn (array $r): int => $r['chunk']->getEntryId(), $selected)));
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $statement = Database::connection()->prepare(
            'SELECT es.entry_id, s.id, s.label, s.url
             FROM ai_knowledge_entry_source es
             JOIN ai_source s ON s.id = es.source_id
             WHERE es.entry_id IN (' . $marks . ')
             ORDER BY s.label'
        );
        $statement->execute($ids);
        $byEntry = [];
        foreach ($statement->fetchAll() as $row) {
            $byEntry[(int)$row['entry_id']][] = new Source((int)$row['id'], (string)$row['label'], (string)$row['url']);
        }
        foreach ($selected as $i => $result) {
            $selected[$i]['sources'] = $byEntry[$result['chunk']->getEntryId()] ?? [];
        }
        return $selected;
    }
}
