<?php
declare(strict_types=1);

/**
 * Everything the controllers need about the `specialty` table: SQL (PDO prepared statements),
 * validation and the business rules of a specialty.
 *
 * A specialty is read with the number of facilities that offer it:
 *   specialty s LEFT JOIN facility_specialty fs ... GROUP BY s.id
 * (LEFT JOIN keeps the specialties offered by no facility, with 0).
 */
trait SpecialtyQueries
{
    /** One specialty with its number of facilities, or null. */
    protected function findSpecialty(int $id): ?Specialty
    {
        $statement = $this->db()->prepare(
            'SELECT s.*, COUNT(fs.facility_id) AS facility_count
             FROM specialty s
             LEFT JOIN facility_specialty fs ON fs.specialty_id = s.id
             WHERE s.id = :id
             GROUP BY s.id'
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Specialty::fromArray($row);
    }

    /**
     * Specialties matching the filters (all optional), sorted by name, each with its number of facilities.
     * publicOnly counts only the approved facilities (what visitors can see).
     *
     * @param array{text?: string, category?: string, publicOnly?: bool} $filters
     * @return list<Specialty>
     */
    protected function searchSpecialties(array $filters = []): array
    {
        $where = [];
        $params = [];
        $join = 'LEFT JOIN facility_specialty fs ON fs.specialty_id = s.id';
        $count = 'COUNT(fs.facility_id)';
        if (!empty($filters['publicOnly'])) {
            // count a link only when its facility is approved
            $join .= ' LEFT JOIN facility f ON f.id = fs.facility_id';
            $count = "COUNT(CASE WHEN f.status = 'approved' THEN 1 END)";
        }
        $text = trim((string)($filters['text'] ?? ''));
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(s.name LIKE :t1 OR s.description LIKE :t2)';
            $params += ['t1' => $like, 't2' => $like];
        }
        if (isset(Specialty::CATEGORIES[$filters['category'] ?? ''])) {
            $where[] = 's.category = :category';
            $params['category'] = $filters['category'];
        }
        $statement = $this->db()->prepare(
            'SELECT s.*, ' . $count . ' AS facility_count
             FROM specialty s ' . $join
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' GROUP BY s.id ORDER BY s.name'
        );
        $statement->execute($params);
        return array_map([Specialty::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Cleans and checks the specialty form, then applies the business rules.
     *
     * @param array<string, mixed> $input usually $_POST
     * @param int $id id of the specialty being edited (0 = new)
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    protected function validateSpecialty(array $input, int $id): array
    {
        $data = [
            'name' => trim(preg_replace('/\s+/u', ' ', (string)($input['name'] ?? '')) ?? ''),
            'description' => trim((string)($input['description'] ?? '')),
            'category' => (string)($input['category'] ?? ''),
        ];
        $errors = [];

        // ----- 1. Input checks (contrôle de saisie) -----
        // 3 to 60 characters, starting with a letter: letters, spaces, apostrophes, hyphens.
        if (preg_match("/^\p{L}[\p{L} '\-]{2,59}$/u", $data['name']) !== 1) {
            $errors['name'] = 'Enter a name of 3 to 60 letters (spaces, apostrophes and hyphens allowed).';
        }
        if (text_length($data['description']) > 255) {
            $errors['description'] = 'The description is too long (255 characters at most).';
        }
        if (!isset(Specialty::CATEGORIES[$data['category']])) {
            $errors['category'] = 'Choose a category.';
        }

        // ----- 2. Simple business rule: two specialties cannot have the same name (case ignored) -----
        if (!isset($errors['name']) && $this->specialtyNameTaken($data['name'], $id)) {
            $errors['name'] = 'The specialty "' . $data['name'] . '" already exists.';
        }

        // ----- 3. Rule between the two entities: an emergency facility must keep an Emergency specialty -----
        // Changing the category of the LAST Emergency specialty of a facility that has an emergency service is refused.
        if ($id !== 0 && !isset($errors['category']) && $data['category'] !== 'emergency') {
            $orphans = $this->emergencyFacilitiesLosingCoverage($id);
            if ($orphans > 0) {
                $errors['category'] = $orphans . ' facility(ies) with an emergency service rely on this specialty: it must stay in the Emergency category.';
            }
        }

        return [$data, $errors];
    }

    private function specialtyNameTaken(string $name, int $ignoreId): bool
    {
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM specialty WHERE name = :name AND id <> :id');
        $statement->execute(['name' => $name, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn() > 0;
    }

    /**
     * Number of facilities with an emergency service whose ONLY Emergency specialty is this one.
     * (Three tables joined: facility, facility_specialty, specialty.)
     */
    private function emergencyFacilitiesLosingCoverage(int $specialtyId): int
    {
        $statement = $this->db()->prepare(
            "SELECT COUNT(*) FROM facility f
             JOIN facility_specialty fs ON fs.facility_id = f.id AND fs.specialty_id = :id
             WHERE f.emergency_status = 1
               AND NOT EXISTS (SELECT 1 FROM facility_specialty fs2
                               JOIN specialty s2 ON s2.id = fs2.specialty_id
                               WHERE fs2.facility_id = f.id AND s2.category = 'emergency' AND s2.id <> :id2)"
        );
        $statement->execute(['id' => $specialtyId, 'id2' => $specialtyId]);
        return (int)$statement->fetchColumn();
    }

    protected function insertSpecialty(array $data): int
    {
        $statement = $this->db()->prepare('INSERT INTO specialty (name, description, category) VALUES (:name, :description, :category)');
        $statement->execute($this->specialtyRow($data));
        return (int)$this->db()->lastInsertId();
    }

    protected function updateSpecialty(int $id, array $data): void
    {
        $statement = $this->db()->prepare('UPDATE specialty SET name = :name, description = :description, category = :category WHERE id = :id');
        $statement->execute($this->specialtyRow($data) + ['id' => $id]);
    }

    /** Deletes a specialty. The callers check first that no facility offers it (the database refuses otherwise). */
    protected function deleteSpecialty(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM specialty WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function specialtyRow(array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] !== '' ? $data['description'] : null,
            'category' => $data['category'],
        ];
    }
}
