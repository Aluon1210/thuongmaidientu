// San khau: Ngo trao den nam cu, Mui nhan den nam moi, roi khach keo day de mo man.
import { VANG, VANG_DAM, VANG_SANG, NET, maRieng, tron } from './net-ve.js';
import { veLinhThu } from './linh-thu.js';
import { veDen, veKhungSanKhau, veMan } from './dien.js';

/** Vi tri hai linh thu tinh theo don vi cua khung san khau (rong 1000). */
export function boTriNguoi(k) {
  const mieng = k.duoiMieng - k.trenMieng, s = Math.min(1.26, (mieng - k.man * 0.62) / 606);
  return { s, lech: Math.max(206 * s, 178), chan: k.duoiMieng + 16 };
}
export function nguoiTrongAnh(k) {
  const { s, lech, chan } = boTriNguoi(k), o = (m, g, x, goc) => veLinhThu(m, g, { sanKhau: true, gocTay: goc }).replace('<svg ', `<svg x="${500 + x - 210 * s}" y="${chan - 752 * s}" `).replace('width="420" height="760"', `width="${420 * s}" height="${760 * s}"`);
  return o('ngo', 'nam', -lech, -8) + o('mui', 'nu', lech, 46);
}

/** Day keo rem, khung 80 x 460; soi day noi dai len tren khung de khi keo xuong khong thay dau day. */
export const veDayKeo = () => `<path d="M40,-900 V318" stroke="${NET}" stroke-width="13"/><path d="M40,-900 V318" stroke="${VANG}" stroke-width="8"/><path d="M40,-900 V318" stroke="${VANG_DAM}" stroke-width="8" stroke-dasharray="4 9"/>${tron(40, 326, 19, '#c4261c', `stroke="${NET}" stroke-width="3"`)}${tron(34, 320, 6, '#ff9a7a')}<path d="M24,344 H56 L62,366 H18Z" fill="${VANG}" stroke="${NET}" stroke-width="3"/><path d="M20,366 C12,400 14,430 10,450 H70 C66,430 68,400 60,366Z" fill="#ff6f86" stroke="${NET}" stroke-width="3"/><path d="M28,370 L22,446 M36,370 L33,448 M44,370 L47,448 M52,370 L58,446" stroke="${VANG_SANG}" stroke-width="3"/>`;

const doi = (ms) => new Promise((r) => setTimeout(r, ms));

export class SanKhau {
  /** dien(batDau) chay tiet muc theo nhip; tra ve false khi may khong dien duoc, luc do rem mo kieu thuong. */
  constructor(goc, { tinh, khiBan = () => {}, dien = async () => false, khiMo = () => {} }) {
    this.goc = goc; this.tinh = tinh; this.khiBan = khiBan; this.dien = dien; this.khiMo = khiMo; this.buoc = 'cho';
    this.$ = (s) => goc.querySelector(s);
    const day = this.$('.day-keo');
    day.addEventListener('click', () => this.moMan());
    let y0 = null;
    day.addEventListener('pointerdown', (e) => { y0 = e.clientY; day.setPointerCapture?.(e.pointerId); day.classList.add('dang-keo'); });
    day.addEventListener('pointermove', (e) => { if (y0 === null) return; const d = Math.max(0, Math.min(90, e.clientY - y0)); day.style.setProperty('--keo', `${d}px`); if (d > 52) this.moMan(); });
    const tha = () => { y0 = null; day.classList.remove('dang-keo'); day.style.removeProperty('--keo'); };
    day.addEventListener('pointerup', tha); day.addEventListener('pointercancel', tha);
  }

  dat(sk, k) {
    const g = this.goc, dv = sk.w / 1000, { s, lech, chan } = boTriNguoi(k), st = g.style; this.k = k; this.dv = dv; this.s = s;
    Object.entries({ '--x': `${sk.x}px`, '--y': `${sk.y}px`, '--rong': `${sk.w}px`, '--cao': `${sk.h}px`, '--dv': `${dv}px`, '--s': s, '--tren': k.trenMieng, '--duoi': k.duoiMieng, '--mai': k.mai, '--lech': lech, '--chan': chan }).forEach(([a, b]) => st.setProperty(a, b));
    if (this.buoc === 'cho-keo' || this.buoc === 'mo') this.den(...this.tay(30, 1), 0);
    const ma = `${k.w}x${k.h}`; if (ma === this.ma) return; this.ma = ma;
    const rm = k.phaiMieng - k.traiMieng, cm = k.duoiMieng - k.trenMieng, o = (r, c, t) => maRieng(`<svg viewBox="0 0 ${r} ${c}" preserveAspectRatio="none" aria-hidden="true">${t}</svg>`);
    this.$('.sk-khung').innerHTML = maRieng(`<svg viewBox="-40 -10 ${k.w + 80} ${k.h + 20}" aria-hidden="true">${veKhungSanKhau(k)}</svg>`);
    this.$('.man--trai').innerHTML = o(rm / 2 + 2, cm, veMan('trai', rm / 2 + 2, cm)); this.$('.man--phai').innerHTML = o(rm / 2 + 2, cm, veMan('phai', rm / 2 + 2, cm));
    this.$('.sk-dien').innerHTML = maRieng(`<svg viewBox="0 0 ${rm} ${k.man + 26}" aria-hidden="true">${veMan('tren', rm, k.man)}</svg>`);
    if (!this.$('.nv--ngo svg')) {
      this.$('.nv--ngo').innerHTML = maRieng(veLinhThu('ngo', 'nam', { song: true, sanKhau: true })); this.$('.nv--mui').innerHTML = maRieng(veLinhThu('mui', 'nu', { song: true, sanKhau: true }));
      this.$('.den-nam').innerHTML = maRieng(veDen({ chu: ' ' })).replace(/<text[\s\S]*?<\/text>/, '<g class="so-nam"><text class="so-cu" x="120" y="206">2026</text><text class="so-moi" x="120" y="206">2027</text></g>');
      this.$('.day-keo__hinh').innerHTML = `<svg viewBox="0 0 80 460" aria-hidden="true">${veDayKeo()}</svg>`;
    }
  }

  /** Dua den toi (x, y) theo don vi san khau. Khung chuyen dong tinh ra diem anh vi Safari cu khong doc bien CSS trong do. */
  den(x, y, tl, dai, em) {
    const d = this.$('.den-bay'), px = ([a, b, c]) => ({ transform: `translate(${a * this.dv}px, ${b * this.dv}px) scale(${c})` }), tu = this.viTriDen, den = (this.viTriDen = [x, y, tl]);
    d.style.transform = `translate(calc(var(--dv) * ${x}), calc(var(--dv) * ${y})) scale(${tl})`;
    return dai && tu && !this.tinh ? d.animate([px(tu), px(den)], { duration: dai, easing: em }).finished.catch(() => {}) : Promise.resolve();
  }

  /** Cho treo den tren ban tay khi canh tay o goc nay; ben -1 la Ngo, 1 la Mui. Tinh lai moi lan vi man hinh co the vua xoay. */
  tay(goc, ben) { const { s, lech, chan } = boTriNguoi(this.k), r = (goc * Math.PI) / 180; return [500 + ben * (lech - (74 + 118 * Math.cos(r)) * s), chan - (312 - 118 * Math.sin(r)) * s, s * 0.62]; }

  async chuyenGiao() {
    if (this.buoc !== 'cho') return; this.buoc = 'dang-giao';
    const g = this.goc.classList, cho = (ms) => doi(this.tinh ? 0 : ms);
    this.den(...this.tay(-8, -1), 0); g.add('co-den'); this.bang('Tạm biệt', '2026'); await cho(900);
    g.add('trao'); await cho(450);
    await this.den(500, this.k.trenMieng + this.k.man * 0.9, boTriNguoi(this.k).s * 1.02, 1500, 'cubic-bezier(.33,0,.25,1)');
    g.add('nam-moi'); this.khiBan(); this.bang('Chúc mừng năm mới', '2027'); await cho(1500);
    await this.den(...this.tay(-8, 1), 1300, 'cubic-bezier(.5,0,.3,1)');
    g.remove('trao'); g.add('da-nhan'); await this.den(...this.tay(30, 1), 700, 'cubic-bezier(.4,0,.2,1)');
    this.buoc = 'cho-keo'; g.add('cho-keo'); this.$('.day-keo').disabled = false;
  }
  bang(a, b) { this.$('.hoanh-phi__nho').textContent = a; this.$('.hoanh-phi__to').textContent = b; const h = this.$('.hoanh-phi'); h.classList.remove('doi'); void h.offsetWidth; h.classList.add('doi'); }

  async moMan() {
    if (this.buoc !== 'cho-keo') return; this.buoc = 'mo';
    const g = this.goc.classList; g.remove('cho-keo'); g.add('keo-xuong'); this.$('.day-keo').disabled = true;
    if (!this.tinh && (await this.dien(() => g.add('ngay', 'mo')))) return g.remove('ngay');
    await doi(this.tinh ? 0 : 260); g.add('mo'); this.khiMo();
  }
}
