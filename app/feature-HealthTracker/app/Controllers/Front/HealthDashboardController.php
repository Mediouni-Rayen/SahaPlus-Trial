<?php

declare(strict_types=1);

final class HealthDashboardController extends Controller
{
    public function index(): void
    {
        $userId = ht_user_id();
        $recordModel = new HealthRecord();

        $this->page = 'health-tracker';
        $this->title = 'My Health Dashboard';

        $this->render('front/dashboard', [
            'records' => $recordModel->latest($userId, 5),
            'medications' => (new Medication())->all($userId),
            'goals' => (new HealthGoal())->all($userId),
            'recordCount' => $recordModel->count($userId),
        ]);
    }
}
