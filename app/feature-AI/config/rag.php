<?php
/*
 * RAG (Retrieval-Augmented Generation) settings of the AI Assistant module.
 *
 * NOTHING SECRET IS WRITTEN HERE. Values come from, in this order (last wins):
 *   1. the defaults below,
 *   2. environment variables (RAG_API_KEY, RAG_API_BASE_URL, RAG_CHAT_MODEL, RAG_EMBEDDING_MODEL, ...),
 *   3. config/rag.local.php (copy config/rag.local.example.php; ignored by Git).
 *
 * The provider is any OpenAI-compatible API: it must answer POST {api_base_url}/chat/completions
 * and POST {api_base_url}/embeddings (OpenAI, Azure-OpenAI-compatible gateways, Ollama, LM Studio, vLLM, ...).
 *
 * Embeddings can use a DIFFERENT provider than the chat (e.g. chat on Groq, embeddings on Ollama):
 * set embedding_api_base_url. When it is empty, embeddings use api_base_url / api_key like before.
 */

/** Reads an environment variable; $default when it is missing or empty. */
$env = static function (string $name, mixed $default = null): mixed {
    $value = getenv($name);
    return ($value === false || $value === '') ? $default : $value;
};

$config = [
    // ---- Provider (chat) ----------------------------------------------------
    'api_base_url'     => (string)$env('RAG_API_BASE_URL', 'https://api.openai.com/v1'),
    'api_key'          => (string)$env('RAG_API_KEY', ''),
    'api_key_required' => filter_var($env('RAG_API_KEY_REQUIRED', true), FILTER_VALIDATE_BOOLEAN), // false for local servers
    'chat_model'       => (string)$env('RAG_CHAT_MODEL', 'gpt-4o-mini'),
    'embedding_model'  => (string)$env('RAG_EMBEDDING_MODEL', 'text-embedding-3-small'),
    'timeout'          => (int)$env('RAG_TIMEOUT', 30),          // seconds, whole request
    'connect_timeout'  => (int)$env('RAG_CONNECT_TIMEOUT', 8),   // seconds
    'verify_ssl'       => filter_var($env('RAG_VERIFY_SSL', true), FILTER_VALIDATE_BOOLEAN),
    'embedding_batch'  => 16,                                    // texts sent per /embeddings request

    // ---- Provider (embeddings, optional separate provider) --------------------
    // Leave embedding_api_base_url empty to reuse the chat provider above (URL and key).
    // The chat API key is NEVER sent to a different embeddings URL.
    'embedding_api_base_url'     => (string)$env('RAG_EMBEDDING_API_BASE_URL', ''),
    'embedding_api_key'          => (string)$env('RAG_EMBEDDING_API_KEY', ''),
    'embedding_api_key_required' => filter_var($env('RAG_EMBEDDING_API_KEY_REQUIRED', false), FILTER_VALIDATE_BOOLEAN), // only used with a separate URL

    // ---- Generation ---------------------------------------------------------
    'temperature'      => (float)$env('RAG_TEMPERATURE', 0.2),   // low: stay close to the retrieved text
    'max_tokens'       => (int)$env('RAG_MAX_TOKENS', 450),
    // Some newer OpenAI models reject "max_tokens" and want "max_completion_tokens": change it here if needed.
    'max_tokens_param' => (string)$env('RAG_MAX_TOKENS_PARAM', 'max_tokens'),

    // ---- Chunking -----------------------------------------------------------
    'chunk_max_chars'  => 600,   // a chunk never exceeds this (the topic header is included)
    'chunk_overlap'    => 1,     // sentences repeated at the start of the next chunk (0 = none)

    // ---- Retrieval ----------------------------------------------------------
    'top_k'                 => (int)$env('RAG_TOP_K', 4),                          // maximum chunks given to the LLM
    'similarity_threshold'  => (float)$env('RAG_SIMILARITY_THRESHOLD', 0.30),      // cosine below this = unrelated, dropped
    'score_margin'          => 0.15,  // also drop chunks scoring more than this below the best chunk
    'dedupe_threshold'      => 0.95,  // a chunk this similar to an already selected one is a duplicate, dropped
    'max_chunks_per_entry'  => 2,

    // ---- Request limits -----------------------------------------------------
    'max_question_chars'    => 1000,  // same as the textarea of the chat
    'rate_limit_requests'   => 20,    // per visitor session...
    'rate_limit_window'     => 60,    // ...per this many seconds
];

$localFile = __DIR__ . '/rag.local.php';
if (is_file($localFile)) {
    $config = array_merge($config, require $localFile);
}

return $config;
