(()=>{const $=s=>document.querySelector(s),el=(t,c,x)=>{const e=document.createElement(t);if(c)e.className=c;if(x!=null)e.textContent=x;return e};
let csrf='',me=null,cur=null,sig='',edit=0,tab='login',lastMax=0,rec=null,tm=0;const picks=new Map();
async function api(a,body,form){const o={credentials:'same-origin'};if(body||form){o.method='POST';o.headers={'X-CSRF':csrf};if(form)o.body=form;else{o.headers['Content-Type']='application/json';o.body=JSON.stringify(body)}}
 const r=await fetch('ping-api.php?a='+a,o),d=await r.json().catch(()=>({error:'Server error'}));if(!r.ok)throw new Error(d.error||'Something went wrong');return d}
const T=s=>new Date(s.replace(' ','T')+'+05:30'),hm=d=>d.toLocaleTimeString([],{hour:'numeric',minute:'2-digit'}),fmt=s=>Math.floor(s/60)+':'+String(s%60).padStart(2,'0');
const day=d=>{const n=new Date(),y=new Date(n-864e5),f=x=>x.toDateString();return f(d)==f(n)?'Today':f(d)==f(y)?'Yesterday':d.toLocaleDateString([],{day:'numeric',month:'short',year:'numeric'})};
const people=(box,list,pick)=>{box.replaceChildren(...list.map(u=>{const b=el('button','person',u.display_name+'  @'+u.username);b.type='button';b.onclick=()=>pick(u);return b}))};
const debounce=(f,ms)=>{let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>f(...a),ms)}};
async function chatsLoad(){try{const l=await api('chats'),box=$('#pChats');box.replaceChildren(...l.map(c=>{const b=el('button','chat'+(cur&&cur.id==c.id?' on':''));b.type='button';
 const top=el('div','row');top.append(el('b',0,(c.type=='group'?'👥 ':'')+c.title),el('small',0,hm(T(c.last_at))));
 const bt=el('div','row');bt.append(el('span','last',c.last_text||'No messages yet'));if(+c.unread&&!(cur&&cur.id==c.id))bt.append(el('span','badge2',c.unread));
 b.append(top,bt);b.onclick=()=>pickChat(c);return b}));if(cur){const c=l.find(x=>x.id==cur.id);if(c)cur=c}}catch(e){}}
function pickChat(c){cur=c;sig='';lastMax=0;endEdit();$('#pEmpty').hidden=true;$('#pChat').hidden=false;$('#pTitle').textContent=c.title;$('#pSub').textContent='';$('#pMsgs').replaceChildren();load().then(chatsLoad);$('#pText').focus()}
function shake(){const m=$('.ping-main');m.classList.remove('shake');void m.offsetWidth;m.classList.add('shake')}
async function load(){if(!cur)return;try{const d=await api('messages&chat_id='+cur.id),s=JSON.stringify(d.messages),mx=Math.max(0,...d.messages.map(m=>m.id));
 $('#pSub').textContent=cur.type=='group'?d.members.join(', '):'';
 if(lastMax&&d.messages.some(m=>m.id>lastMax&&m.kind=='ping'&&m.sender_id!=me.id&&!m.del))shake();lastMax=mx;
 if(s!=sig&&![...document.querySelectorAll('#pMsgs audio')].some(a=>!a.paused)){sig=s;render(d.messages)}}catch(e){}}
function render(list){const box=$('#pMsgs'),stick=box.scrollTop+box.clientHeight>box.scrollHeight-80;box.replaceChildren();let ld='';
 for(const m of list){const d=T(m.created_at),dl=day(d);if(dl!=ld){box.append(el('div','sep',dl));ld=dl}
  const mine=m.sender_id==me.id,row=el('div','msg '+(mine?'me':'them')+(m.kind=='ping'&&!m.del?' pingmsg':''));
  if(!mine&&cur.type=='group')row.append(el('small','who',m.name));
  if(m.del)row.append(el('i','gone','🚫 This message was deleted'));
  else if(m.kind=='voice'){const a=el('audio');a.controls=true;a.preload='none';a.src='ping-api.php?a=audio&id='+m.id;row.append(a,el('small','dur','🎤 '+fmt(m.duration)))}
  else if(m.kind=='ping')row.append(el('span','ringer','🔔'),el('b',0,mine?' You pinged':' '+m.name+' pinged you'));
  else row.append(el('span','tx',m.body));
  const meta=el('small','meta',hm(d)+(m.edited_at&&!m.del?' · edited':''));meta.title=d.toLocaleString([],{dateStyle:'full',timeStyle:'medium'});row.append(meta);
  if(mine&&!m.del){const ac=el('div','acts'),x=el('button',0,'🗑️');x.type='button';x.title='Delete';x.onclick=()=>del(m.id);
   if(m.kind=='text'){const e=el('button',0,'✏️');e.type='button';e.title='Edit';e.onclick=()=>{edit=m.id;$('#pText').value=m.body;$('#pEditing').hidden=false;$('#pText').focus()};ac.append(e)}ac.append(x);row.append(ac)}
  box.append(row)}
 if(stick)box.scrollTop=box.scrollHeight}
function endEdit(){edit=0;$('#pEditing').hidden=true;$('#pText').value=''}
async function del(id){if(!confirm('Delete this message for everyone?'))return;try{await api('delete',{id});load();chatsLoad()}catch(e){alert(e.message)}}
async function send(kind){const t=$('#pText').value.trim();if(!cur||(!kind&&!t))return;
 try{if(edit){await api('edit',{id:edit,body:t});endEdit()}else{await api('send',{chat_id:cur.id,body:kind?'':t,kind});if(!kind)$('#pText').value=''}sig='';load();chatsLoad()}catch(e){alert(e.message)}}
$('#pSend').onclick=()=>send();$('#pPing').onclick=()=>send('ping');$('#pCancel').onclick=endEdit;
$('#pText').onkeydown=e=>{if(e.key=='Enter')send();if(e.key=='Escape'&&edit)endEdit()};
$('#pMic').onclick=async()=>{const b=$('#pMic');if(rec){rec.stop();return}
 if(!navigator.mediaDevices||!window.MediaRecorder)return alert('Voice messages need a modern browser on https:// or localhost.');
 try{const st=await navigator.mediaDevices.getUserMedia({audio:true}),r=new MediaRecorder(st),ch=[],t0=Date.now();rec=r;
  r.ondataavailable=e=>e.data.size&&ch.push(e.data);b.classList.add('rec');b.textContent='⏹';
  tm=setInterval(()=>{$('#pText').placeholder='🔴 Recording '+fmt(Math.round((Date.now()-t0)/1000))+' · tap ⏹ to send'},250);
  r.onstop=async()=>{st.getTracks().forEach(t=>t.stop());clearInterval(tm);rec=null;b.classList.remove('rec');b.textContent='🎤';$('#pText').placeholder='Type a message…';
   const s=Math.round((Date.now()-t0)/1000);if(s<1)return;const f=new FormData();f.append('chat_id',cur.id);f.append('duration',s);f.append('audio',new Blob(ch,{type:r.mimeType}),'voice');
   try{await api('voice',0,f);sig='';load();chatsLoad()}catch(e){alert(e.message)}};r.start()}catch(e){alert('Microphone access was blocked.')}};
$('#pSearch').oninput=debounce(async()=>{const v=$('#pSearch').value.trim();if(!v){$('#pFound').replaceChildren();return}
 try{people($('#pFound'),await api('users&q='+encodeURIComponent(v)),async u=>{const{id}=await api('open',{user_id:u.id});$('#pSearch').value='';$('#pFound').replaceChildren();await chatsLoad();pickChat({id,type:'direct',title:u.display_name})})}catch(e){}},250);
$('#pNewG').onclick=()=>{picks.clear();$('#gName').value='';$('#gPick').replaceChildren();$('#gErr').hidden=true;$('#pGroup').hidden=false};$('#gClose').onclick=()=>$('#pGroup').hidden=true;
$('#gSearch').oninput=debounce(async()=>{const v=$('#gSearch').value.trim();if(!v){$('#gFound').replaceChildren();return}
 try{people($('#gFound'),await api('users&q='+encodeURIComponent(v)),u=>{picks.set(u.id,u.display_name);$('#gSearch').value='';$('#gFound').replaceChildren();
  $('#gPick').replaceChildren(...[...picks].map(([id,n])=>{const c=el('button','chip',n+' ✕');c.type='button';c.onclick=()=>{picks.delete(id);c.remove()};return c}))})}catch(e){}},250);
$('#gMake').onclick=async()=>{try{const n=$('#gName').value.trim(),{id}=await api('group',{name:n,members:[...picks.keys()]});$('#pGroup').hidden=true;await chatsLoad();pickChat({id,type:'group',title:n})}catch(e){$('#gErr').textContent=e.message;$('#gErr').hidden=false}};
document.querySelectorAll('.ptabs button').forEach(b=>b.onclick=()=>{tab=b.dataset.t;document.querySelectorAll('.ptabs button').forEach(x=>x.classList.toggle('on',x==b));$('#pForm [name=display_name]').hidden=tab!='register'});
$('#pForm').onsubmit=async e=>{e.preventDefault();const f=Object.fromEntries(new FormData(e.target));try{await api(tab,f);location.reload()}catch(x){$('#pErr').textContent=x.message;$('#pErr').hidden=false}};
$('#pOut').onclick=async()=>{await api('logout',{});location.reload()};
(async()=>{try{const d=await api('me');csrf=d.csrf;if(d.user){me=d.user;$('#pApp').hidden=false;$('#pMe').textContent=me.display_name+' (@'+me.username+')';chatsLoad();setInterval(()=>{if(!document.hidden){chatsLoad();load()}},3000)}else $('#pAuth').hidden=false}
 catch(e){$('#pAuth').hidden=false;$('#pErr').textContent='Ping is unavailable right now.';$('#pErr').hidden=false}})();
})();
