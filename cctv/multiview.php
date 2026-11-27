<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$devs = []; $err = null;
try { $devs = ezviz()->devices(); } catch (Throwable $t) { $err = $t->getMessage(); }
$uid = (int) current_user()['id'];
$pref = json_decode((string) setting('view_' . $uid, '{}'), true) ?: [];
$sel = array_values(array_filter((array) ($pref['sel'] ?? []), 'is_string'));
$cols = in_array($pref['cols'] ?? '', ['auto', '2', '3', '4'], true) ? $pref['cols'] : 'auto';
$qual = ($pref['qual'] ?? '') === 'hd' ? 'hd' : 'sub';
$cams = array_map(fn($d) => ['s' => $d['deviceSerial'], 'n' => $d['deviceName'] ?: $d['deviceSerial'], 'on' => (int) ($d['status'] ?? 0) === 1 ? 1 : 0], $devs);
layout_top('Multi Kamera', 'multiview');
?>
<div class="page-head"><div><h1>Multi Kamera</h1><p class="sub">Tampilkan banyak kamera sekaligus. Klik dua kali pada layar kamera untuk layar penuh (HD).</p></div>
<div class="head-tools wrap">
  <button id="pick" class="btn primary">Pilih kamera (<span id="cnt">0</span>)</button>
  <select id="cols" class="select" title="Jumlah kolom"><option value="auto">Kolom: otomatis</option><option value="2">2 kolom</option><option value="3">3 kolom</option><option value="4">4 kolom</option></select>
  <select id="qual" class="select" title="Kualitas"><option value="sub">Hemat bandwidth (sub-stream)</option><option value="hd">HD (stream utama)</option></select>
  <button id="reload" class="btn">⟳ Muat ulang semua</button>
  <button id="fsAll" class="btn">⛶ Layar penuh</button>
</div></div>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<div id="mv" class="mv" data-cams="<?= e(json_encode($cams, JSON_UNESCAPED_UNICODE)) ?>" data-sel="<?= e(json_encode($sel)) ?>" data-cols="<?= e($cols) ?>" data-qual="<?= e($qual) ?>">
  <aside id="picker" class="card picker" hidden>
    <input id="q" placeholder="Cari kamera…" autocomplete="off">
    <div class="picker-act"><button id="selOnline" class="btn small">Semua online (maks. 16)</button><button id="selNone" class="btn small">Kosongkan</button></div>
    <div id="camlist" class="camlist"></div>
  </aside>
  <div id="gridwrap" class="gridwrap"><div id="grid" class="mv-grid"></div>
    <div id="empty" class="mv-empty" hidden>Belum ada kamera dipilih. Klik <b>Pilih kamera</b> untuk memulai.</div></div>
</div>
<?php layout_bottom(['player.js', 'multiview.js']); ?>
