<?php
function ensure_codec_column(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    if (!db()->query("SHOW COLUMNS FROM clips LIKE 'codec'")->fetch()) db()->exec("ALTER TABLE clips ADD COLUMN codec VARCHAR(8) NULL AFTER source");
}
function is_win(): bool { return stripos(PHP_OS, 'WIN') === 0; }

function ffmpeg_bin(): string {
    $p = trim((string) (defined('INSTALLING') ? '' : setting('ffmpeg_path', '')));
    return $p !== '' ? $p : (is_win() ? 'C:\\xampp\\ffmpeg\\bin\\ffmpeg.exe' : 'ffmpeg');
}
function ffmpeg_ready(): bool {
    $b = ffmpeg_bin();
    return (str_contains($b, '\\') || str_contains($b, '/')) ? is_file($b) : true;
}

/** Jalankan ffmpeg di latar belakang (tidak memblokir Apache). */
function start_clip(int $id, string $url, int $duration, string $out, string $log): void {
    $common = ['-nostdin', '-y', '-rw_timeout', '15000000'];
    $tail = ['-t', (string) $duration, '-c:v', 'copy', '-c:a', 'aac', '-movflags', '+frag_keyframe+empty_moov+default_base_moof'];
    if (is_win()) {
        $q = fn(string $s) => '"' . str_replace(['%', '"'], ['%%', ''], $s) . '"';
        $line = $q(ffmpeg_bin()) . ' ' . implode(' ', $common) . ' -i ' . $q($url) . ' ' . implode(' ', $tail) . ' ' . $q($out) . ' 2> ' . $q($log);
        $bat = ROOT . '/storage/tmp/clip_' . $id . '.bat';
        file_put_contents($bat, "@echo off\r\n" . $line . "\r\n");
        pclose(popen('start /B "" "' . $bat . '"', 'r'));
    } else {
        $cmd = escapeshellarg(ffmpeg_bin()) . ' ' . implode(' ', array_map('escapeshellarg', array_merge($common, ['-i', $url], $tail, [$out])));
        exec($cmd . ' > /dev/null 2> ' . escapeshellarg($log) . ' &');
    }
}

/** Perbarui status klip yang sedang diproses berdasarkan log ffmpeg. */
function clip_refresh(array $c): array {
    if ($c['status'] !== 'processing') return $c;
    $log = ROOT . '/storage/logs/clip_' . $c['id'] . '.log';
    $tail = is_file($log) ? substr((string) file_get_contents($log), -3000) : '';
    $file = ROOT . '/storage/clips/' . basename((string) $c['file']);
    $size = is_file($file) ? (int) filesize($file) : 0;
    $age = time() - strtotime((string) $c['created_at']);
    $status = 'processing'; $err = null;
    if (str_contains($tail, 'muxing overhead') && $size > 0) {
        $status = 'ready';
    } elseif ($age > 8 && (str_contains($tail, 'Conversion failed') ||
        ($size === 0 && preg_match('/(Server returned|Connection (refused|timed out)|Invalid data found|No such file|Error opening input)/i', $tail, $m)))) {
        $status = 'failed'; $err = 'FFmpeg gagal: ' . trim(substr(strrchr("\n" . trim($tail), "\n"), 1, 200));
    } elseif ($age > (int) $c['duration'] + 150) {
        if ($size > 0) { $status = 'ready'; $err = 'Klip mungkin tidak lengkap'; }
        else { $status = 'failed'; $err = 'Waktu habis, tidak ada data diterima'; }
    }
    if ($status !== 'processing') {
        db()->prepare('UPDATE clips SET status=?, size=?, error=? WHERE id=?')->execute([$status, $size, $err, $c['id']]);
        @unlink(ROOT . '/storage/tmp/clip_' . $c['id'] . '.bat');
        $c['status'] = $status; $c['size'] = $size; $c['error'] = $err;
    }
    return $c;
}

function clip_delete_files(array $c): void {
    if (!empty($c['file'])) @unlink(ROOT . '/storage/clips/' . basename((string) $c['file']));
    @unlink(ROOT . '/storage/logs/clip_' . $c['id'] . '.log');
}

/** Hapus klip lama sesuai kebijakan retensi (maksimal sekali per jam). */
function purge_old_clips(): void {
    $days = (int) setting('retention_days', '0');
    if ($days <= 0 || time() - (int) setting('last_purge', '0') < 3600) return;
    set_setting('last_purge', (string) time());
    $s = db()->prepare("SELECT * FROM clips WHERE created_at < (NOW() - INTERVAL $days DAY) AND status <> 'processing'");
    $s->execute();
    foreach ($s->fetchAll() as $c) { clip_delete_files($c); db()->prepare('DELETE FROM clips WHERE id=?')->execute([$c['id']]); }
}
