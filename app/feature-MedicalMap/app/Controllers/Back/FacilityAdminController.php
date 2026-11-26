<?php
declare(strict_types=1);

/** Back Office: manage the facilities (list, add, edit, delete). */
final class FacilityAdminController extends Controller
{
    protected string $page = 'admin-facilities';
    protected string $title = 'Facilities';
    protected array $stylesheets = ['assets/css/admin.css'];
    protected array $scripts = ['assets/js/admin.js'];

    /** List, with a search box and a type filter (index.php?page=admin-facilities&q=...&type=...). */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $type = (string)($_GET['type'] ?? '');

        // Number of doctors per facility: [facilityId => count]
        $doctorCounts = [];
        foreach ($this->allDoctors() as $doctor) {
            $doctorCounts[$doctor->getFacilityId()] = ($doctorCounts[$doctor->getFacilityId()] ?? 0) + 1;
        }

        $this->render('back/facilities', [
            'facilities' => $this->searchFacilities($search, $type),
            'doctorCounts' => $doctorCounts,
            'search' => $search,
            'type' => $type,
        ]);
    }

    /** Empty form (add) or form filled with an existing facility (edit, ?id=). */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            // Default values of a new facility: flagged as demonstration data until it is verified.
            $this->showForm(0, ['isDemo' => true], []);
            return;
        }
        $facility = $this->findFacility($id);
        if ($facility === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }
        $this->showForm($id, $facility->toFormData(), []);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('admin-facilities');
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== 0 && $this->findFacility($id) === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }

        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            http_response_code(422);              // invalid form: show it again with the messages
            $this->showForm($id, $data, $errors);
            return;
        }

        if ($id === 0) {
            $this->insertFacility($data);
            $this->flash('success', 'Facility "' . $data['name'] . '" added.');
        } else {
            $this->updateFacility($id, $data);
            $this->flash('success', 'Facility "' . $data['name'] . '" updated.');
        }
        $this->redirect('admin-facilities');
    }

    /** Deletes a facility, only if no doctor is attached to it. */
    public function delete(): void
    {
        $this->requirePost('admin-facilities');
        $facility = $this->findFacility((int)($_POST['id'] ?? 0));
        if ($facility === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }

        $doctorCount = $this->countDoctors($facility->getId());
        if ($doctorCount > 0) {
            $this->flash('danger', '"' . $facility->getName() . '" still has ' . $doctorCount
                . ' doctor(s). Move or delete them before deleting the facility.');
            $this->redirect('admin-facilities');
        }

        $this->deleteFacility($facility->getId());
        $this->flash('success', 'Facility "' . $facility->getName() . '" deleted.');
        $this->redirect('admin-facilities');
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors): void
    {
        $this->title = $id === 0 ? 'Add facility' : 'Edit facility';
        // The form contains a small Leaflet map to choose the location.
        $this->externalStylesheets = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
        $this->externalScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'];

        $centers = [];
        foreach (Governorate::names() as $name) {
            $centers[$name] = Governorate::center($name);
        }
        $mapConfig = require __DIR__ . '/../../../config/map.php';

        $this->render('back/facility_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'types' => Facility::TYPES,
            'governorates' => Governorate::names(),
            'pickerConfig' => [
                'bounds' => $mapConfig['bounds'],
                'provider' => $mapConfig['providers']['streets'],   // street map: easier to place a building
                'centers' => $centers,
            ],
        ]);
    }

    /* ---------- Validation and SQL of the facilities ---------- */

    /**
     * Facilities for the admin table, optionally filtered by a search text and a type.
     * @return list<Facility>
     */
    private function searchFacilities(string $text, string $type): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            // Same value under three names: real prepared statements do not allow reusing a name.
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(name LIKE :t1 OR city LIKE :t2 OR governorate LIKE :t3)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like];
        }
        if (isset(Facility::TYPES[$type])) {
            $where[] = 'type = :type';
            $params['type'] = $type;
        }
        $sql = 'SELECT * FROM facility' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY governorate, name';
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Facility::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Cleans and checks the fields of the facility form.
     *
     * @param array<string, mixed> $input usually $_POST
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    private function validate(array $input): array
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
        ];
        $errors = [];

        if (text_length($data['name']) < 2 || text_length($data['name']) > 120) {
            $errors['name'] = 'Enter a name (2 to 120 characters).';
        }
        if (!isset(Facility::TYPES[$data['type']])) {
            $errors['type'] = 'Choose a facility type.';
        }
        if ($data['address'] === '' || text_length($data['address']) > 200) {
            $errors['address'] = 'Enter an address (200 characters maximum).';
        }
        if ($data['city'] === '' || text_length($data['city']) > 80) {
            $errors['city'] = 'Enter a city (80 characters maximum).';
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

        return [$data, $errors];
    }

    /** Inserts a facility (data must come from validate()). Returns the new id. */
    private function insertFacility(array $data): int
    {
        $statement = $this->db()->prepare(
            'INSERT INTO facility (name, type, address, city, governorate, latitude, longitude, phone, emergency_status, is_demo)
             VALUES (:name, :type, :address, :city, :governorate, :latitude, :longitude, :phone, :emergency_status, :is_demo)'
        );
        $statement->execute($this->toRow($data));
        return (int)$this->db()->lastInsertId();
    }

    /** Updates a facility (data must come from validate()). */
    private function updateFacility(int $id, array $data): void
    {
        $statement = $this->db()->prepare(
            'UPDATE facility SET name = :name, type = :type, address = :address, city = :city, governorate = :governorate,
                    latitude = :latitude, longitude = :longitude, phone = :phone,
                    emergency_status = :emergency_status, is_demo = :is_demo
             WHERE id = :id'
        );
        $statement->execute($this->toRow($data) + ['id' => $id]);
    }

    /** Deletes a facility. delete() checks first that it has no doctor (the database refuses otherwise). */
    private function deleteFacility(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM facility WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    private function countDoctors(int $facilityId): int
    {
        $statement = $this->db()->prepare('SELECT COUNT(*) FROM doctor WHERE facility_id = :facility_id');
        $statement->execute(['facility_id' => $facilityId]);
        return (int)$statement->fetchColumn();
    }

    /** Converts validated data into the database columns. */
    private function toRow(array $data): array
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
}
