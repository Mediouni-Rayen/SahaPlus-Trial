<?php
/**
 * The recorder (SafeSpace page). Recording and expression analysis happen in the browser (assets/js/record.js);
 * nothing leaves the computer until the patient presses "Send to therapist".
 * @var array<int, string> $therapists @var list<ReflectionPrompt> $prompts
 * @var int $myCount @var int $maxSeconds @var int $maxBytes @var string $csrf
 */
$preselectedPromptId = (int)($_GET['prompt_id'] ?? 0);
$preselectedPrompt = null;
foreach ($prompts as $p) {
    if ($p->getId() === $preselectedPromptId) {
        $preselectedPrompt = $p;
        break;
    }
}
?>
<section class="ss-recorder" id="recorder"
         data-upload-url="<?= e(base_url('index.php?page=record-upload')) ?>"
         data-csrf="<?= e($csrf) ?>"
         data-max-seconds="<?= (int)$maxSeconds ?>"
         data-max-bytes="<?= (int)$maxBytes ?>"
         data-model-url="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model">
  <header class="sp-page-header mb-4" data-sp-reveal>
    <div class="sp-page-header__copy">
      <p class="sp-eyebrow">Mental Health SafeSpace</p>
      <h1>Record a session</h1>
      <p>Record a session of up to <?= intdiv($maxSeconds, 60) ?> minutes (stop whenever you want). Your facial expressions are analysed
        <b>in your browser</b> to give a mood overview. Nothing is sent until you choose to share it with a therapist.</p>
    </div>
    <?php if ($myCount > 0): ?><a class="sp-button sp-button--soft" href="<?= e(base_url('index.php?page=my-recordings')) ?>">My sessions (<?= (int)$myCount ?>)</a><?php endif; ?>
  </header>

  <div class="sp-card" data-sp-reveal><div class="sp-card__body">
    <!-- Step 1: choose mode -->
    <fieldset class="modes" id="modes">
      <legend class="visually-hidden">Recording mode</legend>
      <label class="ss-mode-card is-selected">
        <input type="radio" name="mode" value="video" checked>
        <span class="ss-mode-card__icon" aria-hidden="true">🎥</span>
        <span class="ss-mode-card__copy">
          <strong>Video</strong>
          <small>Camera + live facial expressions</small>
        </span>
      </label>
      <label class="ss-mode-card">
        <input type="radio" name="mode" value="blur">
        <span class="ss-mode-card__icon" aria-hidden="true">🌫️</span>
        <span class="ss-mode-card__copy">
          <strong>Blurred video</strong>
          <small>Softens your face for privacy</small>
        </span>
      </label>
      <label class="ss-mode-card">
        <input type="radio" name="mode" value="voice">
        <span class="ss-mode-card__icon" aria-hidden="true">🎙️</span>
        <span class="ss-mode-card__copy">
          <strong>Voice only</strong>
          <small>Audio saved; camera stays local</small>
        </span>
      </label>
    </fieldset>

    <div id="blurControls" class="ss-blur-control hidden">
      <label for="blurRadius"><strong>Privacy blur strength</strong></label>
      <input id="blurRadius" type="range" min="6" max="26" step="2" value="14">
      <span id="blurLevel" class="ss-blur-control__badge">Medium (14px)</span>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
      <label class="prompt-label mb-0" for="prompt">Reflection prompt (optional)</label>
      <a class="small text-decoration-underline" href="<?= e(base_url('index.php?page=my-prompts')) ?>">Browse &amp; create prompts</a>
    </div>
    <input type="hidden" id="prompt_id" value="<?= $preselectedPrompt !== null ? (int)$preselectedPrompt->getId() : '' ?>">
    <input id="prompt" class="sp-input mt-1 mb-1" type="text" maxlength="200"
           value="<?= e($preselectedPrompt !== null ? $preselectedPrompt->getQuestion() : '') ?>"
           placeholder="e.g. How was your week?" aria-describedby="prompt-error">
    <span class="field-error" id="prompt-error"></span>
    <div class="ss-prompt-chips" aria-label="Guided prompt ideas">
      <?php foreach ($prompts as $idea): ?>
        <button type="button"
                class="ss-chip<?= $preselectedPrompt !== null && $preselectedPrompt->getId() === $idea->getId() ? ' is-active' : '' ?>"
                data-prompt-chip="<?= e($idea->getQuestion()) ?>"
                data-prompt-id="<?= (int)$idea->getId() ?>"
                data-prompt-mode="<?= e($idea->getRecommendedMode()) ?>"
                title="<?= e($idea->getCategoryLabel() . ' · ' . $idea->getModeLabel()) ?>">
          <?= e($idea->getTitle()) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Camera stage -->
    <div class="stage" id="stage">
      <span class="ss-stage-badge">🔒 Analysed locally</span>
      <video id="video" autoplay muted playsinline></video>
      <canvas id="blurCanvas" class="hidden"></canvas>
      <div id="voiceOverlay" class="hidden">
        <div class="ss-voice-ring" aria-hidden="true">🎙️</div>
        <strong>Voice-only mode</strong>
        <canvas id="voiceWave" width="340" height="54" aria-hidden="true"></canvas>
        <small>Your voice is recorded; your camera is analysed locally and never saved.</small>
      </div>
      <div id="breathOverlay" class="ss-breath-overlay hidden" aria-live="polite">
        <div id="breathCircle" class="ss-breath-circle">Inhale</div>
        <p id="breathHint" class="mb-0">Breathe in slowly… (4s)</p>
        <button type="button" id="breathCancelBtn" class="sp-button sp-button--soft">Skip</button>
      </div>
      <div id="timer">00:00</div>
    </div>

    <div class="live" id="live" aria-live="polite">Status: <span id="status">Loading models…</span></div>

    <div class="buttons">
      <button type="button" id="startBtn" class="sp-button sp-button--primary" disabled>● Start recording</button>
      <button type="button" id="stopBtn" class="sp-button ss-stop" disabled>■ Stop &amp; analyse</button>
      <button type="button" id="breathBtn" class="sp-button sp-button--soft">🌬️ 12s calm breath</button>
    </div>
    <div class="progress"><div id="bar"></div></div>
    <small class="hint">Up to <?= intdiv($maxSeconds, 60) ?> min · stop whenever you want (stops automatically at <?= intdiv($maxSeconds, 60) ?>:00)</small>
  </div></div>

  <!-- Results -->
  <section id="results" class="sp-card mt-4 hidden"><div class="sp-card__body">
    <h2 class="h4">Your session overview</h2>
    <div class="mood-box">
      <div id="moodEmoji">🙂</div>
      <div>
        <div class="mood-title">Dominant mood: <span id="moodName"></span></div>
        <div id="moodDetail"></div>
      </div>
    </div>

    <h3 class="h5 mt-4">Expression breakdown</h3>
    <div id="bars"></div>

    <h3 class="h5 mt-4">Mood over time <small class="text-muted">(click a slice to jump in playback)</small></h3>
    <div id="timeline" class="timeline"></div>

    <h3 class="h5 mt-4">Wellbeing indicators</h3>
    <ul id="indicators" class="indicators"></ul>

    <div id="aiInsight" class="ss-ai-box hidden mt-4">
      <div class="ss-ai-box__head">
        <span>✨ Instant SafeSpace AI Co-Pilot</span>
        <strong id="aiScoreBadge" class="ss-tag-pill"></strong>
      </div>
      <h4 id="aiHeadline" class="h6 mb-1"></h4>
      <p id="aiMessage" class="small mb-2"></p>
      <p id="aiExercise" class="small text-muted mb-0"></p>
    </div>

    <h3 class="h5 mt-4">Your recording</h3>
    <video id="playback" controls playsinline></video>
    <audio id="playbackAudio" controls class="hidden"></audio>

    <!-- Send to a therapist -->
    <form id="sendForm" class="send-box mt-4" novalidate>
      <h3 class="h5">Send this session to a therapist</h3>
      <?php if ($therapists === []): ?>
        <p class="text-muted mb-2">No therapist account is active yet. Your session will go to the first therapist who joins Saha+.</p>
      <?php endif; ?>
      <div class="sp-field">
        <label for="therapist_id">Therapist</label>
        <select id="therapist_id" name="therapist_id" class="sp-input" required aria-describedby="therapist_id-error">
          <option value="">— Choose —</option>
          <option value="any">The first available therapist</option>
          <?php foreach ($therapists as $id => $name): ?>
            <option value="<?= (int)$id ?>"><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
        <span class="field-error" id="therapist_id-error"></span>
      </div>
      <div class="sp-field">
        <label class="consent"><input type="checkbox" id="consent" name="consent" value="1" aria-describedby="consent-error">
          I agree to share this recording and its mood overview with the therapist I chose.</label>
        <span class="field-error" id="consent-error"></span>
      </div>
      <p class="field-error" id="send-error" role="alert"></p>
      <div class="buttons">
        <button type="submit" id="sendBtn" class="sp-button sp-button--primary">📨 Send to therapist</button>
        <a id="downloadLink" class="sp-button sp-button--soft" download="safespace-session">⬇ Download</a>
        <button type="button" id="againBtn" class="sp-button sp-button--soft">↺ New session</button>
      </div>
    </form>

    <p class="disclaimer">
      ⚠️ This tool analyses facial expressions only. It is <b>not a medical test and cannot diagnose any mental illness</b>.
      Expressions don't always reflect how a person feels. If you feel unwell, please talk to a doctor or therapist.
      In an emergency in Tunisia, call <b>190</b> (SAMU).
    </p>
  </div></section>
</section>
