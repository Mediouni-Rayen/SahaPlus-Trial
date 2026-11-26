<?php
declare(strict_types=1);

/** Back Office: manage the doctors (list, add, edit, delete). */
final class DoctorAdminController extends Controller
{
    protected string $page = 'admin-doctors';
    protected string $title = 'Doctors';
    protected array $stylesheets = ['assets/css/admin.css'];
    protected array $scripts = ['assets/js/admin.js'];

    /** List, with a search box and a specialty filter. */
    public function index(): void
    {
        $search = trim((string)($_GET['q'] ?? ''));
        $specialty = (string)($_GET['specialty'] ?? '');

        $this->render('back/doctors', [
            'doctors' => $this->searchDoctors($search, $specialty),
            'facilitiesById' => $this->facilitiesById(),
            'specialties' => Doctor::SPECIALTIES,
            'search' => $search,
            'specialty' => $specialty,
        ]);
    }

    /** Empty form (add) or form filled with an existing doctor (edit, ?id=). */
    public function form(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if ($id === 0) {
            $this->showForm(0, [], []);
            return;
        }
        $doctor = $this->findDoctor($id);
        if ($doctor === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }
        $this->showForm($id, $doctor->toFormData(), []);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('admin-doctors');
        $id = (int)($_POST['id'] ?? 0);
        if ($id !== 0 && $this->findDoctor($id) === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }

        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($id, $data, $errors);
            return;
        }

        $name = 'Dr. ' . $data['firstName'] . ' ' . $data['lastName'];
        if ($id === 0) {
            $this->insertDoctor($data);
            $this->flash('success', $name . ' added.');
        } else {
            $this->updateDoctor($id, $data);
            $this->flash('success', $name . ' updated.');
        }
        $this->redirect('admin-doctors');
    }

    public function delete(): void
    {
        $this->requirePost('admin-doctors');
        $doctor = $this->findDoctor((int)($_POST['id'] ?? 0));
        if ($doctor === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }
        $this->deleteDoctor($doctor->getId());
        $this->flash('success', $doctor->fullName() . ' deleted.');
        $this->redirect('admin-doctors');
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors): void
    {
        $this->title = $id === 0 ? 'Add doctor' : 'Edit doctor';
        $this->render('back/doctor_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'specialties' => Doctor::SPECIALTIES,
            'facilities' => $this->allFacilities(),
        ]);
    }

    /** @return array<int, Facility> facilities indexed by id, to show where each doctor works */
    private function facilitiesById(): array
    {
        $facilitiesById = [];
        foreach ($this->allFacilities() as $facility) {
            $facilitiesById[$facility->getId()] = $facility;
        }
        return $facilitiesById;
    }

    /* ---------- Validation and SQL of the doctors ---------- */

    private function findDoctor(int $id): ?Doctor
    {
        $statement = $this->db()->prepare('SELECT * FROM doctor WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : Doctor::fromArray($row);
    }

    /**
     * Doctors for the admin table, optionally filtered by a search text and a specialty.
     * @return list<Doctor>
     */
    private function searchDoctors(string $text, string $specialty): array
    {
        $where = [];
        $params = [];
        if ($text !== '') {
            $like = '%' . addcslashes($text, '%_\\') . '%';
            $where[] = '(first_name LIKE :t1 OR last_name LIKE :t2 OR email LIKE :t3)';
            $params += ['t1' => $like, 't2' => $like, 't3' => $like];
        }
        if (in_array($specialty, Doctor::SPECIALTIES, true)) {
            $where[] = 'specialty = :specialty';
            $params['specialty'] = $specialty;
        }
        $sql = 'SELECT * FROM doctor' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY last_name, first_name';
        $statement = $this->db()->prepare($sql);
        $statement->execute($params);
        return array_map([Doctor::class, 'fromArray'], $statement->fetchAll());
    }

    /**
     * Cleans and checks the fields of the doctor form.
     *
     * @param array<string, mixed> $input usually $_POST
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean data, errors by field]
     */
    private function validate(array $input): array
    {
        $data = [
            'firstName' => trim((string)($input['firstName'] ?? '')),
            'lastName' => trim((string)($input['lastName'] ?? '')),
            'specialty' => (string)($input['specialty'] ?? ''),
            'phone' => trim((string)($input['phone'] ?? '')),
            'email' => trim((string)($input['email'] ?? '')),
            'facilityId' => (int)($input['facilityId'] ?? 0),
        ];
        $errors = [];
        $namePattern = "/^[\p{L}\p{N} '.\-]{2,60}$/u";   // letters, digits, spaces, apostrophes, dots, hyphens

        if (preg_match($namePattern, $data['firstName']) !== 1) {
            $errors['firstName'] = 'Enter a first name (2 to 60 letters).';
        }
        if (preg_match($namePattern, $data['lastName']) !== 1) {
            $errors['lastName'] = 'Enter a last name (2 to 60 letters).';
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
        // A doctor belongs to exactly one EXISTING facility.
        if ($this->findFacility($data['facilityId']) === null) {
            $errors['facilityId'] = 'Choose the facility where this doctor works.';
        }

        return [$data, $errors];
    }

    /** Inserts a doctor (data must come from validate()). Returns the new id. */
    private function insertDoctor(array $data): int
    {
        $statement = $this->db()->prepare(
            'INSERT INTO doctor (first_name, last_name, specialty, phone, email, facility_id)
             VALUES (:first_name, :last_name, :specialty, :phone, :email, :facility_id)'
        );
        $statement->execute($this->toRow($data));
        return (int)$this->db()->lastInsertId();
    }

    /** Updates a doctor (data must come from validate()). */
    private function updateDoctor(int $id, array $data): void
    {
        $statement = $this->db()->prepare(
            'UPDATE doctor SET first_name = :first_name, last_name = :last_name, specialty = :specialty,
                    phone = :phone, email = :email, facility_id = :facility_id
             WHERE id = :id'
        );
        $statement->execute($this->toRow($data) + ['id' => $id]);
    }

    private function deleteDoctor(int $id): void
    {
        $statement = $this->db()->prepare('DELETE FROM doctor WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    /** Converts validated data into the database columns. */
    private function toRow(array $data): array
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
