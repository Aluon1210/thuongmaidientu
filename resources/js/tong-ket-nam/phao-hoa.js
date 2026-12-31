// Phao hoa ban ngay tren troi xanh: vet mau tuoi, khoi phan nhat, no thanh hoa mai hoa dao roi canh hoa bay xuong.
const BANG_MAU = [['#ff4f7d', '#ffd23f'], ['#ffb400', '#fff3b0'], ['#ff6b3d', '#ffe07a'], ['#e83e8c', '#ffc1d6'], ['#12b48c', '#eaff9e'], ['#7a5cff', '#ffd1f0'], ['#ffffff', '#ffd23f']];
const rnd = (a, b) => a + Math.random() * (b - a);
const chon = (m) => m[(Math.random() * m.length) | 0];

function canhHoa(mau, vien) {
  const c = document.createElement('canvas'); c.width = 40; c.height = 40; const x = c.getContext('2d');
  x.translate(20, 20); x.beginPath(); x.moveTo(0, 16); x.bezierCurveTo(-18, 6, -15, -14, -4, -15); x.lineTo(0, -10); x.lineTo(4, -15); x.bezierCurveTo(15, -14, 18, 6, 0, 16); x.closePath();
  const g = x.createLinearGradient(0, -16, 0, 16); g.addColorStop(0, mau); g.addColorStop(1, vien); x.fillStyle = g; x.fill();
  return c;
}
function dom(mau) {
  const c = document.createElement('canvas'); c.width = c.height = 64; const x = c.getContext('2d'), g = x.createRadialGradient(32, 32, 0, 32, 32, 32);
  g.addColorStop(0, mau); g.addColorStop(0.5, `${mau}88`); g.addColorStop(1, `${mau}00`); x.fillStyle = g; x.fillRect(0, 0, 64, 64); return c;
}

export class PhaoHoa {
  constructor() {
    this.cv = document.createElement('canvas'); this.ctx = this.cv.getContext('2d');
    this.dan = []; this.hat = []; this.canh = []; this.khoi = []; this.dau = []; this.cho = 0.3; this.nhip = 1; this.chop = 0;
    this.hinhCanh = { mai: canhHoa('#ffd83d', '#ffae00'), dao: canhHoa('#ffc3d2', '#ff7f9f'), trang: canhHoa('#ffffff', '#ffe3ea') };
    this.hinhKhoi = ['#ffc6d6', '#ffe9a8', '#ffffff', '#d3f3e2', '#e6d9ff'].map(dom); this.hinhSang = dom('#ffffff');
  }

  kichThuoc(w, h, ti = 0.5) {
    const cw = Math.max(1, Math.round(w * ti)), ch = Math.max(1, Math.round(h * ti));
    this.ti = ti; this.w = w; this.h = h; this.co = Math.min(w, h * 1.3);
    if (this.cv.width !== cw || this.cv.height !== ch) { this.cv.width = cw; this.cv.height = ch; }
  }

  /** Ban mot qua len toa do (x, y) tinh theo ty le khung troi. */
  ban(x = rnd(0.12, 0.88), y = rnd(0.14, 0.5), kieu) {
    const x0 = x * this.w + rnd(-0.08, 0.08) * this.w, y0 = this.h * 1.02, t = rnd(0.75, 1.05);
    this.dan.push({ x: x0, y: y0, dx: (x * this.w - x0) / t, y1: y * this.h, y0, t: 0, dai: t, kieu: kieu ?? chon(['mai', 'dao', 'mai', 'dao', 'cuc', 'lieu', 'kep']), mau: chon(BANG_MAU) });
  }

  no(p) {
    const { co } = this, v = co * rnd(0.36, 0.5), them = (goc, toc, o = {}) => this.hat.push({ x: p.x, y: p.y, vx: Math.cos(goc) * toc, vy: Math.sin(goc) * toc, t: 0, song: rnd(1.0, 1.6), mau: p.mau[0], r: 1.5, can: 1.9, g: co * 0.1, ...o });
    const N = this.w < 600 ? 44 : 60, bong = p.kieu === 'mai' || p.kieu === 'dao', mai = p.kieu === 'mai';
    for (let i = 0; i < 5; i++) this.khoi.push({ x: p.x + rnd(-0.05, 0.05) * co, y: p.y + rnd(-0.05, 0.05) * co, r: co * rnd(0.12, 0.2), t: 0, song: rnd(1.7, 2.6), h: bong ? this.hinhKhoi[mai ? 1 : 0] : chon(this.hinhKhoi) });
    if (bong) {
      const xoay = rnd(0, 6.28);
      for (let i = 0; i < N * 1.9; i++) { const a = (i / (N * 1.9)) * 6.283, r = 0.42 + 0.58 * Math.abs(Math.cos((a * 5) / 2)); them(a + xoay, v * r, { mau: mai ? (i % 4 ? '#ffb300' : '#fff2a6') : (i % 4 ? '#ff4f83' : '#ffd9e4'), song: rnd(1.5, 1.9), can: 2.1, r: 1.7 }); }
      for (let i = 0; i < 26; i++) them((i / 26) * 6.283, v * rnd(0.1, 0.22), { mau: mai ? '#ff5a1f' : '#ffd23f', nhay: 1, song: 1.8 });
    } else if (p.kieu === 'lieu') {
      for (let i = 0; i < N; i++) them((i / N) * 6.283, v * rnd(0.45, 0.86), { mau: i % 3 ? '#ffb400' : '#fff4c4', song: rnd(1.9, 2.7), g: co * 0.2, can: 1.35, r: 1.6, nhay: Math.random() < 0.3 ? 1 : 0 });
    } else {
      for (let i = 0; i < N; i++) them((i / N) * 6.283 + rnd(-0.03, 0.03), v * rnd(0.72, 1), { mau: i % 3 ? p.mau[0] : p.mau[1], r: 1.7 });
      for (let i = 0; i < N / 2; i++) them(rnd(0, 6.283), v * rnd(0.12, 0.55), { mau: p.mau[1], song: rnd(0.8, 1.2) });
    }
    const loai = bong ? p.kieu : chon(['mai', 'dao', 'trang']);
    if (this.canh.length < 130) for (let i = 0; i < 13; i++) { const a = rnd(0, 6.283), q = v * rnd(0.2, 0.7); this.canh.push({ x: p.x, y: p.y, vx: Math.cos(a) * q, vy: Math.sin(a) * q, t: 0, song: rnd(3.4, 5.6), r: rnd(5, 9), xoay: rnd(0, 6.28), vx2: rnd(-2.4, 2.4), h: this.hinhCanh[Math.random() < 0.75 ? loai : 'trang'], pha: rnd(0, 6.28) }); }
    this.chop = Math.min(1, this.chop + 0.5); this.chopX = p.x / this.w; this.chopY = p.y / this.h;
  }

  buoc(dt) {
    const { ctx, ti } = this;
    ctx.globalCompositeOperation = 'destination-out'; ctx.globalAlpha = 1;
    ctx.fillStyle = `rgba(0,0,0,${Math.max(0.03, 1 - Math.pow(0.02, dt))})`; ctx.fillRect(0, 0, this.cv.width, this.cv.height);
    ctx.globalCompositeOperation = 'source-over'; ctx.lineCap = 'round'; this.dau = [];
    if ((this.cho -= dt * this.nhip) <= 0 && this.nhip > 0) { this.ban(); if (Math.random() < 0.3) this.ban(); this.cho = rnd(0.5, 1.25); }
    const vet = (x0, y0, p, mau, day, a) => { ctx.globalAlpha = a; ctx.strokeStyle = mau; ctx.lineWidth = day * ti; ctx.beginPath(); ctx.moveTo(x0 * ti, y0 * ti); ctx.lineTo(p.x * ti + 0.01, p.y * ti); ctx.stroke(); };
    this.dan = this.dan.filter((p) => {
      const x0 = p.x, y0 = p.y; p.t += dt; const k = Math.min(1, p.t / p.dai);
      p.x += p.dx * dt; p.y = p.y0 + (p.y1 - p.y0) * (1 - (1 - k) * (1 - k)); vet(x0, y0, p, '#fff8dc', 3, 0.95 * (1 - k * 0.5)); this.dau.push([p.x, p.y, 2.6, 1]);
      if (k >= 1) { this.no(p); return false; } return true;
    });
    this.hat = this.hat.filter((p) => {
      p.t += dt; const k = p.t / p.song; if (k >= 1) return false;
      const x0 = p.x, y0 = p.y, c = Math.exp(-p.can * dt); p.vx *= c; p.vy = p.vy * c + p.g * dt; p.x += p.vx * dt; p.y += p.vy * dt;
      let a = k < 0.6 ? 1 : 1 - (k - 0.6) / 0.4; if (p.nhay) a *= Math.random() < 0.45 ? 0.2 : 1;
      vet(x0, y0, p, p.mau, p.r * 2 * (1 - k * 0.3), a); this.dau.push([p.x, p.y, p.r * (1.25 - k * 0.5), a]); return true;
    });
    this.khoi = this.khoi.filter((p) => { p.t += dt; p.r *= 1 + dt * 0.5; p.y -= dt * 4; return p.t < p.song; });
    this.canh = this.canh.filter((p) => { p.t += dt; const c = Math.exp(-2.2 * dt); p.vx = p.vx * c + Math.sin(p.t * 1.8 + p.pha) * 26 * dt; p.vy = p.vy * c + 74 * dt; p.x += (p.vx + 7) * dt; p.y += p.vy * dt; p.xoay += p.vx2 * dt; return p.t < p.song && p.y < this.h * 2.2; });
    this.chop *= Math.pow(0.05, dt);
  }

  /** Ve len canvas chinh: khoi mau, vet, dau hat lap lanh. Canh hoa ve rieng o lop gan nhat. */
  ve(ctx) {
    ctx.save();
    for (const p of this.khoi) { const k = p.t / p.song; ctx.globalAlpha = 0.62 * Math.min(1, k * 7) * (1 - k); ctx.drawImage(p.h, p.x - p.r, p.y - p.r, p.r * 2, p.r * 2); }
    ctx.globalAlpha = 1; ctx.drawImage(this.cv, 0, 0, this.w, this.h); ctx.fillStyle = '#fff';
    for (const [x, y, r, a] of this.dau) { ctx.globalAlpha = a * 0.5; const q = r * 3.1; ctx.drawImage(this.hinhSang, x - q, y - q, q * 2, q * 2); ctx.globalAlpha = a; ctx.fillRect(x - r * 0.6, y - r * 0.6, r * 1.2, r * 1.2); }
    ctx.restore();
  }
  veCanh(ctx) {
    ctx.save();
    for (const p of this.canh) { const k = p.t / p.song; ctx.globalAlpha = Math.min(1, p.t * 3) * (k > 0.75 ? (1 - k) * 4 : 1); ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.xoay); ctx.scale(1, 0.45 + 0.55 * Math.abs(Math.sin(p.t * 2.1 + p.pha))); ctx.drawImage(p.h, -p.r, -p.r, p.r * 2, p.r * 2); ctx.restore(); }
    ctx.restore();
  }

  /** Dung cho che do giam chuyen dong: tua nhanh toi mot khoanh khac dep roi dung. */
  tinh() {
    this.nhip = 0;
    [[0.24, 0.3, 'mai'], [0.74, 0.22, 'dao'], [0.5, 0.46, 'cuc'], [0.9, 0.5, 'mai'], [0.08, 0.56, 'dao']].forEach(([x, y, kieu]) => this.no({ x: x * this.w, y: y * this.h, kieu, mau: chon(BANG_MAU) }));
    for (let i = 0; i < 42; i++) this.buoc(1 / 60);
    this.chop = 0;
  }
}
