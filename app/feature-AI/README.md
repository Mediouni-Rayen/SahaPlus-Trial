# Saha+ – AI Health Assistant module

Front Office: the chat (`index.php?page=assistant`). Back Office: logs, knowledge base, triage rules, settings.

## Run it (XAMPP)

1. Start **Apache** and **MySQL**.
2. Ensure the User module has created the `user` table in `saha_plus` (`php app/feature-User/database/install.php` from the project root), then import `database/saha_ai.sql` in phpMyAdmin. It creates AI tables linked to accounts. Re-importing resets the AI tables.
3. Open `http://localhost/<project>/app/feature-AI/index.php`.
4. If MySQL has a password: copy `config/database.local.example.php` to `config/database.local.php` and edit it (Git ignores it).

## Structure (same pattern as Medical Map)

| Folder | Content |
|---|---|
| `database/saha_ai.sql` | tables + sample data |
| `app/Models/` | plain objects: **private** attributes, getters/setters, no SQL (`Database.php` only opens the connection) |
| `app/Controllers/` | the SQL (PDO, prepared statements), the PHP validation, the CSRF check |
| `app/Services/Rag/` | the RAG logic; also holds the SQL of the `ai_knowledge_chunk` table |
| `app/Views/` | pages and partials, every output goes through `e()` |
| `assets/` | the only assets folder (`css/`, `js/`) |

## Pages that change data

All of them are `method="post"` forms with a hidden `csrf` field, received by a controller method that calls `requirePost()` then validates.

| Form | Route (POST) | Controller method |
|---|---|---|
| Add / edit knowledge entry | `knowledge-base-save` | `KnowledgeBaseController::save` |
| Delete knowledge entry | `knowledge-base-delete` | `KnowledgeBaseController::delete` |
| Add triage keyword | `triage-keyword-add` | `TriageRulesController::addKeyword` |
| Remove triage keyword | `triage-keyword-delete` | `TriageRulesController::deleteKeyword` |
| Save settings | `assistant-settings-save` | `AssistantSettingsController::save` |
| Delete conversation | `assistant-log-delete` | `AssistantLogsController::delete` |

| Rebuild the AI index | `knowledge-base-reindex` | `KnowledgeBaseController::reindex` |

The chat itself POSTs JSON to `assistant-ask` (`AssistantController::ask`, CSRF token in the `X-CSRF-Token` header).

The search/filter forms of the logs and of the knowledge base use `method="get"`.

## How the chat gets its answers (RAG)

`assets/js/assistant.js` only displays the chat. Each question is POSTed (JSON + `X-CSRF-Token`) to
`index.php?page=assistant-ask` (`AssistantController::ask`), which calls `RagService::answer()`:

```
question -> urgent keywords (PHP, database)  -> emergency reply, NO LLM call
         -> greeting / thanks                -> fixed reply, no LLM call
         -> Embedder (embedding of the question)
         -> Retriever (cosine similarity in PHP, threshold, top-k, de-duplication) -> chunks + sources
         -> nothing relevant                 -> "outside my scope" reply, no LLM call
         -> LlmClient (grounded prompt, retrieved text = data) -> answer
         -> JSON {answer, tier, sources[{label,url}], meta}   (tier and sources are decided by the server, not the model)
```

Ingestion: saving an entry in the Back Office runs `RagService::syncEntry()` (Chunker -> Embedder -> table `ai_knowledge_chunk`,
old chunks replaced); deleting an entry deletes its chunks (foreign key). **Knowledge Base > Rebuild index** (or `php tools/reindex.php`) re-indexes everything.

| File | Role |
|---|---|
| `config/rag.php` | all settings (provider URL, models, timeouts, top-k, thresholds...). No secret inside |
| `config/rag.local.php` | your API key (copy `rag.local.example.php`; ignored by Git) - or environment variables `RAG_API_KEY`, `RAG_API_BASE_URL`, `RAG_CHAT_MODEL`, `RAG_EMBEDDING_MODEL` |
| `database/rag_migration.sql` | additive: creates `ai_knowledge_chunk` |
| `database/user_conversations_migration.sql` | additive: links existing AI conversations to Saha+ accounts |
| `app/Services/Rag/` | `Chunker`, `Embedder`, `Retriever`, `LlmClient`, `RagService`, `RagException` |
| `app/Models/KnowledgeChunk.php` | plain object of one chunk |
| `tests/` | mock OpenAI server + tests (see below) |

### Setup

1. Install the User tables first so `saha_plus.user` exists. For a fresh setup, import `database/saha_ai.sql`, then `database/rag_migration.sql`. For an existing AI installation, import `database/user_conversations_migration.sql` once after the User table exists, then import `database/rag_migration.sql` if it is not already installed.
2. Copy `config/rag.local.example.php` to `config/rag.local.php`, put your key / provider in it.
3. Back Office > Knowledge Base > **Rebuild index** (or `php tools/reindex.php`).
4. Open the chat and ask "How can I stay hydrated?".

Re-importing `saha_ai.sql` resets AI conversations and messages as well as the knowledge data. Existing conversations are preserved when you use `user_conversations_migration.sql`; conversations created before that migration remain unassigned to an account.

### Tests (no MySQL, no internet, no API cost)

```
PHP_CLI_SERVER_WORKERS=4 php -S 127.0.0.1:8099 tests/mock_openai_server.php     # terminal 1 (fake provider)
php tests/run_tests.php                                                        # terminal 2: pipeline tests
sh tests/http_test.sh                                                          # terminal 2: the HTTP endpoint
```

## Loading spinner

`assets/js/shell.js` hides `#spinner` / `#preloader` at DOMContentLoaded, at load, on `pageshow` and after 3 s.
`assets/css/shell.css` also fades it out after 3 s with a pure-CSS animation, so it cannot stay stuck even if a script is blocked.
