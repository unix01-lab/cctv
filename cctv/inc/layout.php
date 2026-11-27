<?php
function badge(string $s): string {
    $m = ['ready' => ['Siap', 'ok'], 'processing' => ['Memproses', 'warn'], 'failed' => ['Gagal', 'bad']];
    [$t, $c] = $m[$s] ?? [$s, ''];
    return '<span class="badge ' . $c . '" data-badge>' . e($t) . '</span>';
}
function icon(string $d): string {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . $d . '"/></svg>';
}
function layout_top(string $title, string $active = ''): void {
    $u = current_user();
    $nav = [
        ['index', 'Dashboard', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z'],
        ['live', 'Live View', 'M3 7h12v10H3zM15 11l6-3v8l-6-3'],
        ['multiview', 'Multi Kamera', 'M3 5h18v14H3zM3 12h18M12 5v14'],
        ['playback', 'Playback SD Card', 'M5 3l14 9-14 9z'],
        ['clips', 'Pustaka Klip', 'M4 4h16v16H4zM4 9h16M9 4v16'],
        ['devices', 'Perangkat', 'M4 5h16v6H4zM4 13h16v6H4zM8 8h.01M8 16h.01'],
    ];
    $adm = [
        ['users', 'Pengguna', 'M16 20v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 10a4 4 0 1 0 0-8 4 4 0 0 0 0 8'],
        ['settings', 'Pengaturan', 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6M19 12h2M3 12h2M12 3v2M12 19v2'],
        ['audit', 'Log Aktivitas', 'M6 3h9l3 3v15H6zM9 11h6M9 15h6'],
    ];
    $name = e(setting('app_name', 'EZVIZ Control Center'));
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' · ' . $name . '</title><link rel="stylesheet" href="' . asset('css/app.css') . '"></head>';
    echo '<body data-csrf="' . e(csrf()) . '" data-base="' . e(BASE) . '"><div class="shell"><aside class="side"><div class="logo"><span class="logo-mark">◉</span><span>' . $name . '</span><small class="ver">v' . APP_VERSION . '</small></div><nav>';
    foreach ($nav as [$k, $l, $d]) echo '<a href="' . url($k . '.php') . '" class="' . ($active === $k ? 'on' : '') . '">' . icon($d) . '<span>' . e($l) . '</span></a>';
    if ($u['role'] === 'admin') {
        echo '<div class="nav-sep">Administrasi</div>';
        foreach ($adm as [$k, $l, $d]) echo '<a href="' . url($k . '.php') . '" class="' . ($active === $k ? 'on' : '') . '">' . icon($d) . '<span>' . e($l) . '</span></a>';
    }
    echo '</nav><div class="side-user"><div><b>' . e($u['name']) . '</b><small>' . e($u['role']) . '</small></div><a href="' . url('logout.php') . '" title="Keluar">Keluar</a></div></aside>';
    echo '<main class="content"><div id="toasts"></div>';
}
function layout_bottom(array $scripts = []): void {
    echo '</main></div><script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script><script src="' . asset('js/app.js') . '"></script>';
    foreach ($scripts as $s) echo '<script src="' . (str_starts_with($s, 'https://') ? $s : asset('js/' . $s)) . '"></script>';
    echo '</body></html>';
}
