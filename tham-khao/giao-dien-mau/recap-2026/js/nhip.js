// Nhip trong cua tiet muc: trong hoi, chum choe, dan day va tieng bass, tinh thang ra song am bang ma nen khong dinh ban quyen nhac.
// Moi cu dap nam dung vach nhip ma phan hinh trong tiet-muc.js dung.
// 112 nhip mot phut: hai nhip dai hon mot giay, nen giay nao cung chi co toi da hai cu dap lon (nguong an toan la ba lan chop moi giay).
export const NHIP = 60 / 112, SO_NHIP = 20;
const HZ = 44100, PI2 = Math.PI * 2;

let hat = 22222; const on = () => { hat = (hat * 16807) % 2147483647; return (hat / 2147483647) * 2 - 1; };
const mau = (giay, f) => { const a = new Float32Array(Math.round(giay * HZ)); let i = 0; for (; i < a.length; i++) a[i] = f(i / HZ, i); for (i = 1; i <= 200; i++) a[a.length - i] *= i / 200; return a; };
/** Loc thong dai don gian (bien the trang thai), tan so doi theo thoi gian duoc. */
function loc(nguon, tan, q = 0.7, kieu = 'giua') { let t = 0, g = 0; return nguon.map((x, i) => { const f = 2 * Math.sin((Math.PI * Math.min(9000, typeof tan === 'function' ? tan(i / HZ) : tan)) / HZ); t += f * g; const cao = x - t - q * g; g += f * cao; return kieu === 'thap' ? t : kieu === 'cao' ? cao : g; }); }

const NHAC_CU = {
  /** Trong cai: mat trong ha giong nhanh, them hoa am thu hai cho loa dien thoai nghe duoc. */
  tung: () => { let p = 0; return mau(0.75, (t) => { p += (PI2 * (78 + 150 * Math.exp(-t / 0.026))) / HZ; return Math.tanh(1.5 * (0.85 * Math.sin(p) * Math.exp(-t / 0.2) + 0.7 * Math.sin(p * 1.59) * Math.exp(-t / 0.15) + 0.5 * Math.sin(p * 2.65) * Math.exp(-t / 0.09) + 0.3 * Math.sin(p * 4.1) * Math.exp(-t / 0.04) + on() * 0.6 * Math.exp(-t / 0.008))); }); },
  bum: () => { let p = 0; return mau(0.34, (t) => { p += (PI2 * (52 + 260 * Math.exp(-t / 0.021))) / HZ; return Math.tanh(2.2 * Math.sin(p) * Math.exp(-t / 0.11) + on() * 0.9 * Math.exp(-t / 0.003)); }); },
  /** Dui go vao tang trong. */
  cac: () => mau(0.09, (t) => (Math.sign(Math.sin(PI2 * 1180 * t)) * 0.4 + Math.sin(PI2 * 1790 * t) * 0.5) * Math.exp(-t / 0.014) + on() * 0.35 * Math.exp(-t / 0.004)),
  vo: () => loc(mau(0.3, (t) => on() * ([0, 0.011, 0.023].reduce((s, d) => s + (t >= d ? Math.exp(-(t - d) / 0.005) : 0), 0) + (t > 0.023 ? 0.75 * Math.exp(-(t - 0.023) / 0.07) : 0))), 1500, 0.9).map((x) => x * 1.7),
  re: () => { const o = loc(mau(0.13, (t) => on() * Math.exp(-t / 0.045)), 2600, 0.8); return o.map((x, i) => x * 1.4 + Math.sin((PI2 * 205 * i) / HZ) * 0.5 * Math.exp(-i / HZ / 0.03)); },
  xet: () => loc(mau(0.05, (t) => on() * Math.exp(-t / 0.014)), 8200, 0.7, 'cao'),
  xoe: () => loc(mau(0.2, (t) => on() * Math.exp(-t / 0.065)), 7600, 0.7, 'cao'),
  /** Chum choe: sau tieng kim loai khong hoa am cong tieng ren. */
  choang: () => loc(mau(1.7, (t) => ([2170, 3130, 4210, 5390, 6230, 7410].reduce((s, f) => s + Math.sign(Math.sin(PI2 * f * t)), 0) * 0.045 + on() * 0.7) * (0.75 * Math.exp(-t / 0.13) + 0.5 * Math.exp(-t / 0.55))), 5200, 0.8, 'cao'),
  /** Chieng ngan o cu cuoi. */
  chieng: () => mau(2.6, (t) => [[1, 1.3], [1.483, 0.9], [2.09, 0.75], [2.76, 0.5], [3.61, 0.32], [4.43, 0.2]].reduce((s, [k, d], i) => s + (Math.sin(PI2 * 131 * k * t + i) + 0.5 * Math.sin(PI2 * 131 * k * 1.004 * t)) * Math.exp(-t / d) * (0.34 / (1 + i * 0.35)), 0) * Math.min(1, t / 0.004)),
  sut: () => { let p = 0; return mau(1.1, (t) => { p += (PI2 * (38 + 80 * Math.exp(-t / 0.13))) / HZ; return Math.tanh(1.6 * Math.sin(p)) * Math.exp(-t / 0.38); }); },
  /** Tieng gio hut dan len, dai = so nhip. */
  hut: (dai) => { const T = dai * NHIP; return loc(mau(T, (t) => on() * Math.pow(t / T, 2.2)), (t) => 400 * Math.pow(18, t / T), 0.35).map((x) => x * 0.9); },
  vut: () => loc(mau(0.3, (t) => on() * Math.sin(Math.PI * Math.min(1, t / 0.3)) ** 2), (t) => 900 + 5200 * (t / 0.3), 0.5).map((x) => x * 0.8),
};
/** Day dan gay (Karplus va Strong): sang, giong tieng dan tranh. */
function gay(f, dai = 0.6) { const n = Math.round(HZ / f), v = Array.from({ length: n }, () => on()); let j = 0, tr = 0; return mau(dai, (t) => { const x = v[j], s = v[(j + 1) % n]; v[j] = (x * 0.62 + s * 0.38) * 0.9965; j = (j + 1) % n; tr = x - tr * 0.15; return tr * 0.62 * Math.exp(-t / (dai * 0.55)); }); }
function bass(f, dai = 0.2) { const rang = mau(dai, (t) => (((t * f) % 1) * 2 - 1) * 0.55 + (((t * f * 1.007) % 1) * 2 - 1) * 0.45); return loc(rang, (t) => 420 + 2600 * Math.exp(-t / 0.05), 0.5, 'thap').map((x, i) => Math.tanh(x * 2.1) * Math.min(1, i / 60) * Math.exp(-i / HZ / (dai * 0.8))); }

const NOT = { C: 0, D: 2, E: 4, F: 5, G: 7, A: 9 }, tan = (n) => 440 * 2 ** ((NOT[n[0]] + (+n[1] - 4) * 12 - 9) / 12);
/** Giai dieu ngu cung, moi nhip bon not moc kep; dau cham la nghi. */
const DAN = { 8: 'A5 . G5 A5', 9: 'C6 . A5 G5', 10: 'E5 . G5 A5', 11: 'G5 E5 D5 E5', 12: 'G5 G5 A5 A5', 13: 'C6 C6 D6 D6', 14: 'A5 C6 D6 E6', 16: 'C6 . G5 C6', 17: 'D6 . A5 D6', 18: 'E6 . C6 E6', 19: 'G6 E6 D6 C6' };
const TRAM = { 8: 'A2', 9: 'A2', 10: 'F2', 11: 'F2', 12: 'C2', 13: 'C2', 14: 'G2', 16: 'C2', 17: 'F2', 18: 'G2', 19: 'G2' };

/** Bang phoi: [nhip, nhac cu, am luong, trai(-1)..phai(1)]. */
export function bangPhoi() {
  const d = [], p = (b, ten, am = 1, ben = 0) => d.push([b, ten, am, ben]);
  // rem mo: hai cu giat
  p(0, 'tung', 1); p(0, 'vut', 0.5, -0.4); p(0.5, 'cac', 0.45, 0.3); p(0.75, 'cac', 0.55, -0.3); p(1, 'tung', 1.05); p(1, 'choang', 0.55); p(1, 'vut', 0.8, 0.4); p(1.5, 'tung', 0.5);
  // RECAP 2026
  p(2, 'tung', 1.05); p(2, 'vo', 0.7); p(2.5, 'cac', 0.6, 0.3); p(2.75, 'cac', 0.6, -0.3); p(3, 'tung', 1.1); p(3, 'vo', 0.8); p(3, 'choang', 0.35); p(3.5, 'cac', 0.6, -0.3); p(3.75, 'cac', 0.6, 0.3); p(4, 'tung', 1); p(4.5, 'tung', 0.8); p(4.75, 'tung', 0.7);
  // dem 3 2 1
  [[5, 'G4'], [6, 'A4'], [7, 'C5']].forEach(([b, n], i) => { p(b, 'tung', 1.05 + i * 0.05); p(b, 'vo', 0.8 + i * 0.1); p(b, `dan ${n}`, 1); p(b, `dan ${n[0]}${+n[1] + 1}`, 0.7); if (i < 2) { p(b + 0.5, 'cac', 0.6, 0.3); p(b + 0.75, 'cac', 0.5, -0.3); } });
  p(5, 'hut 3', 0.55); for (let i = 0; i < 8; i++) p(7 + i / 8, 're', 0.25 + i * 0.07, i % 2 ? 0.25 : -0.25);
  // tung tung mon
  p(8, 'choang', 0.8); p(8, 'sut', 0.8);
  for (let b = 8; b < 14; b++) { p(b, 'bum', 1.05); p(b + 0.5, 'xoe', 0.4, 0.2); [0, 0.25, 0.75].forEach((k) => p(b + k, 'xet', 0.26, -0.25)); }
  [9, 11, 13].forEach((b) => p(b, 'vo', 0.85)); [8, 10, 12].forEach((b) => p(b, 'tung', 0.55)); [9, 11, 12.5, 13.5].forEach((b) => p(b - 0.08, 'vut', 0.45, b % 2 ? 0.5 : -0.5));
  for (let i = 0; i < 4; i++) { p(14 + i / 4, 'bum', 0.95); p(14 + i / 4, 'vo', 0.5 + i * 0.12); } for (let i = 0; i < 8; i++) p(14 + i / 8, 're', 0.3 + i * 0.05, i % 2 ? 0.3 : -0.3);
  // hang nhip roi xep len ke
  p(15, 'sut', 0.7); p(15, 'dan E6', 0.8); p(15, 'dan A5', 0.6); p(15, 'hut 1', 0.75); p(15.5, 'cac', 0.4); p(15.75, 'cac', 0.5);
  for (let b = 16; b < 20; b++) { p(b, 'bum', 1.05); p(b, 'tung', 0.8); p(b, 'vo', 0.55); p(b + 0.5, 'xoe', 0.42, 0.2); p(b + 0.5, 'cac', 0.4, -0.3); p(b + 0.75, 'cac', 0.4, 0.3); [0.25, 0.75].forEach((k) => p(b + k, 'xet', 0.26, -0.25)); }
  p(16, 'choang', 0.75); p(18, 'choang', 0.45); [19.25, 19.5, 19.75].forEach((b) => p(b, 'tung', 0.75));
  p(20, 'tung', 1.2); p(20, 'bum', 1); p(20, 'choang', 0.9); p(20, 'chieng', 0.95); p(20, 'sut', 0.7); ['C5', 'G5', 'E6', 'C6'].forEach((n, i) => p(20, `dan ${n}`, 0.7, i % 2 ? 0.4 : -0.4));
  for (const [b, s] of Object.entries(DAN)) s.split(' ').forEach((n, i) => n !== '.' && p(+b + i / 4, `dan ${n}`, 1.25, i % 2 ? 0.25 : -0.25));
  for (const [b, n] of Object.entries(TRAM)) [0.5, 0.75].forEach((k) => p(+b + k, `tram ${n}`, k === 0.5 ? 0.85 : 0.6));
  return d;
}

/** Phoi ra hai kenh; nghi giua chung de trinh duyet khong khung hinh. */
export async function phoiAm(nghi = () => Promise.resolve()) {
  const dai = Math.round((SO_NHIP * NHIP + 2.7) * HZ), k = [new Float32Array(dai), new Float32Array(dai)], vang = [new Float32Array(dai), new Float32Array(dai)], san = new Map();
  for (const [b, ten, am, ben] of bangPhoi()) {
    if (!san.has(ten)) { const [loai, so] = ten.split(' '); san.set(ten, loai === 'dan' ? gay(tan(so)) : loai === 'tram' ? bass(tan(so)) : loai === 'hut' ? NHAC_CU.hut(+so) : NHAC_CU[loai]()); await nghi(); }
    const a = san.get(ten), i0 = Math.round(b * NHIP * HZ), gop = [am * Math.min(1, 1 - ben), am * Math.min(1, 1 + ben)], doi = /^(dan|vo|cac)/.test(ten);
    for (let c = 0; c < 2; c++) { const x = k[c], v = vang[c], g = gop[c], n = Math.min(a.length, dai - i0); for (let i = 0; i < n; i++) x[i0 + i] += a[i] * g; if (doi) for (let i = 0; i < n; i++) v[i0 + i] += a[i] * g * 0.32; }
  }
  // tieng vong lech nhip, hai ben khac nhau
  for (let c = 0; c < 2; c++) for (const [t, g] of [[0.75, 0.8], [1.5, 0.36]]) { const tre = Math.round((t + c * 0.03) * NHIP * HZ), v = vang[1 - c], x = k[c]; for (let i = tre; i < dai; i++) x[i] += v[i - tre] * g; }
  // loa dien thoai khong ra duoc am tram: bot tieng duoi 110 Hz, day doan giua len cho ro tieng trong va dan
  let dinh = 0; for (const x of k) { const tr = loc(x, 110, 1.2, 'thap'), gi = loc(x, 1250, 0.9); for (let i = 0; i < dai; i++) { x[i] = Math.tanh((x[i] - tr[i] * 0.62 + gi[i] * 0.55) * 0.8); dinh = Math.max(dinh, Math.abs(x[i])); } }
  for (const x of k) for (let i = 0; i < dai; i++) x[i] *= 0.86 / dinh;
  return k;
}

const NHO = 'recap-tieng';
/** Loa cua tiet muc. Trinh duyet chi cho phat sau khi khach cham, nen moKhoa() phai goi trong luc xu ly mot cu bam. */
export class Loa {
  constructor() { try { this.tat = localStorage.getItem(NHO) === '0'; } catch { this.tat = false; } }
  moKhoa() { try { this.may ??= new (window.AudioContext || window.webkitAudioContext)(); if (this.may.state !== 'running') this.may.resume().catch(() => {}); } catch { this.may = null; } }
  /** Cho loa mo han (Safari mat mot nhip sau cu bam), khong cho qua 0,2 giay. */
  cho() { const m = this.may; return !m || m.state === 'running' ? Promise.resolve() : Promise.race([m.resume().catch(() => {}), new Promise((r) => setTimeout(r, 200))]); }
  nap() { return (this.dangNap ??= phoiAm(() => new Promise((r) => setTimeout(r))).then((k) => { this.song = k; }).catch(() => {})); }
  /** Phat tu dau; tra ve so mili giay tu luc goi den luc nghe thay cu dap dau. */
  phat() {
    this.dung(); if (!this.may || !this.song || this.may.state !== 'running') return 0;
    if (!this.dia) { this.dia = this.may.createBuffer(2, this.song[0].length, HZ); this.song.forEach((x, c) => this.dia.getChannelData(c).set(x)); this.am = this.may.createGain(); this.am.connect(this.may.destination); }
    this.am.gain.value = this.tat ? 0 : 1; this.nguon = this.may.createBufferSource(); this.nguon.buffer = this.dia; this.nguon.connect(this.am); this.nguon.start(this.may.currentTime + 0.03);
    return 30 + Math.min(0.12, this.may.outputLatency || this.may.baseLatency || 0) * 1000;
  }
  dung() { const { nguon, may, am } = this; if (!nguon) return; this.nguon = null; am.gain.setTargetAtTime(0, may.currentTime, 0.05); try { nguon.stop(may.currentTime + 0.3); } catch { /* da dung */ } }
  datTat(tat) { this.tat = tat; try { localStorage.setItem(NHO, tat ? '0' : '1'); } catch { /* khong luu duoc thi thoi */ } if (this.am) this.am.gain.setTargetAtTime(tat || !this.nguon ? 0 : 1, this.may.currentTime, 0.02); }
}
