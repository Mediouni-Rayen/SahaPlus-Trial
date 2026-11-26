<?php /** @var User $user */ $tab = 'face-enroll'; ?>
<div class="container-fluid px-3 px-lg-5 py-4 py-lg-5">
  <header class="sp-page-header" data-sp-reveal><div class="sp-page-header__copy"><h1>Face login</h1>
    <p>Log in by looking at your camera. Only a numeric signature of your face is stored – never a photo.</p></div></header>
  <?php require __DIR__ . '/../../partials/account_nav.php'; ?>
  <div class="row g-4 mt-1">
    <div class="col-lg-7">
      <section class="sp-card" data-sp-reveal><div class="sp-card__body">
        <h2 class="h4"><?= $user->hasFace() ? 'Update my face' : 'Register my face' ?></h2>
        <p class="text-muted">Be alone in front of the camera, in good light, and hold still. We take <?= (int)$faceShots ?> captures and keep their average.</p>
        <form method="post" action="<?= e(url('face-enroll')) ?>" data-face="enroll" data-face-shots="<?= (int)$faceShots ?>" id="faceEnrollForm">
          <?= csrf_field() ?><input type="hidden" name="descriptors" id="faceDescriptor">
          <div class="face-box"><video id="faceVideo" autoplay muted playsinline aria-label="Camera preview"></video><div class="face-frame" aria-hidden="true"></div>
            <p class="face-status" id="faceStatus" role="status" aria-live="polite">Camera is off.</p></div>
          <button class="sp-button sp-button--primary" type="submit" id="faceSubmit">Start the camera and register</button>
        </form>
      </div></section>
    </div>
    <div class="col-lg-5">
      <section class="sp-card" data-sp-reveal><div class="sp-card__body">
        <h2 class="h5">Status</h2>
        <?php if ($user->hasFace()): ?>
          <p><span class="sp-badge sp-badge--info">Enabled</span> since <?= e(format_date($user->getFaceEnrolledAt(), true)) ?></p>
          <form method="post" action="<?= e(url('face-remove')) ?>" data-confirm="Delete your face data and disable face login?"><?= csrf_field() ?>
            <button class="sp-button sp-button--danger" type="submit">Disable face login</button></form>
        <?php else: ?><p><span class="sp-badge sp-badge--neutral">Disabled</span></p><?php endif; ?>
        <hr><p class="small text-muted mb-0">Face login is a convenience: your password still works. A photo of you could fool a simple camera check, so keep face login for personal devices.</p>
      </div></section>
    </div>
  </div>
</div>
