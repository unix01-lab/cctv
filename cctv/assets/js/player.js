// Pemutar HLS sederhana untuk Multi Kamera (dengan sambung ulang otomatis).
(() => {
  class EZPlayer {
    constructor(video, opts = {}) {
      this.v = video; this.o = opts; this.h = null; this.tok = 0; this.retry = 0; this.f = null;
      this.v.addEventListener('playing', () => { this.retry = 0; this.emit('playing', 'hls'); });
    }
    emit(s, i) { if (this.o.onState) this.o.onState(s, i); }
    async start(fetcher) {
      this.stop();
      this.f = fetcher; this.retry = 0;
      const tok = ++this.tok;
      this.emit('loading');
      await this._connect(tok);
    }
    stop() { this.tok++; this._free(); }
    async _connect(tok) {
      const r = await this.f();
      if (tok !== this.tok) return;
      if (!r.ok || !r.url) {
        if (r.need_code || this.retry >= 5) return this.emit('error', r.error || 'Gagal memuat stream');
        return this._again(tok);
      }
      this._play(r.url, tok);
    }
    _again(tok) {
      if (tok !== this.tok) return;
      this.retry++; this.emit('reconnecting');
      setTimeout(() => { if (tok === this.tok) this._connect(tok); }, Math.min(1500 * this.retry, 10000));
    }
    _play(url, tok) {
      this._free();
      if (window.Hls && Hls.isSupported()) {
        const h = new Hls({ lowLatencyMode: true });
        h.on(Hls.Events.ERROR, (_, e) => { if (e.fatal) this._again(tok); });
        h.loadSource(url); h.attachMedia(this.v);
        this.h = h;
      } else this.v.src = url;
      const p = this.v.play(); if (p && p.catch) p.catch(() => {});
    }
    _free() {
      if (this.h) { try { this.h.destroy(); } catch (e) {} this.h = null; }
      this.v.removeAttribute('src'); try { this.v.load(); } catch (e) {}
    }
  }
  window.EZPlayer = EZPlayer;
})();
