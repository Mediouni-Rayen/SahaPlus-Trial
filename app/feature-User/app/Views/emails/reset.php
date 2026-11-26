<?php require __DIR__ . '/_layout_top.php'; ?>
<h1 style="font-size:20px;margin:0 0 12px">Hello <?= e($name) ?>,</h1>
<p>Someone (hopefully you) asked to reset the password of your Saha+ account. Your code:</p>
<p style="font-size:32px;letter-spacing:8px;font-weight:bold;color:#1f4a35;margin:16px 0"><?= e($code) ?></p>
<p>It expires in <?= e($ttl) ?> minutes. Choose your new password here:<br><a href="<?= e($link) ?>" style="color:#1f4a35"><?= e($link) ?></a></p>
<p>If it wasn't you, ignore this e-mail: your password stays the same.</p>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
