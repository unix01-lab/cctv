(() => {
  const tbl = document.getElementById('clipTable');
  const dlg = document.getElementById('dlg'), vid = document.getElementById('dlgVideo');
  const close = () => { vid.pause(); vid.removeAttribute('src'); vid.load(); if (dlg.open) dlg.close(); };
  document.getElementById('dlgClose').onclick = close;
  dlg.addEventListener('cancel', close);

  tbl.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-act]'); if (!b) return;
    const tr = b.closest('tr'), id = +tr.dataset.id, title = tr.querySelector('.t').textContent;
    if (b.dataset.act === 'play') {
      document.getElementById('dlgTitle').textContent = title;
      vid.src = EZ.u('api/clip_file.php?id=' + id); dlg.showModal(); vid.play().catch(() => {});
    } else if (b.dataset.act === 'rename') {
      const t = prompt('Judul baru:', title); if (!t || !t.trim()) return;
      const r = await EZ.post('api/clip_update.php', { id, title: t });
      r.ok ? (tr.querySelector('.t').textContent = t.trim()) : EZ.toast(r.error);
    } else if (b.dataset.act === 'del') {
      if (!confirm('Hapus klip "' + title + '" beserta filenya?')) return;
      const r = await EZ.post('api/clip_delete.php', { id });
      r.ok ? tr.remove() : EZ.toast(r.error);
    }
  });

  setInterval(async () => {
    const ids = [...tbl.querySelectorAll('tr[data-status=processing]')].map((tr) => tr.dataset.id);
    if (!ids.length) return;
    const r = await EZ.get('api/clip_status.php?ids=' + ids.join(','));
    if (r.ok && r.items.some((i) => i.status !== 'processing')) location.reload();
  }, 3000);
})();
