<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login();
$u = current_user(); $canCode = in_array($u['role'], ['admin', 'operator'], true); $ferr = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!$canCode) throw new Exception('Akses ditolak.');
        if (!csrf_ok($_POST['csrf'] ?? null)) throw new Exception('Token keamanan tidak valid.');
        $sn = (string) ($_POST['serial'] ?? '');
        if (!preg_match('/^[A-Za-z0-9]{6,20}$/', $sn) || !ezviz()->owns($sn)) throw new Exception('Perangkat tidak ditemukan.');
        $c = trim((string) ($_POST['code'] ?? ''));
        if ($c === '') {
            db()->prepare('DELETE FROM settings WHERE k=?')->execute(['code_' . $sn]); audit('kode_hapus', $sn);
        } else {
            if (!preg_match('/^[\x21-\x7E]{1,32}$/', $c)) throw new Exception('Kode tidak valid (1-32 karakter, tanpa spasi).');
            set_setting('code_' . $sn, enc($c)); audit('kode_simpan', $sn);
        }
        header('Location: ' . url('devices.php?saved=1')); exit;
    } catch (Throwable $t) { $ferr = $t->getMessage(); }
}
$devs = []; $err = null;
try { $devs = ezviz()->devices(isset($_GET['fresh'])); } catch (Throwable $t) { $err = $t->getMessage(); }
layout_top('Perangkat', 'devices');
?>
<div class="page-head"><div><h1>Perangkat</h1><p class="sub">Kamera yang terhubung ke akun EZVIZ</p></div><a class="btn" href="?fresh=1">Muat ulang</a></div>
<?php if (!empty($_GET['saved'])): ?><div class="alert ok">Kode video diperbarui (disimpan terenkripsi).</div><?php endif; if ($ferr): ?><div class="alert"><?= e($ferr) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<div class="card"><table class="tbl"><thead><tr><th>Nama</th><th>Serial</th><th>Tipe</th><th>Status</th><th>Enkripsi</th><th>Kode video</th><th></th></tr></thead><tbody>
<?php foreach ($devs as $d): $on = (int) ($d['status'] ?? 0) === 1; ?>
<tr><td><b><?= e($d['deviceName'] ?? '') ?></b></td><td><code><?= e($d['deviceSerial'] ?? '') ?></code></td><td><?= e($d['deviceType'] ?? '') ?></td>
<td><span class="badge <?= $on ? 'ok' : 'bad' ?>"><?= $on ? 'Online' : 'Offline' ?></span></td>
<td><?= !empty($d['isEncrypt']) ? '<b>Ya</b>' : 'Tidak' ?></td>
<td><?php $sn = (string) ($d['deviceSerial'] ?? ''); $has = (bool) setting('code_' . $sn); ?><span class="badge <?= $has ? 'ok' : '' ?>"><?= $has ? 'Tersimpan' : 'Belum' ?></span>
<?php if ($canCode): ?><form method="post" class="inline"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>"><input type="hidden" name="serial" value="<?= e($sn) ?>"><input type="password" name="code" placeholder="Kode" maxlength="32" autocomplete="off" style="width:110px"><button class="btn small">Simpan</button></form><?php endif; ?></td>
<td class="right"><a class="btn small" href="<?= e(url('live.php?s=' . urlencode($d['deviceSerial'] ?? ''))) ?>">Live</a>
<a class="btn small" href="<?= e(url('playback.php?s=' . urlencode($d['deviceSerial'] ?? ''))) ?>">Playback</a><?php if ($u['role'] === 'admin'): ?> <a class="btn small" href="<?= e(url('diag.php?s=' . urlencode($sn))) ?>">Diagnosa</a><?php endif; ?></td></tr>
<?php endforeach; if (!$devs && !$err): ?><tr><td colspan="7" class="muted center">Tidak ada perangkat.</td></tr><?php endif; ?></tbody></table></div>
<?php layout_bottom(); ?>
