<?php
declare(strict_types=1);

/**
 * Back Office controller for Organs (list, search/filter, add, edit, delete).
 */
final class OrganAdminController extends Controller
{
    /** List of organs with search, system filter, and LEFT JOIN coverage stats. */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $system = (string)($_GET['system'] ?? '');
        $stats = $this->organCoverageStats();
        $triage = $this->triageAnalytics();

        $this->render('back/organs', [
            'title' => 'Organs',
            'currentPage' => 'admin-organs',
            'organs' => $this->searchOrgans($search, $system),
            'stats' => $stats,
            'triage' => $triage,
            'systems' => Organ::SYSTEMS,
            'search' => $search,
            'system' => $system,
        ]);
    }

    /** Exports the current filtered organs table as a formula-safe CSV file. */
    public function exportCsv(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $system = (string)($_GET['system'] ?? '');
        $organs = $this->searchOrgans($search, $system);
        $stats = $this->organCoverageStats();
        $triage = $this->triageAnalytics();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="saha-body-atlas-organs.csv"');
        $out = fopen('php://output', 'w');
        if ($out === false) {
            return;
        }
        fputcsv($out, ['ID', 'Slug', 'Name', 'System', 'Specialty', 'Linked Symptoms', 'High-Severity Symptoms', 'Triage Checks', 'Hotspot X', 'Hotspot Y', 'Function']);
        foreach ($organs as $o) {
            $s = $stats['byOrgan'][$o->getId()] ?? ['total' => 0, 'high' => 0];
            fputcsv($out, [
                $o->getId(),
                csv_safe($o->getSlug()),
                csv_safe($o->getName()),
                csv_safe($o->systemLabel()),
                csv_safe($o->getSpecialty()),
                $s['total'],
                $s['high'],
                (int)($triage['byOrgan'][$o->getId()] ?? 0),
                $o->getHotspotX(),
                $o->getHotspotY(),
                csv_safe($o->getFunction()),
            ]);
        }
        fclose($out);
        exit;
    }

    /** Displays the Add / Edit organ form. */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            $this->showForm(0, [
                'system' => 'vital',
                'hotspotX' => '150',
                'hotspotY' => '250',
            ], []);
            return;
        }

        $organ = $this->findOrgan($id);
        if ($organ === null) {
            $this->flash('danger', 'This organ does not exist.');
            $this->redirect('admin-organs');
        }
        $this->showForm($id, $organ->toFormData(), []);
    }

    /** Validates and inserts or updates an organ. */
    public function save(): void
    {
        $this->requirePost('admin-organs');
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== 0 && $this->findOrgan($id) === null) {
            $this->flash('danger', 'This organ does not exist.');
            $this->redirect('admin-organs');
        }

        [$data, $errors] = $this->validate($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($id, $data, $errors);
            return;
        }

        if ($id === 0) {
            $this->insertOrgan($data);
            $this->flash('success', 'Organ "' . $data['name'] . '" added to the Body Atlas.');
        } else {
            $this->updateOrgan($id, $data);
            $this->flash('success', 'Organ "' . $data['name'] . '" updated.');
        }
        $this->redirect('admin-organs');
    }

    /**
     * Deletes an organ.
     * Business rule: an organ that still has symptoms attached cannot be deleted.
     */
    public function delete(): void
    {
        $this->requirePost('admin-organs');
        $organ = $this->findOrgan((int)($_POST['id'] ?? 0));
        if ($organ === null) {
            $this->flash('danger', 'This organ does not exist.');
            $this->redirect('admin-organs');
        }

        $symptomCount = $this->countSymptoms($organ->getId());
        if ($symptomCount > 0) {
            $this->flash(
                'danger',
                'Cannot delete "' . $organ->getName() . '": it still has ' . $symptomCount
                . ' linked symptom(s). Delete or reassign those symptoms first.'
            );
            $this->redirect('admin-organs');
        }

        $this->deleteOrgan($organ->getId());
        $this->flash('success', 'Organ "' . $organ->getName() . '" deleted.');
        $this->redirect('admin-organs');
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, string> $errors
     */
    private function showForm(int $id, array $values, array $errors): void
    {
        $this->render('back/organ_form', [
            'title' => $id === 0 ? 'Add organ' : 'Edit organ',
            'currentPage' => 'admin-organs',
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'systems' => Organ::SYSTEMS,
            'specialties' => Organ::SPECIALTIES,
        ]);
    }

    /* ---------- Search, validation & business rules ---------- */

    /** @return list<Organ> */
    private function searchOrgans(string $text, string $system): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(name LIKE :t1 OR specialty LIKE :t2 OR `function` LIKE :t3 OR description LIKE :t4)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like, 't4' => $like];
        }
        if (isset(Organ::SYSTEMS[$system])) {
            $where[] = '`system` = :system';
            $params['system'] = $system;
        }
        $sql = 'SELECT * FROM organ' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id ASC';
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Organ::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Validates organ form input and enforces simple business rules.
     *
     * @param array<string, mixed> $input
     * @return array{0: array<string, string>, 1: array<string, string>}
     */
    private function validate(array $input, int $currentId): array
    {
        $name = trim((string)($input['name'] ?? ''));
        $rawSlug = trim((string)($input['slug'] ?? ''));
        $slug = $rawSlug !== '' ? slugify($rawSlug) : slugify($name);

        $data = [
            'name' => $name,
            'slug' => $slug,
            'system' => (string)($input['system'] ?? ''),
            'specialty' => trim((string)($input['specialty'] ?? '')),
            'description' => trim((string)($input['description'] ?? '')),
            'function' => trim((string)($input['function'] ?? '')),
            'vitals' => trim((string)($input['vitals'] ?? '')),
            'preventionTips' => trim((string)($input['preventionTips'] ?? '')),
            'redFlags' => trim((string)($input['redFlags'] ?? '')),
            'image' => trim((string)($input['image'] ?? '')),
            'hotspotX' => trim((string)($input['hotspotX'] ?? '150')),
            'hotspotY' => trim((string)($input['hotspotY'] ?? '300')),
        ];
        $errors = [];

        if (text_length($data['name']) < 2 || text_length($data['name']) > 60) {
            $errors['name'] = 'Enter an organ name (2 to 60 characters).';
        } elseif ($this->nameExists($data['name'], $currentId)) {
            $errors['name'] = 'An organ with this name already exists.';
        }

        if ($data['slug'] === '' || text_length($data['slug']) < 2 || text_length($data['slug']) > 60) {
            $errors['slug'] = 'Enter a valid URL slug (2 to 60 characters, letters/numbers/hyphens).';
        } elseif ($this->slugExists($data['slug'], $currentId)) {
            $errors['slug'] = 'This URL slug is already used by another organ.';
        }

        if (!isset(Organ::SYSTEMS[$data['system']])) {
            $errors['system'] = 'Choose one of the body systems.';
        }

        if (text_length($data['specialty']) < 2 || text_length($data['specialty']) > 60) {
            $errors['specialty'] = 'Enter the matching medical specialty (2 to 60 characters).';
        }

        if (text_length($data['description']) < 10 || text_length($data['description']) > 600) {
            $errors['description'] = 'Enter an overview description (10 to 600 characters).';
        }

        if (text_length($data['function']) < 10 || text_length($data['function']) > 600) {
            $errors['function'] = 'Explain what the organ does (10 to 600 characters).';
        }

        // Business rule: every vital line must follow "Label: Healthy range" with both parts non-empty
        $vitalLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['vitals']) ?: [])));
        if ($vitalLines === []) {
            $errors['vitals'] = 'Enter at least one key vital (one per line, e.g. "Resting heart rate: 60–100 BPM").';
        } else {
            foreach ($vitalLines as $line) {
                if (!str_contains($line, ':')) {
                    $errors['vitals'] = 'Each line must contain a label and range separated by ":" (e.g. "Sleep: 7–9 h / night").';
                    break;
                }
                [$label, $range] = explode(':', $line, 2);
                if (trim($label) === '' || trim($range) === '') {
                    $errors['vitals'] = 'Each vital line must have both a non-empty label and value around ":".';
                    break;
                }
            }
        }

        $tipLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['preventionTips']) ?: [])));
        if ($tipLines === []) {
            $errors['preventionTips'] = 'Enter at least one daily prevention habit (one per line).';
        } elseif (count(array_filter($tipLines, static fn (string $l): bool => text_length($l) < 4)) > 0) {
            $errors['preventionTips'] = 'Each prevention tip must be at least 4 characters long.';
        }

        $flagLines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $data['redFlags']) ?: [])));
        if ($flagLines === []) {
            $errors['redFlags'] = 'Enter at least one urgent warning sign / red flag (one per line).';
        } elseif (count(array_filter($flagLines, static fn (string $l): bool => text_length($l) < 4)) > 0) {
            $errors['redFlags'] = 'Each red flag warning must be at least 4 characters long.';
        }

        // Business rule: hotspot coordinates must sit within the 300x600 SVG silhouette viewBox
        // and must not overlap another organ's hotspot in the same body system (min distance 18px).
        if (!ctype_digit($data['hotspotX']) || !ctype_digit($data['hotspotY'])) {
            $errors['hotspot'] = 'Hotspot X and Y must be whole numbers.';
        } else {
            $x = (int)$data['hotspotX'];
            $y = (int)$data['hotspotY'];
            if ($x < 20 || $x > 280 || $y < 20 || $y > 580) {
                $errors['hotspot'] = 'Hotspot must stay inside the silhouette (X between 20 and 280, Y between 20 and 580).';
            } elseif (isset(Organ::SYSTEMS[$data['system']])) {
                $conflict = $this->nearbyHotspotInSystem($data['system'], $x, $y, $currentId);
                if ($conflict !== null) {
                    $errors['hotspot'] = 'Too close to "' . $conflict['name'] . '" (' . $conflict['hotspot_x'] . ', ' . $conflict['hotspot_y'] . ') in the same system. Place hotspots at least 18 px apart.';
                }
            }
        }

        return [$data, $errors];
    }

    private function nameExists(string $name, int $excludeId): bool
    {
        $statement = $this->db()->prepare('SELECT id FROM organ WHERE LOWER(name) = LOWER(:name) AND id <> :id LIMIT 1');
        $statement->execute(['name' => $name, 'id' => $excludeId]);
        return $statement->fetch() !== false;
    }

    private function slugExists(string $slug, int $excludeId): bool
    {
        $statement = $this->db()->prepare('SELECT id FROM organ WHERE slug = :slug AND id <> :id LIMIT 1');
        $statement->execute(['slug' => $slug, 'id' => $excludeId]);
        return $statement->fetch() !== false;
    }

    /**
     * Business rule: detects if another organ in the same body system already occupies
     * a hotspot within 18px Euclidean distance so dots never overlap on the SVG silhouette.
     *
     * @return array{name: string, hotspot_x: int, hotspot_y: int}|null
     */
    private function nearbyHotspotInSystem(string $system, int $x, int $y, int $excludeId): ?array
    {
        $statement = $this->db()->prepare(
            'SELECT name, hotspot_x, hotspot_y
             FROM organ
             WHERE `system` = :system
               AND id <> :id
               AND (POW(CAST(hotspot_x AS SIGNED) - :x, 2) + POW(CAST(hotspot_y AS SIGNED) - :y, 2)) < 324
             LIMIT 1'
        );
        $statement->execute([
            'system' => $system,
            'id' => $excludeId,
            'x' => $x,
            'y' => $y,
        ]);
        $row = $statement->fetch();
        return $row === false ? null : [
            'name' => (string)$row['name'],
            'hotspot_x' => (int)$row['hotspot_x'],
            'hotspot_y' => (int)$row['hotspot_y'],
        ];
    }

    private function countSymptoms(int $organId): int
    {
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM symptom WHERE organ_id = :organ_id');
        $statement->execute(['organ_id' => $organId]);
        return (int)$statement->fetchColumn();
    }

    /** @param array<string, string> $data */
    private function insertOrgan(array $data): int
    {
        $statement = $this->db()->prepare(
            'INSERT INTO organ (slug, name, `system`, description, `function`, vitals, prevention_tips, red_flags, specialty, image, hotspot_x, hotspot_y)
             VALUES (:slug, :name, :system, :description, :function, :vitals, :prevention_tips, :red_flags, :specialty, :image, :hotspot_x, :hotspot_y)'
        );
        $statement->execute($this->toRow($data));
        return (int)$this->db()->lastInsertId();
    }

    /** @param array<string, string> $data */
    private function updateOrgan(int $id, array $data): void
    {
        $statement = $this->db()->prepare(
            'UPDATE organ
             SET slug = :slug, name = :name, `system` = :system, description = :description, `function` = :function,
                 vitals = :vitals, prevention_tips = :prevention_tips, red_flags = :red_flags, specialty = :specialty,
                 image = :image, hotspot_x = :hotspot_x, hotspot_y = :hotspot_y
             WHERE id = :id'
        );
        $statement->execute($this->toRow($data) + ['id' => $id]);
    }

    private function deleteOrgan(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM organ WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /**
     * @param array<string, string> $data
     * @return array<string, int|string>
     */
    private function toRow(array $data): array
    {
        return [
            'slug' => $data['slug'],
            'name' => $data['name'],
            'system' => $data['system'],
            'description' => $data['description'],
            'function' => $data['function'],
            'vitals' => $data['vitals'],
            'prevention_tips' => $data['preventionTips'],
            'red_flags' => $data['redFlags'],
            'specialty' => $data['specialty'],
            'image' => $data['image'],
            'hotspot_x' => (int)$data['hotspotX'],
            'hotspot_y' => (int)$data['hotspotY'],
        ];
    }
}
