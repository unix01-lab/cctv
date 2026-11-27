(() => {
  const $ = (s) => document.querySelector(s);
  const dev = $('#dev'), date = $('#date'), st = $('#st'), en = $('#en'), video = $('#video'), ph = $('#ph'), tl = $('#timeline');
  const max = parseInt(document.querySelector('[data-max]').dataset.max, 10) || 300;
  const pad = (n) => String(n).padStart(2, '0');
  const now = new Date();
  date.value = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
  const sec = (t) => { const [h, m, s] = t.split(':').map(Number); return h * 3600 + m * 60 + (s || 0); };
  const hms = (x) => [Math.floor(x / 3600), Math.floor((x % 3600) / 60), x % 60].map(pad).join(':');
  const range = () => ({ start: `${date.value} ${st.value.length === 5 ? st.value + ':00' : st.value}`, end: `${date.value} ${en.value.length === 5 ? en.value + ':00' : en.value}` });

  async function segs() {
    tl.innerHTML = '';
    if (!dev.value) return;
    const r = await EZ.get(`api/recordings.php?serial=${encodeURIComponent(dev.value)}&date=${date.value}`);
    if (r.warn) $('#tlnote').textContent = 'Daftar rekaman tidak tersedia, isi rentang waktu manual.';
    (r.segments || []).forEach(([a, b]) => {
      const d = document.createElement('div');
      d.className = 'seg'; d.style.left = (a / 864) + '%'; d.style.width = Math.max(0.3, (b - a) / 864) + '%';
      d.title = `${hms(a)} – ${hms(b)}`;
      d.onclick = () => { st.value = hms(a); en.value = hms(Math.min(b, a + Math.min(60, max))); };
      tl.append(d);
    });
  }
  dev.addEventListener('change', segs); date.addEventListener('change', segs);
  if (dev.value) segs();

  $('#play').addEventListener('click', async () => {
    if (!dev.value) return EZ.toast('Pilih kamera dulu');
    const { start, end } = range();
    if (EZ.h265() && !EZ.hevcOk) return EZ.toast('Browser ini tidak mendukung pemutaran H.265. Matikan opsi H.265 untuk memutar, atau tetap buat klip lalu unduh.');
    const r = await EZ.withCode((c) => EZ.post('api/playback.php', { serial: dev.value, start, end, code: c, save: !!c, h265: EZ.h265() }));
    if (!r.ok || !r.url) return EZ.toast(r.error || 'Rekaman tidak tersedia pada rentang ini');
    ph.hidden = true; EZ.play(video, r.url);
  });

  $('#cut')?.addEventListener('click', async () => {
    if (!dev.value) return EZ.toast('Pilih kamera dulu');
    const { start, end } = range();
    if (sec(en.value) - sec(st.value) > max) return EZ.toast(`Durasi maksimal ${max} detik per klip.`);
    const r = await EZ.withCode((c) => EZ.post('api/clip_create.php', { source: 'sdcard', serial: dev.value, start, end, title: $('#clipTitle').value, code: c, save: !!c, h265: EZ.h265() }));
    if (!r.ok) return EZ.toast(r.error);
    EZ.toast('Klip sedang dibuat. Pantau di Pustaka Klip.', 'ok');
  });
})();
