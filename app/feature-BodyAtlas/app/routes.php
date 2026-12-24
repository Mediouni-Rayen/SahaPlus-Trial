<?php
return [
    // Front Office
    'body-atlas' => [BodyAtlasController::class, 'index'],
    'organ' => [BodyAtlasController::class, 'show'],
    'triage-save' => [BodyAtlasController::class, 'saveTriage'],
    'coming-soon' => [BodyAtlasController::class, 'comingSoon'],
    'login' => [AuthController::class, 'login'],
    'register' => [AuthController::class, 'register'],

    // Back Office – Organs (entity 1)
    'admin-organs' => [OrganAdminController::class, 'index'],
    'admin-organ-form' => [OrganAdminController::class, 'form'],
    'admin-organ-save' => [OrganAdminController::class, 'save'],
    'admin-organ-delete' => [OrganAdminController::class, 'delete'],
    'admin-organs-export' => [OrganAdminController::class, 'exportCsv'],

    // Back Office – Symptoms (entity 2, linked to Organ by organ_id FK)
    'admin-symptoms' => [SymptomAdminController::class, 'index'],
    'admin-symptom-form' => [SymptomAdminController::class, 'form'],
    'admin-symptom-save' => [SymptomAdminController::class, 'save'],
    'admin-symptom-delete' => [SymptomAdminController::class, 'delete'],
    'admin-symptoms-export' => [SymptomAdminController::class, 'exportCsv'],

    // Back Office – Users (delegates to feature-User)
    'admin-users' => [UserAdminController::class, 'index'],
];
