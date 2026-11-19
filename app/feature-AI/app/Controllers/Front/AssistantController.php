<?php
declare(strict_types=1);

/** Front Office: the chat page, the JSON it reads, and the "coming soon" pages of the other modules. */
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
     * JSON read by assets/js/assistant.js: the knowledge base and the triage keywords stored in the database.
     * (Read only, no form: nothing can be changed from here.)
     */
    public function data(): void
    {
        $pdo = Database::connection();

        $sourceUrls = [];
        foreach ($pdo->query('SELECT label, url FROM ai_source')->fetchAll() as $row) {
            $sourceUrls[(string)$row['label']] = (string)$row['url'];
        }

        $keywords = ['urgent' => [], 'consult' => []];
        $rows = $pdo->query("SELECT tier_code, keyword FROM ai_triage_keyword WHERE tier_code IN ('urgent', 'consult') ORDER BY keyword")->fetchAll();
        foreach ($rows as $row) {
            $keywords[(string)$row['tier_code']][] = (string)$row['keyword'];
        }

        $entryRows = $pdo->query('SELECT id, topic, summary, tier, terms FROM ai_knowledge_entry ORDER BY id')->fetchAll();
        $labelsByEntry = [];
        $links = $pdo->query(
            'SELECT es.entry_id, s.label FROM ai_knowledge_entry_source es JOIN ai_source s ON s.id = es.source_id ORDER BY s.label'
        )->fetchAll();
        foreach ($links as $row) {
            $labelsByEntry[(int)$row['entry_id']][] = (string)$row['label'];
        }
        $knowledge = [];
        foreach ($entryRows as $row) {
            $knowledge[] = [
                'topic' => (string)$row['topic'],
                'tier' => (string)$row['tier'],
                'terms' => array_values(array_filter(array_map('trim', explode(',', (string)$row['terms'])), 'strlen')),
                'answer' => (string)$row['summary'],
                'sources' => $labelsByEntry[(int)$row['id']] ?? [],
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'urgentTerms' => $keywords['urgent'],
            'consultTerms' => $keywords['consult'],
            'knowledge' => $knowledge,
            'sourceUrls' => $sourceUrls,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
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
