<?php $page='ping';$title='Ping';$styles=['ping.css'];$scripts=['ping.js'];include 'header.php';?>
<section class="wrap ping-wrap">
<div id="pAuth" class="ping-auth card" hidden><div class="bell">🔔</div><h1>Ping</h1><p class="lead">Message people, make groups and send voice notes, right inside Tech Source.</p>
<div class="ptabs"><button type="button" class="on" data-t="login">Sign in</button><button type="button" data-t="register">Create account</button></div>
<form id="pForm" class="form"><input name="display_name" placeholder="Your name" maxlength="60" hidden><input name="username" placeholder="Username" maxlength="30" required autocomplete="username"><input name="password" type="password" placeholder="Password (min 6)" required autocomplete="current-password"><p class="alert bad" id="pErr" hidden></p><button class="btn">Continue</button></form></div>
<div id="pApp" class="ping-app" hidden>
<aside class="ping-side"><div class="ping-me"><b id="pMe"></b><button id="pOut" class="btn ghost sm" type="button">Sign out</button></div>
<input id="pSearch" placeholder="Search people to chat…" autocomplete="off"><div id="pFound"></div><button id="pNewG" class="btn sm" type="button">＋ New group</button><div id="pChats"></div></aside>
<section class="ping-main"><div id="pEmpty" class="ping-empty">👈 Pick a chat or search for someone to start.</div>
<div id="pChat" hidden><div class="ping-head"><div><b id="pTitle"></b><small id="pSub"></small></div><button id="pPing" class="btn sm" type="button">🔔 Ping</button></div>
<div id="pMsgs"></div><div id="pEditing" hidden>✏️ Editing message <button id="pCancel" type="button" aria-label="Cancel edit">✕</button></div>
<div class="ping-compose"><input id="pText" maxlength="2000" placeholder="Type a message…"><button id="pMic" type="button" aria-label="Record voice message">🎤</button><button id="pSend" class="btn sm" type="button">Send</button></div></div></section></div>
<div id="pGroup" class="ping-modal" hidden><div class="card"><h3>New group</h3><input id="gName" placeholder="Group name" maxlength="80"><input id="gSearch" placeholder="Add people…" autocomplete="off"><div id="gFound"></div><div id="gPick"></div><p class="alert bad" id="gErr" hidden></p><div><button id="gMake" class="btn sm" type="button">Create</button> <button id="gClose" class="btn ghost sm" type="button">Cancel</button></div></div></div>
</section>
<?php include 'footer.php';?>
