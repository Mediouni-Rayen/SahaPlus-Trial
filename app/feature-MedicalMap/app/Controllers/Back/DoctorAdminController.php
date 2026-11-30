<?php
declare(strict_types=1);

/** Back Office: manage the doctors (list, add, edit, delete) and moderate the users' proposals. */
final class DoctorAdminController extends Controller
{
    use FacilityQueries;   // the doctor form needs the list of facilities
    use DoctorQueries;

    protected string $page = 'admin-doctors';
    protected string $title = 'Doctors';
    protected array $stylesheets = ['assets/css/admin.css'];

    /** List (doctor JOIN facility), with a search box and specialty / facility / governorate / status filters. */
    public function index(): void
    {
        $filters = [
            'text' => mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100),
            'specialty' => (string)($_GET['specialty'] ?? ''),
            'facilityId' => $this->idFrom($_GET, 'facility'),
            'governorate' => (string)($_GET['governorate'] ?? ''),
            'status' => (string)($_GET['status'] ?? ''),
        ];
        $this->render('back/doctors', [
            'doctors' => $this->searchDoctors($filters),
            'filters' => $filters,
            'specialties' => Doctor::SPECIALTIES,
            'facilities' => $this->searchFacilities(),
            'governorates' => Governorate::names(),
        ]);
    }

    /** Empty form (add) or form filled with an existing doctor (edit, ?id=). */
    public function form(): void
    {
        $id = $this->idFrom($_GET);
        if ($id === 0) {
            // "Add a doctor" from a facility row pre-selects that facility.
            $this->showForm(0, ['facilityId' => $this->idFrom($_GET, 'facility')], [], null);
            return;
        }
        $doctor = $this->findDoctor($id);
        if ($doctor === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }
        $this->showForm($id, $doctor->toFormData(), [], $doctor);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('admin-doctors');
        $id = $this->idFrom($_POST);
        $existing = $id === 0 ? null : $this->findDoctor($id);
        if ($id !== 0 && $existing === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }

        [$data, $errors] = $this->validateDoctor($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->showForm($id, $data, $errors, $existing);
            return;
        }

        $name = 'Dr. ' . $data['firstName'] . ' ' . $data['lastName'];
        if ($existing === null) {
            $this->insertDoctor($data, Status::Approved, null);   // added by an administrator: approved at once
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
        $doctor = $this->findDoctor($this->idFrom($_POST));
        if ($doctor === null) {
            $this->flash('danger', 'This doctor does not exist.');
            $this->redirect('admin-doctors');
        }
        $this->deleteDoctor($doctor->getId());
        $this->flash('success', $doctor->fullName() . ' deleted.');
        $this->redirect('admin-doctors');
    }

    /** Moderation: a pending doctor becomes public (only if the facility is public too). */
    public function approve(): void
    {
        $this->requirePost('admin-doctors');
        $doctor = $this->findDoctor($this->idFrom($_POST));
        if ($doctor === null || $doctor->getStatus() !== Status::Pending) {
            $this->flash('danger', 'Only a doctor waiting for review can be approved.');
            $this->redirect('admin-doctors', ['status' => 'pending']);
        }
        $facility = $this->findFacility($doctor->getFacilityId());
        if ($facility === null || !$facility->isApproved()) {
            $this->flash('danger', 'Approve the facility "' . ($facility?->getName() ?? '?') . '" first.');
            $this->redirect('admin-doctors', ['status' => 'pending']);
        }
        $this->setDoctorStatus($doctor->getId(), Status::Approved);
        $this->flash('success', $doctor->fullName() . ' approved: now visible on the map and in the directory.');
        $this->redirect('admin-doctors', ['status' => 'pending']);
    }

    /** Moderation: a pending doctor is refused, with a reason shown to the author. */
    public function reject(): void
    {
        $this->requirePost('admin-doctors');
        $doctor = $this->findDoctor($this->idFrom($_POST));
        if ($doctor === null || $doctor->getStatus() !== Status::Pending) {
            $this->flash('danger', 'Only a doctor waiting for review can be rejected.');
            $this->redirect('admin-doctors', ['status' => 'pending']);
        }
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (text_length($reason) < rule('rejection_reason_min') || text_length($reason) > rule('rejection_reason_max')) {
            $this->flash('danger', sprintf('Explain the rejection to the author (%d to %d characters).',
                rule('rejection_reason_min'), rule('rejection_reason_max')));
            $this->redirect('admin-doctors', ['status' => 'pending']);
        }
        $this->setDoctorStatus($doctor->getId(), Status::Rejected, $reason);
        $this->flash('success', $doctor->fullName() . ' rejected. The author can correct the proposal and send it again.');
        $this->redirect('admin-doctors', ['status' => 'pending']);
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors, ?Doctor $doctor): void
    {
        $this->title = $id === 0 ? 'Add doctor' : 'Edit doctor';
        $this->render('back/doctor_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'doctor' => $doctor,
            'specialties' => Doctor::SPECIALTIES,
            'facilities' => $this->searchFacilities(['status' => Status::Approved->value]),   // only approved facilities
        ]);
    }
}
