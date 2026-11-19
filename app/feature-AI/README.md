# Saha+ – AI Health Assistant module

Front Office: the chat (`index.php?page=assistant`). Back Office: logs, knowledge base, triage rules, settings.

## Run it (XAMPP)

1. Start **Apache** and **MySQL**.
2. Import `database/saha_ai.sql` in phpMyAdmin. It uses the same `saha_plus` database as the Medical Map and only creates tables starting with `ai_`. Re-importing resets those tables.
3. Open `http://localhost/<project>/app/feature-AI/index.php`.
4. If MySQL has a password: copy `config/database.local.example.php` to `config/database.local.php` and edit it (Git ignores it).

## Structure (same pattern as Medical Map)

| Folder | Content |
|---|---|
| `database/saha_ai.sql` | tables + sample data |
| `app/Models/` | plain objects: **private** attributes, getters/setters, no SQL (`Database.php` only opens the connection) |
| `app/Controllers/` | the SQL (PDO, prepared statements), the PHP validation, the CSRF check |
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

The search/filter forms of the logs and of the knowledge base use `method="get"`.

## How the chat gets its data

`assets/js/assistant.js` no longer contains the knowledge base or the keywords. It reads
`index.php?page=assistant-data` (JSON built from the database), so a change made in the Back Office
is visible in the chat immediately. If the server cannot answer, the chat shows a message that keeps the emergency number visible.

## Loading spinner

`assets/js/shell.js` hides `#spinner` / `#preloader` at DOMContentLoaded, at load, on `pageshow` and after 3 s.
`assets/css/shell.css` also fades it out after 3 s with a pure-CSS animation, so it cannot stay stuck even if a script is blocked.
