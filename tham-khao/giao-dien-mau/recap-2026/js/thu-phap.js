// Loi cam on viet bang but long: tung chu hien dan theo duong but, xong thi dong dau. Du lieu net o net-chu.js.
import N from './net-chu.js';
import { veLinhThu } from './linh-thu.js';
import { veDamMay } from './dien.js';
import { tungCanh, veNhanh } from './hoa-canh.js';
import { maRieng } from './net-ve.js';

const $ = (s, g = document) => g.querySelector(s), MUC = '#143b57';
const LOI = N.doan.map((d) => d.loi).join(' ');
const DAU = `<svg viewBox="0 0 120 120" aria-hidden="true"><path d="M14,8 Q60,3 106,9 Q115,10 114,20 Q118,60 113,101 Q112,113 101,112 Q60,117 18,112 Q7,111 8,100 Q3,58 7,18 Q8,9 14,8Z" fill="#d8345f"/><path d="M19,17 H101 V103 H19Z" fill="none" stroke="#fff" stroke-width="2.6"/><g fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round"><path d="M46,54 C47,40 54,31 65,26 C70,34 74,42 75,51"/></g><path d="M65,26 C72,18 84,19 90,25 C82,32 72,32 65,26Z" fill="#fff"/><circle cx="45" cy="60" r="9.5" fill="#fff"/><circle cx="75" cy="58" r="9.5" fill="#fff"/><text x="60" y="94" text-anchor="middle">Cherry</text></svg>`;
const BUT = `<svg viewBox="0 0 80 300" aria-hidden="true"><defs><linearGradient id="but-tre" x1="0" x2="1"><stop offset="0" stop-color="#a8692c"/><stop offset=".4" stop-color="#f0c274"/><stop offset="1" stop-color="#97571f"/></linearGradient><linearGradient id="but-long" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff6e0"/><stop offset=".45" stop-color="#e2cfa8"/><stop offset=".72" stop-color="${MUC}"/></linearGradient></defs><path d="M40,300 C31,282 21,262 25,232 H55 C59,262 49,282 40,300Z" fill="url(#but-long)"/><rect x="24" y="214" width="32" height="22" rx="4" fill="#cf2f5b"/><rect x="29" y="16" width="22" height="200" rx="6" fill="url(#but-tre)"/><path d="M29,70 H51 M29,132 H51" stroke="#7d4717" stroke-width="2.4"/><path d="M40,16 C40,2 52,-2 50,10 C48,20 38,18 40,8" fill="none" stroke="#cf2f5b" stroke-width="4" stroke-linecap="round"/></svg>`;

const canhRoi = Array.from({ length: 14 }, (_, i) => `<i class="${i % 2 ? 'mai' : ''}" style="left:${(i * 37 + 11) % 100}%;--c:${9 + ((i * 7) % 9)}px;--t:${9 + ((i * 5) % 8)}s;--d:-${(i * 2.3).toFixed(1)}s"></i>`).join('');
const lop = (svg, l) => maRieng(svg).replace(/<svg [^>]*>/, (t) => t.replace(/ (class|width|height)="[^"]*"/g, '').replace('<svg ', `<svg class="${l}" `));
export const KHUNG_CAM_ON = `<section class="cam-on" aria-labelledby="cam-on-ten"><h2 class="an-chu" id="cam-on-ten">Lời cảm ơn</h2>
<div class="cam-on__canh" aria-hidden="true">${lop(veNhanh('mai'), 'cam-on__mai')}${lop(veNhanh('dao'), 'cam-on__dao')}<div class="cam-on__roi">${canhRoi}</div></div>
<div class="cam-on__loi"><div class="cam-on__chu"><canvas aria-hidden="true"></canvas><p class="an-chu">${LOI}</p><span class="cam-on__dau">${DAU}</span><span class="cam-on__but">${BUT}</span></div>
<div class="cam-on__nut"><button class="nut-trang" type="button" id="viet-lai">Hiện hết chữ</button><button class="nut-xuan" type="button" data-ve>Về cửa hàng</button></div></div>
<div class="cam-on__duoi" aria-hidden="true">${lop(veLinhThu('ngo', 'nam', { song: true }), 'cam-on__lt cam-on__lt--ngo')}${lop(veLinhThu('mui', 'nu', { song: true }), 'cam-on__lt cam-on__lt--mui')}${lop(veDamMay(0), 'cam-on__may')}${lop(veDamMay(1), 'cam-on__may cam-on__may--2')}</div></section>`;

const duong = {}; const vien = (m) => (duong[m] ??= new Path2D(N.chu[m].d));

const daiDong = (a) => a.reduce((s, t) => s + t.rong, 0) + (a.length - 1) * N.cach, DOAN_DAI = Math.max(...N.doan.map((d) => daiDong(d.tu) * d.co)) / N.em;
/** Chia mot doan thanh cac dong can nhau: dong dai nhat ngan nhat co the ma khong tang so dong. */
function chiaDong(tu, max) {
  const xep = (rong) => { const ds = [[]]; for (const t of tu) { const d = ds.at(-1); if (d.length && daiDong([...d, t]) > rong) ds.push([t]); else d.push(t); } return ds; };
  const goc = xep(max); let lo = Math.max(...tu.map((t) => t.rong)), hi = max;
  while (hi - lo > 8) { const m = (lo + hi) / 2; if (xep(m).length <= goc.length) hi = m; else lo = m; }
  return xep(hi).map((d) => ({ tu: d, rong: daiDong(d) }));
}

export class ThuPhap {
  constructor(goc, { tinh }) {
    this.goc = goc; this.tinh = tinh; this.o = $('.cam-on__chu', goc); this.cv = $('canvas', goc); this.c = this.cv.getContext('2d'); this.but = $('.cam-on__but', goc); this.dau = $('.cam-on__dau', goc); this.nut = $('#viet-lai', goc);
    this.t = 0; this.xong = false; this.dangViet = false; this.thay = false;
    this.nut.addEventListener('click', () => (this.xong ? this.vietLai() : this.hienHet()));
    new ResizeObserver(() => this.xep()).observe(this.o);
    new IntersectionObserver(([e]) => { this.thay = e.isIntersecting; if (this.thay) this.viet(); }, { threshold: 0.45 }).observe(this.o);
  }

  /** Xep chu theo be rong hien co, roi tinh thoi diem cua tung net. */
  xep() {
    const W = this.o.clientWidth; if (W < 200 || W === this.W) return; this.W = W;
    // Man rong thi moi cau mot dong, man hep thi chu theo be ngang.
    const motDong = (W * 0.98) / DOAN_DAI, co = motDong > 52 ? Math.min(84, motDong) : W * 0.122, net = []; let y = co * 0.5, t = 0, px = 0, py = 0;
    for (const d of N.doan) {
      const k = (co * d.co) / N.em, cao = co * (d.co > 1 ? 1.5 : 1.16);
      if (d !== N.doan[0]) { y += co * 0.12; t += 260; }
      for (const g of chiaDong(d.tu, (W * 0.985) / k)) {
        y += cao; let x = (W - g.rong * k) / 2;
        for (const w of g.tu) {
          for (const [m, dx] of w.chu) {
            const gx = x + dx * k, ds = N.chu[m].net;
            ds.forEach((p, i) => {
              const dai = [0]; for (let j = 1; j < p.length; j++) dai.push(dai[j - 1] + Math.hypot(p[j][0] - p[j - 1][0], p[j][1] - p[j - 1][1]));
              const x0 = gx + p[0][0] * k, y0 = y + p[0][1] * k, nhac = Math.min(150, 14 + (Math.hypot(x0 - px, y0 - py) / co) * 60), lau = 16 + dai.at(-1) * 0.105 * (d.co > 1 ? 1.5 : 1);
              t += nhac; net.push({ m, p, dai, k, gx, gy: y, tu: t, den: t + lau, nhac, dauChu: i === 0, cuoiChu: i === ds.length - 1 }); t += lau;
              px = gx + p.at(-1)[0] * k; py = y + p.at(-1)[1] * k;
            });
          }
          x += (w.rong + N.cach) * k;
        }
      }
    }
    const nhanh = 12000 / t; for (const n of net) { n.tu *= nhanh; n.den *= nhanh; n.nhac *= nhanh; } // ca bai viet trong 12 giay
    const cuoi = net.at(-1), xCuoi = cuoi.gx + co * 0.7, canhBen = xCuoi + co * 1.35 < W, dinhDau = canhBen ? y - co * 0.78 : y + co * 0.3; // con dau nam canh dong cuoi, het cho thi xuong duoi
    this.net = net; this.het = 12000; this.co = co; this.H = Math.ceil(canhBen || W > 660 ? y + co * 0.7 : dinhDau + co * 1.34); this.o.style.height = `${this.H}px`; this.but.style.setProperty('--co', `${co}px`);
    this.dau.style.setProperty('--co', `${co}px`); this.dau.style.left = `${canhBen ? xCuoi : W - co * 1.9}px`; this.dau.style.top = `${dinhDau}px`;
    const r = Math.min(3, devicePixelRatio || 1); this.r = r; this.cv.width = Math.round(W * r); this.cv.height = Math.round(this.H * r); this.i = 0; this.j = 0; this.veToi(this.xong ? this.het : this.t);
  }

  /** Ve them phan net tu lan truoc den thoi diem t. */
  veToi(t) {
    const { c, net, r } = this; c.fillStyle = c.strokeStyle = MUC; c.lineCap = 'round';
    while (this.i < net.length && net[this.i].tu <= t) {
      const n = net[this.i], f = Math.min(1, (t - n.tu) / (n.den - n.tu)), dich = f * n.dai.at(-1), v = vien(n.m);
      c.save(); c.setTransform(n.k * r, 0, 0, n.k * r, n.gx * r, n.gy * r);
      if (f >= 1 && n.cuoiChu) c.fill(v);
      else {
        c.clip(v); let j = this.j;
        for (; j < n.p.length - 1; j++) {
          const a = n.p[j], b = n.p[j + 1], g = Math.min(1, (dich - n.dai[j]) / (n.dai[j + 1] - n.dai[j] || 1)); if (g <= 0) break;
          c.lineWidth = Math.max(a[2], b[2]) * 2.5 + 8; c.beginPath(); c.moveTo(a[0], a[1]); c.lineTo(a[0] + (b[0] - a[0]) * g, a[1] + (b[1] - a[1]) * g); c.stroke(); if (g < 1) break;
        }
        this.j = Math.min(j, n.p.length - 2);
      }
      c.restore(); if (f < 1) break; this.i++; this.j = 0;
    }
  }
  /** Cho dau but o thoi diem t: dang viet thi bam net, giua hai net thi nhac len. */
  choBut(t) {
    const { net } = this, i = net.findIndex((n) => n.den > t), n = net[i] ?? net.at(-1), diem = (n, d) => { let j = 0; while (j < n.p.length - 2 && n.dai[j + 1] < d) j++; const a = n.p[j], b = n.p[j + 1] ?? a, g = Math.min(1, (d - n.dai[j]) / ((n.dai[j + 1] ?? 1) - n.dai[j] || 1)); return [n.gx + (a[0] + (b[0] - a[0]) * g) * n.k, n.gy + (a[1] + (b[1] - a[1]) * g) * n.k]; };
    if (t >= n.tu) return [...diem(n, ((t - n.tu) / (n.den - n.tu)) * n.dai.at(-1)), 0];
    const m = net[i - 1], b = diem(n, 0); if (!m) return [...b, 1]; const a = diem(m, m.dai.at(-1)), f = Math.max(0, 1 - (n.tu - t) / n.nhac), g = f * f * (3 - 2 * f); return [a[0] + (b[0] - a[0]) * g, a[1] + (b[1] - a[1]) * g, Math.sin(f * Math.PI)];
  }

  viet() {
    if (this.xong || this.dangViet || !this.net) return; if (this.tinh) return this.hienHet();
    this.dangViet = true; this.goc.classList.add('dang-viet'); let truoc = 0;
    const buoc = (now) => {
      if (!this.dangViet) return; if (!this.thay) { this.dangViet = false; return; }
      this.t += truoc ? Math.min(50, now - truoc) : 0; truoc = now; this.veToi(this.t);
      const [x, y, nhac] = this.choBut(this.t); this.but.style.transform = `translate(${x.toFixed(1)}px, ${(y - nhac * this.co * 0.2).toFixed(1)}px) rotate(${(24 + (x / this.W) * 10).toFixed(1)}deg)`;
      if (this.t >= this.het) return this.ketThuc(); requestAnimationFrame(buoc);
    };
    requestAnimationFrame(buoc);
  }
  ketThuc(im) {
    this.dangViet = false; this.xong = true; this.goc.classList.remove('dang-viet'); this.goc.classList.add('viet-xong'); this.nut.textContent = 'Viết lại';
    if (!im && !this.tinh) setTimeout(() => { const o = this.dau.getBoundingClientRect(); if (this.xong && o.width) tungCanh(o.left + o.width / 2, o.top + o.height / 2, { so: 34, rong: 260 }); }, 620);
  }
  hienHet() { if (this.xong || !this.net) return; this.t = this.het; this.veToi(this.het); this.ketThuc(); }
  vietLai() { this.xong = this.dangViet = false; this.t = this.i = this.j = 0; this.c.clearRect(0, 0, this.cv.width, this.cv.height); this.goc.classList.remove('viet-xong'); this.nut.textContent = 'Hiện hết chữ'; if (this.tinh) this.hienHet(); else this.viet(); }
}
