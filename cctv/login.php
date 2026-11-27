<?php
require __DIR__ . '/inc/bootstrap.php';
$err = '';
if (!empty($_SESSION['uid'])) { header('Location: ' . url('index.php')); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0';
    $pdo = db();
    $pdo->prepare('DELETE FROM attempts WHERE ts < ?')->execute([time() - 600]);
    $n = $pdo->prepare('SELECT COUNT(*) FROM attempts WHERE ip=?'); $n->execute([$ip]);
    if (!csrf_ok($_POST['csrf'] ?? null)) $err = 'Sesi tidak valid, muat ulang halaman.';
    elseif ((int) $n->fetchColumn() >= 5) $err = 'Terlalu banyak percobaan. Coba lagi dalam 10 menit.';
    else {
        $s = $pdo->prepare('SELECT * FROM users WHERE username=?'); $s->execute([trim($_POST['username'] ?? '')]);
        $u = $s->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
            session_regenerate_id(true);
            $_SESSION = ['uid' => (int) $u['id'], 'user' => $u['username'], 'role' => $u['role'], 'csrf' => bin2hex(random_bytes(32)), 'last' => time()];
            $pdo->prepare('UPDATE users SET last_login=NOW() WHERE id=?')->execute([$u['id']]);
            audit('login');
            header('Location: ' . url('index.php')); exit;
        }
        $pdo->prepare('INSERT INTO attempts(ip,ts) VALUES(?,?)')->execute([$ip, time()]);
        audit('login_gagal', trim($_POST['username'] ?? ''));
        $err = 'Username atau password salah.';
    }
}
$name = e(setting('app_name', 'EZVIZ Control Center'));
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Masuk · <?= $name ?></title><link rel="stylesheet" href="<?= e(function_exists('asset') ? asset('css/app.css') : url('assets/css/app.css')) ?>"></head>
<body class="auth"><div class="login-wrap">
<div class="login-hero"><div class="logo"><span class="logo-mark">◉</span><span><?= $name ?></span></div>
<h2>Pantau dan kelola kamera Anda dengan aman.</h2><p>Live view, playback SD card, dan klip video tersimpan dalam satu dasbor.</p></div>
<form class="login-card" method="post" autocomplete="off"><h1>Masuk</h1>
<?php if (!empty($_GET['installed'])): ?><div class="alert ok">Instalasi berhasil. Silakan masuk.</div><?php endif; ?>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<label>Username<input name="username" required autofocus></label>
<label>Password<input name="password" type="password" required></label>
<button class="btn primary block">Masuk</button></form></div></body></html>
