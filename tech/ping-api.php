<?php
require __DIR__.'/ping-config.php';
session_start();
$a=$_GET['a']??'';$uid=(int)($_SESSION['ping_uid']??0);
$_SESSION['ping_csrf']??=bin2hex(random_bytes(16));
function out($d,$c=200){http_response_code($c);header('Content-Type: application/json; charset=utf-8');echo json_encode($d,JSON_INVALID_UTF8_SUBSTITUTE);exit;}
if($a=='unread'&&!$uid)out(['n'=>0]);
if($a=='me'&&!$uid)out(['user'=>null,'csrf'=>$_SESSION['ping_csrf']]);
if($_SERVER['REQUEST_METHOD']=='POST'&&!hash_equals($_SESSION['ping_csrf'],$_SERVER['HTTP_X_CSRF']??''))out(['error'=>'Session expired. Reload the page.'],403);
$in=$_POST?:(json_decode(file_get_contents('php://input'),true)?:[]);
try{$db=pdb();}catch(Throwable $e){out(['error'=>'Ping database unavailable. Check ping-config.php.'],500);}
$q=function($sql,$p=[])use($db){$s=$db->prepare($sql);$s->execute($p);return $s;};
$now=date('Y-m-d H:i:s');$dir=__DIR__.'/ping_uploads';
if($a=='register'||$a=='login'){
 $un=strtolower(trim($in['username']??''));$pw=(string)($in['password']??'');
 if($a=='register'){$dn=trim($in['display_name']??'')?:$un;
  if(!preg_match('/^[a-z0-9_]{3,30}$/',$un)||strlen($pw)<6)out(['error'=>'Username: 3-30 letters, numbers or _. Password: 6+ characters.'],400);
  if($q('SELECT 1 FROM ping_users WHERE username=?',[$un])->fetch())out(['error'=>'That username is taken.'],409);
  $q('INSERT INTO ping_users(username,display_name,password_hash,created_at) VALUES(?,?,?,?)',[$un,mb_substr($dn,0,60),password_hash($pw,PASSWORD_DEFAULT),$now]);$id=(int)$db->lastInsertId();
 }else{$u=$q('SELECT id,password_hash FROM ping_users WHERE username=?',[$un])->fetch();
  if(!$u||!password_verify($pw,$u['password_hash']))out(['error'=>'Wrong username or password.'],401);$id=(int)$u['id'];}
 session_regenerate_id(true);$_SESSION['ping_uid']=$id;out(['ok'=>1]);}
if($a=='logout'){unset($_SESSION['ping_uid']);out(['ok'=>1]);}
if(!$uid)out(['error'=>'Please sign in.'],401);
$q('UPDATE ping_users SET last_seen=? WHERE id=?',[$now,$uid]);
$mem=fn($c)=>(bool)$q('SELECT 1 FROM ping_members WHERE chat_id=? AND user_id=?',[(int)$c,$uid])->fetch();
$add=function($c,$k,$b=null,$f=null,$d=0)use($q,$db,$uid,$now){$q('INSERT INTO ping_messages(chat_id,sender_id,kind,body,audio_file,duration,created_at) VALUES(?,?,?,?,?,?,?)',[$c,$uid,$k,$b,$f,$d,$now]);return (int)$db->lastInsertId();};
switch($a){
case 'me':$u=$q('SELECT id,username,display_name FROM ping_users WHERE id=?',[$uid])->fetch();if(!$u){unset($_SESSION['ping_uid']);out(['user'=>null,'csrf'=>$_SESSION['ping_csrf']]);}out(['user'=>$u,'csrf'=>$_SESSION['ping_csrf']]);
case 'users':$s='%'.str_replace(['%','_'],['\%','\_'],trim($_GET['q']??'')).'%';
 out($q('SELECT id,username,display_name FROM ping_users WHERE id<>? AND (username LIKE ? OR display_name LIKE ?) ORDER BY display_name LIMIT 20',[$uid,$s,$s])->fetchAll());
case 'unread':out(['n'=>(int)$q("SELECT COUNT(*) FROM ping_messages m JOIN ping_members p ON p.chat_id=m.chat_id AND p.user_id=? WHERE m.id>p.last_read_id AND m.sender_id<>? AND m.deleted_at IS NULL",[$uid,$uid])->fetchColumn()]);
case 'chats':out($q("SELECT c.id,c.type,IF(c.type='group',c.name,(SELECT u.display_name FROM ping_members x JOIN ping_users u ON u.id=x.user_id WHERE x.chat_id=c.id AND x.user_id<>?  LIMIT 1)) title,
 (SELECT COUNT(*) FROM ping_messages m WHERE m.chat_id=c.id AND m.id>pm.last_read_id AND m.sender_id<>? AND m.deleted_at IS NULL) unread,
 (SELECT CASE WHEN deleted_at IS NOT NULL THEN 'Message deleted' WHEN kind='voice' THEN '🎤 Voice message' WHEN kind='ping' THEN '🔔 Ping' ELSE body END FROM ping_messages WHERE chat_id=c.id ORDER BY id DESC LIMIT 1) last_text,
 COALESCE((SELECT created_at FROM ping_messages WHERE chat_id=c.id ORDER BY id DESC LIMIT 1),c.created_at) last_at
 FROM ping_chats c JOIN ping_members pm ON pm.chat_id=c.id AND pm.user_id=? ORDER BY last_at DESC",[$uid,$uid,$uid])->fetchAll());
case 'open':$o=(int)($in['user_id']??0);if($o==$uid||!$q('SELECT 1 FROM ping_users WHERE id=?',[$o])->fetch())out(['error'=>'User not found.'],404);
 $c=$q("SELECT c.id FROM ping_chats c JOIN ping_members a ON a.chat_id=c.id AND a.user_id=? JOIN ping_members b ON b.chat_id=c.id AND b.user_id=? WHERE c.type='direct' LIMIT 1",[$uid,$o])->fetchColumn();
 if(!$c){$q("INSERT INTO ping_chats(type,created_by,created_at) VALUES('direct',?,?)",[$uid,$now]);$c=(int)$db->lastInsertId();foreach([$uid,$o] as $m)$q('INSERT INTO ping_members(chat_id,user_id,joined_at) VALUES(?,?,?)',[$c,$m,$now]);}
 out(['id'=>(int)$c]);
case 'group':$n=trim($in['name']??'');$ids=array_values(array_unique(array_filter(array_map('intval',$in['members']??[]),fn($i)=>$i!=$uid)));
 if($n===''||!$ids)out(['error'=>'Enter a group name and add at least one person.'],400);
 $ok=$q('SELECT id FROM ping_users WHERE id IN ('.implode(',',array_fill(0,count($ids),'?')).')',$ids)->fetchAll(PDO::FETCH_COLUMN);
 $q("INSERT INTO ping_chats(type,name,created_by,created_at) VALUES('group',?,?,?)",[mb_substr($n,0,80),$uid,$now]);$c=(int)$db->lastInsertId();
 foreach(array_merge([$uid],$ok) as $m)$q('INSERT INTO ping_members(chat_id,user_id,joined_at) VALUES(?,?,?)',[$c,$m,$now]);out(['id'=>$c]);
case 'messages':$c=(int)($_GET['chat_id']??0);if(!$mem($c))out(['error'=>'No access.'],403);
 $r=array_reverse($q('SELECT m.id,m.sender_id,u.display_name name,m.kind,m.body,m.duration,m.created_at,m.edited_at,(m.deleted_at IS NOT NULL) del FROM ping_messages m JOIN ping_users u ON u.id=m.sender_id WHERE m.chat_id=? ORDER BY m.id DESC LIMIT 150',[$c])->fetchAll());
 foreach($r as &$m){$m['id']=(int)$m['id'];$m['sender_id']=(int)$m['sender_id'];$m['del']=(bool)$m['del'];if($m['del'])$m['body']=null;}
 if($r)$q('UPDATE ping_members SET last_read_id=? WHERE chat_id=? AND user_id=?',[end($r)['id'],$c,$uid]);
 out(['messages'=>$r,'members'=>$q('SELECT u.display_name FROM ping_members p JOIN ping_users u ON u.id=p.user_id WHERE p.chat_id=? ORDER BY u.display_name',[$c])->fetchAll(PDO::FETCH_COLUMN)]);
case 'send':$c=(int)($in['chat_id']??0);if(!$mem($c))out(['error'=>'No access.'],403);
 $k=($in['kind']??'')=='ping'?'ping':'text';$b=trim($in['body']??'');if($k=='text'&&($b===''||mb_strlen($b)>2000))out(['error'=>'Message is empty or too long.'],400);
 out(['id'=>$add($c,$k,$k=='ping'?null:$b)]);
case 'voice':$c=(int)($in['chat_id']??0);$f=$_FILES['audio']??null;
 if(!$mem($c)||!$f||$f['error']||$f['size']>4000000||$f['size']<200)out(['error'=>'Voice message failed or is too large (max 4 MB).'],400);
 $mt=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
 $ext=['audio/webm'=>'webm','video/webm'=>'webm','audio/ogg'=>'ogg','video/ogg'=>'ogg','audio/mp4'=>'m4a','video/mp4'=>'m4a','audio/x-m4a'=>'m4a','audio/mpeg'=>'mp3','audio/wav'=>'wav','audio/x-wav'=>'wav'][$mt]??null;
 if(!$ext)out(['error'=>'Unsupported audio format.'],415);
 if(!is_dir($dir))mkdir($dir,0755,true);if(!is_file("$dir/.htaccess"))file_put_contents("$dir/.htaccess","<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
 $n=bin2hex(random_bytes(12)).".$ext";if(!move_uploaded_file($f['tmp_name'],"$dir/$n"))out(['error'=>'Could not save audio.'],500);
 out(['id'=>$add($c,'voice',null,$n,max(0,min(600,(int)($in['duration']??0))))]);
case 'edit':$s=$q("UPDATE ping_messages SET body=?,edited_at=? WHERE id=? AND sender_id=? AND kind='text' AND deleted_at IS NULL",[mb_substr(trim($in['body']??''),0,2000),$now,(int)($in['id']??0),$uid]);
 if(!$s->rowCount()||trim($in['body']??'')==='')out(['error'=>'Could not edit that message.'],400);out(['ok'=>1]);
case 'delete':$m=$q('SELECT id,audio_file FROM ping_messages WHERE id=? AND sender_id=? AND deleted_at IS NULL',[(int)($in['id']??0),$uid])->fetch();if(!$m)out(['error'=>'Message not found.'],404);
 if($m['audio_file'])@unlink("$dir/".basename($m['audio_file']));
 $q('UPDATE ping_messages SET deleted_at=?,body=NULL,audio_file=NULL WHERE id=?',[$now,$m['id']]);out(['ok'=>1]);
case 'audio':$m=$q('SELECT m.audio_file FROM ping_messages m JOIN ping_members p ON p.chat_id=m.chat_id AND p.user_id=? WHERE m.id=? AND m.audio_file IS NOT NULL',[$uid,(int)($_GET['id']??0)])->fetch();
 $p=$m?"$dir/".basename($m['audio_file']):'';if(!$m||!is_file($p)){http_response_code(404);exit;}
 $sz=filesize($p);$st=0;$en=$sz-1;
 if(preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE']??'',$r)){if($r[1]!==''){$st=(int)$r[1];if($r[2]!=='')$en=min($en,(int)$r[2]);}elseif($r[2]!=='')$st=max(0,$sz-(int)$r[2]);
  if($st>$en){http_response_code(416);exit;}http_response_code(206);header("Content-Range: bytes $st-$en/$sz");}
 header('Content-Type: '.['webm'=>'audio/webm','ogg'=>'audio/ogg','m4a'=>'audio/mp4','mp3'=>'audio/mpeg','wav'=>'audio/wav'][pathinfo($p,PATHINFO_EXTENSION)]);
 header('Accept-Ranges: bytes');header('Content-Length: '.($en-$st+1));header('X-Content-Type-Options: nosniff');
 $h=fopen($p,'rb');fseek($h,$st);echo fread($h,$en-$st+1);fclose($h);exit;
default:out(['error'=>'Unknown action.'],400);}
