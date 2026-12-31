// Hat bay tren mot canvas phu kin man hinh: bui vang, canh mai, canh dao, giay mau, vong sang lan ra.
// Dung chung cho luc trao den, mo hop qua va dong dau loi chuc. Het hat thi canvas tu go khoi trang.
const VANG = ['#ffb400', '#ffd23f', '#fff3b0'], GIAY = ['#ff4f83', '#ffd23f', '#35b9a4', '#ffffff', '#7ac8ff'];
const rnd = (a, b) => a + Math.random() * (b - a), chon = (m) => m[(Math.random() * m.length) | 0];
let cv = null, c = null, hat = [], vong = [], truoc = 0, w = 0, h = 0, k = 1;

function canhHoa(x, r, tren, duoi) {
  x.beginPath(); x.moveTo(0, r); x.bezierCurveTo(-1.15 * r, r * 0.4, -0.95 * r, -0.9 * r, -0.25 * r, -0.95 * r); x.lineTo(0, -0.62 * r); x.lineTo(0.25 * r, -0.95 * r); x.bezierCurveTo(0.95 * r, -0.9 * r, 1.15 * r, r * 0.4, 0, r);
  x.fillStyle = tren; x.fill(); x.beginPath(); x.ellipse(0, r * 0.45, r * 0.3, r * 0.5, 0, 0, 6.3); x.fillStyle = duoi; x.fill();
}
function co() { w = innerWidth; h = innerHeight; k = Math.min(devicePixelRatio || 1, 2); cv.width = Math.round(w * k); cv.height = Math.round(h * k); }

function buoc(t) {
  const dt = Math.min(0.04, (t - (truoc || t)) / 1000); truoc = t; if (innerWidth !== w || innerHeight !== h) co();
  c.setTransform(k, 0, 0, k, 0, 0); c.clearRect(0, 0, w, h); c.lineCap = 'round';
  vong = vong.filter((v) => {
    v.t += dt; const p = v.t / v.song; if (p >= 1) return false; if (p < 0) return true; const r = v.r * (1 - (1 - p) ** 3);
    c.globalAlpha = (1 - p) ** 1.4 * 0.9; c.strokeStyle = v.mau; c.lineWidth = v.day * (1 - p) + 1; c.beginPath(); c.arc(v.x, v.y, r, 0, 6.3); c.stroke(); return true;
  });
  hat = hat.filter((p) => {
    p.t += dt; const q = p.t / p.song; if (q >= 1 || p.y > h + 60) return false; const x0 = p.x, y0 = p.y, can = Math.exp(-p.can * dt);
    p.vx *= can; p.vy = p.vy * can + p.g * dt; p.x += (p.vx + (p.bay ? Math.sin(p.t * 2.6 + p.pha) * 34 : 0)) * dt; p.y += p.vy * dt; p.xoay += p.quay * dt;
    c.globalAlpha = q > 0.7 ? (1 - q) / 0.3 : 1;
    if (p.loai === 'vang') { c.globalAlpha *= p.nhay && Math.random() < 0.4 ? 0.35 : 1; c.strokeStyle = p.mau; c.lineWidth = p.r * (1 - q * 0.6); c.beginPath(); c.moveTo(x0 - p.vx * 0.022, y0 - p.vy * 0.022); c.lineTo(p.x, p.y); c.stroke(); return true; }
    c.save(); c.translate(p.x, p.y); c.rotate(p.xoay); c.scale(1, 0.25 + 0.75 * Math.abs(Math.sin(p.t * p.lat + p.pha)));
    if (p.loai === 'giay') { c.fillStyle = p.mau; c.fillRect(-p.r * 0.45, -p.r, p.r * 0.9, p.r * 2); } else if (p.loai === 'mai') canhHoa(c, p.r, '#ffc61a', '#ffe88a'); else canhHoa(c, p.r, '#ff86a2', '#ffd3de');
    c.restore(); return true;
  });
  if (hat.length || vong.length) requestAnimationFrame(buoc); else { cv.remove(); cv = null; truoc = 0; }
}

/** Ban mot chum tu diem (x, y) cua man hinh. goc va toe tinh bang do (goc -90 la len tren), luc la suc ban. */
export function banHat(x, y, { so = 90, luc = 1, goc = -90, toe = 360, loai = ['vang', 'vang', 'mai', 'dao', 'giay'], vong: lan = 0, mau = '#ffd23f' } = {}) {
  if (!cv) { cv = document.createElement('canvas'); cv.className = 'hat-sang'; cv.setAttribute('aria-hidden', 'true'); c = cv.getContext('2d'); document.body.append(cv); co(); requestAnimationFrame(buoc); }
  const them = Math.min(so, 520 - hat.length), cao = Math.min(h, 900);
  for (let i = 0; i < them; i++) {
    const l = chon(loai), a = ((goc + (Math.random() - 0.5) * toe) * Math.PI) / 180, v = cao * luc * (l === 'vang' ? rnd(0.5, 1.5) : rnd(0.4, 1.15)), nhe = l === 'mai' || l === 'dao';
    hat.push({ loai: l, x, y, vx: Math.cos(a) * v, vy: Math.sin(a) * v, t: 0, song: l === 'vang' ? rnd(0.6, 1.3) : rnd(1.9, 3.3), can: l === 'vang' ? 2.6 : 2.9, g: l === 'vang' ? cao * 0.5 : cao * (nhe ? 0.34 : 0.5), bay: l !== 'vang', r: l === 'vang' ? rnd(1.8, 4) : rnd(5, 9.5), mau: chon(l === 'vang' ? VANG : GIAY), nhay: Math.random() < 0.4, xoay: rnd(0, 6.3), quay: rnd(-5, 5), lat: rnd(3, 8), pha: rnd(0, 6.3) });
  }
  for (let i = 0; i < lan; i++) vong.push({ x, y, t: -i * 0.13, song: 0.85, r: cao * 0.34 * luc * (1 + i * 0.35), day: 12 - i * 3, mau });
}
