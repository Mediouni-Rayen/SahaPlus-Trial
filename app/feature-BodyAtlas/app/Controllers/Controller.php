<?php
declare(strict_types=1);

/**
 * Base controller of the Body Atlas module (workshop MVC pattern).
 * Holds shared PDO queries, view rendering, flash messages, and CSRF protection.
 */
abstract class Controller
{
    /** @var array<string, mixed> */
    protected array $viewData = [];

    /** Renders a Back Office page inside app/Views/layout.php. */
    protected function render(string $view, array $data = []): void
    {
        if ($data !== []) {
            $this->viewData = array_merge($this->viewData, $data);
        }
        $csrf = $this->csrfToken();
        $flash = $this->takeFlash();
        extract($this->viewData, EXTR_SKIP);
        $viewFile = __DIR__ . '/../Views/pages/' . $view . '.php';
        if (!is_file($viewFile)) {
            http_response_code(404);
            echo 'Page not found.';
            return;
        }
        $content = $viewFile;
        require __DIR__ . '/../Views/layout.php';
    }

    /* ---------- Shared PDO queries ---------- */

    protected function db(): PDO
    {
        return Database::connection();
    }

    /** @return list<Organ> all organs ordered by id */
    protected function allOrgans(): array
    {
        $rows = $this->db()->query('SELECT * FROM organ ORDER BY id ASC')->fetchAll();
        return array_map([Organ::class, 'fromArray'], $rows);
    }

    protected function findOrgan(int $id): ?Organ
    {
        $statement = $this->db()->prepare('SELECT * FROM organ WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Organ::fromArray($row);
    }

    protected function findOrganBySlug(string $slug): ?Organ
    {
        $statement = $this->db()->prepare('SELECT * FROM organ WHERE slug = :slug');
        $statement->execute(['slug' => $slug]);
        $row = $statement->fetch();
        return $row === false ? null : Organ::fromArray($row);
    }

    /**
     * Symptoms of one organ, fetched with an INNER JOIN on `organ`.
     * Ordered by severity (high -> medium -> low) then name.
     *
     * @return list<Symptom>
     */
    protected function symptomsByOrgan(int $organId): array
    {
        $statement = $this->db()->prepare(
            "SELECT s.*, o.name AS organ_name, o.slug AS organ_slug, o.specialty AS organ_specialty
             FROM symptom s
             INNER JOIN organ o ON s.organ_id = o.id
             WHERE s.organ_id = :organ_id
             ORDER BY FIELD(s.severity, 'high', 'medium', 'low'), s.name ASC"
        );
        $statement->execute(['organ_id' => $organId]);
        return array_map([Symptom::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Number of symptoms attached to each organ: [organId => count].
     * @return array<int, int>
     */
    protected function symptomCountsByOrgan(): array
    {
        $rows = $this->db()->query(
            'SELECT organ_id, COUNT(*) AS total FROM symptom GROUP BY organ_id'
        )->fetchAll();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(int)$row['organ_id']] = (int)$row['total'];
        }
        return $counts;
    }

    /**
     * Back Office coverage summary using LEFT JOIN (`organ LEFT JOIN symptom`).
     * Returns per-organ counts (total & high severity) plus global KPI totals.
     *
     * @return array{
     *   byOrgan: array<int, array{total: int, high: int}>,
     *   totalOrgans: int,
     *   totalSymptoms: int,
     *   highSymptoms: int,
     *   incompleteOrgans: int
     * }
     */
    protected function organCoverageStats(): array
    {
        $rows = $this->db()->query(
            "SELECT o.id,
                    COUNT(s.id) AS total_symptoms,
                    SUM(CASE WHEN s.severity = 'high' THEN 1 ELSE 0 END) AS high_symptoms
             FROM organ o
             LEFT JOIN symptom s ON s.organ_id = o.id
             GROUP BY o.id"
        )->fetchAll();

        $byOrgan = [];
        $totalOrgans = count($rows);
        $totalSymptoms = 0;
        $highSymptoms = 0;
        $incompleteOrgans = 0;

        foreach ($rows as $row) {
            $id = (int)$row['id'];
            $total = (int)$row['total_symptoms'];
            $high = (int)$row['high_symptoms'];
            $byOrgan[$id] = ['total' => $total, 'high' => $high];
            $totalSymptoms += $total;
            $highSymptoms += $high;
            if ($total === 0) {
                $incompleteOrgans++;
            }
        }

        return [
            'byOrgan' => $byOrgan,
            'totalOrgans' => $totalOrgans,
            'totalSymptoms' => $totalSymptoms,
            'highSymptoms' => $highSymptoms,
            'incompleteOrgans' => $incompleteOrgans,
        ];
    }

    /**
     * All symptoms across all organs with parent organ metadata (used for 3D severity heatmap).
     * @return list<Symptom>
     */
    protected function allSymptomsWithOrgan(): array
    {
        $rows = $this->db()->query(
            "SELECT s.*, o.name AS organ_name, o.slug AS organ_slug, o.specialty AS organ_specialty
             FROM symptom s
             INNER JOIN organ o ON s.organ_id = o.id
             ORDER BY FIELD(s.severity, 'high', 'medium', 'low'), o.name ASC, s.name ASC"
        )->fetchAll();
        return array_map([Symptom::class, 'fromArray'], $rows);
    }

    /**
     * Back Office Triage Analytics (`organ LEFT JOIN symptom_check GROUP BY o.id`).
     * Graceful if `symptom_check` table hasn't been created yet.
     *
     * @return array{
     *   totalChecks: int,
     *   urgentChecks: int,
     *   consultChecks: int,
     *   selfCareChecks: int,
     *   topOrganName: string,
     *   topOrganChecks: int,
     *   byOrgan: array<int, int>
     * }
     */
    protected function triageAnalytics(): array
    {
        $empty = [
            'totalChecks' => 0,
            'urgentChecks' => 0,
            'consultChecks' => 0,
            'selfCareChecks' => 0,
            'topOrganName' => '—',
            'topOrganChecks' => 0,
            'byOrgan' => [],
        ];
        try {
            $rows = $this->db()->query(
                "SELECT o.id, o.name,
                        COUNT(c.id) AS total_checks,
                        SUM(CASE WHEN c.triage_level = 'urgent' THEN 1 ELSE 0 END) AS urgent_checks,
                        SUM(CASE WHEN c.triage_level = 'consult' THEN 1 ELSE 0 END) AS consult_checks,
                        SUM(CASE WHEN c.triage_level = 'self_care' THEN 1 ELSE 0 END) AS self_care_checks
                 FROM organ o
                 LEFT JOIN symptom_check c ON c.organ_id = o.id
                 GROUP BY o.id, o.name
                 ORDER BY total_checks DESC, o.name ASC"
            )->fetchAll();
        } catch (PDOException) {
            return $empty;
        }

        $stats = $empty;
        foreach ($rows as $row) {
            $count = (int)$row['total_checks'];
            $stats['byOrgan'][(int)$row['id']] = $count;
            $stats['totalChecks'] += $count;
            $stats['urgentChecks'] += (int)$row['urgent_checks'];
            $stats['consultChecks'] += (int)$row['consult_checks'];
            $stats['selfCareChecks'] += (int)$row['self_care_checks'];
            if ($count > $stats['topOrganChecks']) {
                $stats['topOrganChecks'] = $count;
                $stats['topOrganName'] = (string)$row['name'];
            }
        }
        return $stats;
    }

    /* ---------- Session helpers (flash messages & CSRF) ---------- */

    protected function redirect(string $page): never
    {
        header('Location: ' . base_url('index.php?page=' . $page));
        exit;
    }

    protected function flash(string $type, string $message): void
    {
        $_SESSION['atlas_flash'] = ['type' => $type, 'message' => $message];
    }

    /** @return array{type: string, message: string}|null */
    protected function takeFlash(): ?array
    {
        $flash = $_SESSION['atlas_flash'] ?? null;
        unset($_SESSION['atlas_flash']);
        return $flash;
    }

    protected function csrfToken(): string
    {
        if (empty($_SESSION['atlas_csrf'])) {
            $_SESSION['atlas_csrf'] = bin2hex(random_bytes(32));
        }
        return (string)$_SESSION['atlas_csrf'];
    }

    protected function requirePost(string $fallbackPage): void
    {
        $token = (string)($_POST['csrf'] ?? '');
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !hash_equals($this->csrfToken(), $token)) {
            $this->flash('danger', 'The form has expired or is invalid. Please try again.');
            $this->redirect($fallbackPage);
        }
    }
}
