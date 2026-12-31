// Vai ham ve SVG dung chung cho linh thu, hoa Tet va hop qua. Moi ham tra ve chuoi SVG.
export const VANG = '#efbf5a', VANG_SANG = '#fbe7a8', VANG_DAM = '#a86a1c', NET = '#2a0d0b';

const so = (h) => [1, 3, 5].map((i) => parseInt(h.slice(i, i + 2), 16));

/** Pha hai mau #rrggbb; t = 0 la mau dau, 1 la mau sau. */
export const pha = (a, b, t) => {
  const [x, y] = [so(a), so(b)];
  return '#' + x.map((v, i) => Math.round(v + (y[i] - v) * t).toString(16).padStart(2, '0')).join('');
};
export const toi = (m, t = 0.3) => pha(m, '#1c0707', t);
export const sang = (m, t = 0.3) => pha(m, '#fff4dc', t);

export const to = (d, mau, them = '') => `<path d="${d}" fill="${mau}" ${them}/>`;
export const net = (d, mau = NET, day = 3, them = '') =>
  `<path d="${d}" fill="none" stroke="${mau}" stroke-width="${day}" stroke-linecap="round" stroke-linejoin="round" ${them}/>`;
export const tron = (x, y, r, mau, them = '') => `<circle cx="${x}" cy="${y}" r="${r}" fill="${mau}" ${them}/>`;
export const bau = (x, y, rx, ry, mau, them = '') => `<ellipse cx="${x}" cy="${y}" rx="${rx}" ry="${ry}" fill="${mau}" ${them}/>`;
export const nhom = (trong, them = '') => `<g ${them}>${trong}</g>`;

/** Ve mot ben (x duong) roi soi guong sang ben kia. */
export const guong = (s) => `${s}<g transform="scale(-1 1)">${s}</g>`;

/** Chuyen mau doc hoac cheo, theo khung cua hinh. */
export const doc = (id, a, b, x2 = 0, y2 = 1) =>
  `<linearGradient id="${id}" x1="0" y1="0" x2="${x2}" y2="${y2}"><stop offset="0" stop-color="${a}"/><stop offset="1" stop-color="${b}"/></linearGradient>`;

/** Mot khoi: nen, cac mang bong va hoa van bi cat theo hinh, roi vien. */
export const khoi = (id, d, mau, trong = '', vien = NET, day = 3) =>
  `<clipPath id="${id}"><path d="${d}"/></clipPath>${to(d, mau)}${trong && `<g clip-path="url(#${id})">${trong}</g>`}${vien ? net(d, vien, day) : ''}`;

/** Hoa nam canh (mai, dao): canh tron, nhuy vang. */
export function hoa(x, y, r, mau, { nhuy = '#c4531f', tim = '#ffe9a3', xoay = 0, day = 0 } = {}) {
  let s = '';
  for (let i = 0; i < 5; i++) {
    s += `<ellipse cx="0" cy="${-r * 0.56}" rx="${r * 0.42}" ry="${r * 0.48}" fill="${mau}" ${day ? `stroke="${toi(mau, 0.25)}" stroke-width="${day}"` : ''} transform="rotate(${i * 72})"/>`;
  }
  for (let i = 0; i < 5; i++) {
    s += `<path d="M0,0 L0,${-r * 0.42}" stroke="${nhuy}" stroke-width="${Math.max(0.6, r * 0.06)}" transform="rotate(${i * 72 + 36})"/><circle cx="0" cy="${-r * 0.44}" r="${r * 0.075}" fill="${nhuy}" transform="rotate(${i * 72 + 36})"/>`;
  }
  return `<g transform="translate(${x} ${y}) rotate(${xoay})">${s}<circle r="${r * 0.17}" fill="${tim}"/></g>`;
}

let lanChen = 0;
/** Moi lan chen SVG vao trang can ma rieng: neu trung ma voi hinh dang an (display:none) thi trinh duyet bo mat chuyen mau va khung cat. */
export const maRieng = (svg) => { const n = ++lanChen; return svg.replace(/(id="|url\(#)([\w-]+)/g, `$1$2_${n}`); };
