<?php
/**
 * The Saha+ look, loaded LAST in the <head> of every module: theme, heart cursor, heartbeat sound.
 * "../shared/" works everywhere because every module is a folder next to shared/ (app/<module>/index.php).
 * "?v=" changes when the file changes, so browsers never keep an old copy.
 */
$pulseAssets = __DIR__ . '/../../../assets';
?>
<link rel="stylesheet" href="../shared/assets/css/pulse.css?v=<?= (int)@filemtime($pulseAssets . '/css/pulse.css') ?>">
<script src="../shared/assets/js/pulse.js?v=<?= (int)@filemtime($pulseAssets . '/js/pulse.js') ?>" defer></script>
