<?php
define('INSTALLING', true);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/schema.php';
if (is_file(ROOT . '/config/config.php')) { header('Location: ' . url('login.php')); exit; }

$checks = [
    'PHP 8.0 atau lebih baru (' . PHP_VERSION . ')' => PHP_VERSION_ID >= 80000,
    'Ekstensi pdo_mysql' => extension_loaded('pdo_mysql'),
    'Ekstensi curl' => extension_loaded('curl'),
    'Ekstensi openssl' => extension_loaded('openssl'),
    'Folder config/ bisa ditulis' => is_writable(ROOT . '/config'),
    'Folder storage/ bisa ditulis' => is_writable(ROOT . '/storage'),
];
$ok = !in_array(false, $checks, true);
$err = '';
$v = fn(string $k, string $d = '') => $_POST[$k] ?? $d;

if ($ok && $_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok($_POST['csrf'] ?? null)) throw new Exception('Sesi tidak valid, muat ulang halaman.');
        $dbn = trim($v('db_name', 'ezviz_cctv'));
        $adm = trim($v('admin_user'));
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbn)) throw new Exception('Nama database hanya huruf, angka, underscore.');
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $adm)) throw new Exception('Username admin 3-50 karakter (huruf, angka, . _ -).');
        if (strlen($v('admin_pass')) < 10) throw new Exception('Password admin minimal 10 karakter.');
        if (!in_array($v('tz'), timezone_identifiers_list(), true)) throw new Exception('Zona waktu tidak valid.');

        $pdo = new PDO('mysql:host=' . $v('db_host', 'localhost') . ';charset=utf8mb4', $v('db_user', 'root'), $v('db_pass'),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbn` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$dbn`");
        create_schema($pdo);

        $secret = bin2hex(random_bytes(32));
        $pdo->prepare('INSERT INTO users(username,password,role) VALUES(?,?,?)')
            ->execute([$adm, password_hash($v('admin_pass'), PASSWORD_DEFAULT), 'admin']);
        $set = $pdo->prepare('INSERT INTO settings(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)');
        foreach ([
            'app_name' => 'EZVIZ Control Center',
            'ezviz_key' => trim($v('ezviz_key')),
            'ezviz_secret' => enc(trim($v('ezviz_secret')), $secret),
            'ezviz_base' => rtrim(trim($v('ezviz_base', 'https://isgpopen.ezvizlife.com')), '/'),
            'ffmpeg_path' => trim($v('ffmpeg_path')),
            'max_clip' => '300', 'retention_days' => '30',
        ] as $k => $val) $set->execute([$k, $val]);

        $cfg = ['db_host' => $v('db_host', 'localhost'), 'db_name' => $dbn, 'db_user' => $v('db_user', 'root'),
                'db_pass' => $v('db_pass'), 'secret' => $secret, 'tz' => $v('tz')];
        file_put_contents(ROOT . '/config/config.php', "<?php\nreturn " . var_export($cfg, true) . ";\n", LOCK_EX);
        header('Location: ' . url('login.php?installed=1')); exit;
    } catch (Throwable $t) {
        $err = $t->getMessage();
    }
}
$win = stripos(PHP_OS, 'WIN') === 0;
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Instalasi · EZVIZ Control Center</title><link rel="stylesheet" href="<?= e(function_exists('asset') ? asset('css/app.css') : url('assets/css/app.css')) ?>"></head>
<body class="auth"><form class="install" method="post" autocomplete="off">
<div class="logo dark"><span class="logo-mark">◉</span><span>EZVIZ Control Center · Instalasi</span></div>
<p class="muted">Isi data berikut. Database dan tabel dibuat otomatis.</p>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<h3>Pemeriksaan sistem</h3>
<ul class="checks"><?php foreach ($checks as $l => $r): ?><li class="<?= $r ? 'pass' : 'fail' ?>"><?= $r ? '✔' : '✖' ?> <?= e($l) ?></li><?php endforeach; ?></ul>
<?php if ($ok): ?>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<h3>Database MySQL (XAMPP)</h3>
<div class="row3"><label>Host<input name="db_host" value="<?= e($v('db_host', 'localhost')) ?>" required></label>
<label>User<input name="db_user" value="<?= e($v('db_user', 'root')) ?>" required></label>
<label>Password<input type="password" name="db_pass" value=""></label></div>
<label>Nama database<input name="db_name" value="<?= e($v('db_name', 'ezviz_cctv')) ?>" required></label>
<h3>EZVIZ Open Platform</h3>
<label>App Key<input name="ezviz_key" value="<?= e($v('ezviz_key')) ?>"></label>
<label>App Secret<input type="password" name="ezviz_secret"></label>
<label>Alamat API<input name="ezviz_base" value="<?= e($v('ezviz_base', 'https://isgpopen.ezvizlife.com')) ?>"></label>
<h3>Potong video (FFmpeg)</h3>
<label>Path ffmpeg<input name="ffmpeg_path" placeholder="<?= $win ? 'C:\xampp\ffmpeg\bin\ffmpeg.exe' : 'ffmpeg' ?>" value="<?= e($v('ffmpeg_path')) ?>"></label>
<h3>Akun administrator</h3>
<div class="row3"><label>Username<input name="admin_user" value="<?= e($v('admin_user', 'admin')) ?>" required></label>
<label>Password (min. 10)<input type="password" name="admin_pass" required></label>
<label>Zona waktu<input name="tz" value="<?= e($v('tz', 'Asia/Jakarta')) ?>" required></label></div>
<button class="btn primary block">Pasang aplikasi</button>
<?php endif; ?>
</form></body></html>
