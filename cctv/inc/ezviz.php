<?php
declare(strict_types=1);

final class Ezviz
{
    private string $base;
    private string $tokenFile;
    private string $devFile;

    public function __construct(private string $key, private string $secret, string $base)
    {
        $this->base = rtrim($base, '/');
        $this->tokenFile = ROOT . '/storage/cache/token.json';
        $this->devFile = ROOT . '/storage/cache/devices.json';
    }

    public function token(bool $force = false): string
    {
        if ($this->key === '' || $this->secret === '') throw new RuntimeException('API Key/Secret EZVIZ belum diisi (menu Pengaturan).');
        if (!$force && is_file($this->tokenFile)) {
            $c = json_decode((string) file_get_contents($this->tokenFile), true);
            if (!empty($c['token']) && $c['expire'] - 300 > time()) return $c['token'];
        }
        $res = $this->post('/api/lapp/token/get', ['appKey' => $this->key, 'appSecret' => $this->secret], false);
        file_put_contents($this->tokenFile, json_encode([
            'token' => $res['data']['accessToken'],
            'expire' => intdiv((int) $res['data']['expireTime'], 1000),
        ]), LOCK_EX);
        return $res['data']['accessToken'];
    }

    public function post(string $path, array $params = [], bool $auth = true): array
    {
        if ($auth) $params['accessToken'] = $this->token();
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT => 15,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) { $e = curl_error($ch); curl_close($ch); throw new RuntimeException('Koneksi ke EZVIZ gagal: ' . $e); }
        curl_close($ch);
        $j = json_decode($raw, true);
        $code = (string) ($j['code'] ?? '');
        if (in_array($code, ['10001', '10002'], true) && $auth) @unlink($this->tokenFile);
        if ($code !== '200') throw new RuntimeException('EZVIZ ' . $code . ': ' . ($j['msg'] ?? 'kesalahan tidak dikenal'));
        return $j;
    }

    public function devices(bool $fresh = false): array
    {
        if (!$fresh && is_file($this->devFile) && filemtime($this->devFile) > time() - 60) {
            return json_decode((string) file_get_contents($this->devFile), true) ?: [];
        }
        $list = $this->post('/api/lapp/device/list', ['pageStart' => 0, 'pageSize' => 50])['data'] ?? [];
        file_put_contents($this->devFile, json_encode($list), LOCK_EX);
        return $list;
    }

    public function owns(string $serial): bool
    {
        foreach ($this->devices() as $d) if (($d['deviceSerial'] ?? '') === $serial) return true;
        return false;
    }

    public function liveAddress(string $serial, int $ch = 1, string $code = '', bool $h265 = false, int $protocol = 2, int $quality = 0): array
    {
        $p = ['deviceSerial' => $serial, 'channelNo' => $ch, 'protocol' => $protocol];
        if ($quality > 0) $p['quality'] = $quality;
        if ($code !== '') $p['code'] = $code;
        if ($h265) $p['supportH265'] = 1;
        return $this->post('/api/lapp/v2/live/address/get', $p)['data'] ?? [];
    }

    /** Playback rekaman SD card: alamat HLS untuk rentang waktu tertentu (format Y-m-d H:i:s). */
    public function playbackAddress(string $serial, int $ch, string $start, string $end, string $code = '', bool $h265 = false): array
    {
        $p = ['deviceSerial' => $serial, 'channelNo' => $ch, 'protocol' => 2,
              'type' => 2, 'startTime' => $start, 'stopTime' => $end];
        if ($code !== '') $p['code'] = $code;
        if ($h265) $p['supportH265'] = 1;
        return $this->post('/api/lapp/v2/live/address/get', $p)['data'] ?? [];
    }

    /** Daftar segmen rekaman lokal (SD card) pada rentang waktu (milidetik). */
    public function recordings(string $serial, int $ch, int $startMs, int $endMs): array
    {
        return $this->post('/api/lapp/video/by/time', [
            'deviceSerial' => $serial, 'channelNo' => $ch,
            'startTime' => $startMs, 'endTime' => $endMs, 'recType' => 2, 'pageSize' => 200,
        ])['data'] ?? [];
    }

    public function ptzStart(string $serial, int $ch, int $dir, int $speed): void
    {
        $this->post('/api/lapp/device/ptz/start', ['deviceSerial' => $serial, 'channelNo' => $ch, 'direction' => $dir, 'speed' => $speed]);
    }

    public function ptzStop(string $serial, int $ch): void
    {
        $this->post('/api/lapp/device/ptz/stop', ['deviceSerial' => $serial, 'channelNo' => $ch]);
    }

    public function capture(string $serial, int $ch = 1): array
    {
        return $this->post('/api/lapp/device/capture', ['deviceSerial' => $serial, 'channelNo' => $ch])['data'] ?? [];
    }
}
