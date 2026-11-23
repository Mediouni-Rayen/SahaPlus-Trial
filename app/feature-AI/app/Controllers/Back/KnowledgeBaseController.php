<?php
declare(strict_types=1);

/** Back Office: manage the knowledge base (list, add, edit, delete, rebuild the RAG index). The SQL of this page is in this controller. */
final class KnowledgeBaseController extends Controller
{
    protected string $page = 'knowledge-base';
    protected string $title = 'Knowledge Base';

    /** List, with a search box and a tier filter. */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $tier = (string)($_GET['tier'] ?? '');

        $this->render('back/knowledge_base', [
            'entries' => $this->search($search, $tier),
            'search' => $search,
            'tier' => $tier,
            'ragStatus' => $this->ragStatus(),
        ]);
    }

    /** Rebuilds the chunks and embeddings of every entry (button of the list page). */
    public function reindex(): void
    {
        $this->requirePost('knowledge-base');
        set_time_limit(300);   // one embedding request per 16 chunks
        try {
            $result = RagService::fromConfig()->reindexAll();
            $this->flash('success', 'Index rebuilt: ' . $result['chunks'] . ' chunk(s) from ' . $result['entries'] . ' entr' . ($result['entries'] === 1 ? 'y' : 'ies') . '.');
        } catch (RagException $exception) {
            error_log('[Saha+ RAG] reindex: ' . $exception->getReason() . ': ' . $exception->getDetail());
            $this->flash('danger', 'The index could not be rebuilt: ' . $exception->getMessage());
        }
        $this->redirect('knowledge-base');
    }

    /** Empty form (add) or form filled with an existing entry (edit, ?id=). */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            $this->showForm(0, [], []);
            return;
        }
        $entry = $this->find($id);
        if ($entry === null) {
            $this->flash('danger', 'This entry does not exist.');
            $this->redirect('knowledge-base');
        }
        $this->showForm($id, [
            'topic' => $entry->getTopic(),
            'summary' => $entry->getSummary(),
            'tier' => $entry->getTier(),
            'termsText' => implode(', ', $entry->getTerms()),
            'sourceIds' => array_map(static fn (Source $source): int => (int)$source->getId(), $entry->getSources()),
        ], []);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('knowledge-base');
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== 0 && $this->find($id) === null) {
            $this->flash('danger', 'This entry does not exist.');
            $this->redirect('knowledge-base');
        }

        [$data, $errors] = $this->validate($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($id, $data, $errors);
            return;
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            if ($id === 0) {
                $statement = $pdo->prepare(
                    'INSERT INTO ai_knowledge_entry (topic, summary, tier, terms, updated_at)
                     VALUES (:topic, :summary, :tier, :terms, CURDATE())'
                );
                $statement->execute($this->toRow($data));
                $id = (int)$pdo->lastInsertId();
            } else {
                $statement = $pdo->prepare(
                    'UPDATE ai_knowledge_entry
                     SET topic = :topic, summary = :summary, tier = :tier, terms = :terms, updated_at = CURDATE()
                     WHERE id = :id'
                );
                $statement->execute($this->toRow($data) + ['id' => $id]);
            }

            // Sources: remove the old links, then add the ticked ones.
            $pdo->prepare('DELETE FROM ai_knowledge_entry_source WHERE entry_id = :id')->execute(['id' => $id]);
            $link = $pdo->prepare('INSERT INTO ai_knowledge_entry_source (entry_id, source_id) VALUES (:entry_id, :source_id)');
            foreach ($data['sourceIds'] as $sourceId) {
                $link->execute(['entry_id' => $id, 'source_id' => $sourceId]);
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        // RAG ingestion: chunk + embed + store. The entry is already saved: if indexing fails (no API key,
        // provider down...) the CRUD still works, the old chunks are removed and the admin is told.
        try {
            $count = RagService::fromConfig()->syncEntry($id);
            $this->flash('success', '“' . $data['topic'] . '” saved and indexed (' . $count . ' chunk' . ($count === 1 ? '' : 's') . ').');
        } catch (RagException $exception) {
            error_log('[Saha+ RAG] index entry ' . $id . ': ' . $exception->getReason() . ': ' . $exception->getDetail());
            $this->flash('danger', '“' . $data['topic'] . '” saved, but NOT indexed for the assistant: ' . $exception->getMessage() . ' Use “Rebuild index” once this is fixed.');
        }
        $this->redirect('knowledge-base');
    }

    public function delete(): void
    {
        $this->requirePost('knowledge-base');
        $entry = $this->find((int)($_POST['id'] ?? 0));
        if ($entry === null) {
            $this->flash('danger', 'This entry does not exist.');
            $this->redirect('knowledge-base');
        }
        // The links to the sources AND the RAG chunks (ai_knowledge_chunk) are removed too (ON DELETE CASCADE).
        $statement = Database::connection()->prepare('DELETE FROM ai_knowledge_entry WHERE id = :id');
        $statement->execute(['id' => $entry->getId()]);
        $this->flash('success', '“' . $entry->getTopic() . '” deleted.');
        $this->redirect('knowledge-base');
    }

    /** @return array{entries: int, indexed: int, chunks: int, model: string}|null null when the RAG table does not exist yet */
    private function ragStatus(): ?array
    {
        try {
            return RagService::fromConfig()->status();
        } catch (Throwable $exception) {
            return null;   // rag_migration.sql not imported yet
        }
    }

    /* =====================================================================
     * SQL
     * ===================================================================== */

    /** @return list<KnowledgeEntry> entries of the admin table, optionally filtered by a text and a tier */
    private function search(string $text, string $tier): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(topic LIKE :t1 OR summary LIKE :t2)';
            $params += ['t1' => $like, 't2' => $like];
        }
        if (isset(TriageRule::TIER_LABELS[$tier])) {
            $where[] = 'tier = :tier';
            $params['tier'] = $tier;
        }
        $sql = 'SELECT * FROM ai_knowledge_entry' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY updated_at DESC, id DESC';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        return $this->withSources(array_map([$this, 'fromRow'], $statement->fetchAll()));
    }

    private function find(int $id): ?KnowledgeEntry
    {
        $statement = Database::connection()->prepare('SELECT * FROM ai_knowledge_entry WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        return $this->withSources([$this->fromRow($row)])[0];
    }

    /** @return list<Source> every source, to build the checkboxes of the form */
    private function allSources(): array
    {
        $rows = Database::connection()->query('SELECT id, label, url FROM ai_source ORDER BY label')->fetchAll();
        return array_map(
            static fn (array $row): Source => new Source((int)$row['id'], (string)$row['label'], (string)$row['url']),
            $rows
        );
    }

    /**
     * Loads the sources of all the given entries with ONE query.
     * @param list<KnowledgeEntry> $entries
     * @return list<KnowledgeEntry>
     */
    private function withSources(array $entries): array
    {
        if ($entries === []) {
            return [];
        }
        $byId = [];
        foreach ($entries as $entry) {
            $byId[$entry->getId()] = $entry;
        }
        $marks = implode(',', array_fill(0, count($byId), '?'));
        $statement = Database::connection()->prepare(
            'SELECT es.entry_id, s.id, s.label, s.url
             FROM ai_knowledge_entry_source es
             JOIN ai_source s ON s.id = es.source_id
             WHERE es.entry_id IN (' . $marks . ')
             ORDER BY s.label'
        );
        $statement->execute(array_keys($byId));

        $grouped = [];
        foreach ($statement->fetchAll() as $row) {
            $grouped[(int)$row['entry_id']][] = new Source((int)$row['id'], (string)$row['label'], (string)$row['url']);
        }
        foreach ($byId as $entryId => $entry) {
            $entry->setSources($grouped[$entryId] ?? []);
        }
        return $entries;
    }

    /** Converts one database row into a KnowledgeEntry object (sources are added by withSources()). */
    private function fromRow(array $row): KnowledgeEntry
    {
        return new KnowledgeEntry(
            (int)$row['id'],
            (string)$row['topic'],
            (string)$row['summary'],
            (string)$row['tier'],
            $this->splitTerms((string)$row['terms']),
            (string)$row['updated_at']
        );
    }

    /** Converts validated data into the database columns. */
    private function toRow(array $data): array
    {
        return [
            'topic' => $data['topic'],
            'summary' => $data['summary'],
            'tier' => $data['tier'],
            'terms' => implode(',', $data['terms']),
        ];
    }

    /* =====================================================================
     * Validation
     * ===================================================================== */

    /**
     * Cleans and checks the fields of the form.
     *
     * @param array<string, mixed> $input usually $_POST
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    private function validate(array $input, int $id): array
    {
        $termsText = trim((string)($input['terms'] ?? ''));
        $terms = $this->splitTerms($termsText);
        $sourceIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($input['sourceIds'] ?? null) ? $input['sourceIds'] : []),
            static fn (int $sourceId): bool => $sourceId > 0
        )));

        $data = [
            'topic' => trim((string)($input['topic'] ?? '')),
            'summary' => trim((string)($input['summary'] ?? '')),
            'tier' => (string)($input['tier'] ?? ''),
            'terms' => $terms,
            'termsText' => $termsText,
            'sourceIds' => $sourceIds,
        ];
        $errors = [];

        if (text_length($data['topic']) < 3 || text_length($data['topic']) > 120) {
            $errors['topic'] = 'Enter a topic (3 to 120 characters).';
        } elseif ($this->topicExists($data['topic'], $id)) {
            $errors['topic'] = 'Another entry already uses this topic.';
        }
        if (text_length($data['summary']) < 10 || text_length($data['summary']) > 1000) {
            $errors['summary'] = 'Enter a summary (10 to 1000 characters).';
        }
        if (!isset(TriageRule::TIER_LABELS[$data['tier']])) {
            $errors['tier'] = 'Choose a triage tier.';
        }
        if ($terms === [] || count($terms) > 15) {
            $errors['terms'] = 'Enter 1 to 15 matching terms, separated by commas.';
        } elseif (text_length(implode(',', $terms)) > 255) {
            $errors['terms'] = 'The matching terms are too long (255 characters at most).';
        } else {
            foreach ($terms as $term) {
                if (text_length($term) > 60) {
                    $errors['terms'] = 'Each matching term must have 60 characters or fewer.';
                    break;
                }
            }
        }
        if ($sourceIds === []) {
            $errors['sourceIds'] = 'Tick at least one source.';
        } elseif ($this->countExistingSources($sourceIds) !== count($sourceIds)) {
            $errors['sourceIds'] = 'One of the chosen sources does not exist.';
        }

        return [$data, $errors];
    }

    /** "Blood pressure, Hypertension" -> ['blood pressure', 'hypertension'] (lower case, no empty or repeated term). */
    private function splitTerms(string $text): array
    {
        $terms = [];
        foreach (explode(',', $text) as $term) {
            $term = mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', str_replace(['’', '‘'], "'", $term))), 'UTF-8');
            if ($term !== '' && !in_array($term, $terms, true)) {
                $terms[] = $term;
            }
        }
        return $terms;
    }

    private function topicExists(string $topic, int $ignoreId): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM ai_knowledge_entry WHERE topic = :topic AND id <> :id');
        $statement->execute(['topic' => $topic, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn() > 0;
    }

    /** @param list<int> $sourceIds */
    private function countExistingSources(array $sourceIds): int
    {
        $marks = implode(',', array_fill(0, count($sourceIds), '?'));
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM ai_source WHERE id IN (' . $marks . ')');
        $statement->execute($sourceIds);
        return (int)$statement->fetchColumn();
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors): void
    {
        $this->title = $id === 0 ? 'Add knowledge entry' : 'Edit knowledge entry';
        $this->render('back/knowledge_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'sources' => $this->allSources(),
        ]);
    }
}
