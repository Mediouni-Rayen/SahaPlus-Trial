<?php
declare(strict_types=1);

/* Prepares the SQLite file used by http_test.sh: fresh database + indexed knowledge base. */
$root = dirname(__DIR__);
@unlink($root . '/.test-http.sqlite');
require_once $root . '/app/helpers.php';
foreach (['Database', 'Source', 'KnowledgeEntry', 'KnowledgeChunk', 'AssistantSetting'] as $m) { require_once "$root/app/Models/$m.php"; }
foreach (['RagException', 'LlmClient', 'Chunker', 'Embedder', 'Retriever', 'RagService'] as $s) { require_once "$root/app/Services/Rag/$s.php"; }
require_once __DIR__ . '/sqlite_harness.php';
harness_install($root . '/.test-http.sqlite');
$r = RagService::fromConfig()->reindexAll();
echo "indexed {$r['chunks']} chunks from {$r['entries']} entries\n";
