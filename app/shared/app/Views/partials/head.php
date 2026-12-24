<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/svg+xml" href="<?= htmlspecialchars(asset('shared/assets/img/saha-mark.svg'), ENT_QUOTES, 'UTF-8') ?>">
<meta name="theme-color" content="#f3f6fc">
<title><?= htmlspecialchars($title ?? 'Saha+', ENT_QUOTES, 'UTF-8') ?> | Saha+</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<?php foreach (['tokens.css', 'base.css', 'background.css', 'shell.css', 'sidebar.css', 'components.css', 'animations.css'] as $kitStylesheet): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset('shared/assets/css/' . $kitStylesheet), ENT_QUOTES, 'UTF-8') ?>">
<?php endforeach; ?>
<?php foreach (($stylesheets ?? []) as $stylesheet): ?>
<link rel="stylesheet" href="<?= htmlspecialchars(asset($stylesheet), ENT_QUOTES, 'UTF-8') ?>">
<?php endforeach; ?>

<?php require __DIR__ . '/pulse.php'; ?>
