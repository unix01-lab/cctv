<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $owned = array_column(ezviz()->devices(), 'deviceSerial');
    $sel = [];
    foreach ((array) ($in['sel'] ?? []) as $s) if (is_string($s) && in_array($s, $owned, true) && !in_array($s, $sel, true)) $sel[] = $s;
    $pref = [
        'sel' => array_slice($sel, 0, 16),
        'cols' => in_array($in['cols'] ?? '', ['auto', '2', '3', '4'], true) ? $in['cols'] : 'auto',
        'qual' => ($in['qual'] ?? '') === 'hd' ? 'hd' : 'sub',
    ];
    set_setting('view_' . (int) $_SESSION['uid'], json_encode($pref));
    return [];
});
