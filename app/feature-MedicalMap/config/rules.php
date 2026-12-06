<?php
/*
 * Business rules of the Medical Map that depend on a number.
 * They are written ONCE here and read with rule('key') (app/helpers.php),
 * so the controllers, the views and the documentation always use the same values.
 * docs/business-rules.md lists every rule of the module.
 */
return [
    // Moderation: a user cannot have more than this many proposals waiting for review (anti-spam).
    'max_pending_proposals' => 5,

    // Duplicate detection: a new facility of the SAME type closer than this to an existing one is refused.
    'duplicate_distance_m' => 50,

    // "Near me" search: default radius, and the largest radius a visitor can ask for.
    'near_default_radius_km' => 25,
    'near_max_radius_km' => 200,
    'near_max_results' => 10,

    // Coverage analysis (Back Office dashboard): a governorate whose approved facilities offer fewer
    // different specialties than this is flagged as "under-served".
    'min_specialties_per_governorate' => 4,

    // A rejection must be explained to the author.
    'rejection_reason_min' => 5,
    'rejection_reason_max' => 255,
];
