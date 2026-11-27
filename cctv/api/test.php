<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    if (($in['what'] ?? '') === 'ffmpeg') {
        $b = ffmpeg_bin();
        if (!ffmpeg_ready()) throw new Exception('File tidak ditemukan: ' . $b);
        exec(escapeshellarg($b) . ' -version 2>&1', $out, $rc);
        if ($rc !== 0) throw new Exception('Gagal dijalankan: ' . implode(' ', array_slice($out, 0, 2)));
        return ['msg' => $out[0] ?? 'OK'];
    }
    ezviz()->token(true);
    $n = count(ezviz()->devices(true));
    return ['msg' => "Terhubung. $n perangkat ditemukan."];
});
