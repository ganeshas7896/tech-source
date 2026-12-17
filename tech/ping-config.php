<?php
// Ping uses its OWN database. On InfinityFree: create a 2nd database in the control panel and put its details here.
const PING_DB_HOST='',PING_DB_NAME='',PING_DB_USER='if0_43270119',PING_DB_PASS='techsource1234';
date_default_timezone_set('Asia/Kolkata'); // all message dates/times are stored in IST (+05:30)
function pdb(){static $p;if($p)return $p;
 $o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
 try{$p=new PDO('mysql:host='.PING_DB_HOST.';dbname='.PING_DB_NAME.';charset=utf8mb4',PING_DB_USER,PING_DB_PASS,$o);}
 catch(PDOException $e){$x=new PDO('mysql:host='.PING_DB_HOST.';charset=utf8mb4',PING_DB_USER,PING_DB_PASS,$o);
  $x->exec('CREATE DATABASE IF NOT EXISTS `'.PING_DB_NAME.'` CHARACTER SET utf8mb4');
  $p=new PDO('mysql:host='.PING_DB_HOST.';dbname='.PING_DB_NAME.';charset=utf8mb4',PING_DB_USER,PING_DB_PASS,$o);}
 $p->exec("SET time_zone='+05:30'");
 if(empty($_SESSION['ping_schema'])){foreach(preg_split('/;\s*\n/',file_get_contents(__DIR__.'/ping_database.sql')) as $q)if(stripos(trim($q),'CREATE TABLE')===0)$p->exec($q);$_SESSION['ping_schema']=1;}
 return $p;}
