<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $ch = max(1, (int) ($in['channel'] ?? 1));
    $code = code_for($s, $in);
    $h265 = !empty($in['h265']);
    $q = in_array((int) ($in['quality'] ?? 0), [1, 2], true) ? (int) $in['quality'] : 0;
    try {
        $a = ezviz()->liveAddress($s, $ch, $code, $h265, 2, $q);
    } catch (Throwable $t) {
        if ($q === 0 || preg_match('/60019|60020|encrypt/i', $t->getMessage())) throw $t;
        $a = ezviz()->liveAddress($s, $ch, $code, $h265, 2, 0);   // kamera tidak mendukung pilihan kualitas
    }
    if (empty($in['quiet'])) audit('live', $s);
    return ['url' => $a['url'] ?? null, 'expire' => $a['expireTime'] ?? null];
});
