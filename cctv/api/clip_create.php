<?php
require __DIR__ . '/../inc/bootstrap.php';
$in = api_in(['admin', 'operator']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Method'], 405);
api_run(function () use ($in) {
    $s = serial_of($in['serial'] ?? '');
    $ch = max(1, (int) ($in['channel'] ?? 1));
    $src = ($in['source'] ?? '') === 'sdcard' ? 'sdcard' : 'live';
    $max = (int) setting('max_clip', '300');
    if (!function_exists('popen') || !function_exists('exec')) throw new Exception('Fungsi popen/exec dinonaktifkan di php.ini (disable_functions).');
    if (!ffmpeg_ready()) throw new Exception('FFmpeg tidak ditemukan. Atur path di menu Pengaturan.');
    ensure_codec_column();
    $name = device_name($s);
    $rangeStart = null;
    if ($src === 'sdcard') {
        $a = strtotime((string) ($in['start'] ?? '')); $b = strtotime((string) ($in['end'] ?? ''));
        if (!$a || !$b || $b <= $a) throw new Exception('Rentang waktu tidak valid.');
        $dur = $b - $a;
        if ($dur > $max) throw new Exception("Durasi maksimal $max detik per klip.");
        $addr = ezviz()->playbackAddress($s, $ch, date('Y-m-d H:i:s', $a), date('Y-m-d H:i:s', $b), code_for($s, $in), !empty($in['h265']));
        $rangeStart = date('Y-m-d H:i:s', $a);
    } else {
        $dur = (int) ($in['duration'] ?? 30);
        if ($dur < 5 || $dur > $max) throw new Exception("Durasi harus 5-$max detik.");
        $addr = ezviz()->liveAddress($s, $ch, code_for($s, $in), !empty($in['h265']));
    }
    $url = (string) ($addr['url'] ?? '');
    if ($url === '') throw new Exception('Alamat stream tidak tersedia (kamera offline, atau video terenkripsi).');
    $title = trim((string) ($in['title'] ?? ''));
    $title = mb_substr($title !== '' ? $title : $name . ' ' . date('d/m/Y H:i'), 0, 150);
    $file = bin2hex(random_bytes(10)) . '.mp4';
    db()->prepare('INSERT INTO clips(title,device_serial,device_name,channel,source,codec,range_start,duration,file,created_by) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([$title, $s, $name, $ch, $src, !empty($in['h265']) ? 'h265' : 'h264', $rangeStart, $dur, $file, $_SESSION['user'] ?? '']);
    $id = (int) db()->lastInsertId();
    start_clip($id, $url, $dur, ROOT . '/storage/clips/' . $file, ROOT . '/storage/logs/clip_' . $id . '.log');
    audit('klip_buat', "#$id $s $src {$dur}s");
    return ['id' => $id];
});
