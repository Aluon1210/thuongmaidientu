// Canh mung nam moi sau cuon thu loi chuc: phao hoa, den troi bay len, trieu dinh linh thu dung nhun nhay phia duoi.
import { CON_GIAP } from './linh-thu.js';
import { PhaoHoa } from './phao-hoa.js';

const kep = (x, a, b) => Math.max(a, Math.min(b, x));
/** Ngo nam va Mui nu dung giua hang dau, cac con con lai xen ke nam nu. */
const DOI = ['ngo-nam', 'mui-nu'], CON_LAI = ['nu', 'nam'].flatMap((g, k) => CON_GIAP.map((c, i) => `${c.ma}-${(i + k) % 2 ? 'nu' : 'nam'}`)).filter((m) => !DOI.includes(m));

export class MungXuan {
  /** anh = hinh linh thu, den da ve san cua sanh chau. */
  constructor(cv, anh, { tinh }) {
    Object.assign(this, { cv, c: cv.getContext('2d'), anh, tinh, den: [], vui: 0, t: 0, dang: false }); this.phao = new PhaoHoa(); this.phao.nhip = 0.7;
    new ResizeObserver(() => this.xep()).observe(cv);
    new IntersectionObserver(([e]) => (e.isIntersecting && !tinh ? this.chay() : this.dung())).observe(cv);
  }

  xep() {
    const w = this.cv.clientWidth, h = this.cv.clientHeight, k = Math.min(devicePixelRatio || 1, 2); if (!w || !h) return;
    Object.assign(this, { w, h, k }); this.cv.width = Math.round(w * k); this.cv.height = Math.round(h * k); this.phao.kichThuoc(w, h * 0.72, w < 700 ? 1 : 0.7);
    // ba hang: hang sau nho va cao hon, hang truoc to, chan khuat duoi mep trang
    const cao = kep(w * 0.47, 176, 250), rong = w >= 900, so = rong ? [11, 9, 4] : w >= 600 ? [8, 7, 4] : [6, 5, 4]; let n = 0;
    this.nguoi = so.flatMap((sl, hang) => {
      const ch = cao * [0.68, 0.82, 1][hang], y = h + cao * [-0.5, -0.19, 0.13][hang], buoc = Math.min((w * (hang === 2 ? 0.98 : 1.06)) / sl, ch * 0.66);
      return Array.from({ length: sl }, (_, i) => ({ ma: hang === 2 && (i === 1 || i === 2) ? DOI[i - 1] : CON_LAI[n++ % CON_LAI.length], x: w / 2 + (i - (sl - 1) / 2) * buoc, y, cao: hang === 2 && (i === 0 || i === 3) ? ch * 0.94 : ch, pha: i * 1.1 + hang * 0.7 }));
    });
    if (this.tinh) { this.phao.hat = []; this.phao.tinh(); this.vui = 0; for (let i = 0; i < 5; i++) this.thaDen(0.2 + 0.13 * i); this.ve(0); }
  }
  thaDen(cao = 1.06) { const { w, h } = this, r = kep(w * (0.06 + Math.random() * 0.07), 26, 74); this.den.push({ x: w * Math.random(), y: h * cao, r, v: 26 + r * 0.9 + Math.random() * 16, pha: Math.random() * 6.3, i: (Math.random() * 3) | 0 }); }
  /** Luc dong dau xong: ca trieu dinh nhay mung, phao hoa no ro, den troi tha len. */
  mung() {
    this.vui = 1; if (this.tinh) return;
    [[0.2, 0.2, 'mai'], [0.8, 0.16, 'dao'], [0.5, 0.1, 'mai'], [0.1, 0.34, 'dao'], [0.9, 0.36, 'mai'], [0.34, 0.12, 'dao'], [0.68, 0.24, 'mai'], [0.5, 0.3, 'dao']].forEach(([x, y, k], i) => setTimeout(() => this.phao.ban(x, y, k), i * 230));
    for (let i = 0; i < 12; i++) setTimeout(() => this.thaDen(), i * 260);
  }

  chay() { if (this.dang) return; this.dang = true; let truoc = 0; const v = (now) => { if (!this.dang) return; const dt = Math.min(0.05, truoc ? (now - truoc) / 1000 : 0.016); truoc = now; this.t += dt; this.ve(dt); requestAnimationFrame(v); }; requestAnimationFrame(v); }
  dung() { this.dang = false; }

  ve(dt) {
    const { c, w, h, k, t, anh } = this; if (!w || !anh['ngo-nam']) return; c.setTransform(k, 0, 0, k, 0, 0); c.clearRect(0, 0, w, h); c.imageSmoothingQuality = 'high';
    if (dt) { this.phao.buoc(dt); this.vui = Math.max(this.vui > 0 ? 0.3 : 0, this.vui - dt * 0.12); if (this.den.length < 5 && Math.random() < dt * 0.8) this.thaDen(); }
    this.phao.ve(c);
    this.den = this.den.filter((d) => {
      d.y -= d.v * dt; if (d.y < -d.r * 2) return false; const x = d.x + Math.sin(t * 0.6 + d.pha) * 16, sang = c.createRadialGradient(x, d.y + d.r * 0.8, 0, x, d.y + d.r * 0.8, d.r * 1.3);
      sang.addColorStop(0, 'rgba(255,236,150,.85)'); sang.addColorStop(1, 'rgba(255,236,150,0)'); c.fillStyle = sang; c.fillRect(x - d.r * 1.4, d.y - d.r * 0.6, d.r * 2.8, d.r * 2.8);
      c.save(); c.translate(x, d.y); c.rotate(Math.sin(t * 1.1 + d.pha) * 0.09); c.drawImage(anh.den[d.i], -d.r / 2, 0, d.r, d.r * 1.75); c.restore(); return true;
    });
    this.phao.veCanh(c);
    for (const n of this.nguoi) {
      const o = anh[n.ma].ro, nhay = Math.abs(Math.sin(t * (2 + this.vui * 1.6) + n.pha)) * n.cao * (0.015 + 0.13 * this.vui), r = (n.cao * 420) / 760;
      c.save(); c.translate(n.x, n.y - nhay); c.rotate(Math.sin(t * 1.7 + n.pha) * (0.018 + 0.05 * this.vui)); c.drawImage(o, -r / 2, -n.cao, r, n.cao); c.restore();
    }
  }
}
