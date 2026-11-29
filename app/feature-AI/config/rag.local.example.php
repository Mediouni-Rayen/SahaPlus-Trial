<?php
/*
 * Personal RAG settings (example) - API key and provider of YOUR machine.
 *
 * 1. Copy this file and name the copy  rag.local.php  (same folder).
 * 2. Fill in your values. rag.local.php is ignored by Git, so the key is never pushed.
 *    (Alternative: set the environment variables RAG_API_KEY, RAG_API_BASE_URL, ... - see config/rag.php.)
 *
 * Only write the settings that differ from config/rag.php.
 */
return [
    // --- OpenAI -------------------------------------------------------------
    'api_base_url'    => 'https://api.openai.com/v1',
    'api_key'         => 'sk-REPLACE-ME',
    'chat_model'      => 'gpt-4o-mini',
    'embedding_model' => 'text-embedding-3-small',

    // --- Local OpenAI-compatible server (Ollama, LM Studio, llama.cpp, vLLM...) ---
    // 'api_base_url'     => 'http://127.0.0.1:11434/v1',   // Ollama
    // 'api_key'          => '',
    // 'api_key_required' => false,
    // 'chat_model'       => 'llama3.1',
    // 'embedding_model'  => 'nomic-embed-text',
];
