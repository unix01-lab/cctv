<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin', 'operator']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $ch = max(1, (int) ($in['channel'] ?? 1));
    if (($in['action'] ?? '') === 'start') {
        $d = (int) ($in['direction'] ?? -1);
        if ($d < 0 || $d > 11) throw new Exception('Arah tidak valid');
        ezviz()->ptzStart($s, $ch, $d, min(2, max(0, (int) ($in['speed'] ?? 1))));
    } else {
        ezviz()->ptzStop($s, $ch);
    }
    return [];
});
