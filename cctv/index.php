<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$u = current_user();
$devs = []; $apiErr = null;
try { $devs = ezviz()->devices(); } catch (Throwable $t) { $apiErr = $t->getMessage(); }
$online = count(array_filter($devs, fn($d) => (int) ($d['status'] ?? 0) === 1));
$st = db()->query("SELECT COUNT(*) n, COALESCE(SUM(size),0) sz, COALESCE(SUM(DATE(created_at)=CURDATE()),0) today FROM clips WHERE status='ready'")->fetch();
$recent = db()->query('SELECT * FROM clips ORDER BY id DESC LIMIT 6')->fetchAll();
$acts = $u['role'] === 'admin' ? db()->query('SELECT * FROM audit ORDER BY id DESC LIMIT 8')->fetchAll() : [];
$free = @disk_free_space(ROOT . '/storage');
$sys = [
    'API EZVIZ terhubung' => $apiErr === null,
    'FFmpeg tersedia' => ffmpeg_ready(),
    'Folder klip bisa ditulis' => is_writable(ROOT . '/storage/clips'),
    'Eksekusi proses latar (popen/exec)' => function_exists('popen') && function_exists('exec'),
];
layout_top('Dashboard', 'index');
?>
<div class="page-head"><div><h1>Dashboard</h1><p class="sub">Ringkasan sistem pemantauan</p></div></div>
<?php if ($apiErr): ?><div class="alert"><?= e($apiErr) ?> <?php if ($u['role'] === 'admin'): ?>— <a href="<?= e(url('settings.php')) ?>">buka Pengaturan</a><?php endif; ?></div><?php endif; ?>
<div class="stats">
  <div class="stat"><span>Kamera online</span><b><?= $apiErr ? '—' : $online . ' / ' . count($devs) ?></b></div>
  <div class="stat"><span>Klip tersimpan</span><b><?= (int) $st['n'] ?></b></div>
  <div class="stat"><span>Klip hari ini</span><b><?= (int) $st['today'] ?></b></div>
  <div class="stat"><span>Penyimpanan klip</span><b><?= e(fmt_bytes((float) $st['sz'])) ?></b><small>Sisa disk: <?= $free ? e(fmt_bytes($free)) : '—' ?></small></div>
</div>
<div class="grid-main">
  <div class="card"><div class="card-h"><h3>Klip terbaru</h3><a href="<?= e(url('clips.php')) ?>">Lihat semua</a></div>
    <table class="tbl"><thead><tr><th>Judul</th><th>Kamera</th><th>Durasi</th><th>Status</th><th>Dibuat</th></tr></thead><tbody>
    <?php foreach ($recent as $c): ?><tr><td><?= e($c['title']) ?></td><td><?= e($c['device_name']) ?></td><td><?= e(fmt_dur((int) $c['duration'])) ?></td><td><?= badge($c['status']) ?></td><td><?= e($c['created_at']) ?></td></tr>
    <?php endforeach; if (!$recent): ?><tr><td colspan="5" class="muted center">Belum ada klip.</td></tr><?php endif; ?></tbody></table></div>
  <div class="card"><div class="card-h"><h3>Status sistem</h3></div><ul class="checks pad">
    <?php foreach ($sys as $l => $r): ?><li class="<?= $r ? 'pass' : 'fail' ?>"><?= $r ? '✔' : '✖' ?> <?= e($l) ?></li><?php endforeach; ?></ul></div>
</div>
<?php if ($acts): ?><div class="card"><div class="card-h"><h3>Aktivitas terakhir</h3><a href="<?= e(url('audit.php')) ?>">Semua log</a></div>
<table class="tbl"><tbody><?php foreach ($acts as $a): ?><tr><td><?= e($a['ts']) ?></td><td><?= e($a['user']) ?></td><td><?= e($a['action']) ?></td><td class="muted"><?= e($a['detail']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php layout_bottom(); ?>
