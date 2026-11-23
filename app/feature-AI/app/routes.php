<?php
/*
 * Route table: page key (index.php?page=KEY) => [Controller class, method].
 * Pages that change data are POST only (the controller checks the CSRF token).
 */
return [
    // Front Office
    'assistant' => [AssistantController::class, 'index'],
    'assistant-ask' => [AssistantController::class, 'ask'],           // POST JSON: the chat question (RAG pipeline)
    'coming-soon' => [AssistantController::class, 'comingSoon'],

    // Back Office - logs
    'assistant-logs' => [AssistantLogsController::class, 'index'],
    'assistant-log-delete' => [AssistantLogsController::class, 'delete'],             // POST

    // Back Office - knowledge base
    'knowledge-base' => [KnowledgeBaseController::class, 'index'],
    'knowledge-base-form' => [KnowledgeBaseController::class, 'form'],                // add (no id) or edit (?id=)
    'knowledge-base-save' => [KnowledgeBaseController::class, 'save'],                // POST
    'knowledge-base-delete' => [KnowledgeBaseController::class, 'delete'],            // POST
    'knowledge-base-reindex' => [KnowledgeBaseController::class, 'reindex'],          // POST: rebuild every chunk + embedding

    // Back Office - triage rules
    'triage-rules' => [TriageRulesController::class, 'index'],
    'triage-keyword-add' => [TriageRulesController::class, 'addKeyword'],             // POST
    'triage-keyword-delete' => [TriageRulesController::class, 'deleteKeyword'],       // POST

    // Back Office - settings
    'assistant-settings' => [AssistantSettingsController::class, 'index'],
    'assistant-settings-save' => [AssistantSettingsController::class, 'save'],        // POST
];
