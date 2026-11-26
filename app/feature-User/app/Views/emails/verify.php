<?php require __DIR__ . '/_layout_top.php'; ?>
<h1 style="font-size:20px;margin:0 0 12px">Welcome <?= e($name) ?>!</h1>
<p>Here is your code to confirm your e-mail address:</p>
<p style="font-size:32px;letter-spacing:8px;font-weight:bold;color:#1f4a35;margin:16px 0"><?= e($code) ?></p>
<p>It expires in <?= e($ttl) ?> minutes. Enter it on the confirmation page:<br><a href="<?= e($link) ?>" style="color:#1f4a35"><?= e($link) ?></a></p>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
