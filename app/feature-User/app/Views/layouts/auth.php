<?php
/** Layout of the visitor pages (login, register, password): a centered card, no sidebar. */
$shared = __DIR__ . '/../../../../shared/app/Views';
?><!doctype html>
<html lang="en">
<head>
<?php require $shared . '/partials/head.php'; ?>
<?php if (Recaptcha::isEnabled() && !empty($recaptchaAction)): ?>
<script src="https://www.google.com/recaptcha/api.js?render=<?= e(Recaptcha::siteKey()) ?>" async defer></script>
<?php endif; ?>
</head>
<body class="sp-bg auth-body"<?= Recaptcha::isEnabled() && !empty($recaptchaAction) ? ' data-recaptcha-key="' . e(Recaptcha::siteKey()) . '"' : '' ?>>
  <a class="sp-skip-link" href="#authMain">Skip to main content</a>
  <span class="sp-botanical sp-botanical--top" aria-hidden="true"></span>
  <span class="sp-botanical sp-botanical--bottom" aria-hidden="true"></span>
  <main class="auth-shell" id="authMain">
    <a class="auth-brand" href="<?= e(dirname(module_path()) . '/feature-BodyAtlas/index.php') ?>" aria-label="Saha+ home">
      <span class="sp-brand-mark"><img src="<?= e(asset('shared/assets/img/saha-mark.svg')) ?>" alt=""></span>
      <span class="sp-brand-word">Saha<span>+</span></span>
    </a>
    <section class="sp-card auth-card" data-sp-reveal><div class="sp-card__body">
      <?= $content ?>
    </div></section>
    <p class="auth-footer">Educational project · Esprit School of Engineering · <a href="tel:190">Emergency 190</a></p>
  </main>
  <?php if (Recaptcha::isEnabled() && !empty($recaptchaAction)): ?>
  <p class="recaptcha-note">Protected by reCAPTCHA – Google <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Privacy</a> &amp; <a href="https://policies.google.com/terms" target="_blank" rel="noopener">Terms</a>.</p>
  <?php endif; ?>
  <?php require $shared . '/partials/scripts.php'; /* Bootstrap, shared UI + this page's scripts (validation, reCAPTCHA, face) */ ?>
</body>
</html>
