/* Iniya AI — voice assistant front-end (talks to iniya-api.php) */
(() => {
'use strict';

const $ = id => document.getElementById(id);
const stage = $('iniStage'), statusEl = $('iniStatus'), log = $('iniLog'), mic = $('iniMic'),
      form = $('iniForm'), input = $('iniText'), sendBtn = $('iniSend'), note = $('iniNote'),
      langSel = $('iniLang'), voiceBtn = $('iniVoice'), newBtn = $('iniNew'), chips = $('iniChips');
if (!stage || !mic) return;

const API = 'iniya-api.php';
const STATUS = {
  idle: 'Ready — tap the mic and speak',
  listening: 'Listening… pause when you’re done',
  thinking: 'Thinking…',
  speaking: 'Speaking… tap the mic to interrupt',
  error: 'Something went wrong'
};
const GREETING = 'Hi, I’m Iniya AI — Tech Source’s voice assistant. Tap the mic and ask me anything about tech, coding or our services.';

let state = 'idle', history = [], voiceOn = true;
let abortCtl = null, speakToken = 0, mouthTimer = 0, errTimer = 0;
let rec = null, chunks = [], stream = null, audioCtx = null, meterRaf = 0, discard = false, fallbackTimer = 0;

/* ---------- robot / UI state ---------- */
function setState(s, text) {
  state = s;
  stage.dataset.state = s;
  statusEl.textContent = text || STATUS[s];
  const listening = s === 'listening';
  mic.setAttribute('aria-pressed', listening ? 'true' : 'false');
  mic.classList.toggle('busy', s === 'thinking');
  mic.setAttribute('aria-label', listening ? 'Stop and send' : s === 'thinking' ? 'Cancel' : s === 'speaking' ? 'Interrupt and talk' : 'Start talking');
  if (s !== 'listening' && s !== 'speaking') setLevel(0);
  sendBtn.disabled = s === 'thinking';
}
const setLevel = v => { stage.style.setProperty('--lvl', v.toFixed(3)); mic.style.setProperty('--lvl', s2(v)); };
const s2 = v => (state === 'listening' ? v : 0).toFixed(3);
const setMouth = v => stage.style.setProperty('--mouth', v.toFixed(3));

function flashError(msg) {
  addMsg('err', msg);
  clearTimeout(errTimer);
  setState('error', msg.length > 60 ? 'Something went wrong' : msg);
  errTimer = setTimeout(() => { if (state === 'error') setState('idle'); }, 3500);
}

/* ---------- messages ---------- */
function addMsg(kind, text) {
  const d = document.createElement('div');
  d.className = 'ini-m ' + kind;
  d.textContent = text;
  log.append(d);
  log.scrollTop = log.scrollHeight;
  return d;
}

/* ---------- speech output ---------- */
const synth = 'speechSynthesis' in window ? window.speechSynthesis : null;
let voices = [];
if (synth) {
  const load = () => { voices = synth.getVoices(); };
  load();
  if (synth.addEventListener) synth.addEventListener('voiceschanged', load);
}

const detectLang = t => /[\u0B80-\u0BFF]/.test(t) ? 'ta-IN' : /[\u0900-\u097F]/.test(t) ? 'hi-IN' : 'en-IN';

function pickVoice(lang) {
  const base = lang.slice(0, 2).toLowerCase();
  const pool = voices.filter(v => v.lang.toLowerCase().replace('_', '-').startsWith(base));
  if (!pool.length) return null;
  const fem = /female|zira|aria|jenny|samantha|heera|neerja|swara|pallavi|valluvar|veena|karen|moira|tessa|google uk english female/i;
  return pool.find(v => /-in$/i.test(v.lang) && fem.test(v.name)) || pool.find(v => fem.test(v.name)) ||
         pool.find(v => /-in$/i.test(v.lang)) || pool[0];
}

function cleanForSpeech(t) {
  return t.replace(/```[\s\S]*?```/g, ' code omitted. ')
    .replace(/https?:\/\/\S+/g, ' link ')
    .replace(/[*_#`>~|]/g, '')
    .replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}\u{FE0F}]/gu, '')
    .replace(/\s*\n+\s*/g, '. ')
    .replace(/\s{2,}/g, ' ').trim();
}

// Chrome cuts long utterances after ~15 s, so speak sentence-sized chunks.
function chunkText(t) {
  const parts = t.match(/[^.!?।]+[.!?।]*\s*/g) || [t], out = [];
  let cur = '';
  for (const p of parts) {
    if ((cur + p).length > 170 && cur) { out.push(cur.trim()); cur = p; } else cur += p;
  }
  if (cur.trim()) out.push(cur.trim());
  return out;
}

function startMouth() {
  stopMouth();
  mouthTimer = setInterval(() => { const v = .25 + Math.random() * .75; setMouth(v); setLevel(v * .6); }, 110);
}
function stopMouth() { clearInterval(mouthTimer); mouthTimer = 0; setMouth(0); }

function speakChunk(text, lang, voice, token) {
  return new Promise(resolve => {
    const u = new SpeechSynthesisUtterance(text);
    u.lang = voice ? voice.lang : lang;
    if (voice) u.voice = voice;
    u.rate = 1; u.pitch = 1.08;
    let started = false;
    const guard = setTimeout(() => { if (!started) { try { synth.cancel(); } catch (e) {} resolve(false); } }, 3000);
    u.onstart = () => { started = true; clearTimeout(guard); if (token === speakToken) startMouth(); };
    u.onboundary = () => { if (token === speakToken) setMouth(1); };
    u.onend = u.onerror = () => { clearTimeout(guard); resolve(started); };
    synth.speak(u);
  });
}

async function speak(text) {
  const token = ++speakToken;
  const clean = cleanForSpeech(text);
  if (!voiceOn || !synth || !clean) return;
  const lang = detectLang(clean), voice = pickVoice(lang);
  if (!voice && lang !== 'en-IN') {
    addMsg('sys', 'This device has no ' + (lang === 'ta-IN' ? 'Tamil' : 'Hindi') + ' voice installed, so I can only show the reply as text.');
    return;
  }
  synth.cancel();
  setState('speaking');
  let any = false;
  for (const part of chunkText(clean)) {
    if (token !== speakToken) return;
    any = (await speakChunk(part, lang, voice, token)) || any;
  }
  if (token === speakToken) {
    stopMouth();
    if (!any) addMsg('sys', 'Voice playback isn’t available in this browser — the reply is shown as text.');
    setState('idle');
  }
}

function stopSpeaking() {
  speakToken++;
  if (synth) { try { synth.cancel(); } catch (e) {} }
  stopMouth();
  if (state === 'speaking') setState('idle');
}

/* ---------- ask the server ---------- */
async function ask({ text, audio }) {
  setState('thinking');
  const userEl = addMsg('user' + (audio ? ' pending' : ''), audio ? '🎙️ Transcribing…' : text);
  const lang = langSel.value;
  abortCtl = new AbortController();
  try {
    let res;
    if (audio) {
      const fd = new FormData();
      const ext = /mp4/.test(audio.type) ? 'm4a' : /ogg/.test(audio.type) ? 'ogg' : /wav/.test(audio.type) ? 'wav' : 'webm';
      fd.append('audio', audio, 'recording.' + ext);
      fd.append('history', JSON.stringify(history));
      fd.append('lang', lang);
      res = await fetch(API, { method: 'POST', body: fd, signal: abortCtl.signal });
    } else {
      res = await fetch(API, {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, signal: abortCtl.signal,
        body: JSON.stringify({ text, history, lang })
      });
    }
    const data = await res.json().catch(() => null);
    if (!res.ok || !data || typeof data.answer !== 'string') {
      throw new Error((data && data.error) || 'Iniya AI could not answer right now. Please try again.');
    }
    const heard = (data.transcript || text || '').trim();
    userEl.className = 'ini-m user';
    userEl.textContent = audio ? '🎙️ ' + heard : heard;
    history.push({ role: 'user', content: heard }, { role: 'assistant', content: data.answer });
    history = history.slice(-8);
    addMsg('bot', data.answer);
    abortCtl = null;
    await speak(data.answer);
  } catch (e) {
    if (e.name === 'AbortError') { userEl.remove(); setState('idle'); return; }
    userEl.remove();
    if (text) input.value = text;
    flashError(e.message || 'Iniya AI could not be reached. Please try again.');
  } finally {
    abortCtl = null;
    if (state === 'thinking') setState('idle');
  }
}

/* ---------- microphone ---------- */
async function startListening() {
  stopSpeaking();
  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
    flashError('This browser can’t record audio here. Please type your question instead.');
    return;
  }
  try {
    stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } });
  } catch (e) {
    flashError(e && e.name === 'NotFoundError'
      ? 'No microphone was found. Connect one, or type your question instead.'
      : 'Microphone access was blocked. Allow it in your browser’s address bar and try again.');
    return;
  }
  const mime = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/mp4'].find(t => MediaRecorder.isTypeSupported(t)) || '';
  try {
    rec = new MediaRecorder(stream, mime ? { mimeType: mime } : undefined);
  } catch (e) {
    stream.getTracks().forEach(t => t.stop());
    flashError('Recording isn’t supported by this browser. Please type your question instead.');
    return;
  }
  chunks = []; discard = false;
  rec.ondataavailable = e => { if (e.data && e.data.size) chunks.push(e.data); };
  rec.onstop = onRecorded;
  rec.start(250);
  setState('listening');
  startMeter();
}

function startMeter() {
  clearTimeout(fallbackTimer);
  fallbackTimer = setTimeout(stopListening, 30000);              // hard cap: 30 s
  try {
    const AC = window.AudioContext || window.webkitAudioContext;
    audioCtx = new AC();
    if (audioCtx.resume) audioCtx.resume();
    const an = audioCtx.createAnalyser();
    an.fftSize = 1024;
    audioCtx.createMediaStreamSource(stream).connect(an);
    const buf = new Uint8Array(an.fftSize), t0 = performance.now();
    let floor = 0, heard = false, lastVoice = 0;
    const tick = () => {
      if (state !== 'listening') return;
      an.getByteTimeDomainData(buf);
      let sum = 0;
      for (let i = 0; i < buf.length; i++) { const d = (buf[i] - 128) / 128; sum += d * d; }
      const rms = Math.sqrt(sum / buf.length), now = performance.now(), age = now - t0;
      if (age < 500) floor = Math.max(floor, rms);               // calibrate on background noise
      const nf = Math.min(floor, .025), thr = Math.max(.018, nf * 2.2);
      setLevel(Math.min(1, Math.max(0, (rms - nf) * 7)));
      if (age >= 500 && rms > thr) { heard = true; lastVoice = now; }
      if (heard && now - lastVoice > 1600) return stopListening();          // finished speaking
      if (!heard && age > 9000) { discard = true; return stopListening(); } // nothing said
      meterRaf = requestAnimationFrame(tick);
    };
    meterRaf = requestAnimationFrame(tick);
  } catch (e) { audioCtx = null; /* manual stop only */ }
}

function stopListening() {
  cancelAnimationFrame(meterRaf);
  clearTimeout(fallbackTimer);
  if (rec && rec.state !== 'inactive') rec.stop();
}

async function onRecorded() {
  cancelAnimationFrame(meterRaf);
  clearTimeout(fallbackTimer);
  if (audioCtx) { try { audioCtx.close(); } catch (e) {} audioCtx = null; }
  if (stream) stream.getTracks().forEach(t => t.stop());
  stream = null;
  const type = (rec && rec.mimeType) || 'audio/webm';
  const blob = new Blob(chunks, { type });
  chunks = [];
  if (discard) {
    setState('idle');
    addMsg('sys', 'I didn’t hear anything. Check your microphone and tap the mic to try again.');
    return;
  }
  if (blob.size < 1500) {
    setState('idle');
    addMsg('sys', 'That recording was too short. Tap the mic and try again.');
    return;
  }
  await ask({ audio: blob });
}

mic.addEventListener('click', () => {
  if (state === 'listening') stopListening();
  else if (state === 'thinking') { if (abortCtl) abortCtl.abort(); }
  else startListening();
});

/* ---------- typed input, chips, tools ---------- */
form.addEventListener('submit', e => {
  e.preventDefault();
  const q = input.value.trim();
  if (!q || state === 'thinking' || state === 'listening') return;
  input.value = '';
  stopSpeaking();
  ask({ text: q });
});
chips.addEventListener('click', e => {
  const b = e.target.closest('button[data-q]');
  if (b && state !== 'thinking' && state !== 'listening') { stopSpeaking(); ask({ text: b.dataset.q }); }
});
voiceBtn.addEventListener('click', () => {
  voiceOn = !voiceOn;
  voiceBtn.setAttribute('aria-pressed', String(voiceOn));
  voiceBtn.textContent = voiceOn ? '🔊 Voice on' : '🔇 Voice off';
  if (!voiceOn) stopSpeaking();
});
newBtn.addEventListener('click', () => {
  if (abortCtl) abortCtl.abort();
  if (state === 'listening') { discard = true; stopListening(); }
  stopSpeaking();
  history = [];
  log.replaceChildren();
  addMsg('bot', GREETING);
  setState('idle');
  input.focus();
});

/* ---------- eyes follow the pointer ---------- */
let ptr = null, ptrRaf = 0;
window.addEventListener('pointermove', e => {
  ptr = e;
  if (ptrRaf) return;
  ptrRaf = requestAnimationFrame(() => {
    ptrRaf = 0;
    const r = stage.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height * .4;
    const dx = ptr.clientX - cx, dy = ptr.clientY - cy, d = Math.hypot(dx, dy) || 1, k = Math.min(1, d / 380);
    stage.style.setProperty('--ex', (dx / d * 9 * k).toFixed(1));
    stage.style.setProperty('--ey', (dy / d * 6 * k).toFixed(1));
  });
});
document.addEventListener('pointerleave', () => { stage.style.setProperty('--ex', 0); stage.style.setProperty('--ey', 0); });
window.addEventListener('pagehide', () => { if (synth) synth.cancel(); });

/* ---------- init ---------- */
if (!window.isSecureContext) note.textContent = 'The microphone only works on https:// or http://localhost — you can still type your questions.';
else if (!navigator.mediaDevices || !window.MediaRecorder) note.textContent = 'This browser can’t record audio — you can still type your questions.';
addMsg('bot', GREETING);
setState('idle');
})();
