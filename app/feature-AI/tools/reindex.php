<?php
declare(strict_types=1);

/*
 * Command line: rebuilds the RAG index (chunks + embeddings of every knowledge entry).
 *     php tools/reindex.php
 * Same job as Back Office > Knowledge Base > "Rebuild index". Needs the RAG settings (see config/rag.php).
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/app/helpers.php';
foreach (['Database', 'Source', 'KnowledgeEntry', 'KnowledgeChunk', 'AssistantSetting'] as $model) {
    require_once $root . '/app/Models/' . $model . '.php';
}
foreach (['RagException', 'LlmClient', 'Chunker', 'Embedder', 'Retriever', 'RagService'] as $service) {
    require_once $root . '/app/Services/Rag/' . $service . '.php';
}

try {
    $rag = RagService::fromConfig();
    $result = $rag->reindexAll();
    $status = $rag->status();
    fwrite(STDOUT, sprintf(
        "Index rebuilt: %d chunk(s) from %d entr%s (model %s). Indexed entries: %d/%d.\n",
        $result['chunks'], $result['entries'], $result['entries'] === 1 ? 'y' : 'ies', $status['model'], $status['indexed'], $status['entries']
    ));
} catch (RagException $exception) {
    fwrite(STDERR, 'FAILED (' . $exception->getReason() . '): ' . $exception->getMessage() . "\n");
    if ($exception->getDetail() !== '') {
        fwrite(STDERR, 'Detail: ' . $exception->getDetail() . "\n");   // CLI only: never shown in the browser
    }
    exit(1);
} catch (Throwable $exception) {
    fwrite(STDERR, 'FAILED: ' . $exception->getMessage() . "\n");
    exit(1);
}
