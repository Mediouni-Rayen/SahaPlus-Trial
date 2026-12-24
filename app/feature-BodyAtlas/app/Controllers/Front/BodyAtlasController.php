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
        $allSymptoms = $this->allSymptomsWithOrgan();
        $csrfToken = $this->csrfToken();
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
        $vitalMetrics = $this->vitalMetricsFor($organ->getSlug());
        $csrfToken = $this->csrfToken();
        $scripts = ['assets/js/atlas3d.js'];
        require __DIR__ . '/../../../includes/front-layout.php';
    }

    /**
     * Business Feature #2: clinical reference thresholds per organ for the Interactive Vital Signs Self-Check.
     * @return list<array{key: string, label: string, unit: string, min: float, max: float, warnMin: float, warnMax: float, step: string, placeholder: string}>
     */
    private function vitalMetricsFor(string $slug): array
    {
        $catalog = [
            'heart' => [
                ['key' => 'hr', 'label' => 'Resting heart rate', 'unit' => 'BPM', 'min' => 60, 'max' => 100, 'warnMin' => 50, 'warnMax' => 115, 'step' => '1', 'placeholder' => 'e.g. 72'],
                ['key' => 'sbp', 'label' => 'Systolic blood pressure', 'unit' => 'mmHg', 'min' => 90, 'max' => 120, 'warnMin' => 85, 'warnMax' => 139, 'step' => '1', 'placeholder' => 'e.g. 118'],
                ['key' => 'ldl', 'label' => 'Cholesterol (LDL)', 'unit' => 'mg/dL', 'min' => 40, 'max' => 100, 'warnMin' => 30, 'warnMax' => 129, 'step' => '1', 'placeholder' => 'e.g. 92'],
            ],
            'lungs' => [
                ['key' => 'spo2', 'label' => 'Oxygen saturation (SpO2)', 'unit' => '%', 'min' => 95, 'max' => 100, 'warnMin' => 92, 'warnMax' => 100, 'step' => '0.5', 'placeholder' => 'e.g. 98'],
                ['key' => 'rr', 'label' => 'Breathing rate', 'unit' => '/ min', 'min' => 12, 'max' => 20, 'warnMin' => 10, 'warnMax' => 24, 'step' => '1', 'placeholder' => 'e.g. 16'],
            ],
            'brain' => [
                ['key' => 'sleep', 'label' => 'Nightly sleep', 'unit' => 'hours', 'min' => 7, 'max' => 9, 'warnMin' => 5.5, 'warnMax' => 10, 'step' => '0.5', 'placeholder' => 'e.g. 7.5'],
                ['key' => 'sbp', 'label' => 'Systolic blood pressure', 'unit' => 'mmHg', 'min' => 90, 'max' => 120, 'warnMin' => 85, 'warnMax' => 139, 'step' => '1', 'placeholder' => 'e.g. 115'],
            ],
            'stomach' => [
                ['key' => 'meals', 'label' => 'Regular meals per day', 'unit' => 'meals', 'min' => 3, 'max' => 4, 'warnMin' => 2, 'warnMax' => 5, 'step' => '1', 'placeholder' => 'e.g. 3'],
                ['key' => 'water', 'label' => 'Daily water intake', 'unit' => 'L / day', 'min' => 1.5, 'max' => 3.0, 'warnMin' => 1.0, 'warnMax' => 3.5, 'step' => '0.1', 'placeholder' => 'e.g. 1.8'],
            ],
            'liver' => [
                ['key' => 'alt', 'label' => 'ALT (liver enzyme)', 'unit' => 'U/L', 'min' => 7, 'max' => 56, 'warnMin' => 5, 'warnMax' => 90, 'step' => '1', 'placeholder' => 'e.g. 28'],
                ['key' => 'bili', 'label' => 'Bilirubin', 'unit' => 'mg/dL', 'min' => 0.1, 'max' => 1.2, 'warnMin' => 0.1, 'warnMax' => 2.0, 'step' => '0.1', 'placeholder' => 'e.g. 0.7'],
            ],
            'kidneys' => [
                ['key' => 'water', 'label' => 'Daily water intake', 'unit' => 'L / day', 'min' => 1.5, 'max' => 3.0, 'warnMin' => 1.0, 'warnMax' => 3.5, 'step' => '0.1', 'placeholder' => 'e.g. 2.0'],
                ['key' => 'creat', 'label' => 'Serum creatinine', 'unit' => 'mg/dL', 'min' => 0.6, 'max' => 1.2, 'warnMin' => 0.5, 'warnMax' => 1.6, 'step' => '0.1', 'placeholder' => 'e.g. 0.9'],
            ],
            'eyes' => [
                ['key' => 'iop', 'label' => 'Eye pressure (IOP)', 'unit' => 'mmHg', 'min' => 10, 'max' => 21, 'warnMin' => 8, 'warnMax' => 24, 'step' => '1', 'placeholder' => 'e.g. 15'],
                ['key' => 'screen', 'label' => 'Unbroken screen time', 'unit' => 'min', 'min' => 0, 'max' => 20, 'warnMin' => 0, 'warnMax' => 45, 'step' => '5', 'placeholder' => 'e.g. 20'],
            ],
            'joints' => [
                ['key' => 'activity', 'label' => 'Weekly physical activity', 'unit' => 'min / wk', 'min' => 150, 'max' => 420, 'warnMin' => 90, 'warnMax' => 600, 'step' => '10', 'placeholder' => 'e.g. 180'],
                ['key' => 'vitd', 'label' => 'Vitamin D level', 'unit' => 'ng/mL', 'min' => 30, 'max' => 100, 'warnMin' => 20, 'warnMax' => 115, 'step' => '1', 'placeholder' => 'e.g. 42'],
            ],
        ];
        return $catalog[$slug] ?? [];
    }

    /**
     * AJAX POST endpoint (CSRF-protected):
     * Evaluates selected symptoms server-side using the 3-tier clinical triage rule
     * and saves the assessment to `symptom_check` for Back Office analytics.
     */
    public function saveTriage(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            http_response_code(405);
            echo json_encode(['ok' => false, 'error' => 'POST required.']);
            return;
        }

        $payload = json_decode((string)file_get_contents('php://input'), true);
        if (!is_array($payload) || !hash_equals($this->csrfToken(), (string)($payload['csrf'] ?? ''))) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Invalid or expired security token.']);
            return;
        }

        $organId = (int)($payload['organId'] ?? 0);
        $rawIds = is_array($payload['symptomIds'] ?? null) ? $payload['symptomIds'] : [];
        $symptomIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $id): bool => $id > 0)));

        $organ = $this->findOrgan($organId);
        if ($organ === null || $symptomIds === []) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Select at least one valid symptom.']);
            return;
        }

        $organSymptoms = $this->symptomsByOrgan($organ->getId());
        $selected = array_values(array_filter($organSymptoms, static fn (Symptom $s): bool => in_array($s->getId(), $symptomIds, true)));
        if ($selected === []) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'No matching symptoms found for this organ.']);
            return;
        }

        $high = 0;
        $medium = 0;
        foreach ($selected as $symptom) {
            if ($symptom->getSeverity() === 'high') {
                $high++;
            } elseif ($symptom->getSeverity() === 'medium') {
                $medium++;
            }
        }
        $triageLevel = ($high > 0 || $medium >= 3) ? 'urgent' : (($medium > 0 || count($selected) >= 3) ? 'consult' : 'self_care');

        $saved = false;
        try {
            $userId = isset($_SESSION['user_id']) && is_int($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
            $stmt = $this->db()->prepare(
                'INSERT INTO symptom_check (organ_id, user_id, symptom_ids, symptom_count, triage_level)
                 VALUES (:organ_id, :user_id, :symptom_ids, :symptom_count, :triage_level)'
            );
            $stmt->execute([
                'organ_id' => $organ->getId(),
                'user_id' => $userId,
                'symptom_ids' => json_encode(array_map(static fn (Symptom $s): int => $s->getId(), $selected)),
                'symptom_count' => count($selected),
                'triage_level' => $triageLevel,
            ]);
            $saved = true;
        } catch (PDOException) {
            $saved = false;
        }

        echo json_encode([
            'ok' => true,
            'saved' => $saved,
            'triageLevel' => $triageLevel,
            'organ' => $organ->getName(),
            'specialty' => $organ->getSpecialty(),
            'symptomCount' => count($selected),
            'timestamp' => date('Y-m-d H:i'),
        ]);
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
