<?php
session_start();
define('ROOT', __DIR__);
$config = require ROOT . '/config/config.php';
require ROOT . '/app/helpers.php';
spl_autoload_register(function ($c) {
    foreach (['Models', 'Controllers/Front', 'Controllers/Back'] as $d) {
        $f = ROOT . "/app/$d/$c.php";
        if (is_file($f)) { require $f; return; }
    }
});
$routes = require ROOT . '/app/routes.php';
$key = ($_SERVER['REQUEST_METHOD'] === 'POST' ? 'POST ' : 'GET ') . ($_GET['r'] ?? 'home');
if (!isset($routes[$key])) { http_response_code(404); exit('404 - Page introuvable'); }
[$class, $method] = $routes[$key];
try { (new $class)->$method(); }
catch (PDOException $e) { exit('Erreur base de données : importez database/schema.sql et vérifiez config/config.php.<br><small>' . e($e->getMessage()) . '</small>'); }
