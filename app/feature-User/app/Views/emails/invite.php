<?php require __DIR__ . '/_layout_top.php'; ?>
<h1 style="font-size:20px;margin:0 0 12px">Hello <?= e($name) ?>,</h1>
<p>An administrator created a Saha+ account for you. To activate it, choose your password with this code:</p>
<p style="font-size:32px;letter-spacing:8px;font-weight:bold;color:#1f4a35;margin:16px 0"><?= e($code) ?></p>
<p>The code expires in <?= e($ttl) ?> minutes (you can ask for a new one on the "Forgot password" page):<br><a href="<?= e($link) ?>" style="color:#1f4a35"><?= e($link) ?></a></p>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
