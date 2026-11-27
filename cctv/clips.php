<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$u = current_user(); $ctl = in_array($u['role'], ['admin', 'operator'], true);
ensure_codec_column();
purge_old_clips();
$q = trim($_GET['q'] ?? ''); $stf = $_GET['st'] ?? '';
$page = max(1, (int) ($_GET['p'] ?? 1)); $per = 15; $off = ($page - 1) * $per;
$w = []; $p = [];
if ($q !== '') { $w[] = '(title LIKE ? OR device_name LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
if (in_array($stf, ['ready', 'processing', 'failed'], true)) { $w[] = 'status=?'; $p[] = $stf; }
$where = $w ? 'WHERE ' . implode(' AND ', $w) : '';
$cnt = db()->prepare("SELECT COUNT(*) FROM clips $where"); $cnt->execute($p); $total = (int) $cnt->fetchColumn();
$s = db()->prepare("SELECT * FROM clips $where ORDER BY id DESC LIMIT $per OFFSET $off"); $s->execute($p);
$rows = array_map('clip_refresh', $s->fetchAll());
$pages = max(1, (int) ceil($total / $per));
$qs = fn(int $n) => '?' . http_build_query(['q' => $q, 'st' => $stf, 'p' => $n]);
layout_top('Pustaka Klip', 'clips');
?>
<div class="page-head"><div><h1>Pustaka Klip</h1><p class="sub"><?= $total ?> klip tersimpan di database</p></div>
<form class="head-tools" method="get"><input class="select" name="q" placeholder="Cari judul / kamera" value="<?= e($q) ?>">
<select class="select" name="st" data-autosubmit><option value="">Semua status</option><?php foreach (['ready' => 'Siap', 'processing' => 'Memproses', 'failed' => 'Gagal'] as $k => $l): ?><option value="<?= $k ?>" <?= $stf === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
<button class="btn">Cari</button></form></div>
<div class="card"><table class="tbl" id="clipTable" data-ctl="<?= $ctl ? 1 : 0 ?>"><thead><tr><th>Judul</th><th>Kamera</th><th>Sumber</th><th>Durasi</th><th>Ukuran</th><th>Status</th><th>Dibuat</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $c): ?>
<tr data-id="<?= (int) $c['id'] ?>" data-status="<?= e($c['status']) ?>">
<td><b class="t"><?= e($c['title']) ?></b><?= ($c['codec'] ?? '') === 'h265' ? ' <span class="badge">H.265</span>' : '' ?><?php if ($c['error']): ?><div class="muted small"><?= e($c['error']) ?></div><?php endif; ?></td>
<td><?= e($c['device_name']) ?></td>
<td><?= $c['source'] === 'sdcard' ? 'SD card' . ($c['range_start'] ? '<div class="muted small">' . e($c['range_start']) . '</div>' : '') : 'Live' ?></td>
<td><?= e(fmt_dur((int) $c['duration'])) ?></td><td class="sz"><?= $c['status'] === 'ready' ? e(fmt_bytes((int) $c['size'])) : '—' ?></td>
<td class="stc"><?= badge($c['status']) ?></td><td><?= e($c['created_at']) ?><div class="muted small"><?= e($c['created_by']) ?></div></td>
<td class="right nowrap act"><?php if ($c['status'] === 'ready'): ?>
<button class="btn small" data-act="play">Putar</button> <a class="btn small" href="<?= e(url('api/clip_file.php?dl=1&id=' . (int) $c['id'])) ?>">Unduh</a>
<?php endif; if ($ctl): ?> <button class="btn small" data-act="rename">Ubah</button> <button class="btn small danger" data-act="del">Hapus</button><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="8" class="muted center">Belum ada klip. Buat dari Live View atau Playback SD Card.</td></tr><?php endif; ?>
</tbody></table>
<?php if ($pages > 1): ?><div class="pager"><?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $page ? 'on' : '' ?>" href="<?= e($qs($i)) ?>"><?= $i ?></a><?php endfor; ?></div><?php endif; ?></div>
<dialog id="dlg"><div class="dlg-h"><b id="dlgTitle"></b><button class="btn small" id="dlgClose">Tutup</button></div><video id="dlgVideo" controls playsinline></video></dialog>
<?php layout_bottom(['clips.js']); ?>
