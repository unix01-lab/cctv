<?php
require __DIR__ . '/../inc/bootstrap.php';
require_login(true);
session_write_close();
$s = db()->prepare("SELECT * FROM clips WHERE id=? AND status='ready'");
$s->execute([(int) ($_GET['id'] ?? 0)]);
$c = $s->fetch();
$path = $c ? ROOT . '/storage/clips/' . basename((string) $c['file']) : '';
if (!$c || !is_file($path)) { http_response_code(404); exit('Klip tidak ditemukan'); }

$size = filesize($path); $start = 0; $end = $size - 1;
set_time_limit(0);
while (ob_get_level()) ob_end_clean();
header('Content-Type: video/mp4');
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=0');
if (isset($_GET['dl'])) header('Content-Disposition: attachment; filename="' . (preg_replace('/[^A-Za-z0-9_.-]+/', '_', $c['title']) ?: 'klip') . '.mp4"');
if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d*)-(\d*)$/', trim($_SERVER['HTTP_RANGE']), $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') { $start = max(0, $size - (int) $m[2]); }
    else { $start = (int) $m[1]; if ($m[2] !== '') $end = min($end, (int) $m[2]); }
    if ($start > $end || $start >= $size) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));
$f = fopen($path, 'rb'); fseek($f, $start); $left = $end - $start + 1;
while ($left > 0 && !feof($f) && !connection_aborted()) {
    $chunk = fread($f, min(131072, $left));
    if ($chunk === false) break;
    echo $chunk; $left -= strlen($chunk); flush();
}
fclose($f);
