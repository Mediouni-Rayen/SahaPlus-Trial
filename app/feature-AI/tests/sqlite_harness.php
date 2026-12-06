<?php
declare(strict_types=1);

/*
 * Test helper: gives Database::connection() an SQLite database (no MySQL needed for the tests).
 * The sample data (sources, entries, keywords, settings) is read from database/saha_ai.sql itself,
 * so the tests use the real knowledge base. Only the CREATE TABLE statements are SQLite versions.
 */
function harness_install(string $file = ':memory:'): PDO
{
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS ai_triage_tier (code TEXT PRIMARY KEY, label TEXT NOT NULL, sort_order INTEGER NOT NULL);
CREATE TABLE IF NOT EXISTS ai_triage_keyword (id INTEGER PRIMARY KEY AUTOINCREMENT, tier_code TEXT NOT NULL REFERENCES ai_triage_tier(code), keyword TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS ai_source (id INTEGER PRIMARY KEY AUTOINCREMENT, label TEXT NOT NULL UNIQUE, url TEXT NOT NULL DEFAULT '#');
CREATE TABLE IF NOT EXISTS ai_knowledge_entry (id INTEGER PRIMARY KEY AUTOINCREMENT, topic TEXT NOT NULL UNIQUE, summary TEXT NOT NULL, tier TEXT NOT NULL DEFAULT 'informational', terms TEXT NOT NULL, updated_at TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS ai_knowledge_entry_source (entry_id INTEGER NOT NULL REFERENCES ai_knowledge_entry(id) ON DELETE CASCADE, source_id INTEGER NOT NULL REFERENCES ai_source(id), PRIMARY KEY (entry_id, source_id));
CREATE TABLE IF NOT EXISTS ai_conversation (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NULL, user_name TEXT NOT NULL DEFAULT 'Anonymous', tier TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'Open', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS ai_message (id INTEGER PRIMARY KEY AUTOINCREMENT, conversation_id INTEGER NOT NULL REFERENCES ai_conversation(id) ON DELETE CASCADE, role TEXT NOT NULL, body TEXT NOT NULL, sent_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS ai_setting (id INTEGER PRIMARY KEY, assistant_name TEXT NOT NULL, emergency_number TEXT NOT NULL, welcome_message TEXT NOT NULL, disclaimer_text TEXT NOT NULL, language TEXT NOT NULL DEFAULT 'en', widget_enabled INTEGER NOT NULL DEFAULT 1);
CREATE TABLE IF NOT EXISTS ai_knowledge_chunk (
    id INTEGER PRIMARY KEY AUTOINCREMENT, entry_id INTEGER NOT NULL REFERENCES ai_knowledge_entry(id) ON UPDATE CASCADE ON DELETE CASCADE,
    chunk_index INTEGER NOT NULL, content TEXT NOT NULL, embedding TEXT NOT NULL, embedding_dim INTEGER NOT NULL, embedding_model TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE (entry_id, chunk_index)
);
SQL);

    if ((int)$pdo->query('SELECT COUNT(*) FROM ai_knowledge_entry')->fetchColumn() === 0) {
        $sql = (string)file_get_contents(__DIR__ . '/../database/saha_ai.sql');
        foreach (['ai_triage_tier', 'ai_triage_keyword', 'ai_source', 'ai_knowledge_entry', 'ai_knowledge_entry_source', 'ai_setting'] as $table) {
            if (preg_match('/INSERT INTO ' . $table . ' \(.*?;\n/s', $sql, $m) !== 1) {
                throw new RuntimeException("seed of $table not found in saha_ai.sql");
            }
            $pdo->exec($m[0]);
        }
    }

    // Make Database::connection() return this connection.
    $property = new ReflectionProperty(Database::class, 'pdo');
    $property->setValue(null, $pdo);
    return $pdo;
}
