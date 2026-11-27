(() => {
  const $ = (s) => document.querySelector(s);
  const dev = $('#dev'), video = $('#video'), ph = $('#ph'), st = $('#status');
  const cur = () => dev.value;

  async function start() {
    if (!cur()) return;
    const on = dev.selectedOptions[0].dataset.on === '1';
    st.textContent = on ? 'Online' : 'Offline'; st.className = 'badge ' + (on ? 'ok' : 'bad');
    if (EZ.h265() && !EZ.hevcOk) return EZ.toast('Browser ini tidak mendukung pemutaran H.265. Matikan opsi H.265, atau pakai Edge/Chrome terbaru dengan dukungan HEVC.');
    const r = await EZ.withCode((c) => EZ.post('api/live.php', { serial: cur(), code: c, save: !!c, h265: EZ.h265() }));
    if (!r.ok || !r.url) return EZ.toast(r.error || 'Alamat live tidak tersedia');
    ph.hidden = true; EZ.play(video, r.url);
  }
  dev.addEventListener('change', start);
  document.getElementById('h265').addEventListener('change', start);
  if (dev.value) start();

  const speed = () => parseInt($('#speed')?.value ?? '1', 10);
  const stop = () => cur() && EZ.post('api/ptz.php', { serial: cur(), action: 'stop' });
  document.querySelectorAll('[data-d]').forEach((btn) => {
    btn.addEventListener('pointerdown', async (ev) => {
      ev.preventDefault();
      if (!cur()) return EZ.toast('Pilih kamera dulu');
      const r = await EZ.post('api/ptz.php', { serial: cur(), action: 'start', direction: +btn.dataset.d, speed: speed() });
      if (!r.ok) EZ.toast(r.error);
    });
    ['pointerup', 'pointerleave', 'pointercancel'].forEach((n) => btn.addEventListener(n, stop));
  });
  $('#ptzStop')?.addEventListener('click', stop);

  $('#snap')?.addEventListener('click', async () => {
    if (!cur()) return EZ.toast('Pilih kamera dulu');
    const r = await EZ.post('api/capture.php', { serial: cur() });
    if (!r.ok) return EZ.toast(r.error);
    const a = $('#snapLink'); a.href = r.url; a.hidden = false; EZ.toast('Snapshot berhasil', 'ok');
  });

  $('#rec')?.addEventListener('click', async () => {
    if (!cur()) return EZ.toast('Pilih kamera dulu');
    const r = await EZ.withCode((c) => EZ.post('api/clip_create.php', { source: 'live', serial: cur(), duration: +$('#clipDur').value, title: $('#clipTitle').value, code: c, save: !!c, h265: EZ.h265() }));
    if (!r.ok) return EZ.toast(r.error);
    EZ.toast('Perekaman dimulai. Klip akan muncul di Pustaka Klip.', 'ok');
  });
})();
