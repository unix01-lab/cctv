<?php
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require_login(false, ['admin']);
$serial = (string) ($_GET['s'] ?? $_POST['serial'] ?? '');
$devs = []; $err = null; $res = []; $dev = null;
try { $devs = ezviz()->devices(); } catch (Throwable $t) { $err = $t->getMessage(); }
foreach ($devs as $d) if (($d['deviceSerial'] ?? '') === $serial) $dev = $d;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $dev) {
    if (!csrf_ok($_POST['csrf'] ?? null)) { $err = 'Token keamanan tidak valid.'; }
    else {
        $given = trim((string) ($_POST['code'] ?? ''));
        $code = $given !== '' ? $given : dec((string) setting('code_' . $serial, ''));
        $tests = [['HLS tanpa kode', 2, ''], ['HLS + kode', 2, $code], ['FLV + kode', 4, $code], ['RTMP + kode', 3, $code], ['ezopen + kode', 1, $code]];
        foreach ($tests as [$label, $proto, $c]) {
            if (str_contains($label, '+ kode') && $c === '') { $res[] = [$label, '—', 'Tidak ada kode untuk diuji']; continue; }
            $p = ['deviceSerial' => $serial, 'channelNo' => 1, 'protocol' => $proto];
            if ($c !== '') $p['code'] = $c;
            try {
                $r = ezviz()->post('/api/lapp/v2/live/address/get', $p);
                $url = (string) ($r['data']['url'] ?? '');
                $res[] = [$label, 'OK', mb_substr($url, 0, 90) . (strlen($url) > 90 ? '…' : '')];
            } catch (Throwable $t) { $res[] = [$label, 'GAGAL', $t->getMessage()]; }
        }
    }
}
layout_top('Diagnosa', 'devices');
?>
<div class="page-head"><div><h1>Diagnosa stream</h1><p class="sub">Menguji jenis alamat stream yang diterima EZVIZ untuk satu kamera</p></div></div>
<?php if ($err): ?><div class="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="card toolbar"><input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<label>Kamera<select name="serial" class="select"><?php foreach ($devs as $d): ?><option value="<?= e($d['deviceSerial']) ?>" <?= $serial === $d['deviceSerial'] ? 'selected' : '' ?>><?= e(($d['deviceName'] ?: $d['deviceSerial']) . (!empty($d['isEncrypt']) ? ' (terenkripsi)' : '')) ?></option><?php endforeach; ?></select></label>
<label>Kode untuk diuji (kosong = pakai kode tersimpan)<input type="password" name="code" maxlength="32" autocomplete="off"></label>
<button class="btn primary">Jalankan tes</button></form>
<?php if ($res): ?><div class="card"><table class="tbl"><thead><tr><th>Tes</th><th>Hasil</th><th>Jawaban EZVIZ</th></tr></thead><tbody>
<?php foreach ($res as [$l, $s, $m]): ?><tr><td><b><?= e($l) ?></b></td><td><span class="badge <?= $s === 'OK' ? 'ok' : ($s === 'GAGAL' ? 'bad' : '') ?>"><?= e($s) ?></span></td><td class="muted"><?= e($m) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php layout_bottom(); ?>
