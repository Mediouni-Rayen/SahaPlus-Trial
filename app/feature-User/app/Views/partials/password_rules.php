<?php /** Live checklist updated by assets/js/validation.js. $for = id of the password input */ ?>
<ul class="password-rules" data-rules-for="<?= e($for) ?>" aria-live="polite">
  <li data-rule="length">At least 8 characters</li>
  <li data-rule="lower">A lowercase letter</li>
  <li data-rule="upper">An uppercase letter</li>
  <li data-rule="digit">A digit</li>
  <li data-rule="symbol">A symbol (! ? @ # …)</li>
</ul>
