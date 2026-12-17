</main><footer><img src="logo.png" alt="" width="40"><p>© <?=date('Y')?> Tech Source · Creativity at its peak!</p></footer>
<div id="chat"><button id="chatBtn" aria-label="Open AI Learning Agent">🤖</button>
<div id="chatBox" hidden><div class="ch"><div><b>AI Learning Agent</b><small>Ask about tech, coding, or what to learn next.</small></div><button id="newChat" type="button" aria-label="Start a new chat">New chat</button></div><div id="msgs" aria-live="polite"></div>
<div class="cf"><input id="q" maxlength="1000" placeholder="Ask about any technology…" aria-label="Your message"><button id="send" type="button">Send</button></div></div></div>
<div class="ambient-bot" aria-hidden="true">🤖</div>
<script src="app.js"></script><?php foreach(($scripts??[]) as $js):?><script src="<?=e($js)?>"></script><?php endforeach;?></body></html>
