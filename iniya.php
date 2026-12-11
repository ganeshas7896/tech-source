<?php $page='iniya';$title='Iniya AI';$styles=['iniya.css'];include 'header.php';?>
<section class="iniya">
 <div class="ini-stage" id="iniStage" data-state="idle">
  <svg class="ini-bot" viewBox="0 0 360 430" role="img" aria-label="Iniya AI animated robot face">
   <defs>
    <linearGradient id="iniShell" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f7fafe"/><stop offset="1" stop-color="#a9bbd2"/></linearGradient>
    <linearGradient id="iniBody" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#cdd9e8"/><stop offset=".6" stop-color="#8095b0"/><stop offset="1" stop-color="#8095b0" stop-opacity="0"/></linearGradient>
    <radialGradient id="iniHalo"><stop offset="0" stop-color="currentColor" stop-opacity=".38"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></radialGradient>
   </defs>
   <circle class="ini-halo" cx="180" cy="190" r="172" fill="url(#iniHalo)"/>
   <circle class="ini-ring" cx="180" cy="186" r="168" fill="none" stroke="currentColor" stroke-width="2.5" stroke-dasharray="4 16" stroke-linecap="round"/>

   <g class="ini-float">
    <!-- body -->
    <path d="M78 428 Q78 322 180 314 Q282 322 282 428 Z" fill="url(#iniBody)"/>
    <circle class="ini-led" cx="180" cy="362" r="11" fill="currentColor"/>
    <rect x="150" y="282" width="60" height="30" rx="9" fill="#6c819c"/>

    <!-- head (nods while speaking) -->
    <g class="ini-head">
     <line x1="180" y1="62" x2="180" y2="36" stroke="#8aa0bb" stroke-width="6" stroke-linecap="round"/>
     <circle class="ini-bulb" cx="180" cy="26" r="10" fill="currentColor"/>

     <rect x="46" y="160" width="28" height="78" rx="14" fill="#8aa0bb"/>
     <rect x="286" y="160" width="28" height="78" rx="14" fill="#8aa0bb"/>
     <rect class="ini-earlight" x="55" y="183" width="10" height="32" rx="5" fill="currentColor"/>
     <rect class="ini-earlight" x="295" y="183" width="10" height="32" rx="5" fill="currentColor"/>
     <path class="ini-wave" d="M38 172 Q24 199 38 226" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
     <path class="ini-wave w2" d="M26 156 Q4 199 26 242" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
     <path class="ini-wave" d="M322 172 Q336 199 322 226" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>
     <path class="ini-wave w2" d="M334 156 Q356 199 334 242" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"/>

     <rect x="64" y="58" width="232" height="226" rx="78" fill="url(#iniShell)" stroke="#fff" stroke-opacity=".55" stroke-width="2"/>
     <rect x="90" y="96" width="180" height="152" rx="52" fill="#0a1222"/>
     <rect class="ini-edge" x="90" y="96" width="180" height="152" rx="52" fill="none" stroke="currentColor" stroke-width="2.5"/>

     <ellipse cx="117" cy="208" rx="13" ry="7" fill="#fb7185" opacity=".3"/>
     <ellipse cx="243" cy="208" rx="13" ry="7" fill="#fb7185" opacity=".3"/>

     <g class="ini-look"><g class="ini-blink">
      <rect class="ini-eye" x="124" y="128" width="34" height="48" rx="17"/>
      <rect class="ini-eye" x="202" y="128" width="34" height="48" rx="17"/>
      <circle cx="136" cy="143" r="5.5" fill="#fff" opacity=".85"/>
      <circle cx="214" cy="143" r="5.5" fill="#fff" opacity=".85"/>
     </g></g>

     <path class="ini-smile" d="M150 206 Q180 234 210 206" fill="none" stroke="currentColor" stroke-width="7" stroke-linecap="round"/>
     <ellipse class="ini-talk" cx="180" cy="214" rx="21" ry="14" fill="currentColor"/>
    </g>
   </g>
  </svg>

  <h1 class="ini-name">Iniya <span>AI</span></h1>
  <p class="ini-tag">Your Tech Source voice assistant</p>
  <div class="ini-status" role="status" aria-live="polite"><i></i><span id="iniStatus">Ready — tap the mic and speak</span></div>
 </div>

 <div class="ini-panel">
  <div class="ini-bar">
   <b>Conversation</b>
   <div class="ini-tools">
    <label class="ini-lang">Language
     <select id="iniLang" aria-label="Speech language"><option value="">Auto</option><option value="en">English</option><option value="ta">தமிழ்</option><option value="hi">हिन्दी</option></select>
    </label>
    <button type="button" id="iniVoice" class="ini-tool" aria-pressed="true" title="Speak replies aloud">🔊 Voice on</button>
    <button type="button" id="iniNew" class="ini-tool" title="Start a new conversation">New chat</button>
   </div>
  </div>

  <div id="iniLog" role="log" aria-live="polite" aria-label="Conversation with Iniya AI"></div>

  <div class="ini-chips" id="iniChips">
   <button type="button" data-q="What does Tech Source do?">What does Tech Source do?</button>
   <button type="button" data-q="Explain what an API is in simple words.">Explain an API</button>
   <button type="button" data-q="How should I start learning Python?">Learn Python</button>
   <button type="button" data-q="Why is automation testing important?">Automation testing</button>
  </div>

  <div class="ini-controls">
   <button type="button" id="iniMic" class="ini-mic" aria-label="Start talking" aria-pressed="false">
    <svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3M8.5 21h7"/></svg>
   </button>
   <form id="iniForm" class="ini-form" autocomplete="off">
    <input id="iniText" maxlength="1000" placeholder="…or type your question" aria-label="Type your question">
    <button class="btn" id="iniSend">Send</button>
   </form>
  </div>
  <p class="ini-note" id="iniNote">Tap the mic, ask your question, and pause — Iniya answers out loud.</p>
 </div>
</section>
<script src="iniya.js" defer></script>
<?php include 'footer.php';?>
