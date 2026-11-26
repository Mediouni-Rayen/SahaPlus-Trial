<?php require __DIR__ . '/_layout_top.php'; ?>
<h1 style="font-size:20px;margin:0 0 12px">Hello <?= e($name) ?>,</h1>
<p>The password of your Saha+ account was changed on <?= date('d/m/Y \a\t H:i') ?>.</p>
<p>If it wasn't you, reset your password immediately:<br><a href="<?= e($link) ?>" style="color:#1f4a35"><?= e($link) ?></a></p>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
