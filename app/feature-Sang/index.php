<?php
declare(strict_types=1);
define('ROOT',__DIR__);
date_default_timezone_set('Africa/Tunis');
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
$route = $_GET['r'] ?? 'home';
if (!is_string($route) || $route === '' || strlen($route) > 80) { http_response_code(400); exit('Paramètre de navigation invalide.'); }
$key=$method.' '.$route;
if(!isset($routes[$key])){http_response_code(404);$title='Page introuvable';echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>404</title><body><h1>Page introuvable</h1><a href="index.php">Retour à l’accueil</a></body></html>';exit;}
if($method==='POST') verify_csrf();
if (!empty($_SESSION['admin'])) {
    if (isset($_SESSION['admin_last_activity']) && time() - (int) $_SESSION['admin_last_activity'] > 1800) {
        unset($_SESSION['admin'], $_SESSION['admin_last_activity']);
        flash('Votre session administrateur a expiré après 30 minutes d’inactivité.', 'err');
        redirect('login');
    }
    $_SESSION['admin_last_activity'] = time();
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
[$class,$action]=$routes[$key];
try{(new $class())->$action();}
catch(PDOException $e){error_log((string)$e);http_response_code(500);echo 'Une erreur de base de données est survenue. Vérifiez la configuration et le schéma SQL.';}
catch(Throwable $e){error_log((string)$e);http_response_code(500);echo 'Une erreur inattendue est survenue.';}
