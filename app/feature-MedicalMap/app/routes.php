<?php
/*
 * Route table: page key (index.php?page=KEY) => [Controller class, method, who may open it].
 *
 * Who may open it (checked ONCE by index.php, before the controller runs):
 *   'public' – everybody
 *   'user'   – any logged-in Saha+ account (patient, therapist, admin)
 *   'admin'  – administrators only
 * Pages that change data (…-save, …-delete, …-approve, …-reject) also accept POST only + a CSRF token.
 */
return [
    // ---------- Front Office: public ----------
    'map' => [MapController::class, 'index', 'public'],
    'map-data' => [MapController::class, 'data', 'public'],             // JSON read by assets/js/map.js
    'facility' => [MapController::class, 'show', 'public'],             // one facility + its doctors
    'doctors' => [DoctorDirectoryController::class, 'index', 'public'], // doctor directory (doctor JOIN facility)
    'coming-soon' => [MapController::class, 'comingSoon', 'public'],    // target of the shared sidebar links

    // ---------- Front Office: logged-in users (their own proposals) ----------
    'my-proposals' => [ProposalController::class, 'index', 'user'],
    'propose-facility' => [ProposalController::class, 'facilityForm', 'user'],       // new, or edit with ?id=
    'propose-facility-save' => [ProposalController::class, 'facilitySave', 'user'],  // POST
    'propose-facility-delete' => [ProposalController::class, 'facilityDelete', 'user'], // POST
    'propose-doctor' => [ProposalController::class, 'doctorForm', 'user'],
    'propose-doctor-save' => [ProposalController::class, 'doctorSave', 'user'],      // POST
    'propose-doctor-delete' => [ProposalController::class, 'doctorDelete', 'user'],  // POST

    // ---------- Back Office: administrators ----------
    'dashboard' => [DashboardController::class, 'index', 'admin'],     // the shared admin brand links to "dashboard"

    'admin-facilities' => [FacilityAdminController::class, 'index', 'admin'],
    'admin-facility-form' => [FacilityAdminController::class, 'form', 'admin'],         // add (no id) or edit (?id=)
    'admin-facility-save' => [FacilityAdminController::class, 'save', 'admin'],         // POST
    'admin-facility-delete' => [FacilityAdminController::class, 'delete', 'admin'],     // POST
    'admin-facility-approve' => [FacilityAdminController::class, 'approve', 'admin'],   // POST
    'admin-facility-reject' => [FacilityAdminController::class, 'reject', 'admin'],     // POST (+ reason)

    'admin-doctors' => [DoctorAdminController::class, 'index', 'admin'],
    'admin-doctor-form' => [DoctorAdminController::class, 'form', 'admin'],
    'admin-doctor-save' => [DoctorAdminController::class, 'save', 'admin'],
    'admin-doctor-delete' => [DoctorAdminController::class, 'delete', 'admin'],
    'admin-doctor-approve' => [DoctorAdminController::class, 'approve', 'admin'],
    'admin-doctor-reject' => [DoctorAdminController::class, 'reject', 'admin'],
];
