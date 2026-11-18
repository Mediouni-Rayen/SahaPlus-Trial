<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title ?? 'Don de sang') ?></title>
<link rel="stylesheet" href="<?= shared('css/theme.css') ?>">
<link rel="stylesheet" href="<?= asset('css/presentation.css') ?>">
</head>
<body>
<header>
  <a class="brand" href="#top"><span class="drop"></span><b><span class="g">Don</span> de sang</b></a>
  <nav>
    <a href="#acteurs">Acteurs</a>
    <a href="#modele">Modèle</a>
    <a href="#parcours">Parcours</a>
    <a href="#atouts">Atouts</a>
  </nav>
</header>
<div id="top"></div>
<?= $content ?>
<footer><span class="drop sm"></span> Don de sang · Projet web · Un geste simple, une vie sauvée.</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
