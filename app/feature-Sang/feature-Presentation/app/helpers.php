<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $r = 'home'): string { return 'index.php?r=' . $r; }
function asset(string $p): string { return rtrim(dirname($_SERVER['SCRIPT_NAME']), '/') . '/assets/' . $p; }
function shared(string $p): string { return rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/') . '/shared/' . $p; }
function view(string $page, array $d = [], string $layout = 'layout') {
    extract($d); ob_start();
    require ROOT . "/app/Views/pages/$page.php";
    $content = ob_get_clean();
    require ROOT . "/app/Views/$layout.php";
}
