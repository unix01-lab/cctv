window.EZ = (() => {
  const b = document.body, csrf = b.dataset.csrf, base = b.dataset.base || '';
  const u = (p) => base + '/' + p.replace(/^\//, '');
  async function req(p, o = {}) {
    try {
      const r = await fetch(u(p), { credentials: 'same-origin', ...o });
      return await r.json().catch(() => ({ ok: false, error: 'Respons tidak valid (' + r.status + ')' }));
    } catch (e) { return { ok: false, error: 'Koneksi gagal' }; }
  }
  const get = (p) => req(p);
  const post = (p, body) => req(p, {
    method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf }, body: JSON.stringify(body || {}),
  });
  function toast(msg, type = 'err') {
    const box = document.getElementById('toasts'), d = document.createElement('div');
    d.className = 'toast ' + type; d.textContent = msg; box.append(d);
    setTimeout(() => d.remove(), 5000);
  }
  let hls = null;
  function play(video, url) {
    if (hls) { hls.destroy(); hls = null; }
    if (window.Hls && Hls.isSupported()) {
      hls = new Hls({ lowLatencyMode: true });
      hls.loadSource(url); hls.attachMedia(video);
      hls.on(Hls.Events.ERROR, (_, e) => { if (e.fatal) toast('Stream error: ' + e.details); });
    } else video.src = url;
    return video.play().catch(() => {});
  }
  document.addEventListener('change', (e) => { if (e.target.matches('[data-autosubmit]')) e.target.form.submit(); });
  document.addEventListener('submit', (e) => { const m = e.target.dataset.confirm; if (m && !confirm(m)) e.preventDefault(); });
  // Jika video terenkripsi, minta kode verifikasi sekali lalu ulangi (kode disimpan terenkripsi di server).
  function askCode() {
    return new Promise((resolve) => {
      const d = document.createElement('dialog');
      d.className = 'codedlg';
      d.innerHTML = '<form method="dialog" class="codebox"><h3>Video terenkripsi</h3>' +
        '<p class="muted small">Masukkan kode verifikasi (6 huruf di stiker perangkat) atau password enkripsi video. Kode disimpan terenkripsi di server.</p>' +
        '<input name="c" maxlength="32" autocomplete="off" placeholder="Kode verifikasi">' +
        '<div class="codebtn"><button value="ok" class="btn primary">Simpan &amp; lanjut</button><button value="cancel" class="btn">Batal</button></div></form>';
      document.body.append(d);
      const i = d.querySelector('input');
      d.addEventListener('close', () => { const v = d.returnValue === 'ok' ? i.value.trim() : ''; d.remove(); resolve(v || null); });
      d.showModal(); i.focus();
    });
  }
  async function withCode(call) {
    let r = await call(null);
    if (r && r.need_code) {
      const c = await askCode();
      if (c) r = await call(c);
    }
    return r;
  }
  // Opsi H.265: ingat pilihan di browser; cek dukungan pemutaran HEVC
  const hevcOk = !!(window.MediaSource && MediaSource.isTypeSupported &&
    (MediaSource.isTypeSupported('video/mp4; codecs="hvc1.1.6.L93.B0"') || MediaSource.isTypeSupported('video/mp4; codecs="hev1.1.6.L93.B0"')));
  const hc = document.getElementById('h265');
  if (hc) {
    try { hc.checked = localStorage.getItem('ez_h265') === '1'; } catch (e) {}
    hc.addEventListener('change', () => { try { localStorage.setItem('ez_h265', hc.checked ? '1' : '0'); } catch (e) {} });
    if (!hevcOk) hc.parentElement.title = 'Browser ini belum mendukung pemutaran H.265 (klip tetap bisa dibuat dan diunduh)';
  }
  const h265 = () => !!(hc && hc.checked);
  return { get, post, toast, play, u, withCode, h265, hevcOk };
})();
