<?php
declare(strict_types=1);

/**
 * Front Office: a logged-in user proposes facilities and doctors (full CRUD on HIS OWN proposals).
 *
 * Business rules applied here:
 *   - a proposal starts as PENDING and becomes public only after an administrator approves it;
 *   - a user sees, edits and deletes only his own proposals, and only while they are not approved;
 *   - correcting a REJECTED proposal sends it back for review (PENDING);
 *   - a user cannot have more than rule('max_pending_proposals') proposals waiting for review;
 *   - plus every rule of a facility / doctor (validateFacility(), validateDoctor()).
 * index.php lets only logged-in users reach these pages (route access 'user').
 */
final class ProposalController extends Controller
{
    use FacilityQueries;
    use DoctorQueries;

    protected string $layout = 'layout_front';
    protected string $page = 'health-map';
    protected string $title = 'My proposals';
    protected array $stylesheets = ['assets/css/map.css'];

    /** "My proposals": the facilities and doctors proposed by the logged-in user, with their status. */
    public function index(): void
    {
        $userId = $this->userId();
        $this->render('front/my_proposals', [
            'facilities' => $this->searchFacilities(['submittedBy' => $userId]),
            'doctors' => $this->searchDoctors(['submittedBy' => $userId]),
            'pendingCount' => $this->pendingCount($userId),
            'maxPending' => (int)rule('max_pending_proposals'),
        ]);
    }

    /* ==================== Facilities ==================== */

    public function facilityForm(): void
    {
        $id = $this->idFrom($_GET);
        $facility = $id === 0 ? null : $this->ownEditableFacility($id);
        $this->showFacilityForm($id, $facility?->toFormData() ?? [], [], $facility);
    }

    public function facilitySave(): void
    {
        $this->requirePost('my-proposals');
        $id = $this->idFrom($_POST);
        $facility = $id === 0 ? null : $this->ownEditableFacility($id);

        // A new proposal, or a rejected one sent again, adds one more proposal waiting for review.
        if (($facility === null || $facility->getStatus() === Status::Rejected) && !$this->canSubmitAnother()) {
            $this->redirect('my-proposals');
        }

        [$data, $errors] = $this->validateFacility($_POST, $id);
        $data['isDemo'] = false;                       // a user cannot mark his proposal as demonstration data
        if ($errors !== []) {
            http_response_code(422);
            $this->showFacilityForm($id, $data, $errors, $facility);
            return;
        }

        if ($facility === null) {
            $this->insertFacility($data, Status::Pending, $this->userId());
            $this->flash('success', 'Thank you! "' . $data['name'] . '" was sent for review. It will appear on the map once an administrator approves it.');
        } else {
            $this->updateFacility($id, $data, Status::Pending);
            $this->flash('success', '"' . $data['name'] . '" was updated and sent for review again.');
        }
        $this->redirect('my-proposals');
    }

    public function facilityDelete(): void
    {
        $this->requirePost('my-proposals');
        $facility = $this->ownEditableFacility($this->idFrom($_POST));
        if ($facility->getDoctorCount() > 0) {
            $this->flash('danger', '"' . $facility->getName() . '" has doctors: it cannot be deleted.');
            $this->redirect('my-proposals');
        }
        $this->deleteFacility($facility->getId());
        $this->flash('success', 'Your proposal "' . $facility->getName() . '" was deleted.');
        $this->redirect('my-proposals');
    }

    /* ==================== Doctors ==================== */

    public function doctorForm(): void
    {
        $id = $this->idFrom($_GET);
        $doctor = $id === 0 ? null : $this->ownEditableDoctor($id);
        $values = $doctor?->toFormData() ?? ['facilityId' => $this->idFrom($_GET, 'facility')];
        $this->showDoctorForm($id, $values, [], $doctor);
    }

    public function doctorSave(): void
    {
        $this->requirePost('my-proposals');
        $id = $this->idFrom($_POST);
        $doctor = $id === 0 ? null : $this->ownEditableDoctor($id);

        if (($doctor === null || $doctor->getStatus() === Status::Rejected) && !$this->canSubmitAnother()) {
            $this->redirect('my-proposals');
        }

        [$data, $errors] = $this->validateDoctor($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->showDoctorForm($id, $data, $errors, $doctor);
            return;
        }

        $name = 'Dr. ' . $data['firstName'] . ' ' . $data['lastName'];
        if ($doctor === null) {
            $this->insertDoctor($data, Status::Pending, $this->userId());
            $this->flash('success', 'Thank you! ' . $name . ' was sent for review.');
        } else {
            $this->updateDoctor($id, $data, Status::Pending);
            $this->flash('success', $name . ' was updated and sent for review again.');
        }
        $this->redirect('my-proposals');
    }

    public function doctorDelete(): void
    {
        $this->requirePost('my-proposals');
        $doctor = $this->ownEditableDoctor($this->idFrom($_POST));
        $this->deleteDoctor($doctor->getId());
        $this->flash('success', 'Your proposal ' . $doctor->fullName() . ' was deleted.');
        $this->redirect('my-proposals');
    }

    /* ==================== Business rules shared by both entities ==================== */

    /** id of the logged-in user (index.php already refused visitors for these pages). */
    private function userId(): int
    {
        return (int)($this->currentUser()['id'] ?? 0);
    }

    /** Proposals of this user waiting for review (facilities + doctors). */
    private function pendingCount(int $userId): int
    {
        $statement = $this->db()->prepare(
            "SELECT (SELECT COUNT(*) FROM facility WHERE submitted_by = :u1 AND status = 'pending')
                  + (SELECT COUNT(*) FROM doctor WHERE submitted_by = :u2 AND status = 'pending')"
        );
        $statement->execute(['u1' => $userId, 'u2' => $userId]);
        return (int)$statement->fetchColumn();
    }

    /** Anti-spam rule: at most N proposals waiting for review per user. Sets the message when refused. */
    private function canSubmitAnother(): bool
    {
        $max = (int)rule('max_pending_proposals');
        if ($this->pendingCount($this->userId()) >= $max) {
            $this->flash('danger', 'You already have ' . $max . ' proposals waiting for review. Please wait until an administrator reviews them.');
            return false;
        }
        return true;
    }

    /** The facility, only if it belongs to the user and is not approved yet; otherwise back to the list. */
    private function ownEditableFacility(int $id): Facility
    {
        $facility = $this->findFacility($id);
        if ($facility === null || $facility->getSubmittedBy() !== $this->userId()) {
            $this->flash('danger', 'This proposal does not exist or is not yours.');
            $this->redirect('my-proposals');
        }
        if (!$facility->getStatus()->isEditableByAuthor()) {
            $this->flash('warning', '"' . $facility->getName() . '" is approved: only an administrator can change it now.');
            $this->redirect('my-proposals');
        }
        return $facility;
    }

    private function ownEditableDoctor(int $id): Doctor
    {
        $doctor = $this->findDoctor($id);
        if ($doctor === null || $doctor->getSubmittedBy() !== $this->userId()) {
            $this->flash('danger', 'This proposal does not exist or is not yours.');
            $this->redirect('my-proposals');
        }
        if (!$doctor->getStatus()->isEditableByAuthor()) {
            $this->flash('warning', $doctor->fullName() . ' is approved: only an administrator can change it now.');
            $this->redirect('my-proposals');
        }
        return $doctor;
    }

    /* ==================== Forms ==================== */

    private function showFacilityForm(int $id, array $values, array $errors, ?Facility $facility): void
    {
        $this->title = $id === 0 ? 'Propose a facility' : 'Edit my proposal';
        $this->externalStylesheets = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
        $this->externalScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'];
        $this->scripts[] = 'assets/js/location-picker.js';
        $this->render('front/proposal_facility_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'facility' => $facility,
            'types' => Facility::TYPES,
            'governorates' => Governorate::names(),
            'pickerConfig' => location_picker_config(),
        ]);
    }

    private function showDoctorForm(int $id, array $values, array $errors, ?Doctor $doctor): void
    {
        $this->title = $id === 0 ? 'Propose a doctor' : 'Edit my proposal';
        $this->render('front/proposal_doctor_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'doctor' => $doctor,
            'specialties' => Doctor::SPECIALTIES,
            'facilities' => $this->searchFacilities(['publicOnly' => true]),   // only approved facilities
        ]);
    }
}
