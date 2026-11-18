<?php $role = $role ?? 'visitor'; $presUrl = '../feature-Presentation/index.php'; ?>
<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($title ?? "Don de sang") ?></title>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link rel="stylesheet" href="<?= asset("css/app.css") ?>"></head><body>
<header><a class="brand" href="<?= e($presUrl) ?>" title="Retour à la présentation">🩸 Don de sang</a>
<nav class="roles">
  <a href="<?= url("home") ?>" class="<?= $role === 'visitor' ? 'on' : '' ?>">Visiteur</a>
  <a href="<?= url("book") ?>" class="<?= $role === 'patient' ? 'on' : '' ?>">Patient</a>
  <a href="<?= url("admin") ?>" class="<?= $role === 'admin' ? 'on' : '' ?>">Admin</a>
  <?php if (!empty($_SESSION['admin'])): ?><a href="<?= url("logout") ?>" class="out">Déconnexion</a><?php endif; ?>
</nav></header>
<main><?php if (!empty($_SESSION["flash"])): [$m,$t]=$_SESSION["flash"]; unset($_SESSION["flash"]); ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endif; ?>
<?= $content ?></main><script src="<?= asset("js/app.js") ?>"></script></body></html>
