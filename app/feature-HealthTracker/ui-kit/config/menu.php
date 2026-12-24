<?php
/*
 * Main Saha+ navigation, the same in every module.
 * Each module lives in its own folder next to shared/ (app/<folder>/), so every link goes up one
 * level ("../") then into the module's own entry page. It works from any module and from shared/.
 * The modules that keep their own copy (ui-kit/config/menu.php) use exactly this list.
 */
return [
    ['key' => 'home', 'label' => 'Home', 'icon' => 'home', 'url' => '../shared/index.php', 'section' => 'Explore'],
    ['key' => 'body-atlas', 'label' => 'Body Atlas', 'icon' => 'atlas', 'url' => '../feature-BodyAtlas/index.php?page=body-atlas', 'section' => 'Explore'],
    ['key' => 'health-tracker', 'label' => 'Health Tracker', 'icon' => 'heart', 'url' => '../feature-HealthTracker/index.php?page=dashboard', 'section' => 'Care'],
    ['key' => 'health-map', 'label' => 'Health Map', 'icon' => 'map', 'url' => '../feature-MedicalMap/index.php?page=map', 'section' => 'Care'],
    ['key' => 'blood-donation', 'label' => 'Blood Donation', 'icon' => 'drop', 'url' => '../feature-Sang/index.php', 'section' => 'Care'],
    ['key' => 'mental-health', 'label' => 'SafeSpace', 'icon' => 'mind', 'url' => '../feature-Record/index.php?page=record', 'section' => 'Support'],
    ['key' => 'health-guide', 'label' => 'AI Assistant', 'icon' => 'leaf', 'url' => '../feature-AI/index.php?page=assistant', 'section' => 'Support'],
];
