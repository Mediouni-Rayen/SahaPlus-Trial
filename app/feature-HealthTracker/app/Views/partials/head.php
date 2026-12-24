<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1f396b">
    <title><?= ht_e($title ?? 'Health Tracker') ?> · Saha+</title>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= ht_e(asset('assets/css/health-tracker.css')) ?>">
<?php require __DIR__ . '/../../../../shared/app/Views/partials/pulse.php'; ?>
</head>
