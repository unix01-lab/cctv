<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin', 'operator']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $r = ezviz()->capture($s, max(1, (int) ($in['channel'] ?? 1)));
    audit('snapshot', $s);
    return ['url' => $r['picUrl'] ?? null];
});
