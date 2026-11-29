<?php
declare(strict_types=1);

/**
 * Minimal client for an OpenAI-compatible API, using PHP cURL (no library).
 *   chat()        -> POST {api_base_url}/chat/completions
 *   embeddings()  -> POST {embedding_api_base_url or api_base_url}/embeddings
 *
 * Chat and embeddings may use two different providers (e.g. Groq for chat, Ollama for embeddings).
 * If embedding_api_base_url is empty, embeddings reuse the chat URL and key.
 * The chat key is never sent to a different embeddings URL.
 *
 * Every failure becomes a RagException: a safe message for the visitor, the technical detail for the log.
 * The API key is only ever sent in the Authorization header; it is never logged nor put in a message.
 */
final class LlmClient
{
    private const PURPOSE_CHAT = 'chat';
    private const PURPOSE_EMBEDDING = 'embedding';

    /** @var array<string, mixed> */
    private array $config;

    /** @param array<string, mixed> $config see config/rag.php */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function chatModel(): string { return (string)$this->config['chat_model']; }
    public function embeddingModel(): string { return (string)$this->config['embedding_model']; }

    /**
     * @param list<array{role: string, content: string}> $messages
     * @return string the text of the first choice
     */
    public function chat(array $messages): string
    {
        $this->assertConfigured(self::PURPOSE_CHAT, $this->chatModel());
        $payload = [
            'model' => $this->chatModel(),
            'messages' => $messages,
            'temperature' => (float)$this->config['temperature'],
            (string)$this->config['max_tokens_param'] => (int)$this->config['max_tokens'],
        ];
        $data = $this->post(self::PURPOSE_CHAT, '/chat/completions', $payload);

        $text = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an empty answer.', 'chat: no text in choices[0].message.content');
        }
        return trim($text);
    }

    /**
     * @param list<string> $texts
     * @return list<list<float>> one vector per text, same order
     */
    public function embeddings(array $texts): array
    {
        $this->assertConfigured(self::PURPOSE_EMBEDDING, $this->embeddingModel());
        if ($texts === []) {
            return [];
        }
        $data = $this->post(self::PURPOSE_EMBEDDING, '/embeddings', [
            'model' => $this->embeddingModel(),
            'input' => array_values($texts),
        ]);

        $items = $data['data'] ?? null;
        if (!is_array($items) || count($items) !== count($texts)) {
            throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an invalid embedding response.', 'embeddings: expected ' . count($texts) . ' items');
        }
        // The API gives an "index" per item: restore the order of the request.
        usort($items, static fn ($a, $b): int => (int)($a['index'] ?? 0) <=> (int)($b['index'] ?? 0));

        $vectors = [];
        $dimension = null;
        foreach ($items as $item) {
            $vector = is_array($item) ? ($item['embedding'] ?? null) : null;
            if (!is_array($vector) || $vector === []) {
                throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an invalid embedding response.', 'embeddings: item without vector');
            }
            $clean = [];
            foreach ($vector as $number) {
                if (!is_int($number) && !is_float($number)) {
                    throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an invalid embedding response.', 'embeddings: non numeric value');
                }
                $clean[] = (float)$number;
            }
            $dimension ??= count($clean);
            if (count($clean) !== $dimension) {
                throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an invalid embedding response.', 'embeddings: vectors of different sizes');
            }
            $vectors[] = $clean;
        }
        return $vectors;
    }

    /* ===================================================================== */

    /**
     * Base URL, key and "key required" flag for chat or embeddings.
     * Embeddings use their own provider only when embedding_api_base_url is set.
     *
     * @return array{base_url: string, key: string, key_required: bool, separate: bool}
     */
    private function endpoint(string $purpose): array
    {
        if ($purpose === self::PURPOSE_EMBEDDING) {
            $embeddingUrl = trim((string)($this->config['embedding_api_base_url'] ?? ''));
            if ($embeddingUrl !== '') {
                return [
                    'base_url' => $embeddingUrl,
                    'key' => trim((string)($this->config['embedding_api_key'] ?? '')),
                    'key_required' => !empty($this->config['embedding_api_key_required']),
                    'separate' => true,
                ];
            }
        }
        return [
            'base_url' => trim((string)$this->config['api_base_url']),
            'key' => trim((string)$this->config['api_key']),
            'key_required' => !empty($this->config['api_key_required']),
            'separate' => false,
        ];
    }

    private function assertConfigured(string $purpose, string $model): void
    {
        $endpoint = $this->endpoint($purpose);
        $prefix = ($purpose === self::PURPOSE_EMBEDDING && $endpoint['separate']) ? 'embedding_' : '';

        $missing = [];
        if ($endpoint['base_url'] === '') { $missing[] = $prefix . 'api_base_url'; }
        if ($model === '') { $missing[] = $purpose === self::PURPOSE_EMBEDDING ? 'embedding_model' : 'chat_model'; }
        if ($endpoint['key_required'] && $endpoint['key'] === '') { $missing[] = $prefix . 'api_key'; }
        if ($missing !== []) {
            throw new RagException(
                RagException::NOT_CONFIGURED,
                'The AI assistant is not configured yet. Please try again later.',
                'missing RAG setting(s): ' . implode(', ', $missing) . ' (see config/rag.php)'
            );
        }
        if (!function_exists('curl_init')) {
            throw new RagException(RagException::NOT_CONFIGURED, 'The AI assistant is not available on this server.', 'PHP cURL extension is not enabled');
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed> decoded JSON body
     */
    private function post(string $purpose, string $path, array $payload): array
    {
        $endpoint = $this->endpoint($purpose);
        $url = rtrim($endpoint['base_url'], '/') . $path;
        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        if ($endpoint['key'] !== '') {
            $headers[] = 'Authorization: Bearer ' . $endpoint['key'];
        }

        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => max(1, (int)$this->config['timeout']),
            CURLOPT_CONNECTTIMEOUT => max(1, (int)$this->config['connect_timeout']),
            CURLOPT_SSL_VERIFYPEER => !empty($this->config['verify_ssl']),
            CURLOPT_SSL_VERIFYHOST => !empty($this->config['verify_ssl']) ? 2 : 0,
            CURLOPT_FOLLOWLOCATION => false,   // never forward the Authorization header to another host
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $body = curl_exec($curl);
        $errno = curl_errno($curl);
        $error = curl_error($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        $where = 'POST ' . $path;   // no host, no key in the log line
        if ($errno !== 0 || $body === false) {
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new RagException(RagException::TIMEOUT, 'The AI service took too long to answer. Please try again.', "$where: timeout ($error)");
            }
            throw new RagException(RagException::UNREACHABLE, 'The AI service cannot be reached right now. Please try again later.', "$where: curl error $errno ($error)");
        }

        $data = json_decode((string)$body, true);
        if ($status < 200 || $status >= 300) {
            $providerMessage = is_array($data) && isset($data['error']['message']) && is_string($data['error']['message'])
                ? substr($data['error']['message'], 0, 300) : '';
            $detail = "$where: HTTP $status " . $providerMessage;
            if ($status === 401 || $status === 403) {
                throw new RagException(RagException::AUTH, 'The AI service refused the request (authentication). Please contact the administrator.', $detail);
            }
            if ($status === 429) {
                throw new RagException(RagException::RATE_LIMITED, 'The AI service is busy right now. Please try again in a moment.', $detail);
            }
            throw new RagException(RagException::PROVIDER, 'The AI service could not process the request. Please try again later.', $detail);
        }
        if (!is_array($data)) {
            throw new RagException(RagException::BAD_RESPONSE, 'The AI service returned an invalid response.', "$where: body is not valid JSON");
        }
        return $data;
    }
}
