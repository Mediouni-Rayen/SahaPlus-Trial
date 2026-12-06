<?php
declare(strict_types=1);
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $r='home', array $params=[]): string {
    $query = ['r'=>$r] + $params;
    return 'index.php?' . http_build_query($query);
}
function redirect(string $r, array $params=[]): never { header('Location: '.url($r,$params), true, 303); exit; }
function flash(string $m,string $t='ok'): void { $_SESSION['flash']=[$m,$t]; }
function uid(): string { return $_SESSION['uid'] ??= bin2hex(random_bytes(16)); }
function require_admin(): void { if (empty($_SESSION['admin'])) { flash('Veuillez vous connecter pour accéder à cette page.','err'); redirect('login'); } }
function asset(string $p): string { return rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'),'/').'/assets/'.ltrim($p,'/'); }
function shared_asset(string $p): string { return rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'),'/').'/shared/assets/'.ltrim($p,'/'); }
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void {
 if ($_SERVER['REQUEST_METHOD']==='POST') {
   $sent=(string)($_POST['_csrf']??'');
   if ($sent==='' || !hash_equals(csrf_token(),$sent)) { http_response_code(419); exit('Session expirée ou formulaire invalide. Rechargez la page.'); }
 }
}
function status_label(string $s): string { return ['pending'=>'En attente','confirmed'=>'Confirmé','done'=>'Effectué','cancelled'=>'Annulé'][$s] ?? 'Inconnu'; }
function urgency_label(string $s): string { return ['normal'=>'Normal','low'=>'Faible','critical'=>'Critique'][$s] ?? 'Inconnu'; }
function compat(): array { return ['O-'=>['O-','O+','A-','A+','B-','B+','AB-','AB+'],'O+'=>['O+','A+','B+','AB+'],'A-'=>['A-','A+','AB-','AB+'],'A+'=>['A+','AB+'],'B-'=>['B-','B+','AB-','AB+'],'B+'=>['B+','AB+'],'AB-'=>['AB-','AB+'],'AB+'=>['AB+']]; }
function view(string $page,array $d=[],string $layout='layout_front'): void {
 extract($d, EXTR_SKIP); ob_start(); require ROOT."/app/Views/pages/$page.php"; $content=ob_get_clean(); require ROOT."/app/Views/$layout.php";
}


/** Limiteur persistant local : le fichier est partagé entre sessions du même serveur. */
function server_rate_limit(string $scope, int $limit, int $windowSeconds, bool $perSession = false): bool
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $identity = $perSession ? session_id() : $ip;
    $key = hash('sha256', $scope . '|' . $ip . '|' . $identity);
    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sahaplus-rate-limit';
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        return false;
    }
    $path = $directory . DIRECTORY_SEPARATOR . $key . '.json';
    $handle = fopen($path, 'c+');
    if (!$handle) {
        return false;
    }
    flock($handle, LOCK_EX);
    $raw = stream_get_contents($handle);
    $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
    $now = time();
    if (!is_array($state) || $now - (int) ($state['start'] ?? 0) >= $windowSeconds) {
        $state = ['start' => $now, 'count' => 0];
    }
    $allowed = (int) $state['count'] < $limit;
    if ($allowed) {
        $state['count']++;
    }
    rewind($handle);
    ftruncate($handle, 0);
    fwrite($handle, json_encode($state));
    fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    return $allowed;
}


function server_rate_limit_clear(string $scope, bool $perSession = false): void
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $identity = $perSession ? session_id() : $ip;
    $key = hash('sha256', $scope . '|' . $ip . '|' . $identity);
    $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'sahaplus-rate-limit' . DIRECTORY_SEPARATOR . $key . '.json';
    if (is_file($path)) {
        @unlink($path);
    }
}


function input_int(mixed $value): ?int
{
    if (!is_scalar($value) || !preg_match('/^-?\d+$/', (string) $value)) {
        return null;
    }
    $validated = filter_var($value, FILTER_VALIDATE_INT);
    return $validated === false ? null : $validated;
}
