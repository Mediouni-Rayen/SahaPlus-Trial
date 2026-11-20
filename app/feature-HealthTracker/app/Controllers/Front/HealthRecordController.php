<?php

declare(strict_types=1);

final class HealthRecordController extends Controller
{
    private function model(): HealthRecord
    {
        return new HealthRecord();
    }

    public function index(): void
    {
        $this->page = 'health-tracker';
        $this->title = 'Health Records';

        $this->render('front/records', [
            'records' => $this->model()->all(ht_user_id()),
        ]);
    }

    public function form(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $record = $id ? $this->model()->find($id, ht_user_id()) : null;

        $this->page = 'health-tracker';
        $this->title = $id ? 'Edit record' : 'Add health record';

        $this->render('front/record_form', ['record' => $record]);
    }

    public function save(): void
    {
        $this->requirePost('health-records');

        $id = (int) ($_POST['id'] ?? 0);
        $data = [
            'record_type' => ht_post('record_type'),
            'value' => filter_var($_POST['value'] ?? null, FILTER_VALIDATE_FLOAT),
            'unit' => ht_post('unit'),
            'recorded_at' => ht_post('recorded_at'),
            'notes' => ht_post('notes'),
        ];

        if (
            $data['value'] === false || $data['value'] === null || $data['value'] <= 0
            || !$data['record_type'] || !$data['unit'] || !$data['recorded_at']
        ) {
            $this->flash('danger', 'Complete all required fields with a valid positive measurement.');
            ht_redirect('record-form' . ($id ? '&id=' . $id : ''));
        }

        if ($id) {
            $this->model()->update($id, ht_user_id(), $data);
        } else {
            $this->model()->create(ht_user_id(), $data);
        }

        $this->flash('success', 'Health record saved.');
        ht_redirect('health-records');
    }

    public function delete(): void
    {
        $this->requirePost('health-records');
        $this->model()->delete((int) ($_POST['id'] ?? 0), ht_user_id());

        $this->flash('success', 'Record deleted.');
        ht_redirect('health-records');
    }
}
