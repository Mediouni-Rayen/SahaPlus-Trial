<span class="sp-pill">Face recognition</span>
<h1 class="h2 mt-3">Log in with my face</h1>
<p class="text-muted">Enter your e-mail, then look at the camera. Your image never leaves your browser: only a numeric signature is checked.</p>

<form id="faceLoginForm" action="<?= e(url('face-login')) ?>" novalidate data-validate data-recaptcha="face_login" data-face="login" data-face-shots="<?= (int)$faceShots ?>">
  <?= csrf_field() ?>
  <div class="sp-field">
    <label for="email">E-mail</label>
    <input class="sp-input" id="email" name="email" type="email" autocomplete="email" required maxlength="190" data-rule="email" aria-describedby="email-error">
    <span class="field-error" id="email-error"></span>
  </div>
  <div class="face-box">
    <video id="faceVideo" autoplay muted playsinline aria-label="Camera preview"></video>
    <div class="face-frame" aria-hidden="true"></div>
    <p class="face-status" id="faceStatus" role="status" aria-live="polite">Camera is off.</p>
  </div>
  <button class="sp-button sp-button--primary w-100" type="submit" id="faceSubmit">Start the camera and log in</button>
</form>
<p class="mt-4 mb-0 text-center"><a href="<?= e(url('login')) ?>">← Log in with my password</a></p>
