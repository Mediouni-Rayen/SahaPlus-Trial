<?php
declare(strict_types=1);

session_start();

/* ---------- Helpers ---------- */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION["csrf"];

/* ---------- Form state ---------- */
$email = "";
$password = "";
$remember = false;
$errors = [];
$notice = null;
$error = null;

/* ---------- Handle the login submit (goes nowhere: no redirect, no session login) ---------- */
if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    $email = trim((string)($_POST["email"] ?? ""));
    $password = (string)($_POST["password"] ?? "");
    $remember = isset($_POST["remember"]);
    $token = $_POST["_csrf"] ?? null;

    if (!is_string($token) || !hash_equals($csrf, $token)) {
        $error = "Your session expired. Please try again.";
    } else {
        if ($email === "") {
            $errors["email"] = "Please enter your email address.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "That email address doesn\u{2019}t look right.";
        }

        if ($password === "") {
            $errors["password"] = "Please enter your password.";
        }

        if ($errors === []) {
            $notice = "Sign-in isn\u{2019}t connected to anything yet.";
            $password = "";
        }
    }
}

$title = "Saha Plus | Your wellness space";
$description = "A little space for your wellbeing. Sign in or create your Saha Plus account.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <link rel="stylesheet" href="assets/css/login.css">
</head>
<body>
<main class="login-shell" id="login-shell">
  <section class="welcome-panel" id="welcome-panel" aria-label="Saha Plus">
    <canvas class="plus-canvas" id="plus-canvas" aria-hidden="true"></canvas>
    <a class="brand" href="#home" aria-label="Saha Plus home"><span class="brand-symbol">+</span> saha<span>plus</span></a>
    <div class="welcome-copy">
      <span class="eyebrow">YOUR WELLNESS, IN BALANCE</span>
      <h1>A healthier you<br>starts <em>here.</em></h1>
      <p>Small steps. Better days. A little more care for the person who matters most: you.</p>
    </div>
    <div class="panel-footer"><span>CARE THAT MOVES WITH YOU</span><span class="footer-mark">S+ / 01</span></div>
  </section>

  <section class="form-panel">
    <div class="form-top"><span class="form-kicker"><span class="status-dot"></span> YOUR WELLNESS SPACE</span><a href="#help">Need help?</a></div>

    <div class="form-content auth-view login-view is-visible" id="login-view" aria-hidden="false">
      <div class="mobile-brand"><span class="brand-symbol">+</span> saha<span>plus</span></div>
      <div class="welcome-note"><span class="note-icon" aria-hidden="true">✳</span><span>A LITTLE SPACE FOR YOU</span><span class="note-rule"></span></div>
      <span class="eyebrow form-eyebrow">WELCOME BACK</span>
      <h2>Feel good<br>about <em>coming back.</em></h2>
      <p class="form-intro">Pick up your wellness journey right where you left it.</p>

      <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
      <?php if ($notice): ?><p class="form-notice" role="status"><?= e($notice) ?></p><?php endif; ?>

      <form method="post" action="index.php" novalidate>
        <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
        <label for="email">Email address <span>REQUIRED</span></label>
        <input id="email" name="email" type="email" placeholder="you@example.com" autocomplete="email" value="<?= e($email) ?>"<?= isset($errors["email"]) ? ' aria-invalid="true"' : "" ?>>
        <?php if (isset($errors["email"])): ?><p class="field-error"><?= e($errors["email"]) ?></p><?php endif; ?>
        <div class="password-label"><label for="password">Password</label><a href="#reset">Forgot password?</a></div>
        <input id="password" name="password" type="password" placeholder="Enter your password" autocomplete="current-password"<?= isset($errors["password"]) ? ' aria-invalid="true"' : "" ?>>
        <?php if (isset($errors["password"])): ?><p class="field-error"><?= e($errors["password"]) ?></p><?php endif; ?>
        <label class="remember"><input type="checkbox" name="remember"<?= $remember ? " checked" : "" ?>><span>Keep me signed in</span></label>
        <button type="submit">Continue to your space <span aria-hidden="true">→</span></button>
      </form>
      <p class="signup">New to Saha Plus? <a href="#signup" data-switch-view="register">Create an account <span aria-hidden="true">↗</span></a></p>
      <div class="privacy-note"><span aria-hidden="true">⌑</span><span>Your health journey is personal. Your information stays private.</span></div>
    </div>

    <div class="form-content auth-view register-view is-hidden" id="register-view" aria-hidden="true">
      <div class="mobile-brand"><span class="brand-symbol">+</span> saha<span>plus</span></div>
      <div class="welcome-note"><span class="note-icon" aria-hidden="true">✳</span><span>BEGIN WITH ONE SMALL STEP</span><span class="note-rule"></span></div>
      <span class="eyebrow form-eyebrow">CREATE YOUR ACCOUNT</span>
      <h2>Make room<br>for <em>feeling better.</em></h2>
      <p class="form-intro">A little care, made personal. Start your Saha Plus journey today.</p>
      <form id="register-form">
        <label for="name">Your name</label>
        <input id="name" name="name" type="text" placeholder="How should we call you?" autocomplete="name">
        <label for="register-email" class="register-field-label">Email address</label>
        <input id="register-email" name="email" type="email" placeholder="you@example.com" autocomplete="email">
        <div class="password-label register-field-label"><label for="register-password">Create a password</label></div>
        <input id="register-password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password">
        <button type="submit">Create my account <span aria-hidden="true">→</span></button>
      </form>
      <p class="signup">Already have an account? <a href="#login" data-switch-view="login">Sign in <span aria-hidden="true">↗</span></a></p>
      <div class="privacy-note"><span aria-hidden="true">⌑</span><span>Your information is private and always treated with care.</span></div>
    </div>

    <div class="form-footer"><span>© 2025 SAHA PLUS</span><a href="#privacy">PRIVACY &amp; TERMS</a></div>
  </section>
</main>
<script src="assets/js/login.js" defer></script>
</body>
</html>
