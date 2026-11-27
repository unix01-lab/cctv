<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$u = current_user(); $ctl = in_array($u['role'], ['admin', 'operator'], true);
$devs = []; $err = null;
try { $devs = ezviz()->devices(); } catch (Throwable $t) { $err = $t->getMessage(); }
$sel = $_GET['s'] ?? '';
layout_top('Playback SD Card', 'playback');
?>
<div class="page-head"><div><h1>Playback SD Card</h1><p class="sub">Putar rekaman dari kartu memori kamera dan potong menjadi klip</p></div></div>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<div class="card toolbar" data-max="<?= (int) setting('max_clip', '300') ?>">
  <label>Kamera<select id="dev" class="select"><option value="">Pilih kamera…</option>
  <?php foreach ($devs as $d): ?><option value="<?= e($d['deviceSerial']) ?>" <?= $sel === $d['deviceSerial'] ? 'selected' : '' ?>><?= e($d['deviceName'] ?: $d['deviceSerial']) ?></option><?php endforeach; ?></select></label>
  <label>Tanggal<input type="date" id="date"></label>
  <label>Mulai<input type="time" step="1" id="st" value="08:00:00"></label>
  <label>Selesai<input type="time" step="1" id="en" value="08:01:00"></label>
  <label class="chk"><input type="checkbox" id="h265"> H.265 (HEVC)</label>
  <button id="play" class="btn primary">▶ Putar</button>
</div>
<div class="card nopad"><div class="player"><video id="video" controls autoplay muted playsinline></video><div id="ph" class="placeholder">Pilih kamera dan rentang waktu lalu tekan Putar</div></div></div>
<div class="card"><div class="card-h"><h3>Linimasa rekaman</h3><span class="muted small" id="tlnote">Klik segmen untuk mengisi rentang waktu</span></div>
  <div class="tl-wrap"><div id="timeline" class="timeline"></div><div class="tl-axis"><?php for ($h = 0; $h <= 24; $h += 3): ?><span style="left:<?= $h / 24 * 100 ?>%"><?= sprintf('%02d:00', $h) ?></span><?php endfor; ?></div></div></div>
<?php if ($ctl): ?><div class="card toolbar"><label class="grow">Judul klip (opsional)<input id="clipTitle" maxlength="150"></label>
  <button id="cut" class="btn primary">✂ Potong &amp; simpan klip</button><span class="muted small">Maksimal <?= (int) setting('max_clip', '300') ?> detik per klip</span></div><?php endif; ?>
<?php layout_bottom(['playback.js']); ?>
