<?php
declare(strict_types=1);

/**
 * Splits a knowledge entry into chunks (KnowledgeChunk objects without embedding).
 *
 * Every chunk is self-contained, so that it still makes sense when it is retrieved alone:
 *     Topic: Sleep habits
 *     Related terms: sleep, insomnia, rest        <- first chunk only
 *     <sentences of the summary that fit in chunk_max_chars>
 * Sentences are never cut (unless one sentence alone is longer than the limit: it is then cut on word boundaries).
 */
final class Chunker
{
    private int $maxChars;
    private int $overlap;

    public function __construct(int $maxChars = 600, int $overlap = 1)
    {
        $this->maxChars = max(200, $maxChars);
        $this->overlap = max(0, $overlap);
    }

    /** @return list<KnowledgeChunk> chunk_index 0..n-1, embedding still empty */
    public function chunk(KnowledgeEntry $entry): array
    {
        $entryId = (int)$entry->getId();
        $header = 'Topic: ' . $this->clean($entry->getTopic());
        $terms = $entry->getTerms();
        $firstExtra = $terms === [] ? '' : 'Related terms: ' . implode(', ', $terms);

        // Room left for the body in each chunk.
        $room = $this->maxChars - mb_strlen($header, 'UTF-8') - 1;
        $roomFirst = $room - ($firstExtra === '' ? 0 : mb_strlen($firstExtra, 'UTF-8') + 1);
        $room = max(120, $room);
        $roomFirst = max(120, $roomFirst);

        $sentences = $this->sentences($entry->getSummary(), min($room, $roomFirst));
        if ($sentences === []) {
            return [];
        }

        $bodies = [];
        $current = [];
        $currentLen = 0;
        foreach ($sentences as $sentence) {
            $limit = $bodies === [] ? $roomFirst : $room;
            $add = mb_strlen($sentence, 'UTF-8') + ($current === [] ? 0 : 1);
            if ($current !== [] && $currentLen + $add > $limit) {
                $bodies[] = $current;
                // Overlap: start the next chunk with the last sentence(s) of this one (if they leave room).
                $tail = $this->overlap > 0 ? array_slice($current, -$this->overlap) : [];
                $tailLen = $tail === [] ? 0 : mb_strlen(implode(' ', $tail), 'UTF-8');
                if ($tail !== [] && $tailLen + 1 + mb_strlen($sentence, 'UTF-8') <= $room) {
                    $current = $tail;
                    $currentLen = $tailLen;
                } else {
                    $current = [];
                    $currentLen = 0;
                }
                $add = mb_strlen($sentence, 'UTF-8') + ($current === [] ? 0 : 1);
            }
            $current[] = $sentence;
            $currentLen += $add;
        }
        if ($current !== []) {
            $bodies[] = $current;
        }

        $chunks = [];
        foreach ($bodies as $index => $sentencesOfChunk) {
            $lines = [$header];
            if ($index === 0 && $firstExtra !== '') {
                $lines[] = $firstExtra;
            }
            $lines[] = implode(' ', $sentencesOfChunk);
            $chunks[] = new KnowledgeChunk(null, $entryId, $index, implode("\n", $lines));
        }
        return $chunks;
    }

    /** @return list<string> sentences; any sentence longer than $limit is cut on word boundaries */
    private function sentences(string $text, int $limit): array
    {
        $text = $this->clean($text);
        if ($text === '') {
            return [];
        }
        // Split after . ! ? … and the Arabic question mark, when followed by a space.
        $parts = preg_split('/(?<=[.!?…؟])\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
        $out = [];
        foreach ($parts === false ? [$text] : $parts as $part) {
            while (mb_strlen($part, 'UTF-8') > $limit) {
                $cut = mb_strrpos(mb_substr($part, 0, $limit, 'UTF-8'), ' ', 0, 'UTF-8');
                if ($cut === false || $cut < (int)($limit / 2)) {
                    $cut = $limit;
                }
                $out[] = trim(mb_substr($part, 0, $cut, 'UTF-8'));
                $part = trim(mb_substr($part, $cut, null, 'UTF-8'));
            }
            if ($part !== '') {
                $out[] = $part;
            }
        }
        return $out;
    }

    private function clean(string $text): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', $text));
    }
}
