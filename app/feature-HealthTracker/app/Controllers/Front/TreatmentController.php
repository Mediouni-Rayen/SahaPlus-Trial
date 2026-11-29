<?php

declare(strict_types=1);

final class TreatmentController extends Controller
{
    public function index(): void
    {
        $userId = ht_user_id();

        $this->page = 'health-tracker';
        $this->title = 'Treatment Schedule';

        $this->render('front/treatment_schedule', [
            'medications' => (new Medication())->all($userId),
            'schedules' => (new MedicationSchedule())->all($userId),
            'logs' => (new IntakeLog())->all($userId),
        ]);
    }

    public function saveMedication(): void
    {
        $this->requirePost('treatment-schedule');

        $data = [
            'name' => ht_post('name'),
            'dosage' => ht_post('dosage'),
            'instructions' => ht_post('instructions'),
            'start_date' => ht_post('start_date'),
            'end_date' => ht_post('end_date') ?: null,
            'quantity_remaining' => max(0, (int) ($_POST['quantity_remaining'] ?? 0)),
        ];

        if (!$data['name'] || !$data['dosage'] || !$data['start_date']) {
            $this->flash('danger', 'Medication name, dosage and start date are required.');
            ht_redirect('treatment-schedule');
        }

        (new Medication())->create(ht_user_id(), $data);
        $this->flash('success', 'Medication added.');
        ht_redirect('treatment-schedule');
    }

    public function saveSchedule(): void
    {
        $this->requirePost('treatment-schedule');

        $data = [
            'medication_id' => (int) ($_POST['medication_id'] ?? 0),
            'time_of_day' => ht_post('time_of_day'),
            'frequency' => ht_post('frequency'),
            'days_of_week' => ht_post('days_of_week', 'Daily'),
        ];

        if (!$data['medication_id'] || !$data['time_of_day']) {
            $this->flash('danger', 'Choose a medication and time.');
            ht_redirect('treatment-schedule');
        }

        (new MedicationSchedule())->create(ht_user_id(), $data);
        $this->flash('success', 'Schedule saved.');
        ht_redirect('treatment-schedule');
    }

    public function logIntake(): void
    {
        $this->requirePost('treatment-schedule');

        $status = ht_post('status');
        if (!in_array($status, ['taken', 'skipped'], true)) {
            $status = 'taken';
        }

        (new IntakeLog())->log(
            ht_user_id(),
            (int) ($_POST['medication_id'] ?? 0),
            $status,
            ht_post('notes')
        );

        $this->flash('success', 'Dose activity recorded.');
        ht_redirect('treatment-schedule');
    }

    public function deleteMedication(): void
    {
        $this->requirePost('treatment-schedule');
        (new Medication())->delete((int) ($_POST['id'] ?? 0), ht_user_id());

        $this->flash('success', 'Medication removed.');
        ht_redirect('treatment-schedule');
    }
}
