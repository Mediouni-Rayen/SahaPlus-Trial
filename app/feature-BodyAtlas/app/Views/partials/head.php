<?php require_once __DIR__ . '/../../../ui-kit/helpers.php'; ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="description" content="Saha+ administration">
<title><?= e($title ?? 'Saha+ Admin') ?> | Saha+ Admin</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<?php foreach (['tokens.css', 'base.css', 'background.css', 'components.css'] as $kitStylesheet): ?>
<link rel="stylesheet" href="<?= e(asset('ui-kit/assets/css/' . $kitStylesheet)) ?>">
<?php endforeach; ?>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">

<?php require __DIR__ . '/../../../../shared/app/Views/partials/pulse.php'; ?>
