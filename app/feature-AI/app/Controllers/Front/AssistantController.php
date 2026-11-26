<?php
declare(strict_types=1);

/** Front Office: the chat page, the JSON endpoint it posts to, and the "coming soon" pages of the other modules. */
final class AssistantController extends Controller
{
    protected string $layout = 'layout_front';
    protected string $page = 'health-guide';   // matches the 'AI Assistant' key in ui-kit/config/menu.php
    protected string $title = 'AI Health Assistant';
    protected array $stylesheets = ['assets/css/assistant.css', 'assets/css/shell.css'];
    protected array $scripts = ['assets/js/shell.js', 'assets/js/assistant.js'];

    public function index(): void
    {
        $sources = Database::connection()->query('SELECT id, label, url FROM ai_source ORDER BY label')->fetchAll();
        $this->render('front/assistant', [
            'sources' => array_map(
                static fn (array $row): Source => new Source((int)$row['id'], (string)$row['label'], (string)$row['url']),
                $sources
            ),
        ]);
    }

    /**
     * POST endpoint of the chat (JSON in, JSON out), called by assets/js/assistant.js.
     *   request : {"question": "...", "new_conversation": false}  + header X-CSRF-Token
     *   success : {"ok": true, "kind": ..., "tier": ..., "answer": ..., "sources": [{label, url}], ...}
     *   failure : {"ok": false, "error": {"code": "...", "message": "safe text"}}  + HTTP status
     * The RAG logic is in app/Services/Rag/RagService.php: this method only does the HTTP part and the logs.
     */
    public function ask(): void
    {
        ini_set('display_errors', '0');   // a PHP notice must never corrupt the JSON
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            $this->jsonError(405, 'method_not_allowed', 'This address only accepts POST requests.');
        }

        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if ($raw === false || strlen($raw) > 16384) {
            $this->jsonError(413, 'too_large', 'The request is too large.');
        }
        $input = json_decode($raw, true);
        if (!is_array($input)) {
            $this->jsonError(400, 'invalid_json', 'The request could not be read.');
        }

        // CSRF: the token is printed in the page (data-csrf) and sent back in a header.
        $token = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf'] ?? ''));
        if (!hash_equals($this->csrfToken(), $token)) {
            $this->jsonError(403, 'csrf', 'Your session has expired. Please reload the page.');
        }

        /** @var array<string, mixed> $config */
        $config = require __DIR__ . '/../../../config/rag.php';

        $question = $input['question'] ?? null;
        if (!is_string($question)) {
            $this->jsonError(422, 'invalid_question', 'Please write a question.');
        }
        $question = trim((string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $question));
        $max = (int)$config['max_question_chars'];
        if ($question === '' || !mb_check_encoding($question, 'UTF-8')) {
            $this->jsonError(422, 'invalid_question', 'Please write a question.');
        }
        if (text_length($question) > $max) {
            $this->jsonError(422, 'question_too_long', 'Your message is too long (' . $max . ' characters at most).');
        }

        if (!$this->withinRateLimit((int)$config['rate_limit_requests'], (int)$config['rate_limit_window'])) {
            $this->jsonError(429, 'too_many_requests', 'You are sending messages too quickly. Please wait a moment.');
        }

        try {
            $reply = (new RagService($config))->answer($question);
        } catch (RagException $exception) {
            error_log('[Saha+ RAG] ' . $exception->getReason() . ': ' . $exception->getDetail());
            $this->jsonError($exception->httpStatus(), $exception->getReason(), $exception->getMessage());
        } catch (Throwable $exception) {
            error_log('[Saha+ RAG] unexpected ' . get_class($exception) . ': ' . $exception->getMessage());
            $this->jsonError(500, 'server_error', 'Something went wrong on our side. Please try again later.');
        }

        // Log the exchange (Back Office > Assistant Logs). A logging failure must not hide the answer.
        try {
            $this->logExchange($question, $reply, !empty($input['new_conversation']));
        } catch (Throwable $exception) {
            error_log('[Saha+ RAG] conversation log failed: ' . $exception->getMessage());
        }

        echo json_encode(['ok' => true] + $reply, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    /** Sends a JSON error and stops. */
    private function jsonError(int $status, string $code, string $message): never
    {
        http_response_code($status);
        echo json_encode(['ok' => false, 'error' => ['code' => $code, 'message' => $message]], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /** At most `rate_limit_requests` questions per `rate_limit_window` seconds per visitor session (protects the API bill). */
    private function withinRateLimit(int $limit, int $window): bool
    {
        $now = time();
        $times = array_values(array_filter(
            is_array($_SESSION['ai_rate'] ?? null) ? $_SESSION['ai_rate'] : [],
            static fn ($time): bool => is_int($time) && $time > $now - $window
        ));
        if (count($times) >= $limit) {
            $_SESSION['ai_rate'] = $times;
            return false;
        }
        $times[] = $now;
        $_SESSION['ai_rate'] = $times;
        return true;
    }

    /** Stores the question and the answer in ai_conversation / ai_message (one conversation per chat session). */
    private function logExchange(string $question, array $reply, bool $newConversation): void
    {
        $pdo = Database::connection();
        $tierRank = ['informational' => 1, 'consult' => 2, 'urgent' => 3];
        $tier = (string)($reply['tier'] ?? 'informational');
        if (!isset($tierRank[$tier])) {
            $tier = 'informational';   // 'outside' and greetings are logged as informational
        }

        $conversationId = $newConversation ? 0 : (int)($_SESSION['ai_conversation_id'] ?? 0);
        $current = null;
        if ($conversationId > 0) {
            $statement = $pdo->prepare('SELECT tier FROM ai_conversation WHERE id = :id');
            $statement->execute(['id' => $conversationId]);
            $current = $statement->fetchColumn();
            if ($current === false) {
                $conversationId = 0;   // deleted from the Back Office meanwhile
            }
        }

        $pdo->beginTransaction();
        try {
            if ($conversationId === 0) {
                $pdo->prepare('INSERT INTO ai_conversation (user_name, tier, status) VALUES (:user, :tier, :status)')
                    ->execute(['user' => $this->conversationUserName(), 'tier' => $tier, 'status' => $tier === 'informational' ? 'Completed' : 'Escalated']);
                $conversationId = (int)$pdo->lastInsertId();
            } elseif (($tierRank[$tier] ?? 1) > ($tierRank[(string)$current] ?? 1)) {
                // The conversation keeps its most serious tier.
                $pdo->prepare('UPDATE ai_conversation SET tier = :tier, status = :status WHERE id = :id')
                    ->execute(['tier' => $tier, 'status' => 'Escalated', 'id' => $conversationId]);
            }
            $insert = $pdo->prepare('INSERT INTO ai_message (conversation_id, role, body, sent_at) VALUES (:id, :role, :body, :sent)');
            $now = date('Y-m-d H:i:s');
            $insert->execute(['id' => $conversationId, 'role' => 'user', 'body' => $question, 'sent' => $now]);
            $insert->execute(['id' => $conversationId, 'role' => 'assistant', 'body' => (string)$reply['answer'], 'sent' => $now]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        $_SESSION['ai_conversation_id'] = $conversationId;
    }

    /** Name of the logged-in Saha+ user (written in the shared session by the User module), 'Anonymous' for visitors. */
    private function conversationUserName(): string
    {
        $name = $_SESSION['user_name'] ?? null;
        if (!isset($_SESSION['user_id']) || !is_string($name) || trim($name) === '') {
            return 'Anonymous';
        }
        return mb_substr(trim($name), 0, 60);   // ai_conversation.user_name is VARCHAR(60)
    }

    public function comingSoon(): void
    {
        $modules = [
            'home' => 'Home', 'body-atlas' => 'Body Atlas', 'health-map' => 'Health Map',
            'blood-donation' => 'Blood Donation', 'mental-health' => 'Mental Health SafeSpace',
        ];
        $module = filter_input(INPUT_GET, 'module', FILTER_UNSAFE_RAW) ?: 'home';
        if (!isset($modules[$module])) { $module = 'home'; }

        $this->page = $module;            // key used for the active sidebar link
        $this->title = $modules[$module];
        $this->render('front/coming_soon');
    }
}
