<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$u = current_user(); $ctl = in_array($u['role'], ['admin', 'operator'], true);
$devs = []; $err = null;
try { $devs = ezviz()->devices(); } catch (Throwable $t) { $err = $t->getMessage(); }
$sel = $_GET['s'] ?? '';
layout_top('Live View', 'live');
?>
<div class="page-head"><div><h1>Live View</h1><p class="sub">Pantau kamera secara langsung</p></div>
<div class="head-tools"><select id="dev" class="select"><option value="">Pilih kamera…</option>
<?php foreach ($devs as $d): ?><option value="<?= e($d['deviceSerial']) ?>" data-on="<?= (int) $d['status'] ?>" <?= $sel === $d['deviceSerial'] ? 'selected' : '' ?>><?= e($d['deviceName'] ?: $d['deviceSerial']) ?></option><?php endforeach; ?>
</select><label class="chk"><input type="checkbox" id="h265"> H.265 (HEVC)</label><span id="status" class="badge">—</span></div></div>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<div class="grid-live">
  <div class="card nopad"><div class="player"><video id="video" controls autoplay muted playsinline></video><div id="ph" class="placeholder">Pilih kamera untuk memulai</div></div></div>
  <?php if ($ctl): ?><div class="stack">
    <div class="card"><h3>Kontrol PTZ</h3>
      <div class="pad9"><button data-d="4">↖</button><button data-d="0">▲</button><button data-d="6">↗</button><button data-d="2">◀</button><button id="ptzStop" class="stopbtn">■</button><button data-d="3">▶</button><button data-d="5">↙</button><button data-d="1">▼</button><button data-d="7">↘</button></div>
      <div class="zoomrow"><button data-d="8">Zoom +</button><button data-d="9">Zoom −</button></div>
      <label>Kecepatan<select id="speed"><option value="0">Lambat</option><option value="1" selected>Sedang</option><option value="2">Cepat</option></select></label>
      <button id="snap" class="btn block">Ambil snapshot</button><a id="snapLink" class="muted" target="_blank" rel="noopener" hidden>Buka snapshot</a></div>
    <div class="card"><h3>Rekam klip</h3><p class="muted small">Merekam dari live ke Pustaka Klip (disimpan di database).</p>
      <label>Judul (opsional)<input id="clipTitle" maxlength="150"></label>
      <label>Durasi<select id="clipDur"><option value="15">15 detik</option><option value="30" selected>30 detik</option><option value="60">1 menit</option><option value="120">2 menit</option><option value="300">5 menit</option></select></label>
      <button id="rec" class="btn primary block">● Rekam klip</button></div>
  </div><?php endif; ?>
</div>
<?php layout_bottom(['live.js']); ?>
