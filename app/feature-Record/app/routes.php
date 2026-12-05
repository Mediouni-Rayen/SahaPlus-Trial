<?php
declare(strict_types=1);

/* page key => [Controller, method]. Access rules are checked inside each method. */
return [
    // Front Office (any logged-in user)
    'record' => [RecordController::class, 'index'],
    'record-upload' => [RecordController::class, 'upload'],
    'my-recordings' => [RecordController::class, 'mine'],
    'my-recording' => [RecordController::class, 'show'],
    'my-recording-update' => [RecordController::class, 'update'],
    'my-recording-delete' => [RecordController::class, 'delete'],
    'my-recording-report' => [RecordController::class, 'report'],
    'my-prompts' => [RecordController::class, 'prompts'],
    'my-prompt-save' => [RecordController::class, 'promptSave'],
    'my-prompt-delete' => [RecordController::class, 'promptDelete'],
    'my-care' => [RecordController::class, 'care'],
    'my-followup-save' => [RecordController::class, 'followupSave'],
    'my-followup-delete' => [RecordController::class, 'followupDelete'],
    'my-checkin-save' => [RecordController::class, 'checkinSave'],
    'my-checkin-delete' => [RecordController::class, 'checkinDelete'],
    'my-notifications' => [RecordController::class, 'notifications'],
    'my-notifications-read' => [RecordController::class, 'notificationsRead'],
    'recording-file' => [RecordController::class, 'file'],
    'coming-soon' => [RecordController::class, 'comingSoon'],

    // Back Office (therapists and administrators: permission recordings.review)
    'dashboard' => [ReviewController::class, 'index'],
    'admin-recordings' => [ReviewController::class, 'index'],
    'admin-recordings-export' => [ReviewController::class, 'exportCsv'],
    'admin-recording' => [ReviewController::class, 'show'],
    'admin-recording-reply' => [ReviewController::class, 'reply'],
    'admin-recording-delete' => [ReviewController::class, 'delete'],
    'admin-prompts' => [CareAdminController::class, 'prompts'],
    'admin-prompt-save' => [CareAdminController::class, 'promptSave'],
    'admin-prompt-delete' => [CareAdminController::class, 'promptDelete'],
    'admin-followups' => [CareAdminController::class, 'followups'],
    'admin-followup-save' => [CareAdminController::class, 'followupSave'],
    'admin-followup-delete' => [CareAdminController::class, 'followupDelete'],
    'admin-checkins' => [CareAdminController::class, 'checkins'],
    'admin-checkin-flag' => [CareAdminController::class, 'checkinFlag'],
    'admin-checkin-delete' => [CareAdminController::class, 'checkinDelete'],
    'admin-notifications' => [CareAdminController::class, 'notifications'],
    'admin-send-overdue-sms' => [CareAdminController::class, 'sendOverdueSms'],
];
