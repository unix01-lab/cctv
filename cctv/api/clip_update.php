<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin', 'operator']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $t = mb_substr(trim((string) ($in['title'] ?? '')), 0, 150);
    if ($t === '') throw new Exception('Judul tidak boleh kosong.');
    db()->prepare('UPDATE clips SET title=? WHERE id=?')->execute([$t, (int) ($in['id'] ?? 0)]);
    audit('klip_ubah', '#' . (int) $in['id']);
    return [];
});
