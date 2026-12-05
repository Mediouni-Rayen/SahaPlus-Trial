/*
 * SafeSpace recorder (Marame Azizi) – runs in the browser.
 * 1. records video / blurred video / voice with MediaRecorder,
 * 2. analyses facial expressions every 500 ms with face-api.js (nothing leaves the computer),
 * 3. shows the mood overview, then 4. sends the file + the measurements to the server (RecordController::upload).
 * The server checks everything again and computes the mood overview itself.
 */
(function () {
  "use strict";
  const root = document.getElementById("recorder");
  if (!root || typeof faceapi === "undefined") {
    const s = document.getElementById("status");
    if (s) s.textContent = "Could not load the AI library (check your internet connection).";
    return;
  }

  // ================== CONFIG (given by the server in data-* attributes) ==================
  const MAX_SECONDS = Number(root.dataset.maxSeconds) || 180;
  const MAX_BYTES = Number(root.dataset.maxBytes) || 35 * 1024 * 1024;
  const UPLOAD_URL = root.dataset.uploadUrl;
  const CSRF = root.dataset.csrf;
  const MODEL_URL = root.dataset.modelUrl;
  const DETECT_EVERY_MS = 500;
  const SLICE_SECONDS = 10;          // one point of the mood timeline every 10 s
  const MIN_FRAMES = 10, MIN_FACE_RATIO = 0.3;
  const KEYS = ["neutral", "happy", "sad", "angry", "fearful", "disgusted", "surprised"];
  const EMOJI = { neutral: "😐", happy: "😄", sad: "😢", angry: "😠", fearful: "😨", disgusted: "🤢", surprised: "😮" };

  // ================== ELEMENTS ==================
  const $ = (id) => document.getElementById(id);
  const stage = $("stage"), video = $("video"), blurCanvas = $("blurCanvas"), voiceOverlay = $("voiceOverlay");
  const voiceWave = $("voiceWave"), blurControls = $("blurControls"), blurRadius = $("blurRadius"), blurLevel = $("blurLevel");
  const breathOverlay = $("breathOverlay"), breathCircle = $("breathCircle"), breathHint = $("breathHint");
  const breathBtn = $("breathBtn"), breathCancelBtn = $("breathCancelBtn");
  const startBtn = $("startBtn"), stopBtn = $("stopBtn"), sendBtn = $("sendBtn");
  const statusEl = $("status"), timerEl = $("timer"), bar = $("bar");

  // ================== STATE ==================
  let camStream = null, recorder = null, chunks = [];
  let samples = [];            // one entry per detection: { t: seconds, e: expression probabilities }
  let totalTicks = 0;          // number of detection attempts
  let startTime = 0, durationSec = 0, tickTimer = null, detectTimer = null, blurRaf = null;
  let waveRaf = null, audioCtx = null, breathTimers = [];
  let busy = false, isRecording = false, recordedBlob = null, recordedIsAudio = false, recordedMode = "video", lastUrl = null;
  let analysis = null;         // what is sent to the server

  // ================== LOAD MODELS ==================
  (async function init() {
    try {
      await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
      await faceapi.nets.faceExpressionNet.loadFromUri(MODEL_URL);
      statusEl.textContent = "Ready. Choose a mode and press Start.";
      startBtn.disabled = false;
    } catch (e) {
      statusEl.textContent = "Could not load AI models (check your internet connection).";
      console.error(e);
    }
  })();

  // ================== HELPERS ==================
  const getMode = () => document.querySelector('input[name="mode"]:checked').value;
  const fmt = (s) => String(Math.floor(s / 60)).padStart(2, "0") + ":" + String(s % 60).padStart(2, "0");
  const topOf = (e) => KEYS.reduce((best, k) => (e[k] > e[best] ? k : best), KEYS[0]);

  function pickMime(audioOnly) {
    const list = audioOnly
      ? ["audio/webm;codecs=opus", "audio/webm", "audio/mp4"]
      : ["video/webm;codecs=vp9,opus", "video/webm;codecs=vp8,opus", "video/webm", "video/mp4"];
    return list.find((t) => window.MediaRecorder && MediaRecorder.isTypeSupported(t)) || "";
  }

  function showError(id, message) {
    const el = $(id + "-error");
    if (el) el.textContent = message || "";
    const field = $(id);
    if (field) {
      field.classList.toggle("is-invalid", !!message);
      field.setAttribute("aria-invalid", message ? "true" : "false");
    }
  }

  // ================== MODE CARDS, BLUR SLIDER, PROMPT CHIPS, BREATH ==================
  function syncModeUi() {
    const mode = getMode();
    document.querySelectorAll(".ss-mode-card").forEach((card) => {
      const radio = card.querySelector('input[name="mode"]');
      card.classList.toggle("is-selected", !!(radio && radio.checked));
    });
    if (blurControls) blurControls.classList.toggle("hidden", mode !== "blur");
  }
  document.querySelectorAll('input[name="mode"]').forEach((radio) => {
    radio.addEventListener("change", syncModeUi);
  });
  syncModeUi();

  function updateBlurLabel() {
    if (!blurRadius || !blurLevel) return;
    const px = Number(blurRadius.value) || 14;
    const label = px <= 10 ? "Light" : px <= 18 ? "Medium" : "Deep";
    blurLevel.textContent = `${label} (${px}px)`;
  }
  if (blurRadius) {
    blurRadius.addEventListener("input", updateBlurLabel);
    updateBlurLabel();
  }

  document.querySelectorAll("[data-prompt-chip]").forEach((chip) => {
    chip.addEventListener("click", () => {
      const promptInput = $("prompt");
      const promptIdInput = $("prompt_id");
      promptInput.value = chip.dataset.promptChip || "";
      if (promptIdInput) promptIdInput.value = chip.dataset.promptId || "";
      if (chip.dataset.promptMode && !isRecording) {
        const radio = document.querySelector(`input[name="mode"][value="${chip.dataset.promptMode}"]`);
        if (radio) {
          radio.checked = true;
          radio.dispatchEvent(new Event("change", { bubbles: true }));
        }
      }
      showError("prompt", "");
      document.querySelectorAll("[data-prompt-chip]").forEach((c) => c.classList.toggle("is-active", c === chip));
      promptInput.focus();
    });
  });

  if ($("prompt")) {
    $("prompt").addEventListener("input", () => {
      if ($("prompt_id")) $("prompt_id").value = "";
      document.querySelectorAll("[data-prompt-chip]").forEach((c) => c.classList.remove("is-active"));
    });
  }

  function stopBreath() {
    breathTimers.forEach((t) => clearTimeout(t));
    breathTimers = [];
    if (breathOverlay) breathOverlay.classList.add("hidden");
    if (breathCircle) breathCircle.classList.remove("is-inhale", "is-hold", "is-exhale");
  }

  if (breathBtn && breathOverlay) {
    breathBtn.addEventListener("click", () => {
      stopBreath();
      breathOverlay.classList.remove("hidden");
      const phases = [
        { delay: 0, cls: "is-inhale", label: "Inhale", hint: "Breathe in slowly… (4s)" },
        { delay: 4000, cls: "is-hold", label: "Hold", hint: "Hold gently… (4s)" },
        { delay: 8000, cls: "is-exhale", label: "Exhale", hint: "Release slowly… (4s)" },
      ];
      phases.forEach((p) => {
        breathTimers.push(setTimeout(() => {
          breathCircle.classList.remove("is-inhale", "is-hold", "is-exhale");
          breathCircle.classList.add(p.cls);
          breathCircle.textContent = p.label;
          breathHint.textContent = p.hint;
        }, p.delay));
      });
      breathTimers.push(setTimeout(stopBreath, 12000));
    });
  }
  if (breathCancelBtn) breathCancelBtn.addEventListener("click", stopBreath);

  // ================== VOICE VISUALIZER ==================
  function stopVoiceWave() {
    if (waveRaf) { cancelAnimationFrame(waveRaf); waveRaf = null; }
    if (audioCtx) { audioCtx.close().catch(() => {}); audioCtx = null; }
  }

  function startVoiceWave(stream) {
    stopVoiceWave();
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx || !voiceWave || !stream.getAudioTracks().length) return;
    try {
      audioCtx = new Ctx();
      const source = audioCtx.createMediaStreamSource(stream);
      const analyser = audioCtx.createAnalyser();
      analyser.fftSize = 64;
      source.connect(analyser);
      const data = new Uint8Array(analyser.frequencyBinCount);
      const ctx = voiceWave.getContext("2d");
      const drawWave = () => {
        analyser.getByteFrequencyData(data);
        ctx.clearRect(0, 0, voiceWave.width, voiceWave.height);
        const bars = 24;
        const step = Math.max(1, Math.floor(data.length / bars));
        const gap = voiceWave.width / bars;
        ctx.fillStyle = "#b7cfa8";
        for (let i = 0; i < bars; i++) {
          const val = data[i * step] / 255;
          const h = Math.max(6, val * (voiceWave.height - 8));
          const x = i * gap + gap * 0.22;
          const y = (voiceWave.height - h) / 2;
          ctx.beginPath();
          ctx.roundRect(x, y, gap * 0.56, h, 4);
          ctx.fill();
        }
        waveRaf = requestAnimationFrame(drawWave);
      };
      drawWave();
    } catch (e) { /* AudioContext optional */ }
  }

  // ================== START ==================
  startBtn.addEventListener("click", async () => {
    stopBreath();
    const prompt = $("prompt").value.trim();
    if (prompt.length > 200) { showError("prompt", "The prompt is limited to 200 characters."); return; }
    showError("prompt", "");

    const mode = getMode();
    try {
      camStream = await navigator.mediaDevices.getUserMedia({
        video: { width: 640, height: 480, facingMode: "user" },
        audio: true,
      });
    } catch (e) {
      statusEl.textContent = "Camera/microphone access was denied or is not available.";
      return;
    }

    video.srcObject = camStream;
    await video.play();

    // Build the stream we will RECORD depending on the mode
    let recStream;
    blurCanvas.classList.add("hidden");
    voiceOverlay.classList.add("hidden");

    if (mode === "blur") {
      blurCanvas.width = 640; blurCanvas.height = 480;
      blurCanvas.classList.remove("hidden");
      const ctx = blurCanvas.getContext("2d");
      const draw = () => {
        const px = blurRadius ? Number(blurRadius.value) || 14 : 14;
        ctx.filter = `blur(${px}px)`;
        ctx.drawImage(video, 0, 0, 640, 480);
        blurRaf = requestAnimationFrame(draw);
      };
      draw();
      recStream = new MediaStream([...blurCanvas.captureStream(30).getVideoTracks(), ...camStream.getAudioTracks()]);
      recordedIsAudio = false;
    } else if (mode === "voice") {
      voiceOverlay.classList.remove("hidden");
      startVoiceWave(camStream);
      recStream = new MediaStream(camStream.getAudioTracks());
      recordedIsAudio = true;
    } else {
      recStream = camStream;
      recordedIsAudio = false;
    }
    recordedMode = mode;

    // Recorder – limited bit rate: about 20 MB for 3 minutes, under the server limit
    chunks = []; samples = []; totalTicks = 0; analysis = null;
    const mimeType = pickMime(recordedIsAudio);
    const options = { audioBitsPerSecond: 64000 };
    if (!recordedIsAudio) options.videoBitsPerSecond = 800000;
    if (mimeType) options.mimeType = mimeType;
    recorder = new MediaRecorder(recStream, options);
    recorder.ondataavailable = (e) => e.data.size && chunks.push(e.data);
    recorder.onstop = onRecorderStop;
    recorder.start(1000);

    // UI
    isRecording = true;
    startTime = Date.now();
    startBtn.disabled = true;
    stopBtn.disabled = false;
    if (breathBtn) breathBtn.disabled = true;
    $("modes").disabled = true;
    $("results").classList.add("hidden");
    if (stage) stage.classList.add("is-recording");
    timerEl.classList.add("is-recording");
    statusEl.textContent = "Recording… analysing expressions";

    tickTimer = setInterval(onTick, 250);
    detectTimer = setInterval(detect, DETECT_EVERY_MS);
  });

  // ================== TIMER ==================
  function onTick() {
    const sec = Math.floor((Date.now() - startTime) / 1000);
    timerEl.textContent = fmt(sec);
    bar.style.width = Math.min(100, (sec / MAX_SECONDS) * 100) + "%";
    if (sec >= MAX_SECONDS) stopRecording();
  }

  // ================== DETECTION ==================
  async function detect() {
    if (busy || video.readyState < 2) return;
    busy = true;
    totalTicks++;
    try {
      const res = await faceapi
        .detectSingleFace(video, new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 }))
        .withFaceExpressions();
      if (res) {
        const e = {};
        KEYS.forEach((k) => (e[k] = res.expressions[k] || 0));
        samples.push({ t: (Date.now() - startTime) / 1000, e });
        const top = topOf(e);
        statusEl.textContent = `Recording… detected: ${EMOJI[top]} ${top}`;
      } else {
        statusEl.textContent = "Recording… no face detected (face the camera, good lighting)";
      }
    } catch (err) { console.error(err); }
    busy = false;
  }

  // ================== STOP ==================
  stopBtn.addEventListener("click", stopRecording);

  function stopRecording() {
    if (!recorder || recorder.state === "inactive") return;
    isRecording = false;
    clearInterval(tickTimer); clearInterval(detectTimer);
    if (blurRaf) cancelAnimationFrame(blurRaf);
    stopVoiceWave();
    durationSec = Math.max(1, Math.min(MAX_SECONDS, Math.round((Date.now() - startTime) / 1000)));
    recorder.stop();
    camStream.getTracks().forEach((t) => t.stop());
    stopBtn.disabled = true;
    if (stage) stage.classList.remove("is-recording");
    timerEl.classList.remove("is-recording");
    statusEl.textContent = "Analysing…";
  }

  function onRecorderStop() {
    const type = recorder.mimeType || (recordedIsAudio ? "audio/webm" : "video/webm");
    recordedBlob = new Blob(chunks, { type });
    showResults();
  }

  // ================== RESULTS ==================
  $("timeline").addEventListener("click", (event) => {
    const btn = event.target.closest("[data-seek]");
    if (!btn) return;
    const player = recordedIsAudio ? $("playbackAudio") : $("playback");
    if (!player) return;
    player.currentTime = Number(btn.dataset.seek) || 0;
    player.play().catch(() => {});
    $("timeline").querySelectorAll(".timeline__slice").forEach((s) => s.classList.toggle("is-active", s === btn));
  });

  function showResults() {
    const n = samples.length;
    const avg = Object.fromEntries(KEYS.map((k) => [k, 0]));
    samples.forEach((s) => KEYS.forEach((k) => (avg[k] += s.e[k])));
    KEYS.forEach((k) => (avg[k] = n ? avg[k] / n : 0));
    const faceRatio = totalTicks ? n / totalTicks : 0;

    // Mood timeline: dominant mood of each 10-second slice (null = no face in that slice)
    const slices = Math.max(1, Math.ceil(durationSec / SLICE_SECONDS));
    const timeline = [];
    for (let i = 0; i < slices; i++) {
      const inSlice = samples.filter((s) => s.t >= i * SLICE_SECONDS && s.t < (i + 1) * SLICE_SECONDS);
      if (!inSlice.length) { timeline.push(null); continue; }
      const sum = Object.fromEntries(KEYS.map((k) => [k, 0]));
      inSlice.forEach((s) => KEYS.forEach((k) => (sum[k] += s.e[k])));
      timeline.push(topOf(sum));
    }
    analysis = { expressions: avg, faceRatio, frames: n, timeline };

    $("results").classList.remove("hidden");
    statusEl.textContent = "Done. Look at your overview below, then send it to a therapist if you wish.";

    // Playback / download
    if (lastUrl) URL.revokeObjectURL(lastUrl);
    lastUrl = URL.createObjectURL(recordedBlob);
    const pv = $("playback"), pa = $("playbackAudio");
    pv.classList.toggle("hidden", recordedIsAudio);
    pa.classList.toggle("hidden", !recordedIsAudio);
    (recordedIsAudio ? pa : pv).src = lastUrl;
    const ext = recordedBlob.type.includes("mp4") ? "mp4" : "webm";
    $("downloadLink").href = lastUrl;
    $("downloadLink").download = `safespace-session.${ext}`;
    sendBtn.disabled = false;
    showError("send", "");

    // Timeline (clickable slices)
    $("timeline").innerHTML = timeline
      .map((m, i) => `<button type="button" class="timeline__slice" data-seek="${i * SLICE_SECONDS}" title="${fmt(i * SLICE_SECONDS)}: ${m || "no face"}">`
        + `<span class="timeline__emoji">${m ? EMOJI[m] : "·"}</span>`
        + `<span class="timeline__time">${fmt(i * SLICE_SECONDS)}</span></button>`)
      .join("");

    // Not enough data
    const aiBox = $("aiInsight");
    if (n < MIN_FRAMES || faceRatio < MIN_FACE_RATIO) {
      $("moodEmoji").textContent = "❓";
      $("moodName").textContent = "Not enough data";
      $("moodDetail").textContent = "Your face was visible in too few frames. Try again facing the camera in good lighting. You can still send the recording.";
      $("bars").innerHTML = "";
      $("indicators").innerHTML = "";
      if (aiBox) {
        aiBox.classList.remove("hidden", "is-alert");
        $("aiScoreBadge").textContent = "Privacy / Voice mode";
        $("aiHeadline").textContent = "Session ready to share";
        $("aiMessage").textContent = "Not enough facial frames were captured for visual scoring (normal in voice-only mode).";
        $("aiExercise").textContent = "After sending, add a quick 1–5 mood check-in so your therapist sees how you feel in your own words.";
      }
      return;
    }

    // Dominant mood
    const sorted = Object.entries(avg).sort((a, b) => b[1] - a[1]);
    const topName = sorted[0][0];
    $("moodEmoji").textContent = EMOJI[topName];
    $("moodName").textContent = topName;
    $("moodDetail").textContent = `Face visible in ${(faceRatio * 100).toFixed(0)}% of the session · ${n} frames analysed.`;

    // Bars
    $("bars").innerHTML = sorted
      .map(([k, v]) => `
        <div class="bar-row">
          <span class="name">${EMOJI[k]} ${k}</span>
          <div class="track"><div class="fill fill--${k}" style="width:${(v * 100).toFixed(1)}%"></div></div>
          <span class="pct">${(v * 100).toFixed(1)}%</span>
        </div>`).join("");

    // Wellbeing indicators (rule-based, NOT a diagnosis) – the server uses the same rules (Recording::indicatorsFor)
    const negative = avg.sad + avg.fearful + avg.angry + avg.disgusted;
    const level = (v, lo, hi) => (v >= hi ? "high" : v >= lo ? "medium" : "low");
    const label = { low: "Low", medium: "Moderate", high: "Elevated" };
    const indicators = [
      { title: "Low mood signs", desc: "Frequent sad expressions across the session.", lvl: level(avg.sad, 0.15, 0.35) },
      { title: "Stress / anxiety signs", desc: "Frequent fearful or surprised expressions.", lvl: level(avg.fearful + avg.surprised * 0.5, 0.12, 0.3) },
      { title: "Irritability signs", desc: "Frequent angry or disgusted expressions.", lvl: level(avg.angry + avg.disgusted, 0.15, 0.35) },
      { title: "Flat expression (little emotion shown)", desc: "Mostly neutral face with very little variation.", lvl: level(avg.neutral - (1 - avg.neutral) * 0.2, 0.75, 0.9) },
      { title: "Overall negative emotion", desc: "Combined share of negative expressions.", lvl: level(negative, 0.25, 0.5) },
    ];
    $("indicators").innerHTML = indicators
      .map((i) => `<li><span class="tag ${i.lvl}">${label[i.lvl]}</span> <b>${i.title}</b><br><small>${i.desc}</small></li>`)
      .join("");
    if (indicators.some((i) => i.lvl === "high")) {
      $("indicators").innerHTML +=
        `<li><b>💚 Consider talking to someone.</b> Several indicators were elevated. Sharing this session with a therapist can help. This is not a diagnosis.</li>`;
    }

    // Live SafeSpace AI Co-Pilot preview (mirrors server WellbeingInsight::analyzeSession)
    if (aiBox) {
      const pos = (avg.happy || 0) * 1.0 + (avg.surprised || 0) * 0.35 + (avg.neutral || 0) * 0.45;
      const neg = (avg.sad || 0) * 1.0 + (avg.fearful || 0) * 1.05 + (avg.angry || 0) * 0.9 + (avg.disgusted || 0) * 0.75;
      const score = Math.max(5, Math.min(98, Math.round(62 + pos * 40 - neg * 58)));
      const highRisk = indicators.some((i) => i.lvl === "high") || score < 42;
      const tips = {
        happy: ["Positive emotional balance detected", "Take a moment to note what helped you feel good today."],
        sad: ["Gentle self-care suggested for low mood", "Step into fresh air for 5 minutes or share this with a therapist."],
        fearful: ["Signs of tension or worry noticed", "Try the 12-second calm breathing pause or name 5 things around you."],
        surprised: ["Signs of tension or alertness noticed", "Take 3 slow exhales to help your body settle."],
        angry: ["Signs of frustration or tension noticed", "Step back for 5 minutes and release tension with slow breathing."],
        disgusted: ["Signs of emotional discomfort noticed", "Take a short pause and jot down what triggered this feeling."],
        neutral: ["Calm, steady baseline recorded", "Check in with your energy level too — quiet faces can still hide fatigue."],
      };
      const [h, tip] = highRisk
        ? ["Elevated emotional strain detected — priority support recommended", "Try the 12-second calm breath now, and send this session for priority therapist review. In an emergency call 190 (SAMU)."]
        : (tips[topName] || tips.neutral);
      aiBox.classList.remove("hidden");
      aiBox.classList.toggle("is-alert", highRisk);
      $("aiScoreBadge").textContent = `Wellbeing index: ${score}/100`;
      $("aiHeadline").textContent = h;
      $("aiMessage").textContent = `Dominant signal: ${topName} (${(sorted[0][1] * 100).toFixed(0)}%).`;
      $("aiExercise").textContent = `Suggested next step: ${tip}`;
    }
  }

  // ================== SEND TO THERAPIST ==================
  function validateSend() {
    let ok = true;
    const therapist = $("therapist_id").value;
    showError("therapist_id", therapist ? "" : "Choose who receives your session.");
    ok = ok && !!therapist;
    const consent = $("consent").checked;
    showError("consent", consent ? "" : "Tick the box to agree to share this recording with the therapist.");
    ok = ok && consent;
    const prompt = $("prompt").value.trim();
    showError("prompt", prompt.length > 200 ? "The prompt is limited to 200 characters." : "");
    ok = ok && prompt.length <= 200;
    if (ok && (!recordedBlob || !analysis)) { showError("send", "Record a session first."); ok = false; }
    if (ok && recordedBlob.size > MAX_BYTES) {
      showError("send", `The recording is too big (${(recordedBlob.size / 1048576).toFixed(1)} MB, ${(MAX_BYTES / 1048576).toFixed(0)} MB maximum). Record a shorter session.`);
      ok = false;
    }
    return ok;
  }

  $("therapist_id").addEventListener("change", () => showError("therapist_id", ""));
  $("consent").addEventListener("change", () => showError("consent", ""));

  $("sendForm").addEventListener("submit", async (event) => {
    event.preventDefault();
    showError("send", "");
    if (!validateSend()) return;

    const ext = recordedBlob.type.includes("mp4") ? "mp4" : "webm";
    const fd = new FormData();
    fd.append("csrf", CSRF);
    fd.append("mode", recordedMode);
    fd.append("prompt", $("prompt").value.trim());
    fd.append("prompt_id", $("prompt_id") ? $("prompt_id").value : "");
    fd.append("therapist_id", $("therapist_id").value);
    fd.append("consent", "1");
    fd.append("duration", String(durationSec));
    fd.append("frames", String(analysis.frames));
    fd.append("face_ratio", analysis.faceRatio.toFixed(4));
    fd.append("expressions", JSON.stringify(analysis.expressions));
    fd.append("timeline", JSON.stringify(analysis.timeline));
    fd.append("recording", recordedBlob, `session.${ext}`);

    sendBtn.disabled = true;
    sendBtn.textContent = "Sending…";
    try {
      const response = await fetch(UPLOAD_URL, { method: "POST", body: fd, credentials: "same-origin" });
      let data = {};
      try { data = await response.json(); } catch (e) { /* not JSON */ }
      if (response.ok && data.ok) {
        window.location.assign(data.redirect);
        return;
      }
      if (data.errors) Object.keys(data.errors).forEach((field) => showError(field, data.errors[field]));
      showError("send", data.message || `The session could not be sent (error ${response.status}).`);
    } catch (e) {
      showError("send", "The server cannot be reached. Check your connection and try again.");
    }
    sendBtn.disabled = false;
    sendBtn.textContent = "📨 Send to therapist";
  });

  // ================== NEW SESSION ==================
  $("againBtn").addEventListener("click", () => {
    isRecording = false;
    stopBreath();
    stopVoiceWave();
    $("results").classList.add("hidden");
    if ($("aiInsight")) $("aiInsight").classList.add("hidden");
    $("modes").disabled = false;
    startBtn.disabled = false;
    if (breathBtn) breathBtn.disabled = false;
    if (stage) stage.classList.remove("is-recording");
    timerEl.classList.remove("is-recording");
    timerEl.textContent = "00:00";
    bar.style.width = "0";
    statusEl.textContent = "Ready. Choose a mode and press Start.";
    video.srcObject = null;
    blurCanvas.classList.add("hidden");
    voiceOverlay.classList.add("hidden");
    recordedBlob = null; analysis = null;
  });
})();
