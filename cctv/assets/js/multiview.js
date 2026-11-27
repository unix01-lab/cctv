(() => {
  const root = document.getElementById('mv');
  const cams = JSON.parse(root.dataset.cams);
  const byS = Object.fromEntries(cams.map((c) => [c.s, c]));
  const MAX = 16;
  let sel = JSON.parse(root.dataset.sel).filter((s) => byS[s]).slice(0, MAX);
  let cols = root.dataset.cols || 'auto', qual = root.dataset.qual || 'sub';
  const $ = (s) => document.querySelector(s);
  const grid = $('#grid'), list = $('#camlist'), cnt = $('#cnt'), picker = $('#picker'), empty = $('#empty');
  const tiles = new Map();

  // --- jadwal start berurutan agar tidak membanjiri API EZVIZ
  let nextAt = 0;
  const schedule = (fn) => { const now = Date.now(), d = Math.max(0, nextAt - now); nextAt = Math.max(nextAt, now) + 350; setTimeout(fn, d); };

  // --- simpan pilihan per pengguna (di server)
  let saveT;
  const save = () => { clearTimeout(saveT); saveT = setTimeout(() => EZ.post('api/view_prefs.php', { sel, cols, qual }), 600); };

  function makeTile(cam) {
    const el = document.createElement('div');
    el.className = 'tile'; el.dataset.s = cam.s;
    el.innerHTML = '<video muted autoplay playsinline></video><div class="tile-bar"><span class="tn"></span><span class="tk"></span>' +
      '<span class="tb"><button data-a="re" title="Muat ulang">⟳</button><button data-a="fs" title="Layar penuh (HD)">⛶</button><button data-a="x" title="Hapus dari tampilan">✕</button></span></div>' +
      '<div class="tile-msg">Menunggu…</div>';
    el.querySelector('.tn').textContent = cam.n;
    const v = el.querySelector('video'), msg = el.querySelector('.tile-msg'), tk = el.querySelector('.tk');
    const t = { el, cam, hd: false };
    t.player = new EZPlayer(v, {
      onState: (s, i) => {
        if (s === 'playing') { msg.hidden = true; tk.textContent = 'HLS'; }
        else if (s === 'loading') { msg.hidden = false; msg.textContent = 'Memuat…'; }
        else if (s === 'reconnecting') { msg.hidden = false; msg.textContent = 'Menyambung ulang…'; }
        else if (s === 'error') { msg.hidden = false; msg.textContent = i || 'Gagal'; tk.textContent = ''; }
      },
    });
    t.start = () => {
      if (!cam.on) { msg.hidden = false; msg.textContent = 'Kamera offline'; return; }
      const q = (t.hd || qual === 'hd') ? 1 : 2;
      t.player.start(() => EZ.post('api/live.php', { serial: cam.s, quality: q, quiet: 1 }));
    };
    el.addEventListener('dblclick', () => toggleFs(t));
    return t;
  }

  function toggleFs(t) {
    if (document.fullscreenElement === t.el) document.exitFullscreen();
    else if (t.el.requestFullscreen) t.el.requestFullscreen();
  }
  document.addEventListener('fullscreenchange', () => {
    if (qual === 'hd') return;
    tiles.forEach((t) => { const fs = document.fullscreenElement === t.el; if (fs !== t.hd) { t.hd = fs; t.start(); } });
  });

  function layout() {
    const n = sel.length;
    const c = cols === 'auto' ? (n <= 1 ? 1 : n <= 4 ? 2 : n <= 9 ? 3 : 4) : parseInt(cols, 10);
    grid.style.setProperty('--cols', c);
    empty.hidden = n > 0;
    cnt.textContent = n;
  }

  function sync() {
    tiles.forEach((t, s) => { if (!sel.includes(s)) { t.player.stop(); t.el.remove(); tiles.delete(s); } });
    sel.forEach((s) => {
      let t = tiles.get(s);
      if (!t) { t = makeTile(byS[s]); tiles.set(s, t); schedule(() => { if (tiles.get(s) === t) t.start(); }); }
      grid.append(t.el);            // urutan sesuai pilihan
    });
    layout(); renderList();
  }

  // --- panel pilih kamera
  function renderList() {
    const q = ($('#q').value || '').toLowerCase();
    list.innerHTML = '';
    cams.filter((c) => c.n.toLowerCase().includes(q))
      .sort((a, b) => b.on - a.on || a.n.localeCompare(b.n))
      .forEach((c) => {
        const row = document.createElement('label'); row.className = 'pick-row';
        const cb = document.createElement('input'); cb.type = 'checkbox'; cb.checked = sel.includes(c.s);
        cb.addEventListener('change', () => {
          if (cb.checked) {
            if (sel.length >= MAX) { cb.checked = false; return EZ.toast('Maksimal ' + MAX + ' kamera dalam satu layar.'); }
            sel.push(c.s);
          } else sel = sel.filter((s) => s !== c.s);
          save(); sync();
        });
        const nm = document.createElement('span'); nm.className = 'pn'; nm.textContent = c.n;
        const dot = document.createElement('i'); dot.className = 'dot' + (c.on ? ' on' : ''); dot.title = c.on ? 'Online' : 'Offline';
        row.append(cb, nm, dot); list.append(row);
      });
  }
  $('#q').addEventListener('input', renderList);
  $('#pick').addEventListener('click', () => { picker.hidden = !picker.hidden; });
  $('#selOnline').addEventListener('click', () => { sel = cams.filter((c) => c.on).slice(0, MAX).map((c) => c.s); save(); sync(); });
  $('#selNone').addEventListener('click', () => { sel = []; save(); sync(); });

  // --- opsi tampilan
  const colSel = $('#cols'), qSel = $('#qual');
  colSel.value = cols; qSel.value = qual;
  colSel.addEventListener('change', () => { cols = colSel.value; layout(); save(); });
  qSel.addEventListener('change', () => { qual = qSel.value; save(); restartAll(); });
  grid.addEventListener('click', (e) => {
    const b = e.target.closest('[data-a]'); if (!b) return;
    const t = tiles.get(b.closest('.tile').dataset.s); if (!t) return;
    if (b.dataset.a === 're') t.start();
    else if (b.dataset.a === 'fs') toggleFs(t);
    else if (b.dataset.a === 'x') { sel = sel.filter((s) => s !== t.cam.s); save(); sync(); }
  });
  function restartAll() { tiles.forEach((t) => schedule(() => t.start())); }
  $('#reload').addEventListener('click', restartAll);
  $('#fsAll').addEventListener('click', () => { const w = $('#gridwrap'); if (w.requestFullscreen) w.requestFullscreen(); });

  // hemat bandwidth: hentikan semua stream saat tab tidak terlihat
  document.addEventListener('visibilitychange', () => { if (document.hidden) tiles.forEach((t) => t.player.stop()); else restartAll(); });
  window.addEventListener('pagehide', () => tiles.forEach((t) => t.player.stop()));

  if (!sel.length) picker.hidden = false;
  sync();
})();
