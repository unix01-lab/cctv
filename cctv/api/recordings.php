<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $d = (string) ($in['date'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) throw new Exception('Tanggal tidak valid');
    $a = strtotime($d . ' 00:00:00'); $b = $a + 86400;
    $segs = []; $warn = null; $data = [];
    try { $data = ezviz()->recordings($s, 1, $a * 1000, $b * 1000); } catch (Throwable $t) { $warn = $t->getMessage(); }
    foreach ($data as $r) {
        if (!is_array($r)) continue;
        $x = $r['startTime'] ?? null; $y = $r['endTime'] ?? null;
        if ($x === null || $y === null) continue;
        $x = is_numeric($x) ? ((float) $x > 1e11 ? (float) $x / 1000 : (float) $x) : strtotime((string) $x);
        $y = is_numeric($y) ? ((float) $y > 1e11 ? (float) $y / 1000 : (float) $y) : strtotime((string) $y);
        if (!$x || !$y) continue;
        $x = max($x, $a); $y = min($y, $b);
        if ($y > $x) $segs[] = [(int) ($x - $a), (int) ($y - $a)];
    }
    return ['segments' => $segs, 'warn' => $warn];
});
