-- =====================================================================
-- Saha+ - AI Health Assistant : RAG migration (ADDITIVE)
--
-- Creates the table `ai_knowledge_chunk` (chunks of the knowledge base + their embeddings).
-- It does NOT touch, drop or modify any existing table or row, and it is safe to run twice.
--
-- Run it AFTER database/saha_ai.sql:
--     mysql -u root saha_plus < database/rag_migration.sql        (or import it in phpMyAdmin)
-- Then fill the table:  Back Office > Knowledge Base > "Rebuild index"  (or: php tools/reindex.php)
--
-- IMPORTANT: this table has a foreign key to ai_knowledge_entry. saha_ai.sql therefore
-- drops ai_knowledge_chunk first (one extra DROP line at the top of its drop list),
-- otherwise re-importing saha_ai.sql would fail with "Cannot drop table referenced by a foreign key".
-- Re-importing saha_ai.sql empties the chunks: rebuild the index afterwards.
--
-- Embeddings are stored as JSON text in a LONGTEXT column (works on MySQL and on the MariaDB of XAMPP).
-- =====================================================================
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS saha_plus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saha_plus;

CREATE TABLE IF NOT EXISTS ai_knowledge_chunk (
    id              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
    entry_id        INT UNSIGNED      NOT NULL,
    chunk_index     SMALLINT UNSIGNED NOT NULL,                 -- 0, 1, 2... order of the chunk inside its entry
    content         TEXT              NOT NULL,                 -- the exact text that was embedded and that the LLM will read
    embedding       LONGTEXT          NOT NULL,                 -- JSON array of floats, e.g. [0.0123,-0.0456,...]
    embedding_dim   SMALLINT UNSIGNED NOT NULL,                 -- number of floats (sanity check)
    embedding_model VARCHAR(100)      NOT NULL,                 -- model that produced the vector; chunks of another model are ignored
    created_at      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_chunk_entry_index (entry_id, chunk_index),
    KEY idx_chunk_model (embedding_model),
    -- Deleting a knowledge entry deletes its chunks. Editing an entry replaces them (done by RagService).
    CONSTRAINT fk_chunk_entry FOREIGN KEY (entry_id) REFERENCES ai_knowledge_entry (id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
