// San khau: Ngo trao den nam cu, Mui nhan den nam moi, roi khach keo day de mo man.
import { VANG, VANG_DAM, VANG_SANG, NET, maRieng, tron } from './net-ve.js';
import { veLinhThu } from './linh-thu.js';
import { veDen, veKhungSanKhau, veMan } from './dien.js';
import { banHat } from './hat-sang.js';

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
    let y0 = null, du = false;
    day.addEventListener('pointerdown', (e) => { y0 = e.clientY; du = false; day.setPointerCapture?.(e.pointerId); day.classList.add('dang-keo'); });
    day.addEventListener('pointermove', (e) => { if (y0 === null) return; const d = Math.max(0, Math.min(90, e.clientY - y0)); day.style.setProperty('--keo', `${d}px`); du = d > 52; });
    const tha = () => { y0 = null; day.classList.remove('dang-keo'); day.style.removeProperty('--keo'); };
    // Tha tay moi mo rem: chi luc nhac ngon tay trinh duyet moi cho mo loa, va su kien do toi ngay sau pointerup.
    day.addEventListener('pointerup', () => { tha(); if (du) setTimeout(() => this.moMan()); }); day.addEventListener('pointercancel', tha);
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

  /**
   * Trao den trong 8,4 giay: Ngo nang den, hai ben buoc lai cung cam mot day den o giua, den xoay va doi nam, roi Mui don den ve va gio cao.
   * Moi khung tinh lai goc tay, buoc chan, do nghieng; den luon treo dung ban tay dang cam.
   */
  async chuyenGiao() {
    if (this.buoc !== 'cho') return; this.buoc = 'dang-giao';
    const g = this.goc.classList, { s, lech, chan } = boTriNguoi(this.k); this.bang('Tạm biệt', '2026');
    if (this.tinh) { this.den(...this.tay(30, 1), 0); g.add('co-den', 'nam-moi', 'da-nhan'); this.bang('Chúc mừng năm mới', '2027'); return this.choKeo(); }
    g.add('co-den', 'trao-den'); const RAD = Math.PI / 180, dv = () => this.dv, ngo = this.$('.nv--ngo'), mui = this.$('.nv--mui'), tayNgo = this.$('.nv--ngo .tay-dua'), tayMui = this.$('.nv--mui .tay-dua'), den = this.$('.den-bay'), sang = this.$('.hao-quang');
    const em = (x) => x * x * (3 - 2 * x), nay = (x) => 1 + 2.7 * (x - 1) ** 3 + 1.7 * (x - 1) ** 2;
    /** Noi cac moc [giay, gia tri] bang duong muot. */
    const theo = (t, ...moc) => { let i = 0; while (i < moc.length - 1 && t >= moc[i + 1][0]) i++; const a = moc[i], b = moc[i + 1]; return !b || t <= a[0] ? a[1] : a[1] + (b[1] - a[1]) * (b[2] ?? em)((t - a[0]) / (b[0] - a[0])); };
    /** Ban tay cua mot nguoi khi than dich dx, nhac len ny va nghieng quanh ban chan. */
    const banTay = (ben, goc, dx, ny, nghieng) => { const hx = -ben * (74 + 118 * Math.cos(goc * RAD)) * s, hy = (118 * Math.sin(goc * RAD) - 312) * s, n = nghieng * RAD; return [500 + ben * lech + dx + hx * Math.cos(n) - hy * Math.sin(n), chan + ny + hx * Math.sin(n) + hy * Math.cos(n)]; };
    const GAP = -24, gan = lech - (74 + 118 * Math.cos(GAP * RAD)) * s, DOI = 4.55, HET = 8.4; let daDoi = false, daBan = 0;
    await new Promise((xong) => {
      const t0 = performance.now(), khung = (now) => {
        const t = Math.min(HET, (now - t0) / 1000), buocDi = (a, b) => (t > a && t < b ? Math.abs(Math.sin(((t - a) / (b - a)) * Math.PI * 3)) : 0), nhay = (a) => (t > a && t < a + 0.42 ? Math.sin(((t - a) / 0.42) * Math.PI) : 0);
        const gocNgo = theo(t, [0, 34], [0.9, -14], [1.3, -14], [2.4, GAP], [5.5, GAP], [6.2, 44], [HET, 48]), gocMui = theo(t, [0, 46], [1.3, 46], [2.3, GAP], [5.6, GAP], [6.7, -44], [7.5, -44], [HET, 30]);
        const dxNgo = theo(t, [0, 0], [1.3, 0], [2.5, gan], [5.6, gan], [6.6, 0]), dxMui = -theo(t, [0, 0], [1.3, 0], [2.5, gan], [5.7, gan], [6.7, 0]);
        const nyNgo = -(buocDi(1.3, 2.5) * 13 + buocDi(5.7, 6.6) * 11 + nhay(7.25) * 20) * s, nyMui = -(buocDi(1.3, 2.5) * 13 + buocDi(5.7, 6.7) * 11 + (nhay(6.85) + nhay(7.35)) * 34) * s;
        const nghiengNgo = theo(t, [0, 0], [0.7, -3], [1.3, 0], [2.5, 3.5], [5.6, 3.5], [6.3, 13], [6.9, 13], [7.4, 0]), nghiengMui = theo(t, [0, 0], [0.7, 0], [1.5, -2], [2.5, -3.5], [5.6, -3.5], [6.5, 4], [HET, 0]);
        const dat = (o, dx, ny, n) => { o.style.transform = `translate(${dx * dv()}px, ${ny * dv()}px) rotate(${n}deg)`; }; dat(ngo, dxNgo, nyNgo, nghiengNgo); dat(mui, dxMui, nyMui, nghiengMui);
        tayNgo.style.transform = `rotate(${gocNgo}deg)`; tayMui.style.transform = `rotate(${gocMui}deg)`;
        // day den: tay Ngo, giua hai tay khi cung cam, roi tay Mui
        const [ax, ay] = banTay(-1, gocNgo, dxNgo, nyNgo, nghiengNgo), [bx, by] = banTay(1, gocMui, dxMui, nyMui, nghiengMui), f = theo(t, [0, 0], [2.35, 0], [2.75, 0.5], [5.35, 0.5], [5.7, 1]);
        const x = ax + (bx - ax) * f, y = ay + (by - ay) * f, tl = s * theo(t, [0, 0.62], [2.5, 0.62], [3.3, 0.88], [DOI - 0.12, 0.8], [DOI + 0.3, 1.06, nay], [5.5, 0.9], [6.8, 0.8], [7.5, 0.8], [HET, 0.62]);
        const quayDen = t > 3.3 && t < DOI + 0.75 ? Math.cos(theo(t, [3.3, 0], [DOI, 5 * Math.PI, (q) => q * q], [DOI + 0.75, 6 * Math.PI, (q) => 1 - (1 - q) ** 2])) : 1, lac = Math.sin(t * 3.1) * theo(t, [0, 5], [2.6, 7], [3.3, 0.6], [5.5, 0.6], [6.4, 9], [HET, 3]);
        den.style.transform = `translate(${x * dv()}px, ${y * dv()}px) rotate(${lac}deg) scale(${tl * Math.max(0.06, Math.abs(quayDen))}, ${tl})`; this.viTriDen = [x, y, tl];
        sang.style.transform = `translate(${x * dv()}px, ${(y + 186 * tl) * dv()}px) scale(${theo(t, [0, 0.1], [2.6, 0.1], [DOI, 0.55], [DOI + 0.35, 1.15, nay], [6.2, 1], [HET, 0.7])}) rotate(${t * 26}deg)`; sang.style.opacity = theo(t, [0, 0], [2.6, 0], [DOI - 0.1, 0.75], [DOI + 0.1, 1], [6.4, 0.85], [HET, 0]);
        if (!daDoi && t >= DOI) { daDoi = true; g.add('nam-moi'); this.bang('Chúc mừng năm mới', '2027'); this.khiBan(); }
        // mot chum lon luc doi nam, them hai chum nho luc Mui gio den
        const moc = [DOI, 6.9, 7.4][daBan]; if (moc && t >= moc) { const o = this.goc.getBoundingClientRect(), lon = !daBan++; banHat(o.left + x * dv(), o.top + (y + 186 * tl) * dv(), lon ? { so: 150, luc: 1.05, vong: 3 } : { so: 34, luc: 0.6, loai: ['vang', 'mai', 'dao'] }); }
        if (t < HET && this.goc.isConnected) return requestAnimationFrame(khung);
        xong();
      };
      requestAnimationFrame(khung);
    });
    g.add('da-nhan'); await doi(30); [ngo, mui, tayNgo, tayMui, sang].forEach((o) => o.style.removeProperty('transform')); sang.style.opacity = ''; this.den(...this.tay(30, 1), 0); await doi(30); g.remove('trao-den'); this.choKeo();
  }
  choKeo() { this.buoc = 'cho-keo'; this.goc.classList.add('cho-keo'); this.$('.day-keo').disabled = false; }
  bang(a, b) { this.$('.hoanh-phi__nho').textContent = a; this.$('.hoanh-phi__to').textContent = b; const h = this.$('.hoanh-phi'); h.classList.remove('doi'); void h.offsetWidth; h.classList.add('doi'); }

  /** Quay lai trang sau khi rem da mo: den nam moi da o tay Mui, khong dien lai. */
  moSan() { this.buoc = 'mo'; this.goc.classList.add('co-den', 'nam-moi', 'da-nhan', 'mo'); this.den(...this.tay(30, 1), 0); }

  async moMan() {
    if (this.buoc !== 'cho-keo') return; this.buoc = 'mo';
    const g = this.goc.classList; g.remove('cho-keo'); g.add('keo-xuong'); this.$('.day-keo').disabled = true;
    if (!this.tinh && (await this.dien(() => g.add('ngay', 'mo')))) return g.remove('ngay');
    await doi(this.tinh ? 0 : 260); g.add('mo'); this.khiMo();
  }
}
