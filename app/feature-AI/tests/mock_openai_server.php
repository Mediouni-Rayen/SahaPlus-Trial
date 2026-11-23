<?php
declare(strict_types=1);

/*
 * Fake OpenAI-compatible server for tests (no cost, no internet, deterministic).
 *     php -S 127.0.0.1:8099 tests/mock_openai_server.php
 * POST /v1/embeddings        -> hashed character-trigram vectors (similar words => similar vectors)
 * POST /v1/chat/completions  -> a canned "grounded" answer built from the first retrieved chunk
 *
 * Special behaviours, to test the error paths:
 *   Authorization "Bearer bad-key"                 -> 401
 *   question contains "TRIGGER_429" / "TRIGGER_500" / "TRIGGER_SLOW" / "TRIGGER_GARBAGE" / "TRIGGER_NOCONTEXT"
 *   file /tmp/mock_embed_mode contains "garbage"   -> invalid embedding response
 * Every chat request is appended to /tmp/mock_chat_requests.jsonl so tests can inspect the prompt.
 */
$path = parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
$auth = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$body = json_decode((string)file_get_contents('php://input'), true) ?: [];
header('Content-Type: application/json');

if ($auth === 'Bearer bad-key') {
    http_response_code(401);
    echo json_encode(['error' => ['message' => 'Incorrect API key provided: bad-key']]);
    return;
}

function vec(string $text, int $dim = 256): array
{
    $text = ' ' . mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text)) . ' ';
    $v = array_fill(0, $dim, 0.0);
    for ($i = 0, $n = mb_strlen($text) - 2; $i < $n; $i++) {
        $gram = mb_substr($text, $i, 3);
        if (trim($gram) === '') { continue; }
        $v[crc32($gram) % $dim] += 1.0;
    }
    return $v;
}

if ($path === '/v1/embeddings') {
    $inputs = (array)($body['input'] ?? []);
    $joined = implode(' ', $inputs);
    foreach (['TRIGGER_429' => 429, 'TRIGGER_500' => 500] as $needle => $code) {
        if (str_contains($joined, $needle)) {
            http_response_code($code);
            echo json_encode(['error' => ['message' => 'forced ' . $code]]);
            return;
        }
    }
    if (str_contains($joined, 'TRIGGER_SLOW')) { sleep(5); }
    if (str_contains($joined, 'TRIGGER_GARBAGE') || @file_get_contents('/tmp/mock_embed_mode') === 'garbage') {
        echo json_encode(['data' => [['index' => 0, 'embedding' => 'nope']]]);
        return;
    }
    $data = [];
    foreach ($inputs as $i => $text) {
        $data[] = ['object' => 'embedding', 'index' => $i, 'embedding' => vec((string)$text)];
    }
    // return in reverse order on purpose: the client must sort by "index"
    echo json_encode(['object' => 'list', 'data' => array_reverse($data), 'model' => $body['model'] ?? '']);
    return;
}

if ($path === '/v1/chat/completions') {
    file_put_contents('/tmp/mock_chat_requests.jsonl', json_encode($body, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
    $user = (string)end($body['messages'])['content'];
    if (str_contains($user, 'TRIGGER_NOCONTEXT')) {
        $text = '[[NO_CONTEXT]]';
    } elseif (str_contains($user, 'TRIGGER_GARBAGE')) {
        echo '<html>not json</html>';
        return;
    } else {
        preg_match('/\[1\] Topic: ([^\n]+)\n/u', $user, $m);
        $text = 'Based on the information about "' . ($m[1] ?? '?') . '": please see the retrieved text. A health professional can give personal advice.';
    }
    echo json_encode(['choices' => [['index' => 0, 'finish_reason' => 'stop', 'message' => ['role' => 'assistant', 'content' => $text]]]]);
    return;
}

http_response_code(404);
echo json_encode(['error' => ['message' => 'not found']]);
