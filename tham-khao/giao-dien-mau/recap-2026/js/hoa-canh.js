// Nhanh mai, nhanh dao, con dau hoa va canh hoa tung bay, dung cho the san pham ngay Tet, hop qua va trang bia.
import { hoa, net, to, tron } from './net-ve.js';

const MAU = { dao: ['#ff86a2', '#ffc4d1', '#fff0f3'], mai: ['#ffb800', '#ffd23f', '#ffe88a'] }, NHUY = { dao: ['#c92f58', '#ffd76b'], mai: ['#d9641a', '#ff8a2a'] };
const bong = (x, y, r, loai, i) => `<g transform="translate(${x} ${y})"><g class="bong" style="--i:${i}">${hoa(0, 0, r, MAU[loai][i % 3], { nhuy: NHUY[loai][0], tim: NHUY[loai][1], xoay: i * 37 })}</g></g>`;
const la = (x, y, a, k = 1) => to('M0,0 C9,-8 9,-24 0,-32 C-9,-24 -9,-8 0,0Z', '#86b83e', `transform="translate(${x} ${y}) rotate(${a}) scale(${k})"`);
const HOA = [[270, 26, 20], [232, 50, 23], [170, 64, 25], [120, 70, 22], [50, 98, 21], [196, 122, 20], [118, 144, 19], [66, 30, 17], [206, 90, 14], [142, 106, 15], [88, 80, 15], [252, 64, 13], [150, 38, 13]];
/** Nhanh hoa vuon tu goc tren ben phai. Moi bong nam trong mot <g class="bong"> de no lan luot. Khung 300 x 190. */
export function veNhanh(loai) {
  const dao = loai === 'dao';
  const nu = [[30, 116], [178, 146], [100, 166], [46, 14], [222, 112], [22, 84], [130, 20]];
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-6 -10 312 200" class="nhanh" aria-hidden="true">${net('M306,16 C250,30 210,60 170,66 C130,72 96,62 34,110', '#7a4c33', 9)}${net('M240,42 C222,70 214,96 182,142 M172,66 C160,96 132,112 104,160 M122,68 C104,50 84,46 48,18 M214,54 C196,36 164,30 134,22 M70,86 C54,84 40,84 26,86', '#7a4c33', 5)}${net('M300,14 C250,26 214,54 172,61', '#a9754f', 3)}`
    + nu.map(([x, y]) => tron(x, y, 6.5, dao ? '#ff6f90' : '#ffc21a') + tron(x + 1.5, y + 3, 3.4, dao ? '#8fbf5a' : '#8dbb3c')).join('')
    + (dao ? '' : [[186, 40, 40], [100, 96, 200], [246, 78, 130], [160, 128, 160]].map(([x, y, a]) => la(x, y, a)).join(''))
    + HOA.map(([x, y, r], i) => bong(x, y, r, loai, i)).join('') + '</svg>';
}
/** Chum hoa mai lan hoa dao nam o goc duoi the. */
export const veChum = () => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 140 112" class="nhanh" aria-hidden="true">${la(42, 74, -58, 1.1) + la(96, 60, 58, 1.1) + la(66, 48, -8) + la(24, 92, -96, 0.9)}${[[106, 84, 23, 'mai'], [34, 86, 19, 'dao'], [72, 74, 27, 'dao'], [58, 98, 14, 'mai'], [92, 50, 13, 'mai'], [122, 54, 11, 'dao'], [12, 102, 9, 'mai']].map(([x, y, r, l], i) => bong(x, y, r, l, i)).join('')}</svg>`;
/** Con dau giam gia hinh bong mai nam canh. */
export function veDau(chu) {
  const c = Array.from({ length: 5 }, (_, i) => `<circle cx="0" cy="-27" r="25" transform="rotate(${i * 72})"/>`).join('');
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-56 -56 112 112" class="con-dau" aria-hidden="true"><g fill="#fff">${c.replaceAll('r="25"', 'r="28"')}</g><g fill="#cf2f5b">${c}<circle r="24"/></g><circle r="35" fill="none" stroke="#ffd56b" stroke-width="2.4" stroke-dasharray="2 5" stroke-linecap="round"/><text y="3" text-anchor="middle" class="con-dau__nho">Giảm</text><text y="22" text-anchor="middle" class="con-dau__to">${chu}</text></svg>`;
}
/** Hop qua buoc no. mau: [nap, than, no]. */
export function veHop([nap, than, no], id) {
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 220 230" class="hop" aria-hidden="true"><defs><linearGradient id="${id}" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity=".32"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#143b57" stop-opacity=".18"/></linearGradient></defs>
  <ellipse cx="110" cy="214" rx="92" ry="12" fill="#143b57" opacity=".16"/>
  <g class="hop__than"><path d="M30,104 H190 V200 Q190,212 178,212 H42 Q30,212 30,200Z" fill="${than}"/>${[[58, 136], [58, 184], [162, 136], [162, 184]].map(([x, y], i) => hoa(x, y, 15, '#fff6df', { xoay: i * 30, nhuy: nap, tim: '#ffd76b' })).join('')}<path d="M92,104 H128 V212 H92Z" fill="${no}"/><path d="M30,104 H190 V200 Q190,212 178,212 H42 Q30,212 30,200Z" fill="url(#${id})"/></g>
  <g class="hop__nap"><path d="M20,74 Q20,66 28,66 H192 Q200,66 200,74 V106 H20Z" fill="${nap}"/><path d="M90,66 H130 V106 H90Z" fill="${no}"/><path d="M20,74 Q20,66 28,66 H192 Q200,66 200,74 V106 H20Z" fill="url(#${id})"/>
  <path d="M110,62 C84,10 36,14 44,44 C50,66 90,68 110,64Z M110,62 C136,10 184,14 176,44 C170,66 130,68 110,64Z" fill="${no}"/><path d="M104,58 C88,32 62,28 62,42 C64,54 88,60 104,58Z M116,58 C132,32 158,28 158,42 C156,54 132,60 116,58Z" fill="#143b57" opacity=".16"/><rect x="94" y="44" width="32" height="28" rx="10" fill="${no}"/><rect x="94" y="44" width="32" height="28" rx="10" fill="#fff" opacity=".28"/></g></svg>`;
}

/** Tung canh hoa quanh mot diem tren man hinh roi tu don. */
export function tungCanh(x, y, { so = 26, rong = 220 } = {}) {
  const lop = document.createElement('div'); lop.className = 'canh-bay'; lop.setAttribute('aria-hidden', 'true');
  for (let i = 0; i < so; i++) {
    const c = document.createElement('i'), a = Math.random() * 6.283, r = rong * (0.35 + Math.random() * 0.65), mai = i % 2, s = 9 + Math.random() * 11, dx = Math.cos(a) * r, dy = Math.sin(a) * r * 0.8 - 60;
    c.style.cssText = `left:${x}px;top:${y}px;width:${s}px;height:${s}px;background:${mai ? 'linear-gradient(#ffd83d,#ffb000)' : 'linear-gradient(#ffd3de,#ff86a2)'}`; lop.append(c);
    c.animate([{ transform: 'translate(-50%,-50%) scale(.3)', opacity: 0 }, { transform: `translate(${dx * 0.7}px,${dy}px) rotate(${Math.random() * 300}deg) rotateX(40deg)`, opacity: 1, offset: 0.34, easing: 'ease-in' }, { transform: `translate(${dx}px,${dy + 260 + Math.random() * 160}px) rotate(${Math.random() * 800}deg) rotateX(${Math.random() * 500}deg)`, opacity: 0 }], { duration: 2200 + Math.random() * 1300, easing: 'cubic-bezier(.15,.7,.4,1)', fill: 'both' });
  }
  document.body.append(lop); setTimeout(() => lop.remove(), 3700);
}
