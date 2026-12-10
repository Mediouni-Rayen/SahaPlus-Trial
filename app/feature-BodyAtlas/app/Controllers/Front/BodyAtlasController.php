<?php
declare(strict_types=1);

/**
 * Front Office controller of the Interactive Body Atlas.
 */
final class BodyAtlasController extends Controller
{
    /**
     * Home of the module: the interactive body silhouette + cross-organ symptom search (SQL JOIN).
     */
    public function index(): void
    {
        $title = 'Body Atlas';
        $currentPage = 'body-atlas';
        $frontView = 'body_atlas';

        $organs = $this->allOrgans();
        $symptomCounts = $this->symptomCountsByOrgan();
        $symptomQuery = trim((string)($_GET['q'] ?? ''));
        $symptomSeverity = trim((string)($_GET['severity'] ?? ''));
        $searchError = '';
        $hasSearch = isset($_GET['q']) || isset($_GET['severity']);
        $matchedSymptoms = [];

        if ($symptomSeverity !== '' && !isset(Symptom::SEVERITIES[$symptomSeverity])) {
            $searchError = 'Choose a valid severity level (Low, Medium, or High).';
            $symptomSeverity = '';
        } elseif ($symptomQuery !== '' && (text_length($symptomQuery) < 2 || text_length($symptomQuery) > 80)) {
            $searchError = 'Enter between 2 and 80 characters to search symptoms.';
        } elseif ($hasSearch && $symptomQuery === '' && $symptomSeverity === '') {
            $searchError = 'Enter a keyword (at least 2 characters) or pick a severity level.';
        } elseif ($symptomQuery !== '' || $symptomSeverity !== '') {
            $matchedSymptoms = $this->searchSymptomsWithOrgan($symptomQuery, $symptomSeverity);
        }

        $atlas3dPayload = [];
        foreach ($organs as $organ) {
            $atlas3dPayload[] = [
                'id' => $organ->getId(),
                'slug' => $organ->getSlug(),
                'name' => $organ->getName(),
                'system' => $organ->getSystem(),
                'specialty' => $organ->getSpecialty(),
                'hotspotX' => $organ->getHotspotX(),
                'hotspotY' => $organ->getHotspotY(),
                'symptomCount' => (int)($symptomCounts[$organ->getId()] ?? 0),
                'url' => base_url('index.php?page=organ&slug=' . rawurlencode($organ->getSlug())),
            ];
        }
        $scripts = ['assets/js/atlas3d.js'];

        require __DIR__ . '/../../../includes/front-layout.php';
    }

    /** Dedicated organ page: index.php?page=organ&slug=heart */
    public function show(): void
    {
        $slug = trim((string)(filter_input(INPUT_GET, 'slug', FILTER_UNSAFE_RAW) ?: ''));
        $organ = $this->findOrganBySlug($slug);
        if ($organ === null) {
            http_response_code(404);
            $title = 'Organ not found';
            $currentPage = 'body-atlas';
            $frontView = 'organ_not_found';
            require __DIR__ . '/../../../includes/front-layout.php';
            return;
        }

        $title = $organ->getName();
        $currentPage = 'body-atlas';
        $breadcrumb = ['Body Atlas', $organ->getName()];
        $frontView = 'organ';
        $symptoms = $this->symptomsByOrgan($organ->getId());
        $scripts = ['assets/js/atlas3d.js'];
        require __DIR__ . '/../../../includes/front-layout.php';
    }

    /** Placeholder for the modules built by the other team members. */
    public function comingSoon(): void
    {
        $modules = [
            'home' => 'Home',
            'health-map' => 'Health Map',
            'blood-donation' => 'Blood Donation',
            'mental-health' => 'Mental Health SafeSpace',
            'health-guide' => 'AI Assistant',
        ];
        $module = (string)(filter_input(INPUT_GET, 'module', FILTER_UNSAFE_RAW) ?: 'home');
        if (!isset($modules[$module])) {
            $module = 'home';
        }
        $title = $modules[$module];
        $currentPage = $module;
        $frontView = 'coming_soon';
        require __DIR__ . '/../../../includes/front-layout.php';
    }

    /**
     * Advanced business rule: cross-organ symptom finder.
     * Searches symptoms across all organs using an INNER JOIN on `organ`, ordered by clinical severity.
     *
     * @return list<Symptom>
     */
    private function searchSymptomsWithOrgan(string $text, string $severity = ''): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(s.name LIKE :t1 OR s.description LIKE :t2 OR o.name LIKE :t3 OR o.specialty LIKE :t4)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like, 't4' => $like];
        }
        if ($severity !== '' && isset(Symptom::SEVERITIES[$severity])) {
            $where[] = 's.severity = :severity';
            $params['severity'] = $severity;
        }
        $sql = "SELECT s.*, o.name AS organ_name, o.slug AS organ_slug, o.specialty AS organ_specialty
                FROM symptom s
                INNER JOIN organ o ON s.organ_id = o.id"
             . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '')
             . " ORDER BY FIELD(s.severity, 'high', 'medium', 'low'), s.name ASC";

        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Symptom::class, 'fromArray'], $statement->fetchAll());
    }
}
