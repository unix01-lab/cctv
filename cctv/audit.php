<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login(false, ['admin']);
$rows = db()->query('SELECT * FROM audit ORDER BY id DESC LIMIT 300')->fetchAll();
layout_top('Log Aktivitas', 'audit');
?>
<div class="page-head"><div><h1>Log Aktivitas</h1><p class="sub">300 aktivitas terakhir</p></div></div>
<div class="card"><table class="tbl"><thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Detail</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr><td class="nowrap"><?= e($a['ts']) ?></td><td><?= e($a['user']) ?></td><td><?= e($a['action']) ?></td><td class="muted"><?= e($a['detail']) ?></td><td class="muted"><?= e($a['ip']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php layout_bottom(); ?>
