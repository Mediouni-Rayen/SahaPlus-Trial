<?php
declare(strict_types=1);

/** Back Office: CRUD of the facilities (with the specialties they offer) and moderation of the users' proposals. */
final class FacilityAdminController extends Controller
{
    use FacilityQueries;
    use SpecialtyQueries;   // the list of specialties for the checkboxes and the filter

    protected string $page = 'admin-facilities';
    protected string $title = 'Facilities';
    protected array $stylesheets = ['assets/css/admin.css'];
    protected array $scripts = ['assets/js/forms.js'];

    /** List, with a search box and type / status filters (index.php?page=admin-facilities&q=...&type=...&status=...). */
    public function index(): void
    {
        $search = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 100);
        $type = (string)($_GET['type'] ?? '');
        $status = (string)($_GET['status'] ?? '');

        $specialtyId = $this->idFrom($_GET, 'specialty');

        $this->render('back/facilities', [
            // each facility comes with the names of its specialties (many-to-many join)
            'facilities' => $this->searchFacilities([
                'text' => $search, 'type' => $type, 'status' => $status, 'specialtyId' => $specialtyId, 'withSpecialties' => true,
            ]),
            'specialties' => $this->searchSpecialties(),
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'specialtyId' => $specialtyId,
        ]);
    }

    /** Empty form (add) or form filled with an existing facility (edit, ?id=). */
    public function form(): void
    {
        $id = $this->idFrom($_GET);
        if ($id === 0) {
            // Default values of a new facility: flagged as demonstration data until it is verified.
            $this->showForm(0, ['isDemo' => true], [], null);
            return;
        }
        $facility = $this->findFacility($id);
        if ($facility === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }
        $this->showForm($id, $facility->toFormData(), [], $facility);
    }

    /** Receives the form: validates, then inserts or updates. */
    public function save(): void
    {
        $this->requirePost('admin-facilities');
        $id = $this->idFrom($_POST);
        $existing = $id === 0 ? null : $this->findFacility($id);
        if ($id !== 0 && $existing === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }

        [$data, $errors] = $this->validateFacility($_POST, $id);
        if ($errors !== []) {
            http_response_code(422);              // invalid form: show it again with the messages
            $this->showForm($id, $data, $errors, $existing);
            return;
        }

        if ($existing === null) {
            // A facility added by an administrator is approved immediately.
            $this->insertFacility($data, Status::Approved, null);
            $this->flash('success', 'Facility "' . $data['name'] . '" added.');
        } else {
            $this->updateFacility($id, $data);
            $this->flash('success', 'Facility "' . $data['name'] . '" updated.');
        }
        $this->redirect('admin-facilities');
    }

    /** Deletes a facility (its links to the specialties are deleted by the database: ON DELETE CASCADE). */
    public function delete(): void
    {
        $this->requirePost('admin-facilities');
        $facility = $this->findFacility($this->idFrom($_POST));
        if ($facility === null) {
            $this->flash('danger', 'This facility does not exist.');
            $this->redirect('admin-facilities');
        }

        // Business rule: the LAST public emergency service of a governorate cannot be deleted
        // (the people of that governorate would have no emergency service on the map).
        if ($facility->isApproved() && $facility->hasEmergency()
            && $this->otherEmergencyFacilitiesIn($facility->getGovernorate(), $facility->getId()) === 0) {
            $this->flash('danger', '"' . $facility->getName() . '" is the only emergency service of '
                . $facility->getGovernorate() . ': add another one before deleting it.');
            $this->redirect('admin-facilities');
        }

        $this->deleteFacility($facility->getId());
        $this->flash('success', 'Facility "' . $facility->getName() . '" deleted.');
        $this->redirect('admin-facilities');
    }

    /** Moderation: a pending proposal becomes public. */
    public function approve(): void
    {
        $this->requirePost('admin-facilities');
        $facility = $this->findFacility($this->idFrom($_POST));
        if ($facility === null || $facility->getStatus() !== Status::Pending) {
            $this->flash('danger', 'Only a facility waiting for review can be approved.');
            $this->redirect('admin-facilities', ['status' => 'pending']);
        }
        $this->setFacilityStatus($facility->getId(), Status::Approved);
        $this->flash('success', '"' . $facility->getName() . '" approved: it is now on the public map.');
        $this->redirect('admin-facilities', ['status' => 'pending']);
    }

    /** Moderation: a pending proposal is refused, with a reason shown to its author. */
    public function reject(): void
    {
        $this->requirePost('admin-facilities');
        $facility = $this->findFacility($this->idFrom($_POST));
        if ($facility === null || $facility->getStatus() !== Status::Pending) {
            $this->flash('danger', 'Only a facility waiting for review can be rejected.');
            $this->redirect('admin-facilities', ['status' => 'pending']);
        }
        $reason = trim((string)($_POST['reason'] ?? ''));
        if (text_length($reason) < rule('rejection_reason_min') || text_length($reason) > rule('rejection_reason_max')) {
            $this->flash('danger', sprintf('Explain the rejection to the author (%d to %d characters).',
                rule('rejection_reason_min'), rule('rejection_reason_max')));
            $this->redirect('admin-facilities', ['status' => 'pending']);
        }
        $this->setFacilityStatus($facility->getId(), Status::Rejected, $reason);
        $this->flash('success', '"' . $facility->getName() . '" rejected. Its author can correct it and send it again.');
        $this->redirect('admin-facilities', ['status' => 'pending']);
    }

    /** @param array<string, mixed> $values @param array<string, string> $errors */
    private function showForm(int $id, array $values, array $errors, ?Facility $facility): void
    {
        $this->title = $id === 0 ? 'Add facility' : 'Edit facility';
        // The form contains a small Leaflet map to choose the location.
        $this->externalStylesheets = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
        $this->externalScripts = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js'];
        $this->scripts[] = 'assets/js/location-picker.js';

        $this->render('back/facility_form', [
            'id' => $id,
            'values' => $values,
            'errors' => $errors,
            'facility' => $facility,
            'types' => Facility::TYPES,
            'governorates' => Governorate::names(),
            'specialties' => $this->searchSpecialties(),   // the checkboxes "specialties offered"
            'pickerConfig' => location_picker_config(),
        ]);
    }
}
