<?php
declare(strict_types=1);

/* page key => [Controller, method]. Access rules are checked inside each method. */
return [
    // Front Office (any logged-in user)
    'record' => [RecordController::class, 'index'],               // the recorder
    'record-upload' => [RecordController::class, 'upload'],       // POST (fetch): send a session to a therapist
    'my-recordings' => [RecordController::class, 'mine'],         // my sent sessions
    'my-recording' => [RecordController::class, 'show'],          // one of my sessions + therapist reply
    'my-recording-delete' => [RecordController::class, 'delete'], // POST
    'recording-file' => [RecordController::class, 'file'],        // the audio/video file (owner, therapist, admin)
    'coming-soon' => [RecordController::class, 'comingSoon'],     // links of the shared sidebar

    // Back Office (therapists and administrators: permission recordings.review)
    'dashboard' => [ReviewController::class, 'index'],
    'admin-recordings' => [ReviewController::class, 'index'],
    'admin-recording' => [ReviewController::class, 'show'],
    'admin-recording-reply' => [ReviewController::class, 'reply'],    // POST
    'admin-recording-delete' => [ReviewController::class, 'delete'],  // POST, administrators only
];
