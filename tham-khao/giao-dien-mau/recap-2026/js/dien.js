// Kien truc cung dien bang SVG: cot son son thep vang, den long, cua dien, san khau co mai cong.
import { VANG, VANG_DAM, VANG_SANG, NET, bau, doc, guong, hoa, net, nhom, pha, sang, to, toi, tron } from './net-ve.js';
import { MAY, CHU_THO } from './trang-phuc.js';

const svg = (w, h, trong, vb = `0 0 ${w} ${h}`) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${vb}" width="${w}" height="${h}" aria-hidden="true">${trong}</svg>`;
const ngang = (id, ds) => `<linearGradient id="${id}" x1="0" y1="0" x2="1" y2="0">${ds.map(([o, m]) => `<stop offset="${o}" stop-color="${m}"/>`).join('')}</linearGradient>`;

/** Cot trang nga, rong may vang cuon quanh, dai xanh ngoc. Khung 200 x 1200. */
export function veCot() {
  const may = Array.from({ length: 11 }, (_, i) => MAY(100 + (i % 2 ? 24 : -24), 190 + i * 76, 1.05, '#eab13c')).join('');
  const duong = Array.from({ length: 23 }, (_, i) => `${i ? 'L' : 'M'}${(100 + Math.sin(i * 0.72) * 40).toFixed(1)},${175 + i * 37}`).join(' ');
  const rong = net(duong, '#d99a2b', 21, 'stroke-dasharray="58 26"') + net(duong, '#ffd56b', 14, 'stroke-dasharray="54 30"');
  return svg(200, 1200, `<defs>${ngang('c', [[0, '#d9cdb6'], [0.2, '#f6eedd'], [0.45, '#ffffff'], [0.7, '#f3e8d2'], [1, '#cdbfa4']])}${ngang('v', [[0, '#c98d22'], [0.35, '#fff0b8'], [0.62, '#f1bd4a'], [1, '#b97d1a']])}${ngang('n', [[0, '#0f8f7f'], [0.4, '#5fd9c1'], [1, '#0d8374']])}<clipPath id="k"><rect x="46" y="60" width="108" height="1040"/></clipPath></defs>
  <rect x="46" y="60" width="108" height="1040" fill="url(#c)"/><g clip-path="url(#k)">${rong}${may}</g>
  ${[[70, 34, 'v'], [106, 40, 'n'], [148, 12, 'v'], [1010, 12, 'v'], [1024, 40, 'n'], [1066, 34, 'v']].map(([y, h, m]) => `<rect x="42" y="${y}" width="116" height="${h}" rx="4" fill="url(#${m})"/>`).join('')}
  <path d="M24,60 H176 L166,10 H34Z" fill="url(#n)"/><path d="M40,1100 H160 L176,1150 H24Z" fill="url(#c)"/><rect x="14" y="1148" width="172" height="46" rx="5" fill="url(#c)"/><path d="M14,1150 H186" stroke="#d99a2b" stroke-width="5"/>`);
}

/** Cay dao (hong) hoac cay mai (vang) dang no ro. Khung 600 x 900, goc cay o day. */
export function veCay(loai) {
  const dao = loai === 'dao', tan = dao ? ['#ff9db5', '#ffc2d0', '#ffe1e8'] : ['#ffc928', '#ffdf66', '#fff0ac'];
  let h = 7; const r = () => (h = (h * 16807) % 2147483647) / 2147483647;
  const cum = [[300, 190, 150], [170, 270, 125], [430, 265, 130], [110, 380, 96], [495, 380, 100], [300, 330, 150], [215, 420, 86], [400, 425, 90]];
  const la = cum.map(([x, y, c]) => tron(x, y + 10, c, tan[0])).join('') + cum.map(([x, y, c]) => tron(x - 12, y - 16, c * 0.84, tan[1])).join('') + cum.map(([x, y, c]) => tron(x - 26, y - 38, c * 0.5, tan[2], 'opacity=".75"')).join('');
  const bong = Array.from({ length: 46 }, () => { const [x, y, c] = cum[(r() * cum.length) | 0], a = r() * 6.28, q = Math.sqrt(r()) * c * 0.94; return hoa(x + Math.cos(a) * q, y + Math.sin(a) * q, 15 + r() * 11, dao ? (r() < 0.5 ? '#ff7c9b' : '#fff1f4') : (r() < 0.6 ? '#ffb800' : '#fff3b8'), { xoay: r() * 72, nhuy: dao ? '#d8446b' : '#e0761a' }); }).join('');
  return svg(600, 900, `<path d="M276,900 C286,760 250,660 214,560 C190,500 150,450 118,392 M290,740 C310,640 380,560 440,470 M282,700 C290,600 300,500 300,360 M330,900 C318,800 320,720 344,640" fill="none" stroke="#6f4630" stroke-width="30" stroke-linecap="round"/><path d="M286,900 C294,780 268,680 236,600" fill="none" stroke="#9a6a48" stroke-width="9" stroke-linecap="round"/>${la}${bong}`);
}
/** Dam may trang kieu tranh dan gian: bong tron, soi xoan xanh nhat. */
export function veDamMay(k = 0) {
  const d = [['M40,190 C-10,190 0,120 54,124 C56,64 138,44 168,92 C196,36 292,40 302,104 C346,74 404,112 384,158 C420,160 418,190 392,190Z', [[96, 140, 26], [196, 128, 34], [306, 148, 24]]], ['M30,170 C-6,166 4,112 50,118 C70,60 160,58 180,108 C222,76 288,100 280,146 C312,148 310,172 288,172Z', [[104, 132, 26], [212, 146, 22]]]][k];
  return svg(420, 210, `<defs>${doc('mg', '#ffffff', '#d9f0fb')}</defs><path d="${d[0]}" fill="url(#mg)"/>${d[1].map(([x, y, r]) => `<path d="M${x - r},${y + r * 0.5} C${x - r * 1.2},${y - r} ${x + r},${y - r} ${x + r * 0.7},${y + r * 0.2} C${x + r * 0.4},${y + r} ${x - r * 0.4},${y + r * 0.6} ${x - r * 0.1},${y}" fill="none" stroke="#a9dbf3" stroke-width="5" stroke-linecap="round"/>`).join('')}`);
}

/** Den long cung dinh. Khung 240 x 420, day treo o tren. */
export function veDen({ mau = '#ff6f61', chu = '' } = {}) {
  return svg(240, 420, `<defs>${ngang('t', [[0, toi(mau, 0.2)], [0.28, mau], [0.5, sang(mau, 0.55)], [0.72, mau], [1, toi(mau, 0.22)]])}${ngang('v', [[0, '#7d4d14'], [0.4, '#ffe9a8'], [1, '#8a5718']])}<radialGradient id="h"><stop offset="0" stop-color="#fff6cf"/><stop offset=".5" stop-color="#ffcf6b" stop-opacity=".85"/><stop offset="1" stop-color="#ff9a3d" stop-opacity="0"/></radialGradient></defs>
  <path d="M120,0 V70" stroke="${VANG}" stroke-width="5"/><path d="M78,92 H162 L150,68 H90Z" fill="url(#v)"/><rect x="74" y="90" width="92" height="14" rx="3" fill="url(#v)"/>
  <path d="M78,104 C20,132 20,238 78,266 H162 C220,238 220,132 162,104Z" fill="url(#t)" stroke="${NET}" stroke-width="3"/>
  <ellipse cx="120" cy="188" rx="58" ry="74" fill="url(#h)"/>
  <path d="M84,104 C40,140 40,232 84,266 M104,104 C84,150 84,222 104,266 M136,104 C156,150 156,222 136,266 M156,104 C200,140 200,232 156,266" fill="none" stroke="${toi(mau, 0.45)}" stroke-width="3" opacity=".7"/>
  ${chu ? `<text x="120" y="204" text-anchor="middle" font-family="Phudu,serif" font-weight="800" font-size="50" fill="#b3261e">${chu}</text>` : CHU_THO(120, 186, 26, toi(mau, 0.35))}
  <rect x="74" y="264" width="92" height="14" rx="3" fill="url(#v)"/><path d="M84,278 H156 L148,294 H92Z" fill="url(#v)"/>
  ${[98, 109, 120, 131, 142].map((x, i) => `<path d="M${x},294 V${372 + (i % 2 ? 0 : 14)}" stroke="${i % 2 ? '#ffc93d' : mau}" stroke-width="6" stroke-linecap="round"/>`).join('')}<circle cx="120" cy="304" r="8" fill="${VANG_SANG}"/>`);
}

/** Mot canh cua dien: nen xanh ngoc, dinh dong, tay nam hinh nghe. W la be rong khi chieu cao bang 1000; ban le o mep ngoai. */
export function veCanhCua(ben = 'trai', W = 500) {
  const cot = Math.max(3, Math.round((W - 60) / 104)), hang = 9, bx = (W - 112) / (cot - 1), xn = W - 62, dinh = [];
  for (let r = 0; r < hang; r++) for (let c = 0; c < cot; c++) { const x = 56 + c * bx, y = 92 + r * 102; if (Math.hypot(x - xn, y - 520) > 104) dinh.push([x, y]); }
  const nghe = nhom(tron(0, 0, 54, VANG_DAM, `stroke="${NET}" stroke-width="4"`) + tron(0, 0, 45, VANG) + guong(tron(24, -30, 13, VANG_DAM) + tron(23, -30, 8, VANG_SANG) + bau(16, -8, 9, 10, NET) + tron(13, -11, 3, '#fff') + net('M6,-24 q12,-8 22,2', VANG_DAM, 5)) + bau(0, 8, 13, 9, VANG_DAM) + net('M-24,22 Q0,36 24,22', NET, 5)
    + `<circle cy="58" r="34" fill="none" stroke="${VANG_DAM}" stroke-width="14"/><circle cy="58" r="34" fill="none" stroke="${VANG}" stroke-width="8"/><path d="M-24,36 a34,34 0 0 1 20,-11" fill="none" stroke="${VANG_SANG}" stroke-width="5" stroke-linecap="round"/>`, `transform="translate(${xn} 490)"`);
  const g = `<defs>${ngang('n', [[0, '#0c7d70'], [0.5, '#22b39f'], [0.93, '#17a18e'], [1, '#0a6a5f']])}<radialGradient id="q" cx=".36" cy=".3" r=".75"><stop offset="0" stop-color="#fff2bf"/><stop offset=".45" stop-color="#eab449"/><stop offset="1" stop-color="#9c6a1c"/></radialGradient></defs>
  <rect width="${W}" height="1000" fill="url(#n)"/>${Array.from({ length: cot }, (_, i) => `<path d="M${(W * (i + 1)) / (cot + 1)},0 V1000" stroke="#0a6a5f" stroke-width="3" opacity=".5"/>`).join('')}
  <path d="M10,10 H${W - 10} V990 H10Z M24,24 H${W - 24} V976 H24Z" fill="${VANG}" fill-rule="evenodd"/>
  ${dinh.map(([x, y]) => `<circle cx="${x + 2}" cy="${y + 4}" r="19" fill="#06483f" opacity=".35"/><circle cx="${x}" cy="${y}" r="18" fill="url(#q)"/>`).join('')}${nghe}`;
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} 1000" preserveAspectRatio="none" aria-hidden="true">${ben === 'trai' ? g : `<g transform="translate(${W} 0) scale(-1 1)">${g}</g>`}</svg>`;
}

/**
 * San khau: nha thuy ta mai cong cuoi san chau. Tra ve cac lop de vua ve vao canvas vua dung lai trong trang.
 * w, h tinh theo don vi ve (h thay doi theo man hinh), mieng san khau o giua, san dien o duoi.
 */
export function kichThuocSanKhau(ti) {
  const w = 1000, h = Math.round(w / ti);
  const mai = Math.min(220, h * 0.21), man = Math.min(96, h * 0.12), san = Math.min(120, h * 0.12);
  return { w, h, mai, trenMieng: mai + 44, man, san, traiMieng: 62, phaiMieng: w - 62, duoiMieng: h - san };
}
export function veKhungSanKhau(k) {
  const { w, h, mai, trenMieng, san, duoiMieng } = k, g = w / 2;
  const ngoi = [];
  for (let i = -11; i <= 11; i++) { const x0 = g + i * 27, x1 = g + i * 47.5; ngoi.push(net(`M${x0},52 Q${(x0 + x1) / 2 - i * 1.6},${mai * 0.62} ${x1},${mai - 2}`, i % 2 ? '#ffcf4d' : '#f0a92a', 21)); }
  const dau = []; for (let i = -10; i <= 10; i++) dau.push(tron(g + i * 47.5, mai + 3, 14, VANG_DAM) + tron(g + i * 47.5, mai + 3, 9.5, VANG_SANG));
  return `<defs>${ngang('kc', [[0, '#d9cdb6'], [0.4, '#ffffff'], [1, '#cdbfa4']])}${ngang('kv', [[0, '#d99a2b'], [0.5, '#fff0b8'], [1, '#d99a2b']])}${doc('ks', '#22b39f', '#0f8676')}${doc('kt', '#f2b233', '#d98a1c')}</defs>
  <path d="M${g - 250},46 H${g + 250} C${g + 300},${mai * 0.6} ${w - 40},${mai * 0.82} ${w + 34},${mai * 0.62} C${w + 6},${mai * 0.98} ${w - 26},${mai + 14} ${w - 30},${mai + 16} H30 C26,${mai + 14} -6,${mai * 0.98} -34,${mai * 0.62} C40,${mai * 0.82} ${g - 300},${mai * 0.6} ${g - 250},46Z" fill="url(#kt)" stroke="${NET}" stroke-width="4"/>
  <g clip-path="url(#mm)">${ngoi.join('')}</g><clipPath id="mm"><path d="M${g - 250},46 H${g + 250} C${g + 300},${mai * 0.6} ${w - 40},${mai * 0.82} ${w + 34},${mai * 0.62} C${w + 6},${mai * 0.98} ${w - 26},${mai + 14} ${w - 30},${mai + 16} H30 C26,${mai + 14} -6,${mai * 0.98} -34,${mai * 0.62} C40,${mai * 0.82} ${g - 300},${mai * 0.6} ${g - 250},46Z"/></clipPath>
  <path d="M${g - 262},56 V34 H${g + 262} V56Z" fill="url(#kv)" stroke="${NET}" stroke-width="3"/>
  ${[1, -1].map((b) => `<g transform="translate(${g} 0) scale(${b} 1)"><path d="M206,36 C214,4 252,-6 268,14 C280,30 262,44 252,34 C258,34 260,24 252,22 C240,20 236,30 240,40Z" fill="${VANG}" stroke="${NET}" stroke-width="3"/><path d="M${g - 22},${mai * 0.66} C${g + 14},${mai * 0.56} ${g + 26},${mai * 0.36} ${g + 14},${mai * 0.26} C${g + 40},${mai * 0.3} ${g + 44},${mai * 0.62} ${g + 4},${mai * 0.82}Z" fill="${VANG}" stroke="${NET}" stroke-width="3"/></g>`).join('')}
  ${tron(g, 18, 20, VANG_DAM)}${tron(g, 18, 15, '#e33a2c')}${tron(g - 5, 13, 4.5, '#ffd6c8')}
  <rect x="26" y="${mai + 10}" width="${w - 52}" height="36" fill="url(#ks)" stroke="${VANG}" stroke-width="4"/>${Array.from({ length: 13 }, (_, i) => MAY(74 + i * 71, mai + 28, 0.62, VANG)).join('')}${dau.join('')}
  ${[26, w - 26 - 48].map((x) => `<rect x="${x}" y="${trenMieng}" width="48" height="${duoiMieng - trenMieng}" fill="url(#kc)"/><rect x="${x - 3}" y="${trenMieng + 14}" width="54" height="16" fill="url(#kv)"/><rect x="${x - 3}" y="${duoiMieng - 40}" width="54" height="22" fill="url(#kv)"/>`).join('')}
  <rect x="0" y="${duoiMieng}" width="${w}" height="${san * 0.42}" fill="#fff8ea"/><rect x="0" y="${duoiMieng}" width="${w}" height="7" fill="url(#kv)"/><rect x="0" y="${duoiMieng + san * 0.42}" width="${w}" height="${san * 0.58}" fill="url(#ks)"/><rect x="0" y="${duoiMieng + san * 0.42}" width="${w}" height="5" fill="url(#kv)"/>
  ${Array.from({ length: 9 }, (_, i) => MAY(70 + i * 107.5, duoiMieng + san * 0.74, 0.86, VANG)).join('')}`;
}

/** Man lua mau troi theu may trang, vien tua vang; man thi mau nang. ben: 'trai' | 'phai' | 'tren'. */
export function veMan(ben, rong, cao) {
  if (ben === 'tren') {
    const n = 5, b = rong / n;
    return `<defs>${doc('mt', '#ffd04a', '#f4a62a')}</defs>` + Array.from({ length: n }, (_, i) => {
      const x = i * b, d = `M${x - 6},0 H${x + b + 6} V22 C${x + b * 0.8},${cao * 1.05} ${x + b * 0.2},${cao * 1.05} ${x - 6},22Z`;
      return `<path d="${d}" fill="url(#mt)" stroke="#c97a16" stroke-width="3"/>` + [0.3, 0.52, 0.74].map((t) => `<path d="M${x},${14 + t * 8} Q${x + b / 2},${cao * 1.12 * t + 16} ${x + b},${14 + t * 8}" fill="none" stroke="#c97a16" stroke-width="3" opacity=".45"/>`).join('') + `<path d="M${x - 2},24 C${x + b * 0.2},${cao * 1.05} ${x + b * 0.8},${cao * 1.05} ${x + b + 2},24" fill="none" stroke="#fff6da" stroke-width="10"/><path d="M${x - 2},24 C${x + b * 0.2},${cao * 1.05} ${x + b * 0.8},${cao * 1.05} ${x + b + 2},24" fill="none" stroke="#e59a22" stroke-width="10" stroke-dasharray="3 7"/>`;
    }).join('') + Array.from({ length: n - 1 }, (_, i) => `<g transform="translate(${(i + 1) * b} 18)"><path d="M-9,0 H9 L13,46 H-13Z" fill="#ff7d92" stroke="#c94a63" stroke-width="2"/><path d="M-8,46 v14 M-3,46 v18 M3,46 v18 M8,46 v14" stroke="#ff9fb0" stroke-width="3"/></g>`).join('');
  }
  const n = 9, b = rong / n, id = `mn-${ben}`;
  return `<defs>${ngang(id, [[0, '#3f9fd6'], [0.3, '#7cccf2'], [0.55, '#b5e6fb'], [0.8, '#6cc2ec'], [1, '#3f9fd6']])}</defs>`
    + Array.from({ length: n }, (_, i) => `<path d="M${i * b},0 H${(i + 1) * b + 1} V${cao - 6} Q${(i + 0.5) * b},${cao + 8} ${i * b},${cao - 6}Z" fill="url(#${id})"/>`).join('')
    + Array.from({ length: Math.max(2, Math.round(cao / 190)) * 2 }, (_, i) => `<g transform="translate(${rong * (i % 2 ? 0.7 : 0.27)} ${cao * 0.2 + Math.floor(i / 2) * 170 + (i % 2) * 74}) scale(${rong / 470})" opacity=".95"><path d="M-96,26 C-128,24 -124,-14 -90,-12 C-88,-50 -30,-60 -14,-28 C4,-62 70,-56 72,-14 C106,-16 112,26 82,26Z" fill="#fff"/><path d="M-70,14 c-16,-6 -10,-28 8,-20 M-6,6 c-18,-8 -8,-34 14,-22 M50,14 c-14,-6 -8,-26 8,-18" fill="none" stroke="#8fd0ee" stroke-width="5" stroke-linecap="round"/></g>`).join('')
    + `<path d="M0,${cao - 40} ${Array.from({ length: n }, (_, i) => `Q${(i + 0.5) * b},${cao - 27} ${(i + 1) * b},${cao - 40}`).join(' ')}" fill="none" stroke="#ffc93d" stroke-width="12"/><path d="M0,${cao - 18} ${Array.from({ length: n }, (_, i) => `Q${(i + 0.5) * b},${cao - 4} ${(i + 1) * b},${cao - 18}`).join(' ')}" fill="none" stroke="#f0a92a" stroke-width="18" stroke-dasharray="3 5"/>`
    + `<rect width="${rong}" height="${cao}" fill="url(#bong-man)"/><defs>${`<linearGradient id="bong-man" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0d4f7a" stop-opacity=".38"/><stop offset=".3" stop-color="#0d4f7a" stop-opacity="0"/><stop offset="1" stop-color="#0d4f7a" stop-opacity=".12"/></linearGradient>`}</defs>`;
}
/** Anh san khau dong man, dung cho canvas khi con o xa. */
export function anhSanKhau(k, them = '') {
  const rm = k.phaiMieng - k.traiMieng, cm = k.duoiMieng - k.trenMieng;
  return svg(k.w + 80, k.h + 20, `<g transform="translate(${k.traiMieng} ${k.trenMieng})">${veMan('trai', rm / 2 + 2, cm)}<g transform="translate(${rm / 2 - 2} 0)">${veMan('trai', rm / 2 + 2, cm)}</g>${veMan('tren', rm, k.man)}</g>${veKhungSanKhau(k)}${them}`, `-40 -10 ${k.w + 80} ${k.h + 20}`);
}
export { svg, pha, sang, toi };
