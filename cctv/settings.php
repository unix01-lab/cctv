<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login(false, ['admin']);
$msg = ''; $err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!csrf_ok($_POST['csrf'] ?? null)) throw new Exception('Token keamanan tidak valid.');
        $base = rtrim(trim($_POST['ezviz_base'] ?? ''), '/');
        if (!preg_match('#^https://[A-Za-z0-9.-]+$#', $base)) throw new Exception('Alamat API harus berupa https://domain');
        set_setting('app_name', mb_substr(trim($_POST['app_name'] ?? '') ?: 'EZVIZ Control Center', 0, 60));
        set_setting('ezviz_base', $base);
        set_setting('ezviz_key', trim($_POST['ezviz_key'] ?? ''));
        if (trim($_POST['ezviz_secret'] ?? '') !== '') set_setting('ezviz_secret', enc(trim($_POST['ezviz_secret'])));
        set_setting('ffmpeg_path', trim($_POST['ffmpeg_path'] ?? ''));
        set_setting('max_clip', (string) min(1800, max(10, (int) ($_POST['max_clip'] ?? 300))));
        set_setting('retention_days', (string) min(3650, max(0, (int) ($_POST['retention_days'] ?? 0))));
        @unlink(ROOT . '/storage/cache/token.json'); @unlink(ROOT . '/storage/cache/devices.json');
        audit('pengaturan_simpan'); $msg = 'Pengaturan disimpan.';
    } catch (Throwable $t) { $err = $t->getMessage(); }
    $_SESSION['flash'] = null;
}
$win = stripos(PHP_OS, 'WIN') === 0;
$s = fn(string $k, string $d = '') => e(setting($k, $d));
layout_top('Pengaturan', 'settings');
?>
<div class="page-head"><div><h1>Pengaturan</h1><p class="sub">Integrasi EZVIZ, FFmpeg, dan kebijakan klip</p></div></div>
<?php if ($msg): ?><div class="alert ok"><?= e($msg) ?></div><?php endif; if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="card form"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<h3>Umum</h3><label>Nama aplikasi<input name="app_name" value="<?= $s('app_name', 'EZVIZ Control Center') ?>"></label>
<h3>EZVIZ Open Platform</h3>
<div class="row3"><label>App Key<input name="ezviz_key" value="<?= $s('ezviz_key') ?>"></label>
<label>App Secret<input type="password" name="ezviz_secret" placeholder="<?= setting('ezviz_secret') ? '•••••••• (biarkan kosong jika tidak diubah)' : '' ?>"></label>
<label>Alamat API<input name="ezviz_base" value="<?= $s('ezviz_base', 'https://isgpopen.ezvizlife.com') ?>"></label></div>
<div><button type="button" class="btn" id="testEz">Tes koneksi EZVIZ</button> <span id="testEzOut" class="muted"></span></div>
<h3>Klip video</h3>
<div class="row3"><label>Path ffmpeg<input name="ffmpeg_path" placeholder="<?= $win ? 'C:\xampp\ffmpeg\bin\ffmpeg.exe' : 'ffmpeg' ?>" value="<?= $s('ffmpeg_path') ?>"></label>
<label>Durasi maks. klip (detik)<input type="number" name="max_clip" min="10" max="1800" value="<?= $s('max_clip', '300') ?>"></label>
<label>Hapus klip otomatis setelah (hari, 0 = tidak)<input type="number" name="retention_days" min="0" value="<?= $s('retention_days', '30') ?>"></label></div>
<div><button type="button" class="btn" id="testFf">Tes FFmpeg</button> <span id="testFfOut" class="muted"></span></div>
<button class="btn primary">Simpan pengaturan</button></form>
<?php layout_bottom(['settings.js']); ?>
