<?php
declare(strict_types=1);

/** Back Office: CRUD of the specialties (list, add, edit, delete). */
final class SpecialtyAdminController extends Controller
{
    use SpecialtyQueries;
    use FacilityQueries;   // the facilities that offer a specialty

    protected string $page = 'admin-specialties';
    protected string $title = 'Specialties';
    protected array $stylesheets = ['assets/css/admin.css'];

    /** List, with a search box and a category filter (index.php?page=admin-specialties&q=...&category=...). */
    public function index(): void
    {
        $search = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $category = (string)($_GET['category'] ?? '');
        $this->render('back/specialties', [
            // LEFT JOIN facility_specialty: each specialty with the number of facilities that offer it
            'specialties' => $this->searchSpecialties(['text' => $search, 'category' => $category]),
            'search' => $search,
            'category' => $category,
        ]);
    }

    /** Empty form (add) or form filled with an existing specialty (edit, ?id=). */
    public function form(): void
    {
        $id = $this->idFrom($_GET);
        if ($id === 0) {
            $this->showForm(0, [], [], null);
            return;
        }
        $specialty = $this->findSpecialty($id);
        if ($specialty === null) {
            $this->flash('danger', 'This specialty does not exist.');
            $this->redirect('admin-specialties');
        }
        $this->showForm($id, $specialty->toFormData(), [], $specialty);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('admin-specialties');
        $id = $this->idFrom($_POST);
        $existing = $id === 0 ? null : $this->findSpecialty($id);
        if ($id !== 0 && $existing === null) {
            $this->flash('danger', 'This specialty does not exist.');
            $this->redirect('admin-specialties');
        }

        [$data, $errors] = $this->validateSpecialty($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);              // invalid form: show it again with the messages
            $this->showForm($id, $data, $errors, $existing);
            return;
        }

        if ($existing === null) {
            $this->insertSpecialty($data);
            $this->flash('success', 'Specialty "' . $data['name'] . '" added.');
        } else {
            $this->updateSpecialty($id, $data);
            $this->flash('success', 'Specialty "' . $data['name'] . '" updated.');
        }
        $this->redirect('admin-specialties');
    }

    /** Deletes a specialty, only if no facility offers it. */
    public function delete(): void
    {
        $this->requirePost('admin-specialties');
        $specialty = $this->findSpecialty($this->idFrom($_POST));
        if ($specialty === null) {
            $this->flash('danger', 'This specialty does not exist.');
            $this->redirect('admin-specialties');
        }

        // Simple business rule: a specialty still offered by facilities cannot be deleted
        // (the database refuses it too: FOREIGN KEY ... ON DELETE RESTRICT).
        if ($specialty->getFacilityCount() > 0) {
            $this->flash('danger', '"' . $specialty->getName() . '" is offered by ' . $specialty->getFacilityCount()
                . ' facility(ies). Remove it from these facilities before deleting it.');
            $this->redirect('admin-specialties');
        }

        $this->deleteSpecialty($specialty->getId());
        $this->flash('success', 'Specialty "' . $specialty->getName() . '" deleted.');
        $this->redirect('admin-specialties');
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors, ?Specialty $specialty): void
    {
        $this->title = $id === 0 ? 'Add specialty' : 'Edit specialty';
        $this->render('back/specialty_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'specialty' => $specialty,
            // when editing: the facilities that offer it (facility JOIN facility_specialty)
            'facilities' => $specialty !== null ? $this->searchFacilities(['specialtyId' => $specialty->getId()]) : [],
        ]);
    }
}
