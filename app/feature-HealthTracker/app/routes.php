<?php
declare(strict_types=1);

return [
    'dashboard' => [HealthDashboardController::class, 'index'],
    'health-records' => [HealthRecordController::class, 'index'],
    'record-form' => [HealthRecordController::class, 'form'],
    'record-save' => [HealthRecordController::class, 'save'],
    'record-delete' => [HealthRecordController::class, 'delete'],
    'treatment-schedule' => [TreatmentController::class, 'index'],
    'medication-save' => [TreatmentController::class, 'saveMedication'],
    'schedule-save' => [TreatmentController::class, 'saveSchedule'],
    'intake-log' => [TreatmentController::class, 'logIntake'],
    'medication-delete' => [TreatmentController::class, 'deleteMedication'],
    'admin-health' => [HealthDashboardAdminController::class, 'index'],
    'admin-records' => [HealthRecordAdminController::class, 'index'],
    'admin-treatments' => [TreatmentAdminController::class, 'index'],
];
