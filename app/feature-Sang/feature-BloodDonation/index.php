<?php
declare(strict_types=1);
define('ROOT',__DIR__);
$config=require ROOT.'/config/config.php';
$isHttps=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off');
session_name('saha_blood_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
ini_set('session.use_strict_mode','1');
session_start();
require ROOT.'/app/helpers.php';
if (!isset($_SESSION['csrf'])) csrf_token();
spl_autoload_register(function($c){ foreach(['Models','Controllers/Front','Controllers/Back'] as $d){$f=ROOT."/app/$d/$c.php";if(is_file($f)){require_once $f;return;}}});
$routes=require ROOT.'/app/routes.php';
$method=$_SERVER['REQUEST_METHOD']??'GET';
$key=$method.' '.($_GET['r']??'home');
if(!isset($routes[$key])){http_response_code(404);$title='Page introuvable';echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>404</title><body><h1>Page introuvable</h1><a href="index.php">Retour à l’accueil</a></body></html>';exit;}
if($method==='POST') verify_csrf();
[$class,$action]=$routes[$key];
try{(new $class())->$action();}
catch(PDOException $e){error_log((string)$e);http_response_code(500);echo 'Une erreur de base de données est survenue. Vérifiez la configuration et le schéma SQL.';}
catch(Throwable $e){error_log((string)$e);http_response_code(500);echo 'Une erreur inattendue est survenue.';}
