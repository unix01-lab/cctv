<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
define('APP_VERSION', '1.8');

$__doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$__root = realpath(ROOT) ?: ROOT;
define('BASE', rtrim(str_replace('\\', '/', ($__doc !== '' && str_starts_with($__root, $__doc)) ? substr($__root, strlen($__doc)) : ''), '/'));
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }

function cfg(?string $k = null): mixed {
    static $c = null;
    if ($c === null) { $f = ROOT . '/config/config.php'; $c = is_file($f) ? (require $f) : []; }
    return $k === null ? $c : ($c[$k] ?? null);
}
if (!defined('INSTALLING') && !cfg('db_name')) { header('Location: ' . url('install.php')); exit; }

date_default_timezone_set((string) (cfg('tz') ?: 'Asia/Jakarta'));
require_once __DIR__ . '/ezviz.php';

session_name('ezsess');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: http: https:; media-src 'self' blob: http: https:; connect-src 'self' http: https:; worker-src 'self' blob:; frame-ancestors 'none'");

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg();
    $pdo = new PDO("mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4", $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("SET time_zone = '" . date('P') . "'");
    return $pdo;
}

function setting(string $k, ?string $d = null): ?string {
    static $all = null;
    if ($all === null) $all = db()->query('SELECT k,v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return $all[$k] ?? $d;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)')->execute([$k, $v]);
}

function enc(string $plain, ?string $secret = null): string {
    $key = hash('sha256', $secret ?? (string) cfg('secret'), true);
    $iv = random_bytes(12);
    $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $ct);
}
function dec(string $blob): string {
    $raw = base64_decode($blob, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $key = hash('sha256', (string) cfg('secret'), true);
    $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $p === false ? '' : $p;
}

function asset(string $p): string {
    $f = ROOT . '/assets/' . $p;
    return url('assets/' . $p) . '?v=' . (is_file($f) ? filemtime($f) : 1);
}
function e(?string $s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_ok(?string $t): bool { return $t !== null && hash_equals($_SESSION['csrf'] ?? '', $t); }

function audit(string $action, string $detail = ''): void {
    try {
        db()->prepare('INSERT INTO audit(user,action,detail,ip) VALUES(?,?,?,?)')
            ->execute([$_SESSION['user'] ?? '-', $action, mb_substr($detail, 0, 250), $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Throwable) {}
}

function json_out(array $d, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

function current_user(): array {
    return ['id' => $_SESSION['uid'] ?? 0, 'name' => $_SESSION['user'] ?? '', 'role' => $_SESSION['role'] ?? 'viewer'];
}

function require_login(bool $json = false, array $roles = []): void {
    if (!empty($_SESSION['uid']) && isset($_SESSION['last']) && time() - $_SESSION['last'] > 28800) { $_SESSION = []; }
    if (empty($_SESSION['uid'])) {
        if ($json) json_out(['ok' => false, 'error' => 'Sesi berakhir, silakan login ulang.'], 401);
        header('Location: ' . url('login.php')); exit;
    }
    if ($roles && !in_array($_SESSION['role'], $roles, true)) {
        if ($json) json_out(['ok' => false, 'error' => 'Anda tidak memiliki akses.'], 403);
        http_response_code(403); exit('Akses ditolak');
    }
    if (!$json) $_SESSION['last'] = time();
}

/** Pintu masuk semua endpoint API: login, role, CSRF (POST), lepas lock session. */
function api_in(array $roles = []): array {
    require_login(true, $roles);
    $in = $_GET;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) json_out(['ok' => false, 'error' => 'Token keamanan tidak valid, muat ulang halaman.'], 419);
        $in = json_decode(file_get_contents('php://input') ?: '[]', true) ?: [];
    }
    session_write_close();
    return $in;
}
function api_run(callable $fn): void {
    try { json_out(['ok' => true] + $fn()); }
    catch (Throwable $t) {
        $m = $t->getMessage();
        $need = (bool) preg_match('/60019|60020|encrypt|verification code/i', $m);
        json_out(['ok' => false, 'error' => $m . ($need ? ' — Isi Kode video di menu Perangkat.' : ''), 'need_code' => $need], 502);
    }
}

/** Kode verifikasi/enkripsi video: pakai input baru (dan simpan terenkripsi) atau yang tersimpan. */
function code_for(string $serial, array $in): string {
    $c = isset($in['code']) ? trim((string) $in['code']) : '';
    if ($c !== '') {
        if (!preg_match('/^[\x21-\x7E]{1,32}$/', $c)) throw new Exception('Kode verifikasi tidak valid (1-32 karakter tanpa spasi).');
        if (!empty($in['save']) && in_array($_SESSION['role'] ?? '', ['admin', 'operator'], true)) set_setting('code_' . $serial, enc($c));
        return $c;
    }
    return dec((string) setting('code_' . $serial, ''));
}
function serial_of(mixed $s): string {
    if (!is_string($s) || !preg_match('/^[A-Za-z0-9]{6,20}$/', $s)) json_out(['ok' => false, 'error' => 'Serial tidak valid'], 422);
    if (!ezviz()->owns($s)) json_out(['ok' => false, 'error' => 'Perangkat tidak ditemukan'], 404);
    return $s;
}
function device_name(string $serial): string {
    foreach (ezviz()->devices() as $d) if (($d['deviceSerial'] ?? '') === $serial) return (string) ($d['deviceName'] ?? $serial);
    return $serial;
}

function ezviz(): Ezviz {
    static $c = null;
    return $c ??= new Ezviz((string) setting('ezviz_key', ''), dec((string) setting('ezviz_secret', '')),
        (string) setting('ezviz_base', 'https://isgpopen.ezvizlife.com'));
}

function fmt_bytes(int|float $b): string {
    foreach (['B', 'KB', 'MB', 'GB', 'TB'] as $i => $u) { if ($b < 1024 || $i === 4) return ($i ? number_format($b, 1) : (string) (int) $b) . ' ' . $u; $b /= 1024; }
    return '';
}
function fmt_dur(int $s): string { return $s >= 3600 ? sprintf('%d:%02d:%02d', intdiv($s, 3600), intdiv($s % 3600, 60), $s % 60) : sprintf('%d:%02d', intdiv($s, 60), $s % 60); }

require_once __DIR__ . '/clips.php';
