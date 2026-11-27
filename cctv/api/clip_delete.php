<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin', 'operator']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $s = db()->prepare('SELECT * FROM clips WHERE id=?'); $s->execute([(int) ($in['id'] ?? 0)]);
    $c = $s->fetch();
    if (!$c) throw new Exception('Klip tidak ditemukan.');
    if ($c['status'] === 'processing') throw new Exception('Tunggu proses klip selesai sebelum menghapus.');
    clip_delete_files($c);
    db()->prepare('DELETE FROM clips WHERE id=?')->execute([$c['id']]);
    audit('klip_hapus', '#' . $c['id'] . ' ' . $c['title']);
    return [];
});
