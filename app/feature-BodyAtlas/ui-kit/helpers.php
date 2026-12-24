<?php
declare(strict_types=1);

if (!function_exists('base_url')) {
    function base_url(string $path = ''): string
    {
        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $basePath = dirname($scriptName);
        if (basename($basePath) === 'ui-kit') {
            $basePath = dirname($basePath);
        }
        $basePath = rtrim($basePath, '/.');
        if ($basePath === '/') { $basePath = ''; }
        $path = ltrim($path, '/');
        return $basePath . ($path === '' ? '' : '/' . $path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $url = base_url($path);
        $file = dirname(__DIR__) . '/' . ltrim($path, '/');
        if (is_file($file)) {
            $url .= '?v=' . filemtime($file);
        }
        return $url;
    }
}

if (!function_exists('navActive')) {
    function navActive(string $key): string
    {
        return (string)($GLOBALS['currentPage'] ?? '') === $key ? 'active' : '';
    }
}
