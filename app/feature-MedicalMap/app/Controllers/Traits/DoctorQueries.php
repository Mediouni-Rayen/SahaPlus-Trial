<?php
declare(strict_types=1);

/**
 * Everything the controllers need about the `doctor` table: SQL (PDO prepared statements),
 * validation and the business rules of a doctor.
 *
 * Every SELECT joins the facility of the doctor (JOIN facility f ON f.id = d.facility_id):
 * the two entities are always read together, in ONE query.
 */
trait DoctorQueries
{
    /** Columns read for a doctor: all the doctor columns + 4 columns of its facility (JOIN). */
    private function doctorSelect(): string
    {
        return 'SELECT d.*, f.name AS facility_name, f.city AS facility_city,
                       f.governorate AS facility_governorate, f.type AS facility_type
                FROM doctor d
                JOIN facility f ON f.id = d.facility_id';
    }

    protected function findDoctor(int $id): ?Doctor
    {
        $statement = $this->db()->prepare($this->doctorSelect() . ' WHERE d.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Doctor::fromArray($row);
    }

    /**
     * Doctors with their facility, matching the filters (all optional, combined with AND).
     *
     * @param array{
     *   text?: string, specialty?: string, facilityId?: int, governorate?: string, status?: string,
     *   publicOnly?: bool, submittedBy?: int, facilityIds?: list<int>
     * } $filters
     * @return list<Doctor>
     */
    protected function searchDoctors(array $filters = []): array
    {
        $where = [];
        $params = [];

        // Public pages: the doctor AND its facility must be approved.
        if (!empty($filters['publicOnly'])) {
            $where[] = "d.status = 'approved' AND f.status = 'approved'";
        } elseif (Status::tryFrom((string)($filters['status'] ?? '')) !== null) {
            $where[] = 'd.status = :status';
            $params['status'] = $filters['status'];
        }
        $text = trim((string)($filters['text'] ?? ''));
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(d.first_name LIKE :t1 OR d.last_name LIKE :t2 OR d.email LIKE :t3 OR f.name LIKE :t4)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like, 't4' => $like];
        }
        if (in_array($filters['specialty'] ?? '', Doctor::SPECIALTIES, true)) {
            $where[] = 'd.specialty = :specialty';
            $params['specialty'] = $filters['specialty'];
        }
        if (!empty($filters['facilityId'])) {
            $where[] = 'd.facility_id = :facility_id';
            $params['facility_id'] = (int)$filters['facilityId'];
        }
        if (Governorate::exists((string)($filters['governorate'] ?? ''))) {
            $where[] = 'f.governorate = :governorate';      // a column of the OTHER table, thanks to the JOIN
            $params['governorate'] = $filters['governorate'];
        }
        if (isset($filters['submittedBy'])) {
            $where[] = 'd.submitted_by = :submitted_by';
            $params['submitted_by'] = (int)$filters['submittedBy'];
        }
        if (isset($filters['facilityIds'])) {
            $ids = array_map('intval', $filters['facilityIds']) ?: [0];
            $where[] = 'd.facility_id IN (' . implode(', ', $ids) . ')';   // integers only (intval)
        }

        $sql = $this->doctorSelect() . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY d.last_name, d.first_name';
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Doctor::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Cleans and checks the doctor form, then applies the business rules.
     *
     * @param array<string, mixed> $input usually $_POST
     * @param int $id id of the doctor being edited (0 = new)
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    protected function validateDoctor(array $input, int $id): array
    {
        $data = [
            'firstName' => trim((string)($input['firstName'] ?? '')),
            'lastName' => trim((string)($input['lastName'] ?? '')),
            'specialty' => (string)($input['specialty'] ?? ''),
            'phone' => trim((string)($input['phone'] ?? '')),
            'email' => mb_strtolower(trim((string)($input['email'] ?? ''))),
            'facilityId' => (int)($input['facilityId'] ?? 0),
        ];
        $errors = [];
        $namePattern = "/^[\p{L}][\p{L}\p{N} '.\-]{1,59}$/u";   // starts with a letter; then letters, digits, spaces, ' . -

        // ----- 1. Input checks (contrôle de saisie) -----
        if (preg_match($namePattern, $data['firstName']) !== 1) {
            $errors['firstName'] = 'Enter a first name (2 to 60 characters, starting with a letter).';
        }
        if (preg_match($namePattern, $data['lastName']) !== 1) {
            $errors['lastName'] = 'Enter a last name (2 to 60 characters, starting with a letter).';
        }
        if (!in_array($data['specialty'], Doctor::SPECIALTIES, true)) {
            $errors['specialty'] = 'Choose a specialty.';
        }
        if ($data['phone'] !== '' && !is_tunisian_phone($data['phone'])) {
            $errors['phone'] = 'Enter a Tunisian number: 8 digits, optionally starting with +216.';
        }
        if ($data['email'] !== '' && (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || text_length($data['email']) > 120)) {
            $errors['email'] = 'Enter a valid e-mail address.';
        }

        // ----- 2. Simple business rules -----
        // A doctor works in exactly one EXISTING and APPROVED facility (a pending or rejected one is not public yet).
        $facility = $this->findFacility($data['facilityId']);
        if ($facility === null) {
            $errors['facilityId'] = 'Choose the facility where this doctor works.';
        } elseif (!$facility->isApproved()) {
            $errors['facilityId'] = 'This facility is not approved yet: a doctor can only be added to an approved facility.';
        }
        // An e-mail address identifies one doctor only.
        if ($data['email'] !== '' && !isset($errors['email']) && $this->doctorEmailTaken($data['email'], $id)) {
            $errors['email'] = 'Another doctor already uses this e-mail address.';
        }
        // The same doctor cannot be registered twice in the same facility.
        if (!isset($errors['firstName']) && !isset($errors['lastName']) && !isset($errors['facilityId'])
            && $this->doctorAlreadyInFacility($data['firstName'], $data['lastName'], $data['facilityId'], $id)) {
            $errors['lastName'] = 'Dr. ' . $data['firstName'] . ' ' . $data['lastName'] . ' is already registered in this facility.';
        }

        return [$data, $errors];
    }

    private function doctorEmailTaken(string $email, int $ignoreId): bool
    {
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM doctor WHERE email = :email AND id <> :id');
        $statement->execute(['email' => $email, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn() > 0;
    }

    private function doctorAlreadyInFacility(string $firstName, string $lastName, int $facilityId, int $ignoreId): bool
    {
        $statement = $this->db()->prepare(
            'SELECT COUNT(*) FROM doctor WHERE first_name = :first AND last_name = :last AND facility_id = :facility AND id <> :id'
        );
        $statement->execute(['first' => $firstName, 'last' => $lastName, 'facility' => $facilityId, 'id' => $ignoreId]);
        return (int)$statement->fetchColumn() > 0;
    }

    /** Inserts a doctor (data must come from validateDoctor()). Returns the new id. */
    protected function insertDoctor(array $data, Status $status, ?int $submittedBy): int
    {
        $statement = $this->db()->prepare(
            'INSERT INTO doctor (first_name, last_name, specialty, phone, email, facility_id, status, submitted_by)
             VALUES (:first_name, :last_name, :specialty, :phone, :email, :facility_id, :status, :submitted_by)'
        );
        $statement->execute($this->doctorRow($data) + ['status' => $status->value, 'submitted_by' => $submittedBy]);
        return (int)$this->db()->lastInsertId();
    }

    /** Updates the fields of a doctor. With $status, also changes the status (and clears the rejection reason). */
    protected function updateDoctor(int $id, array $data, ?Status $status = null): void
    {
        $sql = 'UPDATE doctor SET first_name = :first_name, last_name = :last_name, specialty = :specialty,
                    phone = :phone, email = :email, facility_id = :facility_id';
        $params = $this->doctorRow($data) + ['id' => $id];
        if ($status !== null) {
            $sql .= ', status = :status, rejection_reason = NULL';
            $params['status'] = $status->value;
        }
        $statement = $this->db()->prepare($sql . ' WHERE id = :id');
        $statement->execute($params);
    }

    protected function setDoctorStatus(int $id, Status $status, ?string $reason = null): void
    {
        $statement = $this->db()->prepare('UPDATE doctor SET status = :status, rejection_reason = :reason WHERE id = :id');
        $statement->execute(['status' => $status->value, 'reason' => $status === Status::Rejected ? $reason : null, 'id' => $id]);
    }

    protected function deleteDoctor(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM doctor WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /** Converts validated data into the database columns. */
    private function doctorRow(array $data): array
    {
        return [
            'first_name' => $data['firstName'],
            'last_name' => $data['lastName'],
            'specialty' => $data['specialty'],
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'email' => $data['email'] !== '' ? $data['email'] : null,
            'facility_id' => $data['facilityId'],
        ];
    }
}
