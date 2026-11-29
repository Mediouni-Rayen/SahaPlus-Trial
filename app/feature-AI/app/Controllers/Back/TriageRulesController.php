<?php
declare(strict_types=1);

/** Back Office: keywords of each triage tier (add / remove). The SQL of this page is in this controller. */
final class TriageRulesController extends Controller
{
    protected string $page = 'triage-rules';
    protected string $title = 'Triage Rules';

    public function index(): void
    {
        $this->showRules([], []);
    }

    /** Receives the "Add keyword" form of one tier. */
    public function addKeyword(): void
    {
        $this->requirePost('triage-rules');
        $tier = (string)($_POST['tier'] ?? '');
        if (!isset(TriageRule::TIER_LABELS[$tier])) {
            $this->flash('danger', 'This triage tier does not exist.');
            $this->redirect('triage-rules');
        }

        $keyword = $this->cleanKeyword((string)($_POST['keyword'] ?? ''));
        $error = null;
        if (text_length($keyword) < 2 || text_length($keyword) > 50) {
            $error = 'Enter a keyword (2 to 50 characters).';
        } elseif ($this->keywordExists($tier, $keyword)) {
            $error = 'This keyword already exists in this tier.';
        }

        if ($error !== null) {
            http_response_code(422);
            $this->showRules([$tier => $error], [$tier => $keyword]);
            return;
        }

        $statement = Database::connection()->prepare('INSERT INTO ai_triage_keyword (tier_code, keyword) VALUES (:tier, :keyword)');
        $statement->execute(['tier' => $tier, 'keyword' => $keyword]);
        $this->flash('success', 'Keyword “' . $keyword . '” added to ' . TriageRule::labelFor($tier) . '.');
        $this->redirect('triage-rules');
    }

    /** Receives the click on the × of a keyword. */
    public function deleteKeyword(): void
    {
        $this->requirePost('triage-rules');
        $pdo = Database::connection();

        $statement = $pdo->prepare('SELECT id, tier_code, keyword FROM ai_triage_keyword WHERE id = :id');
        $statement->execute(['id' => (int)($_POST['id'] ?? 0)]);
        $row = $statement->fetch();
        if ($row === false) {
            $this->flash('danger', 'This keyword does not exist.');
            $this->redirect('triage-rules');
        }

        // Safety: without any urgent keyword the assistant could not detect an emergency any more.
        if ($row['tier_code'] === 'urgent') {
            $count = $pdo->prepare('SELECT COUNT(*) FROM ai_triage_keyword WHERE tier_code = :tier');
            $count->execute(['tier' => 'urgent']);
            if ((int)$count->fetchColumn() <= 1) {
                $this->flash('danger', 'The Urgent tier must keep at least one keyword.');
                $this->redirect('triage-rules');
            }
        }

        $pdo->prepare('DELETE FROM ai_triage_keyword WHERE id = :id')->execute(['id' => $row['id']]);
        $this->flash('success', 'Keyword “' . $row['keyword'] . '” removed.');
        $this->redirect('triage-rules');
    }

    /* ===================================================================== */

    /**
     * @param array<string, string> $errors  error message by tier code (the form that failed)
     * @param array<string, string> $old     text typed by tier code, put back in the input
     */
    private function showRules(array $errors, array $old): void
    {
        $this->render('back/triage_rules', ['rules' => $this->loadRules(), 'errors' => $errors, 'old' => $old]);
    }

    /** @return list<TriageRule> the three tiers with their keywords (2 queries) */
    private function loadRules(): array
    {
        $pdo = Database::connection();
        $rules = [];
        foreach ($pdo->query('SELECT code, label FROM ai_triage_tier ORDER BY sort_order')->fetchAll() as $row) {
            $rules[(string)$row['code']] = new TriageRule((string)$row['code'], (string)$row['label']);
        }

        $lists = [];
        foreach ($pdo->query('SELECT id, tier_code, keyword FROM ai_triage_keyword ORDER BY keyword')->fetchAll() as $row) {
            $lists[(string)$row['tier_code']][(int)$row['id']] = (string)$row['keyword'];
        }
        foreach ($rules as $code => $rule) {
            $rule->setKeywords($lists[$code] ?? []);
        }
        return array_values($rules);
    }

    /**
     * Keywords are compared with the lower-cased message, so they are stored in lower case,
     * with single spaces and a straight apostrophe ("can’t" -> "can't").
     */
    private function cleanKeyword(string $keyword): string
    {
        $keyword = str_replace(['’', '‘'], "'", $keyword);
        return mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', $keyword)), 'UTF-8');
    }

    private function keywordExists(string $tier, string $keyword): bool
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM ai_triage_keyword WHERE tier_code = :tier AND keyword = :keyword');
        $statement->execute(['tier' => $tier, 'keyword' => $keyword]);
        return (int)$statement->fetchColumn() > 0;
    }
}
