<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in();
api_run(function () use ($in) {
    $ids = array_values(array_filter(array_map('intval', explode(',', (string) ($in['ids'] ?? ''))))) ?: [0];
    $ids = array_slice($ids, 0, 50);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $s = db()->prepare("SELECT * FROM clips WHERE id IN ($ph)"); $s->execute($ids);
    $items = [];
    foreach ($s->fetchAll() as $c) {
        $c = clip_refresh($c);
        $items[] = ['id' => (int) $c['id'], 'status' => $c['status'], 'size' => (int) $c['size'], 'error' => $c['error']];
    }
    return ['items' => $items];
});
