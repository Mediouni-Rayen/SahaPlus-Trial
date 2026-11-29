<?php
declare(strict_types=1);

/** Back Office: conversation logs (search, view, delete). The SQL of this page is in this controller. */
final class AssistantLogsController extends Controller
{
    protected string $page = 'assistant-logs';
    protected string $title = 'Assistant Logs';

    /** List, with a search box (visitor or message text) and a tier filter. */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $tier = (string)($_GET['tier'] ?? '');

        $this->render('back/assistant_logs', [
            'conversations' => $this->search($search, $tier),
            'search' => $search,
            'tier' => $tier,
        ]);
    }

    public function delete(): void
    {
        $this->requirePost('assistant-logs');
        $pdo = Database::connection();
        $id = (int)($_POST['id'] ?? 0);

        $statement = $pdo->prepare('SELECT COUNT(*) FROM ai_conversation WHERE id = :id');
        $statement->execute(['id' => $id]);
        if ((int)$statement->fetchColumn() === 0) {
            $this->flash('danger', 'This conversation does not exist.');
            $this->redirect('assistant-logs');
        }

        // The messages are removed too (ON DELETE CASCADE).
        $pdo->prepare('DELETE FROM ai_conversation WHERE id = :id')->execute(['id' => $id]);
        $this->flash('success', 'Conversation deleted.');
        $this->redirect('assistant-logs');
    }

    /** @return list<Conversation> newest first, each with its messages (2 queries) */
    private function search(string $text, string $tier): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(c.user_name LIKE :t1 OR EXISTS (SELECT 1 FROM ai_message m WHERE m.conversation_id = c.id AND m.body LIKE :t2))';
            $params += ['t1' => $like, 't2' => $like];
        }
        if (isset(TriageRule::TIER_LABELS[$tier])) {
            $where[] = 'c.tier = :tier';
            $params['tier'] = $tier;
        }
        $sql = 'SELECT c.* FROM ai_conversation c' . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.created_at DESC, c.id DESC';
        $statement = Database::connection()->prepare($sql);
        $statement->execute($params);

        $conversations = [];
        foreach ($statement->fetchAll() as $row) {
            $conversations[(int)$row['id']] = new Conversation(
                (int)$row['id'], (string)$row['user_name'], (string)$row['tier'],
                (string)$row['status'], (string)$row['created_at']
            );
        }
        if ($conversations === []) {
            return [];
        }

        // Messages of all the listed conversations, with ONE query.
        $marks = implode(',', array_fill(0, count($conversations), '?'));
        $messages = Database::connection()->prepare(
            'SELECT * FROM ai_message WHERE conversation_id IN (' . $marks . ') ORDER BY sent_at, id'
        );
        $messages->execute(array_keys($conversations));
        $grouped = [];
        foreach ($messages->fetchAll() as $row) {
            $grouped[(int)$row['conversation_id']][] = new Message(
                (int)$row['id'], (string)$row['role'], (string)$row['body'], (string)$row['sent_at']
            );
        }
        foreach ($conversations as $conversationId => $conversation) {
            $conversation->setMessages($grouped[$conversationId] ?? []);
        }
        return array_values($conversations);
    }
}
