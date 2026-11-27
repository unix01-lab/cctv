(() => {
  const run = async (what, btn, out) => {
    btn.disabled = true; out.textContent = 'Menguji…';
    const r = await EZ.post('api/test.php', { what });
    out.textContent = r.ok ? '✔ ' + r.msg : '✖ ' + r.error;
    out.style.color = r.ok ? '#15803d' : '#b91c1c'; btn.disabled = false;
  };
  const a = document.getElementById('testEz'), b = document.getElementById('testFf');
  a.onclick = () => run('ezviz', a, document.getElementById('testEzOut'));
  b.onclick = () => run('ffmpeg', b, document.getElementById('testFfOut'));
})();
