<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $a = strtotime((string) ($in['start'] ?? '')); $b = strtotime((string) ($in['end'] ?? ''));
    if (!$a || !$b || $b <= $a) throw new Exception('Rentang waktu tidak valid.');
    $r = ezviz()->playbackAddress($s, max(1, (int) ($in['channel'] ?? 1)), date('Y-m-d H:i:s', $a), date('Y-m-d H:i:s', $b), code_for($s, $in), !empty($in['h265']));
    audit('playback', $s . ' ' . date('Y-m-d H:i', $a));
    return ['url' => $r['url'] ?? null];
});
