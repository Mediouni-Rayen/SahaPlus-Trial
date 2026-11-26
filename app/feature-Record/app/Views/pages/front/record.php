<?php
/**
 * The recorder (Marame's SafeSpace page). Recording and expression analysis happen in the browser (assets/js/record.js);
 * nothing leaves the computer until the patient presses "Send to therapist".
 * @var array<int, string> $therapists @var int $myCount @var int $maxSeconds @var int $maxBytes @var string $csrf
 */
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
      <label><input type="radio" name="mode" value="video" checked> 🎥 Video</label>
      <label><input type="radio" name="mode" value="blur"> 🌫️ Blurred video</label>
      <label><input type="radio" name="mode" value="voice"> 🎙️ Voice only</label>
    </fieldset>

    <label class="prompt-label" for="prompt">Prompt (optional)</label>
    <input id="prompt" class="sp-input mb-1" type="text" maxlength="200" placeholder="e.g. How was your week?" aria-describedby="prompt-error">
    <span class="field-error" id="prompt-error"></span>

    <!-- Camera stage -->
    <div class="stage">
      <video id="video" autoplay muted playsinline></video>
      <canvas id="blurCanvas" class="hidden"></canvas>
      <div id="voiceOverlay" class="hidden">🎙️ Voice-only mode<br><small>Camera is analysed locally, not shown or saved</small></div>
      <div id="timer">00:00</div>
    </div>

    <div class="live" id="live" aria-live="polite">Status: <span id="status">Loading models…</span></div>

    <div class="buttons">
      <button type="button" id="startBtn" class="sp-button sp-button--primary" disabled>● Start recording</button>
      <button type="button" id="stopBtn" class="sp-button ss-stop" disabled>■ Stop &amp; analyse</button>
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

    <h3 class="h5 mt-4">Mood over time</h3>
    <div id="timeline" class="timeline"></div>

    <h3 class="h5 mt-4">Wellbeing indicators</h3>
    <ul id="indicators" class="indicators"></ul>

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
