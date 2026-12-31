// San chau mua xuan: hai hang linh thu dung hau doc tham hoa dao, cuoi duong la san khau, tren dau la troi xanh may trang.
// Ve bang Canvas 2D voi phep chieu phoi canh mot diem tu. He toa do the gioi: x ngang, y cao, z sau.
import { CON_GIAP, veLinhThu } from './linh-thu.js';
import { PhaoHoa } from './phao-hoa.js';
import { anhSanKhau, kichThuocSanKhau, veCay, veCot, veDamMay, veDen } from './dien.js';
import { hoa, net, tron } from './net-ve.js';

const BUOC = 2.3, Z0 = 7.6, CAO = 3, MAT = 1.55, Z_SAN = Z0 + 11 * BUOC + 6.4, MAI = 4.15;
const kep = (x, a = 0, b = 1) => Math.max(a, Math.min(b, x));

const taiAnh = (svg) => new Promise((ok, loi) => {
  const i = new Image(); i.onload = () => ok(i); i.onerror = () => loi(new Error('Không vẽ được hình')); i.src = `data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}`;
});
function khung(w, h) { const c = document.createElement('canvas'); c.width = Math.round(w); c.height = Math.round(h); return c; }
async function raster(svg, w, h) { const i = await taiAnh(svg), c = khung(w, h); c.getContext('2d').drawImage(i, 0, 0, c.width, c.height); return c; }
/** Ban mo, nho, dung cho hinh o xa: phu mau suong som len dung phan co hinh. */
function lamMo(anh, w, mau = '#d6eefa', do_ = 0.6) {
  const c = khung(w, (anh.height * w) / anh.width), x = c.getContext('2d');
  x.drawImage(anh, 0, 0, c.width, c.height); x.globalCompositeOperation = 'source-atop'; x.globalAlpha = do_; x.fillStyle = mau; x.fillRect(0, 0, c.width, c.height);
  return c;
}

export class Sanh {
  /** @param {HTMLCanvasElement} canvas */
  constructor(canvas, { tinh = false, nguoiSanKhau = () => '' } = {}) {
    this.cv = canvas; this.ctx = canvas.getContext('2d', { alpha: false }); this.tinh = tinh; this.nguoiSanKhau = nguoiSanKhau;
    this.phao = new PhaoHoa(); this.p = 0; this.pDich = 0; this.anh = {}; this.sanSang = false; this.dangChay = false; this.cham = 0;
    this.canh = Array.from({ length: 34 }, (_, i) => ({ x: Math.random() * 6 - 3, y: Math.random() * 4.4, z: Math.random() * 12, v: 0.22 + Math.random() * 0.26, p: Math.random() * 6.28, h: ['dao', 'mai', 'dao', 'trang'][i % 4] }));
    this.may = [[0.16, 0.2, 0.62, 0, 0.9], [0.82, 0.46, 0.5, 1, 1.3], [0.5, 0.1, 0.4, 1, 0.7], [0.02, 0.6, 0.42, 1, 1.1], [1.02, 0.16, 0.5, 0, 0.8], [0.36, 0.5, 0.26, 0, 1.6]];
    this.cui = CON_GIAP.map(() => 0);
  }

  async nap(bao = () => {}) {
    if (this.dangNap) return this.dangNap;
    this.dangNap = (async () => {
      const k = Math.min(1.35, 0.72 * Math.min(window.devicePixelRatio || 1, 2)), tong = 24 + 4; let n = 0;
      const xong = () => bao(++n / tong);
      const mau = ['#ff6f61', '#ffb52e', '#ff7fa0'];
      [this.anh.cot, this.anh.hoaVan, this.anh.may0, this.anh.may1, ...this.anh.den] = await Promise.all([
        raster(veCot(), 150, 900),
        raster(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="-100 -100 200 200" width="200" height="200">${tron(0, 0, 78, 'none', 'stroke="#fff3c9" stroke-width="6"')}${tron(0, 0, 66, 'none', 'stroke="#ffdc7a" stroke-width="3"')}${hoa(0, 0, 54, '#ffe28a', { nhuy: '#e0506f', tim: '#ff8fa6' })}${[0, 1, 2, 3].map((i) => net('M0,-96 l10,12 l-10,12 l-10,-12Z', '#fff3c9', 5, `transform="rotate(${i * 90 + 45})"`)).join('')}</svg>`, 200, 200),
        raster(veDamMay(0), 420, 210), raster(veDamMay(1), 420, 210), ...mau.map((m) => raster(veDen({ mau: m }), 200, 350)),
      ]); xong(); xong();
      this.anh.cay = await Promise.all(['dao', 'mai'].map(async (l) => { const ro = await raster(veCay(l), 420, 630); return { ro, xa: lamMo(ro, 160, '#e6f5fb', 0.42) }; })); xong();
      for (const c of CON_GIAP) for (const g of ['nam', 'nu']) {
        const ro = await raster(veLinhThu(c.ma, g), 420 * k, 760 * k);
        this.anh[`${c.ma}-${g}`] = { ro, xa: lamMo(ro, 150) }; xong();
        await new Promise((r) => setTimeout(r));
      }
      await this.napSanKhau(); xong(); this.sanSang = true;
    })();
    return this.dangNap;
  }

  /** Bo tri theo man hinh; o cuoi duong di, khung san khau trung khop voi lop HTML dat chong len. */
  kichThuoc(w, h) {
    this.w = w; this.h = h; const doc = w / h < 0.8;
    this.dpr = Math.min(window.devicePixelRatio || 1, 2) * (this.giam ?? 1);
    this.cv.width = Math.round(w * this.dpr); this.cv.height = Math.round(h * this.dpr);
    this.f = h * (doc ? 0.95 : 0.98); this.hy = h * (doc ? 0.45 : 0.43); this.a = kep(0.66 + (w / h) * 0.92, 1.14, 2.25);
    const rongSK = doc ? w * 1.03 : Math.min(w * 0.96, h * 1.24), tren = h * 0.11, duoi = h * (doc ? 0.8 : 0.87);
    this.sk = { x: (w - rongSK) / 2, y: tren, w: rongSK, h: duoi - tren };
    this.kSK = kichThuocSanKhau(rongSK / (duoi - tren));
    const u = (duoi - this.hy) / MAT; this.dE = this.f / u;
    this.zCuoi = Z_SAN - this.dE; this.zDau = doc ? 0.2 : 1.6;
    this.phao.kichThuoc(w, this.hy + h * 0.06, w < 700 ? 1 : 0.7);
    const doc_ = (y0, y1, ds) => { const g = this.ctx.createLinearGradient(0, y0, 0, y1); ds.forEach(([o, m]) => g.addColorStop(o, m)); return g; };
    this.nenTroi = doc_(0, this.hy + 20, [[0, '#2e9fe6'], [0.42, '#6fc8f5'], [0.78, '#c4ecfc'], [1, '#fff4d6']]);
    this.nenSan = doc_(this.hy, h, [[0, '#fff3d8'], [0.16, '#f3f3ea'], [0.5, '#d8eff9'], [1, '#a9dbf4']]);
    this.nenTham = doc_(this.hy, h, [[0, '#ffb3c0'], [0.3, '#ff93a8'], [1, '#ff7d97']]);
    this.nang = this.ctx.createRadialGradient(0, 0, 0, 0, 0, 1); [[0, 'rgba(255,255,255,1)'], [0.1, 'rgba(255,250,214,1)'], [0.16, 'rgba(255,226,120,.75)'], [0.45, 'rgba(255,222,120,.26)'], [1, 'rgba(255,236,170,0)']].forEach(([o, m]) => this.nang.addColorStop(o, m));
    if (this.sanSang) this.napSanKhau();
    if (this.tinh) { this.phao.hat = []; this.phao.tinh(); }
  }

  async napSanKhau() {
    const k = this.kSK, r = Math.min(1150, this.sk.w * 1.08 * Math.min(window.devicePixelRatio || 1, 2));
    const ma = `${k.w}x${k.h}x${Math.round(r)}`; if (this.maSK === ma) return; this.maSK = ma;
    this.anh.sk = await raster(anhSanKhau(k, this.nguoiSanKhau(k)), r, (r * (k.h + 20)) / (k.w + 80));
    if (this.tinh) this.ve(0, 0);
  }

  chieu(x, y, z) { const d = z - this.cz, u = this.f / d; return [this.w / 2 + x * u, this.hy + (MAT - y) * u, u, d]; }
  da(diem, mau) { const { ctx } = this; ctx.beginPath(); diem.forEach(([x, y], i) => (i ? ctx.lineTo(x, y) : ctx.moveTo(x, y))); ctx.closePath(); ctx.fillStyle = mau; ctx.fill(); }

  chay() { if (this.dangChay || this.tinh) { this.ve(0, 0); return; } this.dangChay = true; this.t0 = 0; const v = (t) => { if (!this.dangChay) return; const dt = Math.min(0.05, this.t0 ? (t - this.t0) / 1000 : 0.016); this.t0 = t; this.ve(t / 1000, dt); this.doToc(dt); this.vong = requestAnimationFrame(v); }; this.vong = requestAnimationFrame(v); }
  dung() { this.dangChay = false; cancelAnimationFrame(this.vong); }
  /** May yeu thi ha do phan giai thay vi giat hinh. */
  doToc(dt) { this.cham = this.cham * 0.96 + dt * 0.04; if (this.cham > 0.03 && (this.giam ?? 1) > 0.55) { this.giam = (this.giam ?? 1) * 0.8; this.cham = 0.016; this.kichThuoc(this.w, this.h); } }

  ve(t, dt) {
    if (!this.sanSang || !this.w) return;
    const { ctx, w, h, hy, f, a } = this;
    this.p = this.tinh ? this.pDich : this.p + (this.pDich - this.p) * (1 - Math.exp(-dt * 5.5));
    this.cz = this.zDau + (this.zCuoi - this.zDau) * this.p;
    const nhun = this.tinh || this.p > 0.985 ? 0 : Math.sin(this.cz * 3.4) * 0.012;
    ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0); ctx.globalAlpha = 1; ctx.globalCompositeOperation = 'source-over';
    this.hy += nhun * f * 0.12; const tra = () => { this.hy = hy; };

    // troi xanh, mat troi, may trang, doi xa, chim en
    ctx.fillStyle = this.nenTroi; ctx.fillRect(0, 0, w, this.hy + 24);
    const xn = w * (w / h < 0.8 ? 0.8 : 0.64), yn = hy * 0.2, rn = Math.max(w, hy) * 0.62;
    ctx.save(); ctx.translate(xn, yn); ctx.rotate(t * 0.03); ctx.fillStyle = 'rgba(255,244,190,.16)';
    for (let i = 0; i < 12; i++) { ctx.rotate(Math.PI / 6); ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(rn * 1.7, -rn * 0.13); ctx.lineTo(rn * 1.7, rn * 0.13); ctx.fill(); }
    ctx.scale(rn, rn); ctx.fillStyle = this.nang; ctx.fillRect(-1, -1, 2, 2); ctx.restore();
    this.may.forEach(([mx, my, tl, loai, v], i) => {
      const rm = Math.max(w * 0.5, 230) * tl * (1 + this.p * 0.3), x0 = ((mx + t * 0.0035 * v + 0.35) % 1.7) - 0.35, x = w / 2 + (x0 - 0.5) * w * (1 + this.p * 0.35), y = hy * my * (1 - this.p * 0.12);
      ctx.globalAlpha = i > 3 ? 0.8 : 0.95; ctx.drawImage(this.anh[`may${loai}`], x - rm / 2, y - rm / 4, rm, rm / 2);
    });
    ctx.globalAlpha = 1;
    for (const [m, c, l] of [['#bfe6cf', 0.075, 0], ['#8fd3a0', 0.045, 2.2]]) { ctx.fillStyle = m; ctx.beginPath(); ctx.moveTo(0, this.hy + 24); for (let x = 0; x <= w; x += w / 24) ctx.lineTo(x, this.hy - h * c * (0.55 + 0.45 * Math.sin((x / w - 0.5) * (6 + l) * (1 - this.p * 0.2) + l + 1.2))); ctx.lineTo(w, this.hy + 24); ctx.fill(); }
    if (!this.tinh) this.phao.buoc(dt);
    this.phao.ve(ctx); this.chimEn(t);

    // hai day nha chau: tuong nga, song cua xanh ngoc, mai ngoi vang
    const zg = this.cz + 0.7, zx = Z_SAN + 5, P = (x, y, z) => this.chieu(x, y, z);
    for (const b of [-1, 1]) {
      const xm = b * (a + 0.98), xt = b * (a + 3.1);
      this.da([P(xt, 0, zg), P(xt, 0, zx), P(xt, MAI, zx), P(xt, MAI, zg)], '#fdf1da');
      for (let z = Z0 - BUOC * 1.5; z < zx; z += BUOC) {
        const z1 = Math.max(z + 0.3, zg), z2 = z + BUOC - 0.3; if (z2 <= z1) continue;
        this.da([P(xt, 0.7, z1), P(xt, 0.7, z2), P(xt, 3.2, z2), P(xt, 3.2, z1)], '#c9f1e6');
        ctx.strokeStyle = '#1da893'; ctx.lineWidth = Math.max(0.6, (0.08 * f) / (z1 - this.cz + 1)); ctx.beginPath();
        for (let i = 0; i <= 4; i++) { const zz = z1 + ((z2 - z1) * i) / 4, p1 = P(xt, 0.7, zz), p2 = P(xt, 3.2, zz); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]); }
        for (const y of [0.7, 1.5, 2.35, 3.2]) { const p1 = P(xt, y, z1), p2 = P(xt, y, z2); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]); } ctx.stroke();
      }
      this.da([P(xm, MAI, zg), P(xm, MAI, zx), P(xt, MAI - 0.15, zx), P(xt, MAI - 0.15, zg)], '#5cc9b6');
      this.da([P(xm, MAI, zg), P(xm, MAI, zx), P(xm + b * 2.3, MAI + 1.5, zx), P(xm + b * 2.3, MAI + 1.5, zg)], '#ffc63f');
      ctx.strokeStyle = 'rgba(217,138,28,.75)'; ctx.beginPath(); ctx.lineWidth = 1.6;
      for (let z = Math.ceil(zg / 0.42) * 0.42; z < this.cz + 30; z += 0.42) { const p1 = P(xm, MAI, z), p2 = P(xm + b * 2.3, MAI + 1.5, z); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]); } ctx.stroke();
      this.da([P(xm, MAI + 0.05, zg), P(xm, MAI + 0.05, zx), P(xm, MAI - 0.24, zx), P(xm, MAI - 0.24, zg)], '#17a18e');
      this.da([P(xm, MAI + 0.05, zg), P(xm, MAI + 0.05, zx), P(xm, MAI - 0.03, zx), P(xm, MAI - 0.03, zg)], '#fff0b8');
      this.da([P(xm, MAI - 0.18, zg), P(xm, MAI - 0.18, zx), P(xm, MAI - 0.24, zx), P(xm, MAI - 0.24, zg)], '#ffd56b');
    }

    // san da bong soi troi, tham hoa dao
    ctx.fillStyle = this.nenSan; ctx.fillRect(0, this.hy, w, h - this.hy + 4);
    ctx.save(); ctx.beginPath(); ctx.rect(0, this.hy, w, h); ctx.clip(); ctx.globalAlpha = 0.22; ctx.translate(0, this.hy * 2); ctx.scale(1, -1); ctx.drawImage(this.phao.cv, 0, 0, w, this.phao.h); ctx.restore();
    ctx.strokeStyle = 'rgba(255,255,255,.75)'; ctx.lineWidth = 1.2; ctx.beginPath();
    for (let x = -8.4; x <= 8.4; x += 1.2) { const p1 = P(x, 0, this.cz + 1.1), p2 = P(x, 0, Z_SAN); ctx.moveTo(p1[0], p1[1]); ctx.lineTo(p2[0], p2[1]); }
    for (let z = Math.ceil((this.cz + 1.4) / 1.2) * 1.2; z < this.cz + 22; z += 1.2) { const y = P(0, 0, z)[1]; ctx.moveTo(0, y); ctx.lineTo(w, y); } ctx.stroke();
    const zt = this.cz + 1.15, r = Math.min(0.62, a * 0.44), Q = (x, z) => this.chieu(x, 0, z), dai = (x0, x1, m) => this.da([Q(x0, zt), Q(x0, Z_SAN), Q(x1, Z_SAN), Q(x1, zt)], m);
    dai(-r, r, this.nenTham);
    for (const b of [-1, 1]) { dai(b * r, b * (r - 0.045), '#ffc93d'); dai(b * (r - 0.08), b * (r - 0.1), '#fff3c9'); }
    for (let z = Math.ceil((zt + 0.3) / 1.15) * 1.15; z < this.cz + 24; z += 1.15) { const [x, y, u, d] = P(0, 0, z), rx = r * 0.72 * u, ry = (r * 0.72 * f * MAT) / (d * d); ctx.globalAlpha = kep(1.05 - d / 24, 0, 0.95); ctx.drawImage(this.anh.hoaVan, x - rx, y - ry, rx * 2, ry * 2); }
    ctx.globalAlpha = 1;

    // san khau cuoi duong
    const [, yD, uS] = this.chieu(0, 0, Z_SAN), k = this.kSK, px = (uS * this.dE) / f, tl = (this.sk.w * px) / k.w;
    { const rq = this.sk.w * px * 1.15; ctx.save(); ctx.translate(w / 2, yD - this.sk.h * px * 0.55); ctx.scale(rq, rq); ctx.globalAlpha = 0.85 * (1 - this.p * 0.85); ctx.fillStyle = this.nang; ctx.fillRect(-1, -1, 2, 2); ctx.restore(); }
    for (const b of [-1, 1]) for (const [lx, lz, j] of [[1.75, 1.6, 1], [0.85, 0.5, 0]]) { const [x, y, u, d] = P(b * ((this.sk.w / 2) * (this.dE / f) + lx), 0, Z_SAN + lz), c = 4.3 * u, r = (c * 600) / 900, cay = this.anh.cay[(j + (b > 0 ? 1 : 0)) % 2]; ctx.drawImage(cay.xa, x - r / 2, y - c, r, c); ctx.globalAlpha = kep(1.35 - d / 24); ctx.drawImage(cay.ro, x - r / 2, y - c, r, c); ctx.globalAlpha = 1; }
    if (this.anh.sk) ctx.drawImage(this.anh.sk, w / 2 - (k.w / 2 + 40) * tl, yD - (k.h + 10) * tl, (k.w + 80) * tl, (k.h + 20) * tl);

    // tung hang, tu xa lai gan: cay, cot, den, linh thu
    let gan = -1, ganD = 99;
    for (let i = 11; i >= 0; i--) {
      const zc = Z0 + (i + 0.5) * BUOC;
      if (zc - this.cz > 0.9 && zc < Z_SAN - 1) for (const b of [-1, 1]) {
        const [xc, yc, uc, dc] = P(b * (a + 2.05), 0, zc), ch = 4.5 * uc, rh = (ch * 600) / 900, cay = this.anh.cay[(i + (b > 0 ? 1 : 0)) % 2];
        if (xc + rh / 2 > 0 && xc - rh / 2 < w) { ctx.drawImage(cay.xa, xc - rh / 2, yc - ch, rh, ch); ctx.globalAlpha = kep(1.35 - dc / 24); ctx.drawImage(cay.ro, xc - rh / 2, yc - ch, rh, ch); ctx.globalAlpha = 1; }
        const [x, y, u, d] = P(b * (a + 1.3), 0, zc), cc = (MAI - 0.05) * u, rc = cc / 6; if (x + rc < -40 || x - rc > w + 40) continue;
        ctx.drawImage(this.anh.cot, x - rc / 2, y - cc, rc, cc); ctx.globalAlpha = kep((d - 8) / 44, 0, 0.5); ctx.fillStyle = '#d6eefa'; ctx.fillRect(x - rc * 0.27, y - cc, rc * 0.54, cc); ctx.globalAlpha = 1;
      }
      const z = Z0 + i * BUOC, d = z - this.cz; if (d < 0.75) continue;
      const s = kep(1.3 - d / 30, 0.16, 1), u = f / d;
      if (z < Z_SAN - 2) for (const b of [-1, 1]) {
        const lac = this.tinh ? 0 : Math.sin(t * 0.9 + i * 1.7 + b) * 0.035, [x, y] = P(b * (a + 0.98), MAI - 0.16, z), cd = 1.2 * u, rd = (cd * 240) / 420; if (x + rd < -60 || x - rd > w + 60) continue;
        ctx.save(); ctx.translate(x, y); ctx.rotate(lac); ctx.drawImage(this.anh.den[(i + (b > 0 ? 1 : 0)) % 3], -rd / 2, 0, rd, cd); ctx.restore();
      }
      const muc = d > 2.6 && d < (w / h < 0.8 ? 8.4 : 7.2) ? 1 : 0; this.cui[i] += (muc - this.cui[i]) * (1 - Math.exp(-dt * 3.2));
      if (d > 3.4 && d < ganD) { ganD = d; gan = i; }
      [['nam', -1], ['nu', 1]].forEach(([g, b]) => {
        const anh = this.anh[`${CON_GIAP[i].ma}-${g}`], [x, y] = this.chieu(b * a, 0, z), cao = CAO * u; if (x + cao * 0.3 < 0 || x - cao * 0.3 > w) return;
        const tho = this.tinh ? 0 : Math.sin(t * 1.5 + i * 0.9 + b) * 0.08, mo = kep((d - 0.75) / 0.7);
        ctx.fillStyle = 'rgba(38,84,120,.34)'; ctx.globalAlpha = mo; ctx.beginPath(); ctx.ellipse(x, y, cao * 0.17, (cao * 0.17 * MAT) / d, 0, 0, 6.3); ctx.fill();
        ctx.globalAlpha = 1; this.veNguoi(anh, x, y, cao, this.cui[i] + tho, b, s, mo, true); this.veNguoi(anh, x, y, cao, this.cui[i] + tho, b, s, mo);
      });
    }
    this.khiToi?.(this.p);
    if (gan !== this.gan) { this.gan = gan; this.khiGan?.(gan >= 0 && this.p > 0.012 ? CON_GIAP[gan] : null); }

    // canh hoa bay, vet nang, canh hoa tu phao
    if (!this.tinh) for (const m of this.canh) {
      m.y -= m.v * dt; if (m.y < 0) m.y = 4.4; const dz = (((m.z - this.cz) % 12) + 12) % 12; if (dz < 1.3) continue;
      const [x, y, u] = P(m.x + Math.sin(t * 0.7 + m.p) * 0.34, m.y, this.cz + dz), q = 0.055 * u; ctx.globalAlpha = kep((12 - dz) / 4, 0, 0.95);
      ctx.save(); ctx.translate(x, y); ctx.rotate(t * m.v * 3 + m.p); ctx.scale(1, 0.4 + 0.6 * Math.abs(Math.sin(t * 1.3 + m.p))); ctx.drawImage(this.phao.hinhCanh[m.h], -q, -q, q * 2, q * 2); ctx.restore();
    }
    ctx.globalAlpha = 1; ctx.save(); ctx.translate(xn, yn);
    for (const [goc, day, m] of [[1.9, 0.09, 0.15], [2.25, 0.13, 0.11], [2.6, 0.07, 0.13]]) { const g = goc + (this.tinh ? 0 : Math.sin(t * 0.16 + goc * 5) * 0.03), L = h * 1.5, gr = ctx.createLinearGradient(0, 0, Math.cos(g) * L, Math.sin(g) * L); gr.addColorStop(0, `rgba(255,246,200,${m * 1.6})`); gr.addColorStop(0.75, 'rgba(255,246,200,0)'); ctx.fillStyle = gr; ctx.beginPath(); ctx.moveTo(0, 0); ctx.lineTo(Math.cos(g - day) * L, Math.sin(g - day) * L); ctx.lineTo(Math.cos(g + day) * L, Math.sin(g + day) * L); ctx.fill(); }
    ctx.restore(); this.phao.veCanh(ctx);
    if (this.phao.chop > 0.02) { ctx.globalAlpha = this.phao.chop * 0.16; ctx.fillStyle = '#fffbe6'; ctx.fillRect(0, 0, w, h); }
    ctx.globalAlpha = 1; tra();
  }

  /** Dan chim en luon qua troi, dau hieu mua xuan. */
  chimEn(t) {
    const { ctx, w, hy } = this; ctx.fillStyle = '#23415e';
    for (let i = 0; i < 5; i++) {
      const k = ((t * 0.045 + i * 0.043 + (i % 2) * 0.012) % 1.5) - 0.2, x = w * (1.05 - k * 1.1), y = hy * (0.34 + 0.12 * Math.sin(k * 7 + i) + (i % 3) * 0.045), s = Math.max(9, w * 0.017) * (0.8 + (i % 3) * 0.18), v = Math.sin(t * 7 + i * 1.9) * 0.55;
      if (k < -0.1 || k > 1.1) continue;
      ctx.save(); ctx.translate(x, y); ctx.rotate(-0.12 + 0.2 * Math.cos(k * 7 + i)); ctx.scale(s, s); ctx.beginPath();
      ctx.moveTo(-0.75, 0); ctx.quadraticCurveTo(-0.3, -0.16, 0.1, -0.1); ctx.quadraticCurveTo(0.25, -0.5 - v, 0.85, -0.95 - v); ctx.quadraticCurveTo(0.55, -0.35 - v * 0.4, 0.5, -0.03);
      ctx.lineTo(1.35, -0.16); ctx.lineTo(0.85, 0.04); ctx.lineTo(1.35, 0.26); ctx.lineTo(0.45, 0.13); ctx.quadraticCurveTo(0.3, 0.4 + v * 0.8, 0.62, 0.86 + v * 0.8); ctx.quadraticCurveTo(0.02, 0.5 + v * 0.4, -0.1, 0.13); ctx.quadraticCurveTo(-0.5, 0.13, -0.75, 0); ctx.fill(); ctx.restore();
    }
  }

  /** Hinh phang nhung biet cui chao: phan dau ha xuong nguyen khoi, phan than ep lai cho khop. */
  veNguoi(anh, x, y, cao, cui, ben, sang, mo, bong = false) {
    const { ctx } = this, rong = (cao * 420) / 760, chan = (cao * 752) / 760, cat = 412 / 760, ha = cui * cao * 0.034;
    ctx.save(); ctx.translate(x, y); if (bong) ctx.scale(1, -0.86); ctx.rotate(-ben * cui * 0.035);
    for (const [a, al] of [[anh.xa, 1], [anh.ro, sang]]) {
      ctx.globalAlpha = al * mo * (bong ? 0.24 : 1); if (al < 0.03) continue;
      const sh = Math.round(a.height * cat), them = a.height / 300, tl = cao / a.height;
      ctx.drawImage(a, 0, sh, a.width, a.height - sh, -rong / 2, -chan + ha + sh * tl, rong, (a.height - sh) * tl - ha);
      ctx.drawImage(a, 0, 0, a.width, sh + them, -rong / 2, -chan + ha, rong, (sh + them) * tl);
    }
    ctx.restore();
  }
}
export { raster, taiAnh };
