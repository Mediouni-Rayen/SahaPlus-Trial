<?php
declare(strict_types=1);

/**
 * Back Office controller for Symptoms (list with JOIN, search/filter, add, edit, delete).
 */
final class SymptomAdminController extends Controller
{
    /** List of symptoms joined with their parent organ, filterable by text, organ, and severity. */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $organId = (int)($_GET['organ_id'] ?? 0);
        $severity = (string)($_GET['severity'] ?? '');

        $this->render('back/symptoms', [
            'title' => 'Symptoms',
            'currentPage' => 'admin-symptoms',
            'symptoms' => $this->searchSymptoms($search, $organId, $severity),
            'organs' => $this->allOrgans(),
            'severities' => Symptom::SEVERITIES,
            'search' => $search,
            'organId' => $organId,
            'severity' => $severity,
        ]);
    }

    /** Exports the current filtered symptoms table (with JOIN organ) as a formula-safe CSV file. */
    public function exportCsv(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $organId = (int)($_GET['organ_id'] ?? 0);
        $severity = (string)($_GET['severity'] ?? '');
        $symptoms = $this->searchSymptoms($search, $organId, $severity);

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="saha-body-atlas-symptoms.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }
        fputcsv($out, ['ID', 'Symptom', 'Organ', 'Specialty', 'Severity', 'Description']);
        foreach ($symptoms as $s) {
            fputcsv($out, [
                $s->getId(),
                csv_safe($s->getName()),
                csv_safe($s->getOrganName()),
                csv_safe($s->getOrganSpecialty()),
                csv_safe($s->severityLabel()),
                csv_safe($s->getDescription()),
            ]);
        }
        fclose($out);
        exit;
    }

    /** Displays the Add / Edit symptom form. */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            $preselectedOrgan = (int)($_GET['organ_id'] ?? 0);
            $this->showForm(0, [
                'organId' => $preselectedOrgan,
                'severity' => 'low',
            ], []);
            return;
        }

        $symptom = $this->findSymptom($id);
        if ($symptom === null) {
            $this->flash('danger', 'This symptom does not exist.');
            $this->redirect('admin-symptoms');
        }
        $this->showForm($id, $symptom->toFormData(), []);
    }

    /** Validates and inserts or updates a symptom. */
    public function save(): void
    {
        $this->requirePost('admin-symptoms');
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== 0 && $this->findSymptom($id) === null) {
            $this->flash('danger', 'This symptom does not exist.');
            $this->redirect('admin-symptoms');
        }

        [$data, $errors] = $this->validate($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($id, $data, $errors);
            return;
        }

        if ($id === 0) {
            $this->insertSymptom($data);
            $this->flash('success', 'Symptom "' . $data['name'] . '" added.');
        } else {
            $this->updateSymptom($id, $data);
            $this->flash('success', 'Symptom "' . $data['name'] . '" updated.');
        }
        $this->redirect('admin-symptoms');
    }

    /** Deletes a symptom. */
    public function delete(): void
    {
        $this->requirePost('admin-symptoms');
        $symptom = $this->findSymptom((int)($_POST['id'] ?? 0));
        if ($symptom === null) {
            $this->flash('danger', 'This symptom does not exist.');
            $this->redirect('admin-symptoms');
        }

        $this->deleteSymptom($symptom->getId());
        $this->flash('success', 'Symptom "' . $symptom->getName() . '" deleted.');
        $this->redirect('admin-symptoms');
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function showForm(int $id, array $values, array $errors): void
    {
        $this->render('back/symptom_form', [
            'title' => $id === 0 ? 'Add symptom' : 'Edit symptom',
            'currentPage' => 'admin-symptoms',
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'organs' => $this->allOrgans(),
            'severities' => Symptom::SEVERITIES,
        ]);
    }

    /* ---------- SQL JOIN queries, validation & business rules ---------- */

    private function findSymptom(int $id): ?Symptom
    {
        $statement = $this->db()->prepare(
            'SELECT s.*, o.name AS organ_name, o.slug AS organ_slug, o.specialty AS organ_specialty
             FROM symptom s
             INNER JOIN organ o ON s.organ_id = o.id
             WHERE s.id = :id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Symptom::fromArray($row);
    }

    /**
     * Fetches symptoms joined with their parent organ (`symptom INNER JOIN organ`),
     * optionally filtered by search text, organ_id, and severity.
     *
     * @return list<Symptom>
     */
    private function searchSymptoms(string $text, int $organId, string $severity): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(s.name LIKE :t1 OR s.description LIKE :t2 OR o.name LIKE :t3)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like];
        }
        if ($organId > 0) {
            $where[] = 's.organ_id = :organ_id';
            $params['organ_id'] = $organId;
        }
        if (isset(Symptom::SEVERITIES[$severity])) {
            $where[] = 's.severity = :severity';
            $params['severity'] = $severity;
        }

        $sql = 'SELECT s.*, o.name AS organ_name, o.slug AS organ_slug, o.specialty AS organ_specialty
                FROM symptom s
                INNER JOIN organ o ON s.organ_id = o.id'
             . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
             . ' ORDER BY o.name ASC, FIELD(s.severity, \'high\', \'medium\', \'low\'), s.name ASC';

        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Symptom::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Validates symptom form input and enforces simple business rules.
     *
     * @param array<string, mixed> $input
     * @return array{0: array<string, int|string>, 1: array<string, string>}
     */
    private function validate(array $input, int $currentId): array
    {
        $data = [
            'name' => trim((string)($input['name'] ?? '')),
            'organId' => (int)($input['organId'] ?? 0),
            'severity' => (string)($input['severity'] ?? ''),
            'description' => trim((string)($input['description'] ?? '')),
        ];
        $errors = [];

        if (text_length($data['name']) < 2 || text_length($data['name']) > 80) {
            $errors['name'] = 'Enter a symptom name (2 to 80 characters).';
        }

        // Business rule: a symptom must belong to an existing organ
        $organ = $this->findOrgan($data['organId']);
        if ($organ === null) {
            $errors['organId'] = 'Choose the organ to which this symptom belongs.';
        } elseif (!isset($errors['name']) && $this->duplicateSymptomForOrgan($data['organId'], $data['name'], $currentId)) {
            // Business rule: no duplicate symptom name under the same organ
            $errors['name'] = 'The organ "' . $organ->getName() . '" already has a symptom named "' . $data['name'] . '".';
        }

        if (!isset(Symptom::SEVERITIES[$data['severity']])) {
            $errors['severity'] = 'Choose a valid severity level (Low, Medium, or High).';
        }

        // Business rule: High-severity symptoms require a more detailed clinical description (>= 15 chars)
        $minDescLength = $data['severity'] === 'high' ? 15 : 8;
        $descLength = text_length($data['description']);
        if ($descLength < $minDescLength || $descLength > 400) {
            $errors['description'] = $data['severity'] === 'high'
                ? 'High-severity symptoms require a clear clinical description (15 to 400 characters).'
                : 'Enter a short description (8 to 400 characters).';
        }

        return [$data, $errors];
    }

    private function duplicateSymptomForOrgan(int $organId, string $name, int $excludeId): bool
    {
        $statement = $this->db()->prepare(
            'SELECT id FROM symptom WHERE organ_id = :organ_id AND LOWER(name) = LOWER(:name) AND id <> :id LIMIT 1'
        );
        $statement->execute([
            'organ_id' => $organId,
            'name' => $name,
            'id' => $excludeId,
        ]);
        return $statement->fetch() !== false;
    }

    /** @param array<string, int|string> $data */
    private function insertSymptom(array $data): int
    {
        $statement = $this->db()->prepare(
            'INSERT INTO symptom (name, description, severity, organ_id)
             VALUES (:name, :description, :severity, :organ_id)'
        );
        $statement->execute($this->toRow($data));
        return (int)$this->db()->lastInsertId();
    }

    /** @param array<string, int|string> $data */
    private function updateSymptom(int $id, array $data): void
    {
        $statement = $this->db()->prepare(
            'UPDATE symptom
             SET name = :name, description = :description, severity = :severity, organ_id = :organ_id
             WHERE id = :id'
        );
        $statement->execute($this->toRow($data) + ['id' => $id]);
    }

    private function deleteSymptom(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM symptom WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, int|string> $data
     * @return array<string, int|string>
     */
    private function toRow(array $data): array
    {
        return [
            'name' => (string)$data['name'],
            'description' => (string)$data['description'],
            'severity' => (string)$data['severity'],
            'organ_id' => (int)$data['organId'],
        ];
    }
}
