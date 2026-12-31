// Tiet muc giat theo nhip sau khi khach keo rem, dung nhu video cat theo nhac. Kich ban tinh bang nhip (112 nhip mot phut):
//    0-1   rem giat he roi bung het co           2-4   chu RECAP 2026 dap vao       5-7   dem 3, 2, 1
//    8-14  tung tung mon da mua, tien cong don   15    ham nhip, cac mon xoe vong quanh tong tien
//   16-19  xep tung hang len ke                  20    cu chot, roi tra san khau lai cho trang
// Hinh chi phu thuoc thoi diem, nen may nhanh hay cham van khop tieng trong, va kiem duoc tung khung.
import { MayQuay } from './may-quay.js';
import { NHIP } from './nhip.js';
import { raster } from './sanh.js';
import { veLinhThu } from './linh-thu.js';
import { svg, veDen, veKhungSanKhau, veMan } from './dien.js';
import { hoa } from './net-ve.js';
import { veDayKeo } from './san-khau.js';
import { tien } from './du-lieu.js';

export const HET = 20.95;
const LAM = '#19e3e8', HONG = '#ff3d78', VANG = '#ffe14a', NGOC = '#0b6ea8', SON = '#d9305f';
// Bon mau nen co do sang gan bang nhau (0,54 toi 0,64), tia chi sang hon chua toi 0,1: canh doi theo nhip thi doi sac mau chu khong thanh chop sang.
const NEN = { xanh: ['#6ccfff', '#8edbff'], dao: ['#ffabc4', '#ffbfd2'], nang: ['#ffca36', '#ffda66'], non: ['#7fe0b0', '#98eac0'] }, BONG = ['#2fdfe6', '#ff8fb0', '#ffd84a'];
const DA_ROI = Symbol('khach da roi trang');

const kep = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));
const noi = (a, b, t) => a + (b - a) * t;
const ra = (x) => (x <= 0 ? 0 : x >= 1 ? 1 : 1 - 2 ** (-10 * x)); // vut toi roi ham lai
const tat = (d, t) => (d < 0 ? 0 : Math.exp(-d / t)); // dap manh roi tat dan
const ng = (n) => { const x = Math.sin(n * 127.1 + 11.7) * 43758.5453; return x - Math.floor(x); }; // so ngau nhien co dinh theo n
const nghi = () => new Promise((r) => setTimeout(r, 16)); // nhuong khung hinh cho trang dang chay

/**
 * Cac cu dap: [nhip, phong, rung, tach mau, loe sang, nhoe toa, bong hinh]. Loe chi nam o vach nhip nguyen, tuc chua toi hai lan moi giay;
 * cho don dap thi chi giat hinh, de khong vuot nguong an toan ba lan chop moi giay.
 * Do bang anh mon thu va anh den trang xen ke: dang o dung nguong ba lan, nen sua so nao o day hay o cac canh 8 toi 20 thi phai do lai.
 */
const CU = [
  [0, 0.1, 16, 10, 0.16, 0.12, 0], [0.5, 0, 4, 6, 0, 0, 0], [1, 0.2, 26, 16, 0.4, 0.24, 0.24], [1.5, 0, 0, 7, 0, 0, 0],
  [2, 0.2, 26, 18, 0.24, 0.22, 0], [2.5, 0, 0, 7, 0, 0, 0], [3, 0.22, 26, 18, 0.24, 0.22, 0], [3.5, 0, 0, 7, 0, 0, 0], [4, 0.12, 18, 14, 0, 0.14, 0], [4.5, 0.02, 7, 12, 0, 0.03, 0], [4.75, 0.02, 7, 12, 0, 0.03, 0],
  [5, 0.24, 26, 20, 0.24, 0.26, 0], [6, 0.26, 28, 22, 0.24, 0.28, 0], [7, 0.14, 24, 24, 0.16, 0.18, 0], [7.5, 0, 4, 10, 0, 0.04, 0], [7.75, 0, 6, 14, 0, 0.08, 0],
  [8, 0.22, 20, 26, 0.55, 0.34, 0.1], [8.5, 0, 0, 9, 0, 0, 0], [9, 0.08, 10, 17, 0, 0.16, 0], [9.5, 0, 0, 9, 0, 0, 0], [10, 0.1, 12, 18, 0, 0.18, 0], [10.5, 0, 0, 9, 0, 0, 0],
  [11, 0.1, 12, 18, 0, 0.18, 0], [11.5, 0, 0, 10, 0, 0, 0],
  [12, 0.06, 10, 18, 0, 0.14, 0], [12.5, 0, 3, 12, 0, 0, 0], [13, 0.06, 10, 18, 0, 0.14, 0], [13.5, 0, 3, 12, 0, 0, 0],
  [14, 0.03, 7, 17, 0, 0.08, 0], [14.25, 0, 2, 10, 0, 0.02, 0], [14.5, 0, 2, 11, 0, 0.02, 0], [14.75, 0, 2, 12, 0, 0.02, 0], [15, 0.05, 6, 12, 0.06, 0.06, 0.1],
  [16, 0.18, 16, 24, 0.3, 0.3, 0.14], [17, 0.14, 22, 18, 0, 0.16, 0], [18, 0.14, 22, 18, 0, 0.16, 0], [19, 0.14, 22, 18, 0, 0.16, 0], [19.5, 0, 0, 10, 0, 0, 0], [19.75, 0, 0, 10, 0, 0, 0],
  [20, 0.32, 34, 30, 0.55, 0.34, 0.28],
];
/** Dang nhay doi moi nua nhip: [Ngo, Mui]. 0 la dang dung cuoi canh, 1 va 2 chi mot tay len, 3 gio hai tay cuoi tit. */
const DANG = [[3, 3], [1, 2], [2, 1], [3, 3], [1, 2], [3, 3], [2, 1], [3, 3], [1, 2], [2, 1], [3, 3], [1, 2], [2, 1], [3, 3], [1, 2], [3, 3]];
const dang = (b, cham) => DANG[Math.floor(b * (cham ? 1 : 2)) % DANG.length];
/** Phao hoa tren troi khi con thay san khau: [nhip, x, y, mau]. */
const PHAO = [[1, 0.2, 0.09, HONG], [2, 0.8, 0.07, '#ffb400'], [3, 0.5, 0.05, HONG], [16, 0.18, 0.08, HONG], [17, 0.84, 0.06, '#ffb400'], [18, 0.3, 0.05, '#ff7a3d'], [19, 0.7, 0.08, HONG], [20, 0.16, 0.07, '#ffb400'], [20.12, 0.84, 0.07, HONG], [20.24, 0.5, 0.04, '#ff7a3d']];

/* ================= ve san cac hinh ================= */
function khung(w, h) { const c = document.createElement('canvas'); c.width = Math.max(1, Math.round(w)); c.height = Math.max(1, Math.round(h)); return c; }
/** Mot canvas vuong, goc toa do o giua, but trang san. */
function giua(co, ve) { const c = khung(co, co), x = c.getContext('2d'); x.translate(co / 2, co / 2); x.fillStyle = '#fff'; ve(x, co / 2); return c; }

/** Chu kieu nhan dan: ruot chuyen mau, vien trong, vien trang ngoai cung. */
function hinhChu(chu, { co = 200, tren = '#ffffff', duoi = '#ffe27a', vien = NGOC, day = 0.13 } = {}) {
  const phong = `800 ${co}px Phudu, "Be Vietnam Pro", sans-serif`, d = co * day, thu = khung(4, 4).getContext('2d'); thu.font = phong;
  const m = thu.measureText(chu), len = m.actualBoundingBoxAscent, xuong = m.actualBoundingBoxDescent, trai = m.actualBoundingBoxLeft;
  const c = khung(m.actualBoundingBoxRight + trai + d * 3, len + xuong + d * 3), x = c.getContext('2d'), px = trai + d * 1.5, py = len + d * 1.5;
  x.font = phong; x.lineJoin = 'round'; for (const [mau, rong] of [['#fff', 2.7], [vien, 1.5]]) { x.strokeStyle = mau; x.lineWidth = d * rong; x.strokeText(chu, px, py); }
  const g = x.createLinearGradient(0, py - len, 0, py + xuong); g.addColorStop(0.1, tren); g.addColorStop(0.95, duoi); x.fillStyle = g; x.fillText(chu, px, py); return c;
}
/** Mon da mua in thanh the anh, nhu the cua than tuong. Dung duoc voi moi anh san pham, khong can tach nen. */
function hinhThe({ ten, gia, sl }, anh) {
  const c = khung(560, 752), x = c.getContext('2d'), o = (l, r) => { x.beginPath(); x.roundRect(l, l, 560 - l * 2, 752 - l * 2, r); x.fill(); }, g = x.createLinearGradient(0, 0, 560, 752);
  [[0, '#ff8fb0'], [0.34, '#ffd84d'], [0.66, '#6fd6ff'], [1, '#ff8fb0']].forEach(([k, m]) => g.addColorStop(k, m));
  x.fillStyle = g; o(5, 46); x.fillStyle = '#fff'; o(21, 32); if (anh) x.drawImage(anh, 66, 36, 428, 428);
  x.textAlign = 'center'; x.fillStyle = '#143b57'; x.font = '700 34px "Be Vietnam Pro", sans-serif'; const dong = [''];
  for (const tu of ten.split(' ')) {
    const thu = `${dong.at(-1)} ${tu}`.trim(); if (x.measureText(thu).width < 474) dong[dong.length - 1] = thu; else if (dong.length < 2) dong.push(tu); else { dong[1] += '…'; break; }
  }
  dong.forEach((s, i) => x.fillText(s, 280, (dong.length > 1 ? 510 : 534) + i * 44));
  x.fillStyle = SON; x.font = '800 78px Phudu, sans-serif'; x.fillText(tien(gia), 280, 676, 480);
  if (sl > 1) { x.fillStyle = VANG; x.beginPath(); x.arc(462, 98, 56, 0, 7); x.fill(); x.fillStyle = '#143b57'; x.font = '800 50px Phudu, sans-serif'; x.fillText(`×${sl}`, 462, 116); }
  return c;
}
const hinhTia = (n = 16) => giua(1024, (x, r) => { for (let i = 0; i < n; i++) { const a = (i / n) * 6.2832, k = 3.1416 / n / 2; x.beginPath(); x.moveTo(0, 0); x.arc(0, 0, r, a - k, a + k); x.fill(); } });
/** Vach toc do nhu truyen tranh: don vao giua, chua giua trong. */
const hinhVach = () => giua(1024, (x, r) => {
  for (let i = 0; i < 110; i++) {
    const a = ng(i) * 6.2832, k = 0.004 + ng(i + 200) * 0.014, trong = r * (0.42 + ng(i + 400) * 0.36), xa = r * 1.4;
    x.beginPath(); x.moveTo(Math.cos(a) * trong, Math.sin(a) * trong); x.lineTo(Math.cos(a - k) * xa, Math.sin(a - k) * xa); x.lineTo(Math.cos(a + k) * xa, Math.sin(a + k) * xa); x.fill();
  }
});
const hinhNo = (n = 18) => giua(720, (x, r) => { x.beginPath(); for (let i = 0; i < n * 2; i++) { const a = (i / n) * Math.PI, q = r * (i % 2 ? 0.71 : 0.88 + ng(i) * 0.11); x.lineTo(Math.cos(a) * q, Math.sin(a) * q); } x.fill(); });
/** Ngoi sao bon canh lap lanh khi linh thu nhay mat. */
const hinhSao = () => giua(200, (x, r) => { x.beginPath(); x.moveTo(r, 0); for (let i = 1; i <= 4; i++) x.quadraticCurveTo(0, 0, Math.cos((i * Math.PI) / 2) * r, Math.sin((i * Math.PI) / 2) * r); x.fill(); });
const hinhSang = (cac, ban = 1) => giua(256, (x, r) => { const g = x.createRadialGradient(0, 0, 0, 0, 0, r * ban); cac.forEach(([o, m]) => g.addColorStop(o, m)); x.fillStyle = g; x.fillRect(-r, -r, r * 2, r * 2); });
/** Nen sang sau rem, trung voi nen cua lop HTML. */
function hinhLong(w, h) {
  const c = khung(w, h), x = c.getContext('2d'); x.scale(c.width, c.height); x.translate(0.5, 0.42); x.scale(0.9, 0.8);
  const g = x.createRadialGradient(0, 0, 0, 0, 0, 1); [[0.24, '#fffdf2'], [0.58, '#fff0b8'], [1, '#ffd766']].forEach(([o, u]) => g.addColorStop(o, u)); x.fillStyle = g; x.fillRect(-2, -2, 4, 4); return c;
}

export class TietMuc {
  /** mon = [{ ten, gia, sl, tien, anh }] xep tu dat xuong re, it hon 12 mon thi lap lai; tien = so da tra cho mon do; tong = tien ca nam. */
  constructor(canvas, { mon, tong, nam }) { Object.assign(this, { cv: canvas, mon: mon.slice(0, 12), tong, nam, h: {}, khoAnh: new Map(), luot: 0, luotSK: 0, maSK: '', dangChay: false }); }

  /** Hinh khong phu thuoc co man hinh. */
  nap() { return (this.dangNap ??= this.dungHinh(this.luot).catch((e) => { if (e !== DA_ROI) throw e; })); }
  /** Lam tung chiec mot, nghi giua chung de trang dang chay khong khung. */
  async dungHinh(luot) {
    const m = (this.may ??= new MayQuay(this.cv)), dua = async (ten, c) => { const cv = await c; if (luot !== this.luot) throw DA_ROI; this.h[ten] = m.nap(cv, true); await nghi(); };
    await Promise.all([['800 100px Phudu', 'RECAP 2026₫'], ['700 34px "Be Vietnam Pro"', 'Điện thoại']].map(([f, s]) => document.fonts?.load(f, s).catch(() => {})));
    await dua('tia', hinhTia()); await dua('vach', hinhVach()); await dua('no', hinhNo()); await dua('sao', hinhSao());
    await dua('sang', hinhSang([[0, '#fff'], [0.35, 'rgba(255,255,255,.55)'], [1, 'rgba(255,255,255,0)']])); await dua('quang', hinhSang([[0, 'rgba(255,246,196,.95)'], [0.42, 'rgba(255,226,120,.45)'], [0.68, 'rgba(255,226,120,0)']], Math.SQRT2));
    for (const [ten, mau, nhuy] of [['mai', '#ffcf2e', '#e0761a'], ['dao', '#ff8fae', '#d8446b']]) await dua(ten, raster(svg(200, 200, hoa(0, 0, 88, mau, { nhuy, tim: '#fff3c0' }), '-100 -100 200 200'), 200, 200));
    await dua('recap', hinhChu('RECAP', { co: 250 })); await dua('nam', hinhChu('2026', { co: 300, tren: '#fff3a0', duoi: '#ffc21a', vien: SON })); await dua('caNam', hinhChu(`Cả năm ${this.nam}`, { co: 84, day: 0.17 }));
    for (const [so, tren, duoi, vien] of [[3, '#ffd9e4', '#ff4f83', '#b51f52'], [2, '#d8f6ff', '#36b4f5', NGOC], [1, '#fff6b8', '#ffb400', '#c2580a']]) await dua(`so${so}`, hinhChu(String(so), { co: 560, tren, duoi, vien, day: 0.07 }));
    // bon dang cua moi linh thu, them hai tam can mat (mo mat, nhay mat)
    const cao = kep(innerHeight * 0.96 * Math.min(window.devicePixelRatio || 1, 2), 760, 1320);
    for (const [ma, gioi, gocTay] of [['ngo', 'nam', 48], ['mui', 'nu', 30]]) {
      const ve = (o, w, h) => raster(veLinhThu(ma, gioi, { sanKhau: true, ...o }), w, h);
      for (const [i, o] of [{ gocTay }, { dang: [-62, 40], nghieng: -9 }, { dang: [40, -62], nghieng: 9, nham: 1 }, { dang: [-58, -58], nham: 2 }].entries()) await dua(`${ma}${i}`, ve(o, (cao * 420) / 760, cao));
      for (const nham of [0, 1]) await dua(`mat-${ma}${nham}`, ve({ dang: [80, 80], nham, khung: [-165, 84, 330, 230] }, 1050, 732));
    }
    const hinhTien = (n) => hinhChu(tien(n), { co: 130, duoi: '#fff0a8', vien: SON, day: 0.15 }); let don = 0;
    for (const [i, s] of this.mon.entries()) { don += s.tien; await dua(`the${i}`, this.anhMon(s.anh).then((a) => hinhThe(s, a))); await dua(`mon${i}`, this.hinhMon(s.anh)); await dua(`tien${i}`, hinhTien(don)); }
    await dua('tong', hinhTien(this.tong)); await dua('den', this.hinhDen('2027'));
  }
  anhMon(u) { if (!this.khoAnh.has(u)) this.khoAnh.set(u, new Promise((r) => { const i = new Image(); i.onload = () => r(i); i.onerror = () => r(null); i.crossOrigin = 'anonymous'; i.src = u; })); return this.khoAnh.get(u); }
  async hinhMon(u) { const i = await this.anhMon(u), c = khung(440, 440), x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, 440, 440); if (i) x.drawImage(i, 0, 0, 440, 440); return c; }
  async hinhDen(chu) { const c = await raster(veDen({ chu: ' ' }), 360, 630), x = c.getContext('2d'); x.font = '800 90px Phudu, sans-serif'; x.textAlign = 'center'; x.fillStyle = '#a01a2c'; x.fillText(chu, 180, 309); return c; }

  /** Hinh theo co man hinh: khung san khau, rem, day keo, nen sau rem. Xoay may giua chung thi bo lan dung do dang. */
  async napSanKhau({ w, h, k, sk, dk }) {
    const luot = ++this.luotSK; await this.nap(); const ma = `${w}x${h}x${k.h}`; if (luot !== this.luotSK || ma === this.maSK) return;
    const m = this.may, dpr = Math.min(window.devicePixelRatio || 1, 2), dv = sk.w / 1000, t = dv * dpr, rm = k.phaiMieng - k.traiMieng, cm = k.duoiMieng - k.trenMieng, moi = {}, dua = async (ten, c) => { moi[ten] = m.nap(await c, true); await nghi(); };
    await dua('khung', raster(svg(k.w + 80, k.h + 20, `${veKhungSanKhau(k)}<g transform="translate(${k.traiMieng} ${k.trenMieng})">${veMan('tren', rm, k.man)}</g>`, `-40 -10 ${k.w + 80} ${k.h + 20}`), (k.w + 80) * t, (k.h + 20) * t));
    await dua('man', raster(svg(rm / 2 + 2, cm, veMan('trai', rm / 2 + 2, cm)), (rm / 2 + 2) * t, cm * t));
    await dua('day', raster(svg(80, 1060, veDayKeo(), '0 -600 80 1060'), 80 * dk * t, 1060 * dk * t)); await dua('long', hinhLong(rm * t * 0.5, cm * t * 0.5));
    if (luot !== this.luotSK) return m.bo(...Object.values(moi)); m.bo(this.h.khung, this.h.man, this.h.day, this.h.long); Object.assign(this.h, moi);
    Object.assign(this, { maSK: ma, k, sk, dv, dk, W: w, H: h, dprMax: Math.min(dpr, Math.sqrt(2.6e6 / (w * h))) });
    // ve thu moi hinh mot lan, de luc dien that bo xu ly hinh khong khung lai
    m.kichThuoc(w, h, this.dprMax); m.moKhung(); Object.values(this.h).forEach((x) => m.ve(x, 0, 0, 2)); m.xuat({ toa: 0.1, nhieu: 0.1, hon: [1.1, 0.2] });
  }
  /** Khach roi trang: tra bo nho hinh, vao lai thi dung lai. */
  traHinh() { this.luot++; this.luotSK++; this.may?.bo(...Object.values(this.h)); this.h = {}; this.maSK = ''; this.dangNap = null; }

  /** Bang tren mai, ve lai dung co chu cua trang. */
  hinhBang([a, b]) {
    const { dv, k } = this, t = Math.min(window.devicePixelRatio || 1, 2), bh = Math.min(172, k.mai * 0.8) * dv, coNho = Math.max(13, bh * 0.2), nho = `500 ${coNho}px "Be Vietnam Pro", sans-serif`, to = `800 ${bh * 0.42}px Phudu, sans-serif`;
    const thu = khung(4, 4).getContext('2d'), dai = (f, s) => { thu.font = f; return thu.measureText(s).width; }, r = Math.max(520 * dv, Math.max(dai(nho, a), dai(to, b)) + 106 * dv), y0 = (bh - coNho * 1.2 - bh * 0.462) / 2;
    const c = khung(r * t, bh * t), x = c.getContext('2d'), o = (l, bo) => { x.beginPath(); x.roundRect(l, l, r - l * 2, bh - l * 2, bo); x.fill(); };
    x.scale(t, t); x.fillStyle = '#ffd56b'; o(0, 12 * dv); x.fillStyle = '#0e5a73'; o(9 * dv, 4 * dv); x.textAlign = 'center'; x.textBaseline = 'middle';
    x.fillStyle = '#ffeeb8'; x.font = nho; x.fillText(a, r / 2, y0 + coNho * 0.64); x.fillStyle = '#ffd95e'; x.font = to; x.fillText(b, r / 2, y0 + coNho * 1.2 + bh * 0.24); return { ...this.may.nap(c, true), rong: r, caoBang: bh };
  }
  /** Chup canh dang co lam nen va nhan vi tri do tu trang that, de khung cuoi trung khop. */
  chuanBi({ canh, bang, ke, nguoi, den }) {
    const m = this.may; m.bo(this.h.canh, this.h.bang0, this.h.bang1); this.h.canh = m.nap(canh); bang.forEach((c, i) => { this.h[`bang${i}`] = this.hinhBang(c); });
    const cacY = [...new Set(ke.map((o) => Math.round(o.y)))].sort((a, b) => a - b), cot = cacY.map(() => 0); this.hang = cacY.length; this.ke = ke.map((o) => { const r = cacY.indexOf(Math.round(o.y)); return { ...o, r, c: cot[r]++ }; });
    this.nguoi = nguoi; this.denO = den; this.doc = this.W / this.H < 0.9; this.g = kep(Math.min(this.W, this.H) / 400, 0.8, 1.9); this.nhe = kep((440 / Math.min(this.W, this.H)) ** 1.25, 0.3, 1); this.lech = [Math.min(this.W, 420), Math.min(this.H, 760)]; m.kichThuoc(this.W, this.H, this.dprMax);
  }

  /* ================= hieu ung chung cho ca khung ================= */
  hieuUng(b) {
    const { nhe } = this, g = Math.min(this.g, 1.15), e = { phong: 1 + (b < 16 ? 0.025 * (b % 1) : 0), goc: 0, rung: [0, 0], tach: [0, 0], nhoe: [0, 0], loe: 0, toa: 0, hon: [1, 0], nhieu: 0, xe: Math.min(0.24, 100 / this.W), hat: Math.floor(b * 8) }; let lonNhat = 0;
    CU.forEach(([moc, phong, rung, tach, loe, toa, bong], i) => {
      const d = (b - moc) * NHIP; if (d < 0 || d > 0.95) return; const a = rung * g * nhe * tat(d, 0.055), s = tach * g * tat(d, 0.1), h = ng(i + 7) * 6.2832;
      e.phong += phong * nhe * tat(d, 0.085); e.rung[0] += a * Math.cos(h); e.rung[1] += a * Math.sin(h); e.goc += rung * 0.13 * tat(d, 0.07) * (i % 2 ? 1 : -1);
      if (s > lonNhat) { lonNhat = s; const q = ng(i) * 0.9 - 0.45; e.tach = [s * Math.cos(q) * (i % 2 ? 1 : -1), s * Math.sin(q)]; }
      e.loe = Math.max(e.loe, loe * (0.4 + 0.6 * nhe) * tat(d, 0.055)); e.toa = Math.max(e.toa, toa * nhe * tat(d, 0.07)); if (bong && d < 0.26) e.hon = [1 + d * 1.6, bong * (1 - d / 0.26)]; if (tach >= 18 && d < 0.07) e.nhieu = 0.32;
    });
    return e;
  }
  /** So giay ke tu vach nhip gan nhat; buoc = 0.5 la nua nhip. */
  tu(b, buoc = 1) { return (b - Math.floor(b / buoc) * buoc) * NHIP; }
  /** Do nhun nhay: [nay len theo ca nhip, dep nguoi moi nua nhip]. */
  nhun(b) { return [Math.sin(Math.PI * (b % 1)), tat(this.tu(b, 0.5), 0.05)]; }

  /* ================= cac manh ghep ================= */
  linh(ma, tu, x, y, cao, { ep = 0, ...o } = {}) { this.may.ve(this.h[`${ma}${tu}`], x, y, ((cao * 420) / 760) * (1 + ep), { cao: cao * (1 - ep), neo: [0.5, 752 / 760], ...o }); }
  /** Hinh kem hai bong lech mau lam va hong, dau an cua video ngan. */
  bongMau(h, x, y, rong, lech, o = {}) { const m = this.may; lech *= Math.min(1, 1.1 / this.g); m.ve(h, x - lech, y - lech * 0.35, rong, { ...o, nhuom: LAM }); m.ve(h, x + lech, y + lech * 0.35, rong, { ...o, nhuom: HONG }); m.ve(h, x, y, rong, o); }
  tungHoa(b, moc, x, y, n, manh = 1) {
    const d = (b - moc) * NHIP, { g, h } = this; if (d < 0 || d > 1.5) return; const q = 0.07 + (1 - Math.exp(-3.4 * d)) / 3.4;
    for (let i = 0; i < n; i++) {
      const s = moc * 31 + i, a = ng(s) * 6.2832, v = (260 + 620 * ng(s + 0.3)) * g * manh, co = (22 + 30 * ng(s + 0.6)) * Math.min(g, 1.25);
      this.may.ve(h[i % 2 ? 'mai' : 'dao'], x + Math.cos(a) * v * q, y + Math.sin(a) * v * q + 210 * g * d * d, co, { cao: co * (0.35 + 0.65 * Math.abs(Math.cos(d * 7 + s))), goc: d * 420 * (ng(s + 0.9) - 0.5) + s * 40, mo: kep((1.5 - d) / 0.5) });
    }
  }
  /** Phao hoa: hat sang bung thanh hai vong. */
  phao(b, moc, x, y, mau) {
    const d = (b - moc) * NHIP, { g, h } = this; if (d < 0 || d > 0.9) return;
    for (let i = 0; i < 26; i++) { const a = (i / 26) * 6.2832 + moc, q = ((i % 2 ? 330 : 200) * g * (1 - Math.exp(-4 * d))) / 4; this.may.ve(h.sang, x + Math.cos(a) * q, y + Math.sin(a) * q + 60 * g * d * d, (i % 2 ? 15 : 11) * g * (1 - d * 0.7), { nhuom: i % 3 ? mau : '#ffffff', mo: kep((0.9 - d) / 0.35) }); }
  }
  /** Nen mau co tia quay giat va hoa to o bon goc. */
  nen([mau, tia], b, y = 0.46) {
    const m = this.may, { W, H, h, g } = this, to = 1 + 0.22 * tat(this.tu(b, 0.5), 0.08); m.moKhung(mau); m.ve(h.tia, W / 2, H * y, Math.hypot(W, H) * 1.35, { nhuom: tia, goc: b * 12 });
    for (const [px, py, co, l, q] of [[0.1, 0.12, 120, 'dao', 1], [0.93, 0.27, 90, 'mai', -1], [0.05, 0.66, 80, 'mai', 1], [0.95, 0.83, 130, 'dao', -1]]) m.ve(h[l], W * px, H * py, co * g * to, { nhuom: '#ffffff', dam: 0.5, mo: 0.75, goc: q * b * 34 });
  }
  vachToc(b, manh = 1) { const moc = Math.floor(b); this.may.ve(this.h.vach, this.W / 2, this.H * 0.46, Math.hypot(this.W, this.H) * (1.05 + (b - moc) * 0.5), { mo: manh * 0.8 * tat((b - moc) * NHIP, 0.12), goc: moc * 47 }); }
  hinhTheThu(i) { return this.h[`the${i % this.mon.length}`]; }
  /** The anh cua mon thu i dap vao tu gan mat khach; d = so giay ke tu luc dap. */
  the(i, x, y, rong, goc, d, { tu = 1.6, lech = 5 } = {}) { const t = kep(d / 0.14); this.bongMau(this.hinhTheThu(i), x, y, rong * noi(1 + (tu - 1) * this.nhe, 1, ra(t)), (lech + 24 * tat(d, 0.09)) * this.g, { goc: goc - 16 * (1 - ra(t)) * (tu > 1.3 ? 1 : 0.4), mo: tu > 1.3 ? kep(d / 0.03) : 1 }); }
  /** Tien cong don toi mon thu i. Nam tren mat, khong giat theo khung hinh: mat khach co cho bam va doc kip so. */
  soTien(i, d, x = 0.5) {
    const { W, H, doc, g } = this, h = this.h[`tien${Math.min(i, this.mon.length - 1)}`]; this.tren = () => this.bongMau(h, W * x, H * (doc ? 0.925 : 0.9), Math.min((Math.min(H * 0.105, 96) * h.w) / h.h, W * (doc ? 0.9 : 0.42)), (3 + 7 * tat(d, 0.08)) * g);
  }

  /* ================= san khau, dung cho doan dau va doan cuoi ================= */
  /** mo = do mo cua rem 0..1; ngang = rem bi giat lech; nguoi = { dang, ra, nhay, goc }; truoc() ve do vat sau rem. */
  sanKhau(b, { mo, ngang = 0, bang, nguoi, den = null, truoc = () => {} }) {
    const m = this.may, { W, H, h, k, sk, dv } = this, X = (x) => sk.x + x * dv, Y = (y) => sk.y + y * dv;
    const o = { x: X(k.traiMieng), y: Y(k.trenMieng), w: (k.phaiMieng - k.traiMieng) * dv, h: (k.duoiMieng - k.trenMieng) * dv }, cx = o.x + o.w / 2, cy = o.y + o.h * 0.46; this.o = { ...o, cx, cy };
    m.moKhung('#a9dbf4'); m.ve(h.canh, 0, 0, W, { cao: H, neo: [0, 0] }); PHAO.forEach(([moc, x, y, u]) => this.phao(b, moc, W * x, H * y, u));
    // trong mieng san khau: nen sang, tia nang, do vat, rem, day keo
    m.gioiHan(o.x, o.y, o.w, o.h + 2); m.ve(h.long, o.x, o.y, o.w, { cao: o.h + 2, neo: [0, 0] }); const sang = b < 16 ? kep((mo - 0.02) * 6) : 1 - kep((b - 19.2) / 1.4);
    m.ve(h.tia, cx, cy, o.h * 2.6, { nhuom: '#ffffff', mo: 0.5 * sang, goc: b * 9 }); m.ve(h.tia, cx, cy, o.h * 2.6, { nhuom: '#ffdf7a', mo: 0.4 * sang, goc: -b * 7 }); truoc();
    const rong = (o.w / 2 + 2 * dv) * noi(1, 0.13, mo), xien = ngang * o.w * 0.16; m.ve(h.man, o.x, o.y, rong, { cao: o.h, neo: [0, 0], xien }); m.ve(h.man, o.x + o.w, o.y, rong, { cao: o.h, neo: [0, 0], lat: -1, xien: -xien });
    if (mo < 0.9 && mo > 0.01) m.ve(h.sang, cx, cy, o.w * (0.24 + mo * 1.5), { cao: o.h * 1.9, mo: 0.85, nhuom: '#fff7c8' });
    if (b < 1) { const y = b < 0.12 ? 90 * ra(b / 0.12) : 90 - 640 * ((b - 0.12) / 0.5) ** 2; m.ve(h.day, X(500), Y(k.trenMieng + y), 80 * this.dk * dv, { neo: [0.5, 600 / 1060] }); }
    m.gioiHan(); m.ve(h.khung, X(-40), Y(-10), 1080 * dv, { neo: [0, 0] }); const bg = h[`bang${bang}`]; m.ve(bg, X(500), Y(k.mai * 0.5) + bg.caoBang * 0.14, bg.rong * (bang ? 1 + 0.25 * tat((b - 16) * NHIP, 0.08) : 1));
    // hai linh thu dung truoc san khau, Mui cam den o khung cuoi
    const [len, dep] = this.nhun(b), y = this.nguoi.y - nguoi.nhay * len, them = { ep: nguoi.nhay ? 0.06 * this.nhe ** 2 * dep : 0, goc: nguoi.goc }; this.linh('ngo', nguoi.dang[0], this.nguoi.ngo - nguoi.ra, y, this.nguoi.cao, them);
    this.linh('mui', nguoi.dang[1], this.nguoi.mui + nguoi.ra, y, this.nguoi.cao, { ...them, goc: -nguoi.goc }); if (den) { m.ve(h.quang, den[0], den[1] + den[2] * 0.925, den[2] * 2.2); m.ve(h.den, den[0], den[1], den[2], { neo: [0.5, 0] }); }
  }

  /** 0-8: cu dau rem he ra roi doi lai, cu hai bung het co; mo xong moi dap chu, dap chu xong moi dem. */
  moDau(b, e) {
    const { W, H, dv } = this, d = (b - 1) * NHIP, xa = this.nguoi.ra * 0.5, cham = this.nhe < 0.75, goc = b < 1 ? 0 : Math.floor(b * (cham ? 1 : 2)) % 2 ? 4 : -4;
    const mo = b < 1 ? kep(0.3 * ra(b / 0.12) - 0.17 * kep((b - 0.12) / 0.5) + 0.012 * Math.sin(b * 70) * tat(b, 0.4)) : noi(0.13, 1, ra(d / 0.2));
    this.sanKhau(b, { mo, ngang: b < 1 ? 0.5 * tat(b * NHIP, 0.09) : 1.3 * tat(d, 0.1), bang: 0, nguoi: { dang: dang(b, cham), ra: b < 1 ? 26 * dv : noi(26 * dv, xa, ra(d / 0.25)), nhay: 20 * dv * this.nhe, goc } });
    const { cx, cy } = this.o; this.vachToc(b, b < 1 ? 0.35 : 0.8); [1, 2, 3, 5, 6, 7].forEach((moc) => this.tungHoa(b, moc, cx, cy, moc === 1 ? 20 : 12)); e.tam = [cx / W, cy / H];
    if (b >= 5) this.demNguoc(b, e); else if (b >= 2) this.tenRecap(b);
  }
  tenRecap(b) {
    const { H, h, g, doc, o: { cx, w, h: caoO } } = this, cy = doc ? this.o.cy : H * 0.5, lac = Math.floor(b) % 2 ? 1.6 : -1.6, nay = b >= 4 ? 1.05 : 1, r1 = doc ? Math.min(w * 0.94, caoO * 1.05) : H * 0.95, r2 = r1 * 0.94, c1 = (r1 * h.recap.h) / h.recap.w, c2 = (r2 * h.nam.h) / h.nam.w;
    const dap = (hinh, moc, y, rong, goc) => { const d = (b - moc) * NHIP; if (d >= 0) this.bongMau(hinh, cx, y, rong * noi(1 + 0.8 * this.nhe, 1, ra(d / 0.14)) * nay, (4 + 26 * tat(d, 0.1)) * g, { goc, mo: kep(d / 0.03) }); };
    dap(h.recap, 2, noi(cy, cy - c2 * 0.46, ra(((b - 3) * NHIP) / 0.12)), r1, -3 + lac); dap(h.nam, 3, cy + c1 * 0.5, r2, 2 - lac);
  }
  demNguoc(b, e) {
    const { W, H, h, g, doc, o: { cx } } = this, cy = doc ? this.o.cy : H * 0.5, n = Math.floor(b), f = b - n, d = f * NHIP, so = 8 - n, troi = so === 1 ? 0 : f, hs = h[`so${so}`], cao = doc ? Math.min(H * 0.6, W * 1.15) : H * 0.78, rong = ((cao * hs.w) / hs.h) * noi(1 - 0.34 * this.nhe, 1, ra(d / 0.14)) * (1 - 0.06 * this.nhe ** 2 * troi);
    this.may.ve(h.no, cx, cy, cao * 1.5 * noi(0.8, 1, ra(d / 0.12)) * { 3: 1, 2: 1.12, 1: 2.7 }[so], { nhuom: { 3: '#ffd0de', 2: '#c9f1ff', 1: '#ffe88a' }[so], goc: b * 14, mo: 0.96 });
    this.bongMau(hs, cx, cy, rong, (6 + 34 * this.nhe * tat(d, 0.1)) * g, { goc: (n % 2 ? -7 : 7) * (1 - troi * 0.6) });
    e.phong *= [1, 1.08, 1.16][n - 5] + 0.05 * f + (b > 7.5 ? 0.9 * this.nhe * ((b - 7.5) / 0.5) ** 2.2 : 0); if (b > 7.46) e.loe = Math.max(e.loe, 0.96 * kep((b - 7.46) / 0.38) ** 1.3); // so 1 lao vao mat khach, trang xoa roi vo ra canh sau
  }

  /* ================= 8 toi 16: tung tung mon ================= */
  tungMon(b, e) {
    const n = Math.floor(b); if (n === 15) this.voThe(b, e); else if (n === 14) this.chongThe(b, e); else if (n >= 12) this.quatThe(b, e); else if (n === 11) this.haiLinhThu(b, e); else if (n === 10) this.canMat(b, e); else this.khoeMon(b, e, n === 9);
  }
  /** 8: Ngo nhay vot len. 9: cat sang Mui, hoi lech phai roi truot ve. Phia sau la hang bong mau xoe ra moi lan doi dang. */
  khoeMon(b, e, mui) {
    const { W, H, doc } = this, d = this.tu(b), nua = b % 1 >= 0.5, [len, dep] = this.nhun(b), ep = 0.05 * this.nhe * dep, ma = mui ? 'mui' : 'ngo', tu = nua ? 3 : mui ? 2 : 1;
    const vao = mui ? this.lech[0] * 0.07 * (1 - ra(d / 0.13)) : 0, cao = doc ? Math.min(H * 0.98, W * 1.86) : H * 1.02, xL = W * (doc ? 0.5 : mui ? 0.7 : 0.3), yL = H * (doc ? 0.925 : 1.04) + (mui ? 0 : H * 0.14 * (1 - ra(d / 0.12))) - cao * 0.022 * this.nhe ** 2 * len, xoe = noi(0.8, 1, ra(d / 0.13));
    this.nen(mui ? NEN.dao : NEN.xanh, b); this.vachToc(b);
    for (let j = 3; j >= 1; j--) for (const q of [-1, 1]) this.linh(ma, tu, xL + vao * 1.2 + q * j * W * (doc ? 0.17 : 0.085) * xoe, yL, cao * (1 - j * 0.035), { ep, nhuom: BONG[(j + (q > 0 ? 1 : 0)) % 3], goc: q * j * 5 * xoe });
    this.linh(ma, tu, xL + vao, yL, cao, { ep });
    const x = W * (doc ? 0.5 : mui ? 0.33 : 0.67) + vao * 0.8, y = H * (doc ? 0.665 : 0.46), i = mui ? 1 : 0; this.tungHoa(b, Math.floor(b), x, y, mui ? 8 : 12, 1.3); this.the(i, x, y, doc ? Math.min(W * 0.57, H * 0.31) : H * 0.5, mui ? -7 : 7, d);
    this.soTien(i, d, doc ? 0.5 : mui ? 0.33 : 0.67); if (mui) e.nhoe[0] = this.lech[0] * 0.16 * tat(d, 0.035);
  }
  /** 10: man hinh cat ba, can mat hai linh thu, chan giua la the anh; nua nhip sau nhay mat. */
  canMat(b, e) {
    const m = this.may, { W, H, h, g, doc } = this, d = this.tu(b), dn = this.tu(b, 0.5), nua = b % 1 >= 0.5, c = H / 3, rong = Math.max(W * 1.14, (c * 1050) / 732), lech = 0.2 * this.nhe * (1 - ra(d / 0.13)) + 0.02 * Math.sin(b * 26) * tat(dn, 0.09) + 0.03 * this.nhe ** 2 * (b % 1);
    m.moKhung(NEN.nang[0]); m.ve(h.tia, W / 2, H / 2, H * 1.3, { nhuom: NEN.nang[1], goc: b * 9 + Math.floor(b * 2) * 14 });
    for (const [ma, o, q, mau] of [['ngo', 0, -1, '#8fdcff'], ['mui', 2, 1, '#ffc9d8']]) {
      const y = c * o, thap = q > 0 && doc; m.gioiHan(0, y, W, c); m.o(0, y, W, c, mau); m.ve(h.tia, W / 2, y + c / 2, W * 1.6, { nhuom: '#ffffff', mo: 0.35, goc: -b * 12 });
      m.ve(h[`mat-${ma}${nua ? 1 : 0}`], W / 2 + q * W * lech, y + c * (thap ? 0.24 : 0.5), rong * (thap ? 1.14 : 1) * (nua ? 1.05 : 1.02), { goc: q * (nua ? 2.5 : -2) });
      if (nua) { const s = (0.5 + 0.5 * ra(dn / 0.16)) * g; m.ve(h.sao, W * (q < 0 ? 0.8 : 0.82), y + c * 0.2, 86 * s, { goc: b * 60, nhuom: '#fff7c0' }); m.ve(h.sao, W * (q < 0 ? 0.91 : 0.7), y + c * 0.4, 42 * s, { goc: -b * 80 }); }
    }
    m.gioiHan(); for (const i of [1, 2]) m.o(0, c * i - 5 * g, W, 10 * g, '#ffffff'); this.tungHoa(b, 10, W / 2, H / 2, 10, 1.2); this.the(2, W / 2, H / 2, doc ? Math.min(W * 0.58, H * 0.33) : H * 0.5, 6, d); this.soTien(2, d); e.nhoe[0] = this.lech[0] * 0.24 * tat(d, 0.035);
  }
  /** 11: ca doi tach ra hai ben, nua nhip sau soi guong. */
  haiLinhThu(b, e) {
    const { W, H, doc } = this, d = this.tu(b), f = b % 1, nua = f >= 0.5, [len, dep] = this.nhun(b), ep = 0.05 * this.nhe * dep, cao = doc ? Math.min(H * 0.74, W * 1.36) : H * 0.94, xa = W * (doc ? 0.25 : 0.3); this.nen(NEN.non, b); this.vachToc(b);
    for (const [ma, q] of [['ngo', -1], ['mui', 1]]) {
      const y = H * (doc ? 0.785 : 1.03) - (nua === q > 0 ? H * 0.026 * this.nhe ** 2 * len : 0), tu = nua ? (q < 0 ? 1 : 2) : 3;
      for (const j of [2, 1]) this.linh(ma, tu, W / 2 + q * (xa + j * W * 0.09 * ra(d / 0.2)), y, cao, { ep, nhuom: j === 2 ? BONG[2] : q < 0 ? BONG[0] : BONG[1], goc: q * j * 4 }); this.linh(ma, tu, W / 2 + q * xa * ra(d / 0.1), y, cao, { ep, goc: q * 4 });
    }
    const y = H * (doc ? 0.665 : 0.46); this.tungHoa(b, 11, W / 2, y, 10, 1.2); this.the(3, W / 2, y, doc ? Math.min(W * 0.57, H * 0.31) : H * 0.5, -6, d); this.soTien(3, d); if (nua) { e.guong = 1; e.phong *= 1.08; }
  }
  /** 12 toi 13,5: hai mon mot nhip, cat thang sang the moi hoi lech roi truot ve dung cho. May dung thi the sau de len the truoc; may ngang thi hai cho hai ben thay phien nhau. */
  quatThe(b, e) {
    const { W, H, g, doc } = this, q = Math.floor((b - 12) * 2), d = this.tu(b, 0.5), le = q % 2 ? 1 : -1, [hx, hy] = [[1, 0], [0, 1], [-1, 0], [0, 1]][q], con = (1 - ra(d / 0.12)) * (q % 2 || !doc ? 0.4 : 1);
    const rong = doc ? Math.min(W * 0.74, H * 0.42) : H * 0.5, cy = H * (doc ? 0.56 : 0.47), cho = (i) => (doc ? 0 : (i % 2 ? 1 : -1) * rong * 0.56), nga = (i) => (i % 2 ? 1 : -1) * (doc ? 5 : 3);
    this.nen(NEN.xanh, b); this.vachToc(b); const cao = H * (doc ? 0.8 : 1), y = doc ? cy - rong * 0.672 + cao * 0.485 : H * 1.03, len = doc || b < 13 ? 1 - ra(this.tu(b) / 0.16) : 0;
    for (const [ma, ben] of doc ? [q > 1 ? ['mui', 1] : ['ngo', -1]] : [['ngo', -1], ['mui', 1]]) {
      const x = W / 2 + ben * (doc ? W * 0.06 : Math.min(W * 0.38, H * 0.74)), yL = y + cao * (0.34 * len - 0.018 * this.nhe ** 2 * this.nhun(b)[0]);
      for (const v of [-1, 1]) this.linh(ma, 3, x + v * W * (doc ? 0.2 : 0.07) * (doc || b < 13 ? ra(this.tu(b) / 0.15) : 1), yL, cao, { nhuom: v < 0 ? BONG[0] : BONG[1], goc: v * 7 }); this.linh(ma, 3, x, yL, cao, { goc: doc ? -le * 6 : ben * 4 });
    }
    for (const i of doc ? [q - 1] : [q - 2, q - 1]) if ((doc || i >= 0) && (con > 0.004 || (!doc && i === q - 1))) this.bongMau(this.hinhTheThu(4 + i), W / 2 + cho(i), cy, rong * (doc ? 0.95 + 0.05 * con : 1), 5 * g, { goc: nga(i) });
    this.bongMau(this.hinhTheThu(4 + q), W / 2 + cho(q) + hx * con * this.lech[0] * 0.07, cy + hy * con * this.lech[1] * (doc ? 0.045 : 0.03), rong * (1 + 0.03 * tat(d, 0.1)), (5 + 20 * tat(d, 0.08)) * g, { goc: nga(q) * (1 + con) });
    this.soTien(4 + q, d); if (doc) e.nhoe = [hx * this.lech[0] * 0.22 * tat(d, 0.03), hy * this.lech[1] * 0.07 * tat(d, 0.03)];
  }
  /** Cho cua the thu i khi nam trong chong: [x, y, rong, goc]. Bon the cuoi nam bon goc, nen moi cho tren man hinh chi doi mot lan. */
  choChong(i) {
    const { W, H, doc } = this, r = doc ? Math.min(W * 0.46, H * 0.26) : H * 0.4; if (i < 8) return [W / 2 + (ng(i + 3) - 0.5) * W * (doc ? 0.3 : 0.2), H * 0.455 + (ng(i + 40) - 0.5) * H * 0.2, r, (ng(i + 70) - 0.5) * 44];
    const q = i - 8, vx = [-1, 1, 1, -1][q], vy = [-1, 1, -1, 1][q]; return [W / 2 + vx * (doc ? W * 0.245 : H * 0.44), H * 0.455 + vy * H * (doc ? 0.19 : 0.17), r, vx * vy * (6 + q)];
  }
  /** 14: bon mon trong mot nhip dap vao bon goc cua chong the, may lui dan. */
  chongThe(b, e) {
    const q = Math.min(3, Math.floor((b - 14) * 4)), d = this.tu(b, 0.25), lui = 1.16 - 0.16 * kep(b - 14); this.nen(NEN.xanh, b); this.vachToc(b);
    for (let i = 0; i < 8 + q; i++) { const [x, y, r, goc] = this.choChong(i); this.bongMau(this.hinhTheThu(i), x, y, r, 2 * this.g, { goc }); } const [x, y, r, goc] = this.choChong(8 + q); this.the(8 + q, x, y, r, goc, d, { tu: 1.05 });
    this.soTien(8 + q, d); e.phong *= lui;
  }
  /** 15: ham nhip; muoi hai the thanh vong quanh tong tien, cuoi nhip may lui nhanh lay da cho cu dap 16. */
  voThe(b, e) {
    const m = this.may, { W, H, h, g, doc } = this, f = b - 15, d = f * NHIP, xoe = noi(0.86, 1, ra(f / 0.3)), tamY = H * (doc ? 0.47 : 0.48), rv = doc ? Math.min(W * 0.25, H * 0.145) : H * 0.2; this.nen(NEN.nang, 15 + f * 0.3);
    for (const [ma, v] of [['ngo', -1], ['mui', 1]]) this.linh(ma, 3, W / 2 + v * (doc ? W * 0.2 : H * 0.3), H * (doc ? 0.735 : 0.9) + H * 0.1 * (1 - ra(f / 0.3)), H * (doc ? 0.5 : 0.72), { goc: v * 5 });
    for (let i = 0; i < 12; i++) { const a = (i / 12) * 6.2832 - 1.5708 + f * 0.08; this.bongMau(this.hinhTheThu(i), W / 2 + Math.cos(a) * (doc ? W * 0.355 : Math.min(W * 0.4, H * 0.72)) * xoe, tamY + Math.sin(a) * H * 0.375 * xoe, rv, 3 * g, { goc: (ng(i + 90) - 0.5) * 16 }); }
    const rong = Math.min(W * 0.92, H * 0.95), tl = noi(1.6, 1, ra(d / 0.16)) * (1 + f * 0.05), caoSo = (rong * h.tong.h) / h.tong.w; m.ve(h.sang, W / 2, tamY, rong * 1.25, { cao: rong * 0.62, mo: 0.9, nhuom: '#fffbe0' });
    this.bongMau(h.caNam, W / 2, tamY - caoSo * 0.8 * tl, rong * 0.56 * tl, 3 * g, { goc: -3 }); this.bongMau(h.tong, W / 2, tamY, rong * tl, (4 + 22 * tat(d, 0.1)) * g, { goc: -3 }); this.tungHoa(b, 15, W / 2, tamY, 14, 0.8); e.phong *= 1 + this.nhe * (f * 0.04 - 0.1 * kep((f - 0.72) / 0.28) ** 3);
  }

  /** 16 toi het: tung hang dap len ke; khung cuoi trung voi trang that phia duoi. */
  xepKe(b, e) {
    const m = this.may, { W, H, h, dv, hang } = this, buoc = hang > 2 ? 1 : 2, xong = b >= 20, cham = this.nhe < 0.75, dn = this.tu(b), luc = (o) => (b - 16 - o.r * buoc - o.c * 0.025) * NHIP;
    const vanKe = () => { for (const o of this.ke) { const d = luc(o); if (d > 0) [[0, '#ffd45e'], [6, '#d98a1c']].forEach(([y, mau]) => m.o(o.x - 1, o.y + o.h + y * dv, (o.w + 2) * ra(d / 0.15), 6 * dv, mau)); } };
    this.sanKhau(b, { mo: 1, bang: 1, den: xong ? this.denO : null, truoc: vanKe, nguoi: { dang: xong ? [0, 0] : dang(b, cham), ra: this.nguoi.ra, nhay: xong ? 0 : 26 * dv * this.nhe, goc: xong ? 0 : Math.floor(b * (cham ? 1 : 2)) % 2 ? 5 : -5 } }); const { cx, cy } = this.o; this.vachToc(b, xong ? 0.5 : 0.8);
    this.ke.forEach((o, i) => {
      const d = luc(o); if (d < 0) return; const bay = ra(d / 0.13), tl = noi(1 + 0.45 * this.nhe ** 2, 1, ra(d / 0.16)) * (xong ? 1 + 0.14 * this.nhe * tat(dn, 0.08) : 1); m.ve(h[`mon${i}`], o.x + o.w / 2, o.y + o.h / 2 - (1 - bay) * o.h * 0.45 * this.nhe ** 2, o.w * tl, { cao: o.h * tl, tron: 'nhan', goc: (1 - bay) * (i % 2 ? 20 : -20) });
    });
    [16, 17, 18, 19].forEach((moc) => this.tungHoa(b, moc, cx, cy, moc === 16 ? 26 : 10)); this.tungHoa(b, 20, W / 2, H * 0.3, 34, 1.3);
    const oh = this.ke.find((o) => o.r === kep(Math.floor((b - 16) / buoc), 0, hang - 1)); e.tam = [0.5, (xong || !oh ? cy : oh.y + oh.h / 2) / H]; if (xong) e.phong = 1 + (e.phong - 1) * (1 - kep((dn - 0.2) / 0.2)); else e.phong *= 1.1;
  }

  ve(b) {
    const e = this.hieuUng(b); if (b < 8) this.moDau(b, e); else if (b < 16) this.tungMon(b, e); else this.xepKe(b, e);
    if (b > 20.6) Object.assign(e, { rung: [0, 0], goc: 0, tach: [0, 0], hon: [1, 0] }); this.may.xuat(e); // dung yen truoc khi tra lai cho trang
    if (this.tren) { this.may.lenMat(); this.tren(); this.tren = null; }
  }

  /** Chay tu dau toi cuoi. tre = so mili giay cho tieng trong vang len. Xong khi het bai, khi goi ketThuc() hoac khi may loi. */
  dien(tre = 0) {
    this.dangChay = true; const t0 = performance.now() + tre, ve = (b) => { try { this.ve(b); } catch (e) { console.error(e); this.may.hong = true; } }; let truoc = 0, cham = 16, dem = 0, moc = 0, khoa = false; ve(0); // hong mot khung thi dung bai, khach van thay ke hang
    return new Promise((xong) => {
      this.ketThuc = () => { if (!this.dangChay) return; this.dangChay = false; cancelAnimationFrame(this.vong); if (!this.may.hong) ve(HET); xong(); };
      const buoc = (t) => {
        if (!this.dangChay) return; const b = Math.max(0, (performance.now() - t0) / 1000 / NHIP); if (b >= HET || this.may.hong) return this.ketThuc();
        // may yeu thi bot do phan giai de giu nhip; bot roi ma khong nhanh hon la may dang tiet kiem pin (chi ve 30 khung mot giay), tra lai do net
        if (truoc) cham = cham * 0.9 + Math.min(120, t - truoc) * 0.1; truoc = t; const { may, W, H } = this;
        if (++dem > 14) {
          if (moc) { if (cham > moc * 0.86) { khoa = true; may.kichThuoc(W, H, this.dprMax); } moc = dem = 0; }
          else if (!khoa && cham > 26 && may.dpr > 0.9) { moc = cham; dem = 0; may.kichThuoc(W, H, Math.max(0.8, may.dpr * 0.72)); }
        }
        ve(b); this.vong = requestAnimationFrame(buoc);
      };
      this.vong = requestAnimationFrame(buoc);
    });
  }
}
