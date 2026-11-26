/*
 * Face recognition with face-api.js (runs 100 % in the browser).
 * The camera image is turned into a "descriptor": 128 numbers describing the face.
 * Only these numbers are sent to the server – never a photo.
 *   data-face="enroll" : 5 captures -> the server checks they are consistent and stores their average
 *   data-face="login"  : 3 captures -> the server checks that EVERY one matches the saved face
 * The precise detector (SSD MobileNet) is used: better face alignment = more reliable numbers.
 */
(() => {
  'use strict';
  if (window.__sahaFace) return;
  window.__sahaFace = true;

  const form = document.querySelector('form[data-face]');
  if (!form) return;

  const LIB = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/dist/face-api.js';
  const MODELS = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.15/model/';
  const mode = form.dataset.face;
  const SHOTS = Number(form.dataset.faceShots) || (mode === 'enroll' ? 5 : 3);
  const MIN_FACE_PX = 120;   // the face must be big enough (close to the camera) for reliable details
  const video = document.getElementById('faceVideo');
  const status = document.getElementById('faceStatus');
  const button = document.getElementById('faceSubmit');
  const box = video.closest('.face-box');
  let stream = null;
  let ready = null;
  let busy = false;

  const say = (text, state = '') => {
    status.textContent = text;
    box.dataset.state = state;
  };
  const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

  const loadLibrary = () => new Promise((resolve, reject) => {
    if (window.faceapi) { resolve(); return; }
    const script = Object.assign(document.createElement('script'), { src: LIB, async: true });
    script.onload = resolve;
    script.onerror = () => reject(new Error('Could not load face recognition (check your internet connection).'));
    document.head.appendChild(script);
  });

  /** Loads the library + the 3 neural networks once. */
  const prepare = () => ready ??= (async () => {
    say('Loading face recognition…', 'loading');
    await loadLibrary();
    await Promise.all([
      faceapi.nets.ssdMobilenetv1.loadFromUri(MODELS),
      faceapi.nets.faceLandmark68Net.loadFromUri(MODELS),
      faceapi.nets.faceRecognitionNet.loadFromUri(MODELS),
    ]);
  })().catch((error) => { ready = null; throw error; });

  const startCamera = async () => {
    if (stream) return;
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new Error('Your browser cannot use the camera here (open the site with http://localhost or https).');
    }
    try {
      stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false });
    } catch (error) {
      throw new Error(error.name === 'NotAllowedError'
        ? 'Camera access was refused. Allow the camera in your browser settings and try again.'
        : 'No camera found or it is used by another application.');
    }
    video.srcObject = stream;
    await video.play();
    box.classList.add('is-live');
  };

  const stopCamera = () => {
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
    box.classList.remove('is-live');
  };

  /** Waits until exactly one clear, close, front-facing face is visible, returns its descriptor. */
  const captureOne = async (timeoutMs = 15000) => {
    const options = new faceapi.SsdMobilenetv1Options({ minConfidence: 0.6 });
    const end = Date.now() + timeoutMs;
    while (Date.now() < end) {
      const faces = await faceapi.detectAllFaces(video, options).withFaceLandmarks().withFaceDescriptors();
      const face = faces[0];
      if (faces.length === 1 && face.detection.score > 0.9 && face.detection.box.width >= MIN_FACE_PX) {
        return Array.from(face.descriptor).map((v) => Math.round(v * 1e6) / 1e6);
      }
      say(faces.length > 1 ? 'Only one person must be in front of the camera.'
        : faces.length === 1 && face.detection.box.width < MIN_FACE_PX ? 'Come a bit closer to the camera…'
        : 'Look straight at the camera, face well lit…', 'searching');
      await sleep(250);
    }
    throw new Error('No face detected. Move closer to the camera and add some light.');
  };

  /** Several captures, a short pause between them (the server compares each one). */
  const capture = async (count) => {
    const shots = [];
    for (let i = 1; i <= count; i++) {
      say(`Capture ${i} of ${count} – hold still…`, 'searching');
      shots.push(await captureOne());
      say(`Capture ${i} of ${count} ✓`, 'ok');
      await sleep(400);
    }
    return shots;
  };

  const run = async () => {
    await prepare();
    say('Starting the camera…', 'loading');
    await startCamera();
    const descriptors = await capture(SHOTS);

    if (mode === 'enroll') {
      document.getElementById('faceDescriptor').value = JSON.stringify(descriptors);
      say('Face captured. Saving…', 'ok');
      stopCamera();
      form.submit();
      return;
    }

    say('Checking your face…', 'loading');
    const data = new FormData(form);
    data.set('descriptors', JSON.stringify(descriptors));
    if (window.sahaRecaptchaToken && form.dataset.recaptcha) {
      data.set('recaptcha_token', await window.sahaRecaptchaToken(form.dataset.recaptcha));
    }
    const response = await fetch(form.action, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json' } });
    const result = await response.json().catch(() => ({ ok: false, message: 'Unexpected server answer.' }));
    if (!result.ok) throw new Error(result.message);
    say('Face recognised – welcome!', 'ok');
    stopCamera();
    window.location.href = result.redirect;
  };

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (busy) return;
    if (mode === 'login' && window.sahaValidate && !window.sahaValidate(form)) return;
    busy = true;
    button.disabled = true;
    try {
      await run();
    } catch (error) {
      say(error.message || 'Face recognition failed.', 'error');
      button.disabled = false;
      button.textContent = 'Try again';
      busy = false;
    }
  });

  window.addEventListener('pagehide', stopCamera);
})();
