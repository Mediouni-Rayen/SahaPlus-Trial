<?php
declare(strict_types=1);

/**
 * Everything the controllers need about the `facility` table: SQL (PDO prepared statements),
 * validation and the business rules of a facility.
 *
 * It is a trait (PHP OOP): a block of methods that several controllers reuse without copying them
 * (FacilityAdminController in the Back Office, MapController and ProposalController in the Front Office).
 * It also manages the link table facility_specialty (the facility side of the many-to-many relationship).
 * The model Facility only holds the data; all the SQL is here.
 */
trait FacilityQueries
{
    /** One facility WITH its specialties (facility JOIN facility_specialty JOIN specialty), or null. */
    protected function findFacility(int $id): ?Facility
    {
        $statement = $this->db()->prepare('SELECT f.* FROM facility f WHERE f.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }
        $facility = Facility::fromArray($row);
        $this->attachSpecialties([$facility]);
        return $facility;
    }

    /**
     * Reads the specialties of several facilities in ONE query (the many-to-many join)
     * and gives each Facility object its list of Specialty objects.
     * @param list<Facility> $facilities
     */
    protected function attachSpecialties(array $facilities): void
    {
        if ($facilities === []) {
            return;
        }
        $ids = array_map(fn (Facility $facility): int => $facility->getId(), $facilities);
        $statement = $this->db()->prepare(
            'SELECT fs.facility_id, s.*
             FROM facility_specialty fs
             JOIN specialty s ON s.id = fs.specialty_id
             WHERE fs.facility_id IN (' . implode(', ', array_map('intval', $ids)) . ')   -- integers only
             ORDER BY s.name'
        );
        $statement->execute();
        $byFacility = [];
        foreach ($statement->fetchAll() as $row) {
            $byFacility[(int)$row['facility_id']][] = Specialty::fromArray($row);
        }
        foreach ($facilities as $facility) {
            $facility->setSpecialties($byFacility[$facility->getId()] ?? []);
        }
    }

    /**
     * Facilities matching the filters. Every filter is optional and they combine (AND).
     *
     * @param array{
     *   text?: string, type?: string, types?: list<string>, status?: string, publicOnly?: bool,
     *   governorate?: string, city?: string, specialtyId?: int, emergency?: bool, submittedBy?: int,
     *   near?: array{0: float, 1: float}, radiusKm?: float, limit?: int, withSpecialties?: bool
     * } $filters
     * @return list<Facility>
     */
    protected function searchFacilities(array $filters = []): array
    {
        $where = [];
        $params = [];
        $publicOnly = !empty($filters['publicOnly']);

        // LEFT JOIN on the link table: the number of specialties of each facility (0 is kept).
        $join = 'LEFT JOIN facility_specialty fs ON fs.facility_id = f.id';
        $select = 'f.*, COUNT(fs.specialty_id) AS specialty_count';

        if ($publicOnly) {
            $where[] = "f.status = 'approved'";
        } elseif (Status::tryFrom((string)($filters['status'] ?? '')) !== null) {
            $where[] = 'f.status = :status';
            $params['status'] = $filters['status'];
        }
        // Tunisia only: even if a wrong row existed, it would never be returned.
        $where[] = 'f.latitude BETWEEN :lat_min AND :lat_max AND f.longitude BETWEEN :lng_min AND :lng_max';
        $params += ['lat_min' => Governorate::LAT_MIN, 'lat_max' => Governorate::LAT_MAX,
                    'lng_min' => Governorate::LNG_MIN, 'lng_max' => Governorate::LNG_MAX];

        $text = trim((string)($filters['text'] ?? ''));
        if ($text !== '') {
            // Same value under three names: real prepared statements do not allow reusing a name.
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(f.name LIKE :t1 OR f.city LIKE :t2 OR f.governorate LIKE :t3)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like];
        }
        // Facility types: only known types are accepted.
        $types = isset($filters['type']) ? [$filters['type']] : (array)($filters['types'] ?? []);
        $types = array_values(array_intersect($types, array_keys(Facility::TYPES)));
        if ($types !== []) {
            $placeholders = [];
            foreach ($types as $index => $type) {
                $placeholders[] = ':type' . $index;
                $params['type' . $index] = $type;
            }
            $where[] = 'f.type IN (' . implode(', ', $placeholders) . ')';
        }
        if (Governorate::exists((string)($filters['governorate'] ?? ''))) {
            $where[] = 'f.governorate = :governorate';
            $params['governorate'] = $filters['governorate'];
        }
        $city = trim((string)($filters['city'] ?? ''));
        if ($city !== '') {
            $where[] = 'f.city = :city';
            $params['city'] = $city;
        }
        if (!empty($filters['emergency'])) {
            $where[] = 'f.emergency_status = 1';
        }
        if (isset($filters['submittedBy'])) {
            $where[] = 'f.submitted_by = :submitted_by';
            $params['submitted_by'] = (int)$filters['submittedBy'];
        }
        // Specialty: keep only the facilities that offer it (a row exists in the link table).
        if (!empty($filters['specialtyId'])) {
            $where[] = 'EXISTS (SELECT 1 FROM facility_specialty fx WHERE fx.facility_id = f.id AND fx.specialty_id = :specialty_id)';
            $params['specialty_id'] = (int)$filters['specialtyId'];
        }

        $order = 'f.governorate, f.name';
        $having = '';
        // "Near me" (advanced business rule): distance to the visitor, nearest first, within a radius.
        if (isset($filters['near'])) {
            [$latitude, $longitude] = $filters['near'];
            $select .= ', ' . $this->distanceSql('f') . ' AS distance_km';
            $params += ['near_lat1' => $latitude, 'near_lat2' => $latitude, 'near_lng' => $longitude];
            $having = ' HAVING distance_km <= :radius';
            $params['radius'] = (float)($filters['radiusKm'] ?? rule('near_default_radius_km'));
            $order = 'distance_km';
        }

        $sql = 'SELECT ' . $select . ' FROM facility f ' . $join
            . ' WHERE ' . implode(' AND ', $where)
            . ' GROUP BY f.id' . $having
            . ' ORDER BY ' . $order;
        if (isset($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, (int)$filters['limit']);   // an integer, never text from the visitor
        }
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        $facilities = array_map([Facility::class, 'fromArray'], $statement->fetchAll());
        if (!empty($filters['withSpecialties'])) {
            $this->attachSpecialties($facilities);   // the names of the specialties, not only their number
        }
        return $facilities;
    }

    /**
     * SQL of the distance in km between a facility and the point (:near_lat1, :near_lng) – Haversine formula
     * (6371 km = radius of the Earth). :near_lat2 is the same latitude: a name can be used only once.
     */
    private function distanceSql(string $alias): string
    {
        return "(6371 * 2 * ASIN(SQRT(
                    POWER(SIN(RADIANS($alias.latitude - :near_lat1) / 2), 2)
                  + COS(RADIANS(:near_lat2)) * COS(RADIANS($alias.latitude))
                  * POWER(SIN(RADIANS($alias.longitude - :near_lng) / 2), 2))))";
    }

    /**
     * Cleans and checks the facility form, then applies the business rules.
     *
     * @param array<string, mixed> $input usually $_POST
     * @param int $id id of the facility being edited (0 = new), so it does not conflict with itself
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    protected function validateFacility(array $input, int $id): array
    {
        $data = [
            'name' => trim((string)($input['name'] ?? '')),
            'type' => (string)($input['type'] ?? ''),
            'address' => trim((string)($input['address'] ?? '')),
            'city' => trim((string)($input['city'] ?? '')),
            'governorate' => (string)($input['governorate'] ?? ''),
            'latitude' => str_replace(',', '.', trim((string)($input['latitude'] ?? ''))),
            'longitude' => str_replace(',', '.', trim((string)($input['longitude'] ?? ''))),
            'phone' => trim((string)($input['phone'] ?? '')),
            'emergencyStatus' => !empty($input['emergencyStatus']),
            'isDemo' => !empty($input['isDemo']),
            // ids of the ticked specialties: positive integers only, each one once
            'specialtyIds' => array_values(array_unique(array_filter(
                array_map('intval', is_array($input['specialtyIds'] ?? null) ? $input['specialtyIds'] : []),
                fn (int $id): bool => $id > 0
            ))),
        ];
        $errors = [];

        // ----- 1. Input checks (contrôle de saisie) -----
        if (text_length($data['name']) < 2 || text_length($data['name']) > 120) {
            $errors['name'] = 'Enter a name (2 to 120 characters).';
        }
        if (!isset(Facility::TYPES[$data['type']])) {
            $errors['type'] = 'Choose a facility type.';
        }
        if (text_length($data['address']) < 5 || text_length($data['address']) > 200) {
            $errors['address'] = 'Enter an address (5 to 200 characters).';
        }
        if (text_length($data['city']) < 2 || text_length($data['city']) > 80) {
            $errors['city'] = 'Enter a city (2 to 80 characters).';
        }
        // Tunisia only: the governorate must be one of the 24.
        if (!Governorate::exists($data['governorate'])) {
            $errors['governorate'] = 'Choose one of the 24 Tunisian governorates.';
        }
        // Tunisia only: the coordinates must be numbers located inside the country limits.
        if (!is_numeric($data['latitude']) || !is_numeric($data['longitude'])) {
            $errors['location'] = 'Enter the latitude and the longitude as numbers, or click on the map.';
        } elseif (!Governorate::isInsideTunisia((float)$data['latitude'], (float)$data['longitude'])) {
            $errors['location'] = sprintf(
                'This point is outside Tunisia. Latitude must be between %.2f and %.2f, longitude between %.2f and %.2f.',
                Governorate::LAT_MIN, Governorate::LAT_MAX, Governorate::LNG_MIN, Governorate::LNG_MAX
            );
        }
        if ($data['phone'] !== '' && !is_tunisian_phone($data['phone'])) {
            $errors['phone'] = 'Enter a Tunisian number: 8 digits, optionally starting with +216.';
        }

        // ----- 2. Simple business rules -----
        // Only hospitals and clinics can have an emergency service (a donation center cannot).
        if ($data['emergencyStatus'] && !isset($errors['type']) && !in_array($data['type'], Facility::TYPES_WITH_EMERGENCY, true)) {
            $errors['emergencyStatus'] = 'Only a hospital or a clinic can have an emergency service.';
        }
        // Two facilities cannot have the same name in the same city.
        if (!isset($errors['name']) && !isset($errors['city']) && $this->facilityNameTaken($data['name'], $data['city'], $id)) {
            $errors['name'] = 'A facility with this name already exists in ' . $data['city'] . '.';
        }

        // ----- Business rules between the two entities (Facility – Specialty) -----
        $chosen = $this->specialtiesByIds($data['specialtyIds']);
        if (count($chosen) !== count($data['specialtyIds'])) {
            $errors['specialtyIds'] = 'One of the chosen specialties does not exist anymore.';
        } elseif (!isset($errors['type'])) {
            $offersSpecialties = in_array($data['type'], Facility::TYPES_WITH_SPECIALTIES, true);
            if ($offersSpecialties && $chosen === []) {
                // A hospital or a clinic must offer at least one specialty.
                $errors['specialtyIds'] = 'Choose at least one specialty offered by this ' . strtolower(Facility::TYPES[$data['type']]) . '.';
            } elseif (!$offersSpecialties && $chosen !== []) {
                // A donation center collects blood: it offers no medical specialty.
                $errors['specialtyIds'] = 'A donation center does not offer medical specialties: untick them.';
            } elseif ($data['emergencyStatus'] && !in_array('emergency', array_map(fn (Specialty $s): string => $s->getCategory(), $chosen), true)) {
                // A facility with an emergency service must offer a specialty of the "Emergency" category.
                $errors['specialtyIds'] = 'A facility with an emergency service must offer a specialty of the Emergency category.';
            }
        }

        // ----- 3. Advanced business rule: duplicate detection by distance -----
        if (!isset($errors['location']) && !isset($errors['type'])) {
            $twin = $this->nearbyFacilityOfSameType($data['type'], (float)$data['latitude'], (float)$data['longitude'], $id);
            if ($twin !== null) {
                $errors['location'] = sprintf(
                    '"%s" (%s) is already registered %s from this point. A facility of the same type closer than %d m is considered a duplicate.',
                    $twin->getName(), $twin->typeLabel(), format_distance((float)$twin->getDistanceKm()), (int)rule('duplicate_distance_m')
                );
            }
        }

        return [$data, $errors];
    }

    /** Number of OTHER approved facilities with an emergency service in this governorate. */
    protected function otherEmergencyFacilitiesIn(string $governorate, int $ignoreId): int
    {
        $statement = $this->db()->prepare(
            "SELECT COUNT(*) FROM facility
             WHERE governorate = :governorate AND emergency_status = 1 AND status = 'approved' AND id <> :id"
        );
        $statement->execute(['governorate' => $governorate, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn();
    }

    private function facilityNameTaken(string $name, string $city, int $ignoreId): bool
    {
        // The table collation ignores upper/lower case: "Clinic A" and "clinic a" are the same name.
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM facility WHERE name = :name AND city = :city AND id <> :id');
        $statement->execute(['name' => $name, 'city' => $city, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn() > 0;
    }

    /** The nearest facility of the same type closer than the duplicate distance, or null. */
    private function nearbyFacilityOfSameType(string $type, float $latitude, float $longitude, int $ignoreId): ?Facility
    {
        $statement = $this->db()->prepare(
            'SELECT f.*, ' . $this->distanceSql('f') . ' AS distance_km
             FROM facility f
             WHERE f.type = :type AND f.id <> :id AND f.status <> \'rejected\'
             HAVING distance_km * 1000 < :limit_m
             ORDER BY distance_km LIMIT 1'
        );
        $statement->execute([
            'near_lat1' => $latitude, 'near_lat2' => $latitude, 'near_lng' => $longitude,
            'type' => $type, 'id' => $ignoreId, 'limit_m' => rule('duplicate_distance_m'),
        ]);
        $row = $statement->fetch();
        return $row === false ? null : Facility::fromArray($row);
    }

    /** @return list<Specialty> the existing specialties among these ids */
    private function specialtiesByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $rows = $this->db()
            ->query('SELECT * FROM specialty WHERE id IN (' . implode(', ', array_map('intval', $ids)) . ')')   // integers only
            ->fetchAll();
        return array_map([Specialty::class, 'fromArray'], $rows);
    }

    /**
     * Inserts a facility and its specialties (data must come from validateFacility()). Returns the new id.
     * A transaction: the facility and its links are saved together, or not at all.
     */
    protected function insertFacility(array $data, Status $status, ?int $submittedBy): int
    {
        $db = $this->db();
        $db->beginTransaction();
        try {
            $statement = $db->prepare(
                'INSERT INTO facility (name, type, address, city, governorate, latitude, longitude, phone, emergency_status, is_demo, status, submitted_by)
                 VALUES (:name, :type, :address, :city, :governorate, :latitude, :longitude, :phone, :emergency_status, :is_demo, :status, :submitted_by)'
            );
            $statement->execute($this->facilityRow($data) + ['status' => $status->value, 'submitted_by' => $submittedBy]);
            $id = (int)$db->lastInsertId();
            $this->saveFacilitySpecialties($id, $data['specialtyIds']);
            $db->commit();
            return $id;
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    /** Updates a facility and its specialties. With $status, also changes the status (and clears the rejection reason). */
    protected function updateFacility(int $id, array $data, ?Status $status = null): void
    {
        $sql = 'UPDATE facility SET name = :name, type = :type, address = :address, city = :city, governorate = :governorate,
                    latitude = :latitude, longitude = :longitude, phone = :phone,
                    emergency_status = :emergency_status, is_demo = :is_demo';
        $params = $this->facilityRow($data) + ['id' => $id];
        if ($status !== null) {
            $sql .= ', status = :status, rejection_reason = NULL';
            $params['status'] = $status->value;
        }
        $db = $this->db();
        $db->beginTransaction();
        try {
            $db->prepare($sql . ' WHERE id = :id')->execute($params);
            $this->saveFacilitySpecialties($id, $data['specialtyIds']);
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }
    }

    /** Replaces the links of a facility in the table facility_specialty (delete the old ones, insert the new ones). */
    private function saveFacilitySpecialties(int $facilityId, array $specialtyIds): void
    {
        $this->db()->prepare('DELETE FROM facility_specialty WHERE facility_id = :facility_id')->execute(['facility_id' => $facilityId]);
        $insert = $this->db()->prepare('INSERT INTO facility_specialty (facility_id, specialty_id) VALUES (:facility_id, :specialty_id)');
        foreach ($specialtyIds as $specialtyId) {
            $insert->execute(['facility_id' => $facilityId, 'specialty_id' => (int)$specialtyId]);
        }
    }

    /** Approve or reject (moderation). The reason is kept only for a rejection. */
    protected function setFacilityStatus(int $id, Status $status, ?string $reason = null): void
    {
        $statement = $this->db()->prepare('UPDATE facility SET status = :status, rejection_reason = :reason WHERE id = :id');
        $statement->execute(['status' => $status->value, 'reason' => $status === Status::Rejected ? $reason : null, 'id' => $id]);
    }

    /** Deletes a facility. Its links in facility_specialty are deleted by the database (ON DELETE CASCADE). */
    protected function deleteFacility(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM facility WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /** Converts validated data into the database columns. */
    private function facilityRow(array $data): array
    {
        return [
            'name' => $data['name'],
            'type' => $data['type'],
            'address' => $data['address'],
            'city' => $data['city'],
            'governorate' => $data['governorate'],
            'latitude' => round((float)$data['latitude'], 6),
            'longitude' => round((float)$data['longitude'], 6),
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'emergency_status' => $data['emergencyStatus'] ? 1 : 0,
            'is_demo' => $data['isDemo'] ? 1 : 0,
        ];
    }

    /** @return array<string, list<string>> governorate => cities that have at least one approved facility */
    protected function citiesByGovernorate(): array
    {
        $rows = $this->db()
            ->query("SELECT DISTINCT governorate, city FROM facility WHERE status = 'approved' ORDER BY governorate, city")
            ->fetchAll();
        $cities = [];
        foreach ($rows as $row) {
            $cities[(string)$row['governorate']][] = (string)$row['city'];
        }
        return $cities;
    }
}
