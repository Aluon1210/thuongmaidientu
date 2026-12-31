// Loi cam on viet bang but long tren cuon thu: cuon thu trai ra, tung chu hien dan theo duong but, xong thi dong dau, chu dat vang, ca trieu dinh reo mung. Du lieu net o net-chu.js.
import N from './net-chu.js';
import { veDamMay } from './dien.js';
import { banHat } from './hat-sang.js';
import { veNhanh } from './hoa-canh.js';
import { MungXuan } from './mung-xuan.js';
import { maRieng } from './net-ve.js';

const $ = (s, g = document) => g.querySelector(s), MUC = '#143b57', DO_HONG = '#d2275a', TRAI = 1500;
const LOI = N.doan.map((d) => d.loi).join(' ');
const DAU = `<svg viewBox="0 0 120 120" aria-hidden="true"><path d="M14,8 Q60,3 106,9 Q115,10 114,20 Q118,60 113,101 Q112,113 101,112 Q60,117 18,112 Q7,111 8,100 Q3,58 7,18 Q8,9 14,8Z" fill="#d8345f"/><path d="M19,17 H101 V103 H19Z" fill="none" stroke="#fff" stroke-width="2.6"/><g fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round"><path d="M46,54 C47,40 54,31 65,26 C70,34 74,42 75,51"/></g><path d="M65,26 C72,18 84,19 90,25 C82,32 72,32 65,26Z" fill="#fff"/><circle cx="45" cy="60" r="9.5" fill="#fff"/><circle cx="75" cy="58" r="9.5" fill="#fff"/><text x="60" y="94" text-anchor="middle">Cherry</text></svg>`;
const BUT = `<svg viewBox="0 0 80 300" aria-hidden="true"><defs><linearGradient id="but-tre" x1="0" x2="1"><stop offset="0" stop-color="#a8692c"/><stop offset=".4" stop-color="#f0c274"/><stop offset="1" stop-color="#97571f"/></linearGradient><linearGradient id="but-long" x1="0" x2="0" y1="0" y2="1"><stop offset="0" stop-color="#fff6e0"/><stop offset=".45" stop-color="#e2cfa8"/><stop offset=".72" stop-color="${MUC}"/></linearGradient></defs><path d="M40,300 C31,282 21,262 25,232 H55 C59,262 49,282 40,300Z" fill="url(#but-long)"/><rect x="24" y="214" width="32" height="22" rx="4" fill="#cf2f5b"/><rect x="29" y="16" width="22" height="200" rx="6" fill="url(#but-tre)"/><path d="M29,70 H51 M29,132 H51" stroke="#7d4717" stroke-width="2.4"/><path d="M40,16 C40,2 52,-2 50,10 C48,20 38,18 40,8" fill="none" stroke="#cf2f5b" stroke-width="4" stroke-linecap="round"/></svg>`;

const canhRoi = Array.from({ length: 14 }, (_, i) => `<i class="${i % 2 ? 'mai' : ''}" style="left:${(i * 37 + 11) % 100}%;--c:${9 + ((i * 7) % 9)}px;--t:${9 + ((i * 5) % 8)}s;--d:-${(i * 2.3).toFixed(1)}s"></i>`).join('');
const lop = (svg, l) => maRieng(svg).replace(/<svg [^>]*>/, (t) => t.replace(/ (class|width|height)="[^"]*"/g, '').replace('<svg ', `<svg class="${l}" `));
export const KHUNG_CAM_ON = `<section class="cam-on" aria-labelledby="cam-on-ten"><h2 class="an-chu" id="cam-on-ten">Lời cảm ơn</h2>
<div class="cam-on__tia tia-sang" aria-hidden="true"></div><canvas class="cam-on__troi" aria-hidden="true"></canvas>
<div class="cam-on__canh" aria-hidden="true">${lop(veNhanh('mai'), 'cam-on__mai')}${lop(veNhanh('dao'), 'cam-on__dao')}<div class="cam-on__roi">${canhRoi}</div></div>
<div class="cam-on__loi"><div class="cuon"><div class="cuon__truc" aria-hidden="true"></div><div class="cuon__giay"><div class="cam-on__chu"><canvas aria-hidden="true"></canvas><p class="an-chu">${LOI}</p><span class="cam-on__dau">${DAU}</span><span class="cam-on__but">${BUT}</span></div></div><div class="cuon__truc cuon__truc--duoi" aria-hidden="true"></div></div>
<div class="cam-on__nut"><button class="nut-trang" type="button" id="viet-lai">Hiện hết chữ</button><button class="nut-xuan" type="button" data-ve>Về cửa hàng</button></div></div>
<div class="cam-on__duoi" aria-hidden="true">${lop(veDamMay(0), 'cam-on__may')}${lop(veDamMay(1), 'cam-on__may cam-on__may--2')}</div></section>`;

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
  /** anh = hinh linh thu va den da ve san cua sanh chau, dung lai cho canh reo mung. */
  constructor(goc, { tinh, anh }) {
    this.goc = goc; this.tinh = tinh; this.cuon = $('.cuon', goc); this.mung = new MungXuan($('.cam-on__troi', goc), anh, { tinh }); this.o = $('.cam-on__chu', goc); this.cv = $('canvas', this.o); this.c = this.cv.getContext('2d'); this.but = $('.cam-on__but', goc); this.dau = $('.cam-on__dau', goc); this.nut = $('#viet-lai', goc);
    this.t = 0; this.xong = false; this.dangViet = false; this.thay = false;
    this.nut.addEventListener('click', () => (this.xong ? this.vietLai() : this.hienHet()));
    new ResizeObserver(() => this.xep()).observe(this.o);
    new IntersectionObserver(([e]) => { this.thay = e.isIntersecting; if (this.thay) this.viet(); }, { threshold: 0.35 }).observe(this.cuon); // cuon thu chua trai thi che kin phan chu, nen canh theo ca cuon
  }

  /** Xep chu theo be rong hien co, roi tinh thoi diem cua tung net. */
  xep() {
    const W = this.o.clientWidth; if (W < 200 || W === this.W) return; this.W = W;
    // Man rong thi moi cau mot dong, man hep thi chu theo be ngang.
    const motDong = (W * 0.98) / DOAN_DAI, co = motDong > 52 ? Math.min(84, motDong) : W * 0.122, net = [], vung = []; let y = co * 0.16, t = 0, px = 0, py = 0;
    for (const d of N.doan) {
      const k = (co * d.co) / N.em, cao = co * (d.co > 1 ? 1.5 : 1.16);
      if (d !== N.doan[0]) { y += co * 0.12; t += 260; } vung.push(y + co * 0.24);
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
    const nhanh = 9500 / t; for (const n of net) { n.tu *= nhanh; n.den *= nhanh; n.nhac *= nhanh; } // ca bai viet trong 9,5 giay
    const cuoi = net.at(-1), xCuoi = cuoi.gx + co * 0.7, canhBen = xCuoi + co * 1.35 < W, dinhDau = canhBen ? y - co * 0.78 : y + co * 0.3; // con dau nam canh dong cuoi, het cho thi xuong duoi
    this.net = net; this.het = 9500; this.co = co; this.vung = vung; this.H = Math.ceil(Math.max(y + co * 0.5, dinhDau + co * 1.42)); this.o.style.height = `${this.H}px`; this.but.style.setProperty('--co', `${co}px`);
    this.dau.style.setProperty('--co', `${co}px`); this.dau.style.left = `${canhBen ? xCuoi : W - co * 1.9}px`; this.dau.style.top = `${dinhDau}px`;
    const r = Math.min(3, devicePixelRatio || 1); this.r = r; this.cv.width = Math.round(W * r); this.cv.height = Math.round(this.H * r); this.i = 0; this.j = 0; this.veToi(this.xong ? this.het : this.t); if (this.xong) this.datVang(1);
    this.cuon.style.setProperty('--cao', `${this.cuon.children[1].offsetHeight}px`);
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

  /** Dai sang vang quet cheo qua ca bai; chu o sau dai doi sang mau cuoi. p tu 0 den 1. */
  datVang(p) {
    const { c, r, W, H, vung } = this; c.setTransform(r, 0, 0, r, 0, 0); c.globalCompositeOperation = 'source-atop';
    vung.forEach((dau, i) => {
      const y = i ? dau : 0, y1 = vung[i + 1] ?? H, x = -0.25 + (p * 1.75 - i * 0.12) * 1.3, g = c.createLinearGradient(0, y, W, y + (y1 - y) * 0.35), sau = i ? MUC : DO_HONG;
      if (p >= 1) { c.fillStyle = sau; c.fillRect(0, y, W, y1 - y); return; }
      [[0, sau], [x - 0.2, sau], [x - 0.08, '#ff9d00'], [x, '#ffe27a'], [x + 0.07, '#ffb400'], [x + 0.16, MUC], [1, MUC]].filter(([o]) => o >= 0 && o <= 1).forEach(([o, m]) => g.addColorStop(o, m)); c.fillStyle = g; c.fillRect(0, y, W, y1 - y);
    });
    c.globalCompositeOperation = 'source-over';
  }

  async viet() {
    if (this.xong || this.dangViet || !this.net) return; if (this.tinh) { this.cuon.classList.add('mo'); return this.hienHet(); }
    this.dangViet = true; const luot = (this.luot = (this.luot ?? 0) + 1);
    if (!this.cuon.classList.contains('mo')) { this.cuon.classList.add('mo'); await new Promise((r) => setTimeout(r, TRAI)); if (!this.dangViet || luot !== this.luot) return; }
    this.goc.classList.add('dang-viet'); let truoc = 0;
    const buoc = (now) => {
      if (!this.dangViet || luot !== this.luot) return; if (!this.thay) { this.dangViet = false; return; }
      this.t += truoc ? Math.min(50, now - truoc) : 0; truoc = now; this.veToi(this.t);
      const [x, y, nhac] = this.choBut(this.t); this.but.style.transform = `translate(${x.toFixed(1)}px, ${(y - nhac * this.co * 0.2).toFixed(1)}px) rotate(${(24 + (x / this.W) * 10).toFixed(1)}deg)`;
      if (!nhac && Math.random() < 0.3) { const o = this.o.getBoundingClientRect(); banHat(o.left + x, o.top + y, { so: 1, luc: 0.16, loai: ['vang'] }); }
      if (this.t >= this.het) return this.ketThuc(); requestAnimationFrame(buoc);
    };
    requestAnimationFrame(buoc);
  }
  ketThuc() {
    this.dangViet = false; this.xong = true; this.goc.classList.remove('dang-viet'); this.goc.classList.add('viet-xong'); this.nut.textContent = 'Viết lại'; if (this.tinh) { this.datVang(1); return; }
    // con dau dap xuong lam cuon thu nay len, roi chu dat vang va ca trieu dinh reo mung
    setTimeout(() => {
      const o = this.dau.getBoundingClientRect(); if (!this.xong || !o.width) return; banHat(o.left + o.width / 2, o.top + o.height / 2, { so: 90, luc: 0.8, vong: 2, mau: '#ff86a2' });
      this.cuon.animate([{ transform: 'none' }, { transform: 'translate(3px, 9px) rotate(.5deg)' }, { transform: 'translate(-3px, -5px) rotate(-.35deg)' }, { transform: 'translate(1px, 2px)' }, { transform: 'none' }], { duration: 420, easing: 'ease-out' }); this.mung.mung();
      const t0 = performance.now(), quet = (now) => { if (!this.xong) return; const p = Math.min(1, (now - t0) / 2100); this.datVang(p); if (p < 1) requestAnimationFrame(quet); }; requestAnimationFrame(quet);
      [[0.02, -62], [0.98, -118]].forEach(([x, goc], i) => setTimeout(() => this.thay && banHat(innerWidth * x, innerHeight * 0.96, { so: 80, luc: 1.7, goc, toe: 34, loai: ['giay', 'mai', 'dao', 'vang'] }), 260 + i * 240));
    }, 620);
  }
  hienHet() { if (this.xong || !this.net) return; this.cuon.classList.add('mo'); this.t = this.het; this.veToi(this.het); this.ketThuc(); }
  vietLai() { this.xong = this.dangViet = false; this.t = this.i = this.j = 0; this.c.setTransform(1, 0, 0, 1, 0, 0); this.c.clearRect(0, 0, this.cv.width, this.cv.height); this.goc.classList.remove('viet-xong'); this.nut.textContent = 'Hiện hết chữ'; if (this.tinh) this.hienHet(); else this.viet(); }
}
