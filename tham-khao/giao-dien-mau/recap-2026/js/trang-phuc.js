// Manh ghep trang phuc: than ao, tay ao, chan, mu, do cam. He toa do: x = 0 la giua nguoi, vai o y = 335, chan o y = 660.
import { NET, VANG, VANG_DAM, VANG_SANG, bau, doc, guong, hoa, khoi, net, nhom, pha, sang, to, toi, tron } from './net-ve.js';

/* ---------- hoa van ---------- */
export const CHU_THO = (x, y, r, mau) => nhom(
  `<circle r="22" fill="none" stroke="${mau}" stroke-width="2.6"/><path d="M-13,-13 H13 M-13,-13 V-6 M13,-13 V-6 M0,-17 V17 M-15,-3 H15 M-13,4 V13 H-6 V6 M13,4 V13 H6 V6" fill="none" stroke="${mau}" stroke-width="2.6"/>`,
  `transform="translate(${x} ${y}) scale(${r / 22})"`);
export const MAY = (x, y, k, mau) => nhom(
  `<path d="M-24,8 C-36,6 -34,-10 -22,-9 C-22,-22 -4,-24 0,-12 C6,-22 24,-18 21,-5 C33,-6 34,9 23,9 Z M-20,3 c-6,-2 -3,-9 2,-6 M0,-2 c-6,-3 -2,-10 4,-6 M19,3 c-5,-2 -2,-8 2,-6" fill="none" stroke="${mau}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>`,
  `transform="translate(${x} ${y}) scale(${k})"`);
const RAI = [[-58, 392], [58, 392], [-30, 452], [30, 452], [-78, 494], [78, 494], [0, 520], [-52, 560], [52, 560]];
const rai = (ve) => RAI.map(([x, y], i) => ve(x, y, i)).join('');

export const HOA_VAN = {
  tho: (m) => rai((x, y) => CHU_THO(x, y, 17, m)),
  may: (m) => rai((x, y, i) => MAY(x, y, i % 2 ? 0.62 : 0.74, m)),
  mai: (m) => rai((x, y, i) => hoa(x, y, i % 2 ? 13 : 16, m, { xoay: i * 31 })),
  sen: (m) => rai((x, y) => nhom(`<path d="M0,12 C-10,6 -12,-6 -8,-14 C-2,-10 0,-4 0,2 C0,-4 2,-10 8,-14 C12,-6 10,6 0,12 M0,12 C-18,12 -24,2 -24,-4 C-16,-4 -10,0 -7,6 M0,12 C18,12 24,2 24,-4 C16,-4 10,0 7,6" fill="none" stroke="${m}" stroke-width="2.2" stroke-linejoin="round"/>`, `transform="translate(${x} ${y})"`)),
  cham: (m) => Array.from({ length: 60 }, (_, i) => tron(-112 + (i % 10) * 25 + (Math.floor(i / 10) % 2) * 12, 372 + Math.floor(i / 10) * 40, 3, m)).join(''),
  // Thuy ba: cac dai mau luon o gau ao vua chua.
  thuyBa: () => ['#1f5c74', '#e8b04a', '#b3261e', '#f3e2b8', '#1f7a63'].map((m, i) => net(`M-140,${604 - i * 13} Q-105,${572 - i * 13} -70,${604 - i * 13} T0,${604 - i * 13} T70,${604 - i * 13} T140,${604 - i * 13}`, m, 13)).join('') + net('M-140,540 Q-105,508 -70,540 T0,540 T70,540 T140,540', VANG, 3),
};

/* ---------- chan ---------- */
const giay = (mau) => guong(khoiGon('M10,644 C10,632 26,628 46,630 C66,632 84,640 92,652 C95,664 72,670 48,670 L18,670 C8,670 7,656 10,644Z', mau) + net('M12,661 H90', VANG, 3));
const khoiGon = (d, mau, day = 3) => to(d, mau, `stroke="${NET}" stroke-width="${day}" stroke-linejoin="round"`);

export const CHAN = {
  quan: (quan, hai) => khoiGon('M-74,570 L-80,646 Q-44,658 -7,650 L-2,596 L2,596 L7,650 Q44,658 80,646 L74,570Z', quan) + net('M-40,604 q-4,22 -2,42 M40,604 q4,22 2,42', toi(quan, 0.3), 2.4) + giay(hai),
  lua: (quan, hai) => guong(khoiGon('M18,652 C22,644 46,644 62,652 C68,664 56,670 40,670 C24,670 14,664 18,652Z', hai))
    + khoiGon('M-62,470 C-80,540 -104,610 -118,650 Q-62,668 -6,658 L0,560 L6,658 Q62,668 118,650 C104,610 80,540 62,470Z', quan) + guong(net('M84,560 C90,596 96,626 98,652 M66,560 C70,600 72,632 72,656', toi(quan, 0.22), 2.4)),
  guoc: (quan, hai) => khoiGon('M-70,500 L-84,644 Q-46,656 -8,648 L-2,560 L2,560 L8,648 Q46,656 84,644 L70,500Z', quan) + net('M-44,540 q-6,52 -4,104 M44,540 q6,52 4,104', sang(quan, 0.3), 3, 'opacity=".5"') + guong(khoiGon('M14,652 H82 V664 Q80,672 70,672 H26 Q14,672 14,664Z', hai)),
  xaCap: (quan, quan2, hai) => khoiGon('M-74,560 C-84,590 -80,606 -66,614 L-62,646 H-14 L-4,592 H4 L14,646 H62 L66,614 C80,606 84,590 74,560Z', quan) + guong(khoiGon('M18,608 L16,648 H62 L66,608Z', quan2) + net('M18,618 l46,8 M18,630 l46,8', toi(quan2, 0.35), 2.6)) + giay(hai),
  dat: (quan, chan) => guong(khoiGon('M16,596 L18,652 C14,664 20,670 34,670 H62 C74,670 76,660 66,652 L60,596Z', chan) + net('M34,670 v-10 M48,670 v-10', NET, 2.4)) + khoiGon('M-76,540 L-76,602 Q-42,614 -6,604 L-2,576 L2,576 L6,604 Q42,614 76,602 L76,540Z', quan),
  ung: (quan, ung) => khoiGon('M-74,556 L-70,620 H-8 L-2,590 L2,590 L8,620 H70 L74,556Z', quan) + guong(khoiGon('M10,600 L10,650 C8,664 16,670 30,670 H74 C94,670 92,654 74,648 L70,600Z', ung) + net('M11,612 H70', VANG, 5) + net('M12,661 H86', VANG, 3)),
  vay: (vay, hai) => guong(khoiGon('M18,656 C22,648 46,648 62,656 C66,668 54,672 40,672 C24,672 14,668 18,656Z', hai)) + khoiGon('M-60,430 C-76,510 -98,586 -110,646 Q0,672 110,646 C98,586 76,510 60,430Z', vay) + net('M-60,520 C-70,570 -76,620 -80,652 M-24,520 C-28,570 -30,624 -30,660 M24,520 C28,570 30,624 30,660 M60,520 C70,570 76,620 80,652', sang(vay, 0.25), 2.6, 'opacity=".55"'),
  duoi: (id, l) => {
    const bung = (y, rx) => net(`M${-rx * 0.62},${y + 6} Q0,${y + 24} ${rx * 0.62},${y + 6}`, '#f7e9ae', 9) + guong(net(`M${rx * 0.5},${y - 12} q10,9 20,0 q10,9 18,-3`, sang(l, 0.45), 2.6, 'opacity=".7"'));
    return net('M104,640 C158,646 184,606 162,574 C150,558 132,570 142,586', NET, 23) + net('M104,640 C158,646 184,606 162,574 C150,558 132,570 142,586', l, 17)
      + khoi(`${id}-d1`, 'M-136,634 C-136,598 -72,584 0,584 C72,584 136,598 136,634 C136,664 66,676 0,676 C-66,676 -136,664 -136,634Z', toi(l, 0.18), bung(640, 136))
      + khoi(`${id}-d2`, 'M-104,602 C-104,572 -56,560 0,560 C56,560 104,572 104,602 C104,626 52,638 0,638 C-52,638 -104,626 -104,602Z', l, bung(606, 104));
  },
};

/* ---------- than ao ---------- */
const DANG = {
  nam: 'M-24,320 C-54,322 -80,332 -88,354 C-94,420 -104,510 -122,596 Q-60,620 0,620 Q60,620 122,596 C104,510 94,420 88,354 C80,332 54,322 24,320Z',
  nu: 'M-20,320 C-46,322 -68,332 -76,352 C-80,384 -62,412 -60,440 C-66,490 -80,560 -90,626 Q-44,644 0,644 Q44,644 90,626 C80,560 66,490 60,440 C62,412 80,384 76,352 C68,332 46,322 20,320Z',
  ngan: 'M-24,320 C-54,322 -78,332 -86,354 C-88,410 -88,460 -98,520 Q-48,536 0,536 Q48,536 98,520 C88,460 88,410 86,354 C78,332 54,322 24,320Z',
  goi: 'M-24,320 C-54,322 -80,332 -88,354 C-92,410 -96,480 -108,560 Q-54,580 0,580 Q54,580 108,560 C96,480 92,410 88,354 C80,332 54,322 24,320Z',
};
const GAU = {
  nam: 'M-130,570 Q-60,598 0,598 Q60,598 130,570 L130,630 H-130Z', nu: 'M-100,606 Q-44,624 0,624 Q44,624 100,606 L100,650 H-100Z',
  ngan: 'M-110,504 Q-48,520 0,520 Q48,520 110,504 L110,544 H-110Z', goi: 'M-120,536 Q-54,556 0,556 Q54,556 120,536 L120,590 H-120Z',
};

/** Than ao co mang bong hai ben va bong tay ao; "ho" la duong vat: cheo (ngu than, cai ben phai nguoi mac), giua, tron. */
export function thanAo(id, dang, mau, { vien, van = '', ho = 'cheo', trong = '', nut = VANG } = {}) {
  const d = DANG[dang];
  const duong = {
    cheo: net('M-2,326 C-10,354 -44,366 -82,372', vien ?? toi(mau, 0.4), 5) + [[-8, 342], [-34, 361], [-64, 369]].map(([x, y]) => tron(x, y, 4.2, nut, `stroke="${NET}" stroke-width="1.2"`)).join(''),
    giua: net('M0,322 V640', vien ?? toi(mau, 0.4), 5) + [350, 382, 414, 446, 478].map((y) => tron(0, y, 4.4, nut, `stroke="${NET}" stroke-width="1.2"`)).join(''),
    tron: '', khong: '',
  }[ho];
  return `<defs>${doc(`${id}-g`, sang(mau, 0.12), toi(mau, 0.26))}</defs>`
    + khoi(`${id}-a`, d, `url(#${id}-g)`,
      van
      + to('M-140,320 L-52,320 C-70,420 -72,520 -84,640 L-140,640Z', '#1c0707', 'opacity=".22"')
      + to('M140,320 L74,320 C78,420 84,520 100,640 L140,640Z', '#1c0707', 'opacity=".16"')
      + net('M-30,500 C-36,540 -40,580 -42,612 M34,500 C40,540 46,580 48,612', toi(mau, 0.42), 2.6, 'opacity=".55"')
      + (vien ? to(GAU[dang], vien) + net(GAU[dang].split(' L')[0], VANG, 2.6) : '')
      + trong + duong
      + to('M-120,392 C-80,470 -40,512 0,512 C40,512 80,470 120,392 L120,360 H-120Z', '#1c0707', 'opacity=".2"'));
}

export const coDung = (mau) => to('M-31,304 C-24,322 24,322 31,304 L31,326 C18,342 -18,342 -31,326Z', mau, `stroke="${NET}" stroke-width="2.6"`) + net('M0,322 V336', toi(mau, 0.4), 2);
export const kieng = () => net('M-38,322 C-34,362 34,362 38,322', VANG_DAM, 8) + net('M-38,322 C-34,362 34,362 38,322', VANG_SANG, 4.4);

/* ---------- tay ao ---------- */
const ban = (x, y, l, xoay = 0) => nhom(bau(0, 0, 17, 14.5, l, `stroke="${NET}" stroke-width="2.6"`) + net('M5,-8 q7,3 8,8 M1,-10 q8,6 8,14', toi(l, 0.4), 1.8, 'opacity=".7"'), `transform="translate(${x} ${y}) rotate(${xoay})"`);
export const hai = (l, x = 18, y = 454) => ban(-x, y, l, 200) + ban(x, y, l, -20);

const THUNG = 'M72,336 C104,346 134,392 136,438 C138,484 130,518 114,546 L28,492 C22,476 22,458 28,444 C50,430 62,404 62,374Z';
/** Tay thung (le phuc): hai tay chap truoc bung. */
export function tayThung(id, mau, lot, l, { van = '' } = {}) {
  const mot = (k) => khoi(`${id}-tt${k}`, THUNG, `url(#${id}-gt)`,
    van + to('M28,444 L28,492 L114,546 L140,560 L140,470 C100,500 60,480 28,444Z', '#1c0707', 'opacity=".14"')
    + to('M114,546 L28,492 C24,482 23,474 23,466 L122,526Z', lot) + net('M23,466 L122,526', VANG, 2.4)
    + net('M112,392 C116,432 110,468 92,500 M88,404 C92,432 84,456 66,474', toi(mau, 0.42), 2.6, 'opacity=".6"'));
  return `<defs>${doc(`${id}-gt`, sang(mau, 0.2), toi(mau, 0.12))}</defs>${bau(0, 470, 30, 22, toi(lot, 0.55))}<g transform="scale(-1 1)">${mot(1)}</g>${mot(2)}` + ban(-11, 462, l, 200) + ban(12, 458, l, -20);
}
const CHEN = 'M70,354 C98,386 104,418 88,440 C74,456 50,460 32,459';
/** Tay chen: ong tay hep; hai tay dua ra truoc de cam do. */
export function tayChen(mau, lot, { x = 32, ong = 40 } = {}) {
  const mot = net(CHEN, NET, ong + 6) + net(CHEN, mau, ong) + net('M78,372 C98,398 98,420 84,436', toi(mau, 0.35), 3, 'opacity=".6"') + net('M86,366 C108,396 110,418 98,438', sang(mau, 0.35), 3, 'opacity=".55"')
    + `<path d="M47,459 L32,459" stroke="${NET}" stroke-width="${ong + 6}"/><path d="M45,459 L34,459" stroke="${lot}" stroke-width="${ong}"/>` + noiVai(mau);
  return guong(mot);
}
const noiVai = (mau) => to('M46,336 C62,331 80,338 88,350 L74,398 C70,374 60,350 46,336Z', mau);
/** Mot tay cam can o ben phai man hinh (x = 118), tay kia dat truoc bung. */
export function tayGay(mau, lot, l, { ong = 40 } = {}) {
  const c = 'M72,354 C98,376 116,404 118,436';
  return `<g transform="scale(-1 1)">${net(CHEN, NET, ong + 6)}${net(CHEN, mau, ong)}${net('M86,366 C108,396 110,418 98,438', sang(mau, 0.35), 3, 'opacity=".55"')}<path d="M47,459 L32,459" stroke="${NET}" stroke-width="${ong + 6}"/><path d="M45,459 L34,459" stroke="${lot}" stroke-width="${ong}"/>${noiVai(mau)}</g>${ban(-18, 459, l, 200)}`
    + net(c, NET, ong + 6) + net(c, mau, ong) + net('M92,364 C112,388 126,410 130,432', sang(mau, 0.35), 3, 'opacity=".55"') + `<path d="M118,424 L118,438" stroke="${NET}" stroke-width="${ong + 6}"/><path d="M118,426 L118,436" stroke="${lot}" stroke-width="${ong}"/>` + noiVai(mau);
}
/** Mot tay dat truoc bung, ben trai man hinh. */
export const tayBung = (mau, lot, l, ong = 46) => `<g transform="scale(-1 1)">${net(CHEN, NET, ong + 6)}${net(CHEN, mau, ong)}${net('M86,366 C108,396 110,418 98,438', sang(mau, 0.35), 3, 'opacity=".55"')}<path d="M47,459 L32,459" stroke="${NET}" stroke-width="${ong + 6}"/><path d="M45,459 L34,459" stroke="${lot}" stroke-width="${ong}"/>${noiVai(mau)}</g>${ban(-18, 459, l, 200)}`;
/** Tay ao rong dua ra phia giua san khau; vai o (0,0), ban tay o (118,0). Xoay ca nhom quanh vai de ha hoac nang. */
export function tayDua(id, mau, lot, l, soc = '') {
  return `<g class="tay-dua"><defs>${doc(`${id}-td`, sang(mau, 0.2), toi(mau, 0.16))}</defs>${ban(116, 0, l, -8)}${khoi(`${id}-tdk`, 'M-20,-16 C14,-28 62,-24 98,-18 C104,16 98,66 78,104 C44,96 8,66 -14,34 C-22,18 -26,-2 -20,-16Z', `url(#${id}-td)`, soc + to('M98,-18 C104,16 98,66 78,104 L64,99 C84,62 90,16 84,-20Z', lot) + net('M84,-20 C90,16 84,62 64,99', VANG, 2.6) + net('M2,6 C24,34 44,58 62,76 M20,-8 C42,14 60,32 74,44', toi(mau, 0.42), 2.6, 'opacity=".55"'))}</g>`;
}
export const banGay = (l) => ban(118, 454, l, -80);

/* ---------- mu, khan ---------- */
export const MU = {
  khanDong: (mau) => khoiGon('M-74,-38 C-72,-92 -38,-116 0,-116 C38,-116 72,-92 74,-38 C48,-62 24,-70 0,-70 C-24,-70 -48,-62 -74,-38Z', mau)
    + net('M-66,-54 C-46,-80 -22,-88 0,-88 C22,-88 46,-80 66,-54 M-56,-74 C-38,-94 -18,-100 0,-100 C18,-100 38,-94 56,-74', sang(mau, 0.34), 3) + net('M-22,-72 L0,-108 L22,-72', sang(mau, 0.34), 3) + net('M-74,-38 C-48,-62 -24,-70 0,-70 C24,-70 48,-62 74,-38', VANG, 3),
  man: (mau, ngoc = '#e33a2c') => khoiGon('M-98,-22 C-108,-104 -58,-150 0,-150 C58,-150 108,-104 98,-22 C78,-66 42,-82 0,-82 C-42,-82 -78,-66 -98,-22Z', mau)
    + net('M-96,-46 C-92,-104 -50,-134 0,-134 C50,-134 92,-104 96,-46 M-92,-52 C-84,-94 -46,-116 0,-116 C46,-116 84,-94 92,-52 M-88,-52 C-72,-86 -40,-99 0,-99 C40,-99 72,-86 88,-52', VANG, 3.4)
    + [-64, -34, 0, 34, 64].map((x) => { const y = -116 + Math.abs(x) * 0.34; return tron(x, y, x ? 6 : 9, VANG_SANG, `stroke="${VANG_DAM}" stroke-width="2"`) + tron(x, y, x ? 3 : 5, ngoc); }).join(''),
  canhChuon: () => khoiGon('M-34,-88 L-30,-142 Q0,-156 30,-142 L34,-88Z', '#241620') + guong(to('M56,-72 C96,-100 168,-104 186,-86 C178,-62 104,-54 58,-54Z', '#2c1c28', `stroke="${VANG}" stroke-width="3.4"`) + net('M66,-66 C104,-80 144,-86 172,-84', VANG, 2, 'opacity=".7"'))
    + khoiGon('M-70,-40 C-72,-86 -44,-106 0,-106 C44,-106 72,-86 70,-40 C44,-62 22,-68 0,-68 C-22,-68 -44,-62 -70,-40Z', '#241620') + net('M-70,-40 C-44,-62 -22,-68 0,-68 C22,-68 44,-62 70,-40', VANG, 4.4) + net('M-24,-132 H24', VANG, 3)
    + hoa(0, -92, 15, VANG_SANG, { nhuy: '#b3261e', tim: '#e33a2c' }) + guong(tron(34, -84, 5, VANG)),
  mienVua: () => guong(to('M30,-96 C40,-132 66,-160 92,-164 C100,-140 86,-108 58,-84Z', '#2a1a12', `stroke="${VANG}" stroke-width="4"`) + net('M46,-98 C56,-124 70,-142 86,-152', VANG, 2.4, 'opacity=".8"'))
    + khoiGon('M-44,-84 C-48,-128 -28,-148 0,-148 C28,-148 48,-128 44,-84Z', '#2a1a12') + net('M-40,-112 C-24,-124 24,-124 40,-112', VANG, 4)
    + khoiGon('M-76,-34 C-78,-84 -46,-108 0,-108 C46,-108 78,-84 76,-34 C48,-60 24,-67 0,-67 C-24,-67 -48,-60 -76,-34Z', '#2a1a12') + net('M-76,-34 C-48,-60 -24,-67 0,-67 C24,-67 48,-60 76,-34', VANG, 7)
    + guong(net('M12,-78 C24,-96 44,-92 46,-80 C48,-70 36,-68 36,-76', VANG, 4.4) + tron(58, -72, 4.4, VANG_SANG)) + to('M0,-142 C12,-126 14,-112 0,-100 C-14,-112 -12,-126 0,-142Z', VANG, `stroke="${VANG_DAM}" stroke-width="2"`)
    + tron(0, -84, 13, VANG, `stroke="${VANG_DAM}" stroke-width="2.6"`) + tron(0, -84, 8, '#d8301f') + tron(-3, -87, 2.6, '#ffd6c8'),
  tru: (mau, tua) => net('M0,-128 V-172', VANG_DAM, 8) + to('M-20,-162 C-14,-186 14,-186 20,-162 C10,-150 -10,-150 -20,-162Z', tua, `stroke="${NET}" stroke-width="2.4"`)
    + khoiGon('M-82,-28 C-88,-92 -48,-130 0,-130 C48,-130 88,-92 82,-28 C54,-54 26,-62 0,-62 C-26,-62 -54,-54 -82,-28Z', mau) + net('M-82,-28 C-54,-54 -26,-62 0,-62 C26,-62 54,-54 82,-28', VANG, 9) + net('M-82,-28 C-54,-54 -26,-62 0,-62 C26,-62 54,-54 82,-28', VANG_DAM, 2)
    + net('M0,-66 V-128 M-40,-60 C-44,-90 -30,-116 -14,-126 M40,-60 C44,-90 30,-116 14,-126', VANG, 3.4) + tron(0, -86, 13, VANG, `stroke="${VANG_DAM}" stroke-width="3"`) + tron(0, -86, 6.5, '#c4261c'),
  nonLa: () => bau(0, -20, 142, 138, '#e8cf96', `stroke="${NET}" stroke-width="3"`) + [118, 94, 70, 46].map((r) => `<circle cx="0" cy="-22" r="${r}" fill="none" stroke="#b98f49" stroke-width="2.4" opacity=".75"/>`).join('')
    + Array.from({ length: 24 }, (_, i) => net(`M0,-22 L${(136 * Math.cos((i * Math.PI) / 12)).toFixed(1)},${(-20 + 132 * Math.sin((i * Math.PI) / 12)).toFixed(1)}`, '#c79f58', 1.4, 'opacity=".55"')).join('') + net('M-100,60 C-60,140 60,140 100,60', '#d9546a', 7),
  khanRiu: (mau) => to('M52,-78 C74,-104 98,-112 112,-104 C106,-88 88,-76 66,-66Z M56,-74 C82,-80 104,-74 114,-60 C98,-52 78,-54 60,-62Z', mau, `stroke="${NET}" stroke-width="2.8"`)
    + khoiGon('M-78,-34 C-74,-74 -40,-94 0,-94 C40,-94 74,-74 78,-34 C50,-56 26,-64 0,-64 C-26,-64 -50,-56 -78,-34Z', mau) + net('M-70,-50 C-46,-72 -22,-80 0,-80 C22,-80 46,-72 70,-50', toi(mau, 0.35), 3),
  khanDo: (mau, vien) => to('M60,-58 C92,-62 120,-50 132,-22 C112,-22 86,-32 62,-44Z M58,-52 C80,-44 96,-22 98,2 C82,-6 64,-26 54,-42Z', mau, `stroke="${NET}" stroke-width="2.8"`)
    + khoiGon('M-80,-34 C-76,-70 -40,-88 0,-88 C40,-88 76,-70 80,-34 C52,-54 26,-61 0,-61 C-26,-61 -52,-54 -80,-34Z', mau) + net('M-80,-34 C-52,-54 -26,-61 0,-61 C26,-61 52,-54 80,-34 M-77,-52 C-50,-74 -26,-81 0,-81 C26,-81 50,-74 77,-52', vien, 4),
  moQua: (mau) => khoiGon('M0,-132 C52,-122 104,-74 110,-4 C112,40 92,78 62,100 L40,84 C74,60 86,28 82,-8 C76,-48 40,-66 0,-78 C-40,-66 -76,-48 -82,-8 C-86,28 -74,60 -40,84 L-62,100 C-92,78 -112,40 -110,-4 C-104,-74 -52,-122 0,-132Z', mau) + net('M0,-118 C46,-108 90,-66 96,-6 C98,32 84,64 60,86 M0,-118 C-46,-108 -90,-66 -96,-6 C-98,32 -84,64 -60,86', sang(mau, 0.3), 2.6, 'opacity=".6"'),
  tri: (mau) => guong([[1, 0], [0.86, -16]].map(([k, a]) => nhom(net('M0,0 C10,-78 50,-116 128,-92', NET, 17) + net('M0,0 C10,-78 50,-116 128,-92', '#9a4d22', 12) + '<path d="M0,0 C10,-78 50,-116 128,-92" fill="none" stroke="#f4cf86" stroke-width="12" stroke-dasharray="4 11"/>' + net('M0,0 C10,-78 50,-116 128,-92', '#4a2110', 2.4) + tron(130, -91, 8, mau, `stroke="${NET}" stroke-width="2.4"`), `transform="translate(38 -104) rotate(${a}) scale(${k})"`)).join('')),
  tram: (mau) => hoa(-62, -62, 24, mau, { xoay: 12 }) + hoa(-88, -34, 17, sang(mau, 0.3), { xoay: 40 }) + tron(-40, -78, 5, VANG_SANG) + tron(-104, -56, 4.5, VANG_SANG),
};

/* ---------- do cam: ve quanh hai tay (0, 454) ---------- */
export const DO = {
  hot: () => khoiGon('M-15,356 Q0,344 15,356 L18,470 H-18Z', '#fbf1d6') + net('M-7,368 V460 M4,364 V460', '#dcc793', 2.4),
  sen: () => net('M-6,540 C-4,500 -2,470 0,420 M20,536 C16,500 26,470 34,430', '#3f7d3a', 6) + [[0, 384, 1], [40, 408, 0.72]].map(([x, y, k]) => nhom(
    ['-62', '-34', '0', '34', '62'].map((a, i) => to('M0,30 C-20,14 -18,-22 0,-42 C18,-22 20,14 0,30Z', i % 2 ? '#f7a8b8' : '#fbd0d6', `stroke="#c2556f" stroke-width="2" transform="rotate(${a} 0 26)"`)).join('') + to('M0,30 C-14,16 -13,-12 0,-28 C13,-12 14,16 0,30Z', '#fff0ee', 'stroke="#c2556f" stroke-width="2"'), `transform="translate(${x} ${y}) scale(${k})"`)).join(''),
  lua: () => nhom(net('M0,120 C-6,60 -12,10 -34,-60 M8,120 C6,50 2,0 -4,-74 M16,120 C18,50 20,0 28,-66 M22,120 C32,50 42,6 58,-46', '#d9a441', 6)
    + [[-34, -60, -18], [-4, -74, -4], [28, -66, 12], [58, -46, 28], [12, -40, 4], [-18, -30, -12]].map(([x, y, a]) => nhom([0, 1, 2, 3, 4, 5].map((i) => bau(-7, i * 12, 5.5, 9, i % 2 ? '#f6cf62' : '#eab542', 'transform="rotate(24)"') + bau(7, i * 12 + 5, 5.5, 9, '#f6cf62', 'transform="rotate(-24)"')).join(''), `transform="translate(${x} ${y}) rotate(${a})"`)).join('')
    + net('M-8,86 Q12,98 34,86', '#b3261e', 13), 'transform="translate(-6 400) rotate(6)"'),
  gio: () => khoiGon('M-62,452 H62 L48,516 Q0,530 -48,516Z', '#c98f45') + net('M-58,470 H58 M-54,488 H54 M-50,505 H50', '#8a5a24', 3) + net('M-40,454 l6,64 M-14,454 l2,70 M14,454 l-2,70 M40,454 l-6,64', '#8a5a24', 2.4)
    + [[-40, 436, 17], [-12, 426, 20], [18, 432, 18], [44, 440, 15], [2, 446, 13]].map(([x, y, r], i) => hoa(x, y, r, i % 2 ? '#ffd23f' : '#ffc21a', { xoay: i * 25, day: 1 })).join(''),
  an: () => khoiGon('M-58,470 C-60,500 60,500 58,470 L50,452 H-50Z', '#c4261c') + net('M-56,474 Q0,494 56,474', VANG, 3) + khoiGon('M-32,408 H32 V456 H-32Z', VANG) + net('M-22,418 H22 V446 H-22Z', VANG_DAM, 3) + khoiGon('M-18,408 C-20,388 -8,380 0,390 C8,380 20,388 18,408Z', VANG_SANG),
  ngoc: () => khoiGon('M-46,470 C-48,496 48,496 46,470 L38,454 H-38Z', '#8c2a4a') + net('M-44,474 Q0,492 44,474', VANG, 3) + tron(0, 424, 34, 'url(#ngoc-ngoc)', `stroke="${VANG_DAM}" stroke-width="3"`) + `<defs><radialGradient id="ngoc-ngoc" cx=".36" cy=".32" r=".8"><stop offset="0" stop-color="#fff"/><stop offset=".45" stop-color="#ffe9b8"/><stop offset="1" stop-color="#e79a4a"/></radialGradient></defs>`,
  thu: () => khoiGon('M-50,392 H50 V520 H-50Z', '#d2331f') + net('M-42,400 H42 V512 H-42Z', VANG, 2.4) + net('M-20,418 q20,-8 40,2 M-14,436 q14,6 30,-4 M2,416 q-6,26 -20,38 M-4,440 q14,14 26,14 M-22,472 q22,-10 44,0 M0,464 q-2,22 -14,34 M4,480 q8,12 20,14', '#ffe9a3', 5)
    + guong(to('M-60,380 H60 V394 H-60Z M-60,518 H60 V532 H-60Z', '#7a3f1c', `stroke="${NET}" stroke-width="2.4"`)),
  dan: () => net('M20,430 L150,300', NET, 17) + net('M20,430 L150,300', '#7a3f1c', 11) + net('M132,300 l22,20 M118,314 l22,20', VANG, 5) + tron(-14, 472, 56, '#e7b56a', `stroke="${NET}" stroke-width="3.4"`) + tron(-14, 472, 46, 'none', 'stroke="#a8692a" stroke-width="2.4"') + tron(4, 456, 11, '#4a2413') + net('M-34,494 l-14,-14', '#4a2413', 7) + net('M-38,490 L146,304 M-42,486 L142,300', '#fff3d0', 1.8),
  quat: (mau, van = VANG) => nhom(khoi('quat-x' + mau.slice(1), 'M0,40 L-104,-34 A128,128 0 0 1 104,-34Z', mau, Array.from({ length: 13 }, (_, i) => { const a = -Math.PI / 2 + (i - 6) * 0.158; return net(`M0,40 L${(140 * Math.cos(a)).toFixed(1)},${(40 + 140 * Math.sin(a)).toFixed(1)}`, toi(mau, 0.35), 2, 'opacity=".6"'); }).join('') + `<path d="M-92,-26 A113,113 0 0 1 92,-26" fill="none" stroke="${van}" stroke-width="5"/><path d="M-56,0 A68,68 0 0 1 56,0" fill="none" stroke="${van}" stroke-width="3"/>`)
    + [[-52, -34], [0, -58], [52, -34]].map(([x, y], i) => hoa(x, y, 15, '#fff0d6', { xoay: i * 20 })).join(''), 'transform="translate(0 432) scale(.9)"'),
  quatTron: (mau) => net('M0,470 V530', '#7a3f1c', 9) + net('M0,530 v22 M-5,534 v20 M5,534 v20', '#e33a2c', 3) + khoiGon('M0,470 C-54,468 -62,420 -44,390 C-26,366 26,366 44,390 C62,420 54,468 0,470Z', mau) + net('M0,462 C-44,458 -52,420 -36,396 C-20,376 20,376 36,396 C52,420 44,458 0,462Z', VANG, 2.6) + hoa(-8, 418, 20, '#ffd23f', { xoay: 10 }) + hoa(18, 436, 13, '#fbd0d6', { xoay: 40, nhuy: '#c2335a' }),
  canh: (kieu) => {
    const dao = kieu === 'dao';
    const h = (x, y, r, a) => hoa(x, y, r, dao ? (r > 15 ? '#f78fa7' : '#fbc0cb') : (r > 15 ? '#ffc21a' : '#ffdb57'), { xoay: a, nhuy: dao ? '#b3264a' : '#c4531f', day: 1 });
    return net('M6,560 C10,500 2,470 -4,430 C-10,392 -34,372 -58,352 M-2,440 C12,408 38,388 66,376 M-8,410 C-6,384 4,362 14,340 M30,398 C44,394 52,404 62,410', '#5a2f1c', 8)
      + h(-58, 352, 20, 0) + h(-34, 376, 16, 30) + h(66, 376, 20, 10) + h(38, 390, 15, 50) + h(14, 340, 19, 20) + h(0, 378, 17, 66) + h(62, 412, 13, 0) + h(-20, 402, 13, 12) + h(22, 420, 16, 33) + h(-74, 374, 12, 44)
      + [[-46, 334], [30, 326], [84, 392], [-88, 352]].map(([x, y]) => tron(x, y, 5.5, dao ? '#d9486a' : '#d9a21c')).join('')
      + (dao ? '' : [[-70, 336, -40], [50, 362, 30], [-6, 326, -10]].map(([x, y, a]) => to('M0,0 C8,-8 8,-22 0,-30 C-8,-22 -8,-8 0,0Z', '#7fae3a', `transform="translate(${x} ${y}) rotate(${a})"`)).join(''));
  },
  ngocQua: () => khoiGon('M-86,456 C-84,490 84,490 86,456Z', '#a3231c') + net('M-84,462 Q0,488 84,462', VANG, 4)
    + to('M-78,452 C-74,404 -46,380 -20,386 C-32,400 -36,424 -30,452Z M-56,452 C-50,410 -26,388 0,394 C-14,410 -16,430 -10,452Z', '#8fb83a', `stroke="${NET}" stroke-width="2.4"`)
    + tron(20, 414, 36, '#f4c534', `stroke="${NET}" stroke-width="2.6"`) + bau(10, 402, 12, 8, '#ffe58a') + net('M20,378 q2,-10 10,-12', '#4f7d2a', 5) + tron(62, 432, 22, '#ee7f2c', `stroke="${NET}" stroke-width="2.6"`) + to('M52,414 l10,6 l10,-6 l-4,10 h-12Z', '#4f7d2a') + tron(-16, 438, 17, '#d8243a', `stroke="${NET}" stroke-width="2.6"`) + tron(-21, 432, 4.5, '#ff9c9c'),
  banhChung: () => khoiGon('M-88,470 C-86,496 86,496 88,470Z', '#a3231c') + net('M-84,474 Q0,496 84,474', VANG, 4) + [[-40, 430, -4], [40, 430, 4], [0, 380, 0]].map(([x, y, a]) => nhom(khoiGon('M-36,-34 H36 V36 H-36Z', '#5c8f36') + net('M-36,-22 L36,-10 M-36,12 L36,26', '#3e6b22', 2, 'opacity=".7"') + net('M-13,-34 V36 M13,-34 V36 M-36,-11 H36 M-36,13 H36', '#e2452f', 4.4), `transform="translate(${x} ${y}) rotate(${a})"`)).join(''),
  trong: () => khoiGon('M-70,440 C-84,470 -84,520 -70,548 H70 C84,520 84,470 70,440Z', '#a81f1a') + bau(0, 492, 58, 62, '#7a120f', `stroke="${NET}" stroke-width="3"`) + bau(0, 492, 50, 54, '#f7e3bb') + bau(0, 492, 50, 54, 'none', `stroke="${VANG}" stroke-width="5"`)
    + net('M0,460 C-26,470 -26,492 0,492 C26,492 26,516 0,524', '#c4261c', 6) + tron(0, 476, 6, '#c4261c') + tron(0, 508, 6, '#c4261c') + Array.from({ length: 14 }, (_, i) => tron((54 * Math.cos(i * 0.4488)).toFixed(1), (492 + 58 * Math.sin(i * 0.4488)).toFixed(1), 3, VANG)).join(''),
  dui: () => guong(net('M58,446 L18,500', NET, 11) + net('M58,446 L18,500', '#e8c37a', 7) + tron(16, 503, 8, '#e33a2c', `stroke="${NET}" stroke-width="2.4"`)),
  chieng: () => net('M-32,440 L0,424 L32,440', '#e33a2c', 5) + tron(0, 488, 56, VANG_DAM, `stroke="${NET}" stroke-width="3"`) + tron(0, 488, 47, VANG) + tron(0, 488, 30, 'none', `stroke="${VANG_DAM}" stroke-width="3"`) + tron(0, 488, 15, VANG_SANG, `stroke="${VANG_DAM}" stroke-width="3"`) + net('M-30,466 q8,-14 22,-18', '#fff7dc', 4),
  nonThao: () => bau(0, 500, 92, 72, '#e8cf96', `stroke="${NET}" stroke-width="3"`) + bau(0, 500, 78, 60, 'none', 'stroke="#b98f49" stroke-width="2.4"') + bau(0, 500, 40, 30, '#d9b06a', 'stroke="#a87c3a" stroke-width="2.4"') + Array.from({ length: 20 }, (_, i) => net(`M${(40 * Math.cos(i * 0.314)).toFixed(1)},${(500 + 30 * Math.sin(i * 0.314)).toFixed(1)} L${(88 * Math.cos(i * 0.314)).toFixed(1)},${(500 + 69 * Math.sin(i * 0.314)).toFixed(1)}`, '#c79f58', 1.6)).join('')
    + guong(net('M76,530 q8,30 2,64 M84,524 q12,32 8,68 M68,538 q4,28 -4,58', '#c4261c', 5) + tron(78, 530, 7, VANG)),
  den: (mau = '#e33a2c') => net('M118,448 L166,410', NET, 10) + net('M118,448 L166,410', '#7a3f1c', 6) + net('M166,410 V438', VANG, 3) + `<g class="den-tay">${tron(166, 486, 66, 'url(#den-hao)')}${khoiGon('M146,440 H186 V450 H146Z', VANG)}${khoiGon('M146,450 C116,468 116,506 146,524 H186 C216,506 216,468 186,450Z', mau)}${to('M152,452 C132,470 132,504 152,522 H180 C200,504 200,470 180,452Z', '#ff9a4a', 'opacity=".55"')}${bau(166, 487, 16, 26, '#ffe9a3', 'opacity=".85"')}${net('M152,450 C134,470 134,504 152,524 M166,450 V524 M180,450 C198,470 198,504 180,524', toi(mau, 0.35), 2.2)}${khoiGon('M146,524 H186 V534 H146Z', VANG)}${net('M158,536 v26 M166,536 v32 M174,536 v26', '#ffcf5a', 4)}</g><defs><radialGradient id="den-hao"><stop offset="0" stop-color="#ffd27a" stop-opacity=".75"/><stop offset="1" stop-color="#ffd27a" stop-opacity="0"/></radialGradient></defs>`,
  o: () => net('M118,300 V640', NET, 12) + khoiGon('M118,330 C98,360 98,520 112,610 H124 C138,520 138,360 118,330Z', '#2c2036') + net('M110,360 C106,430 108,540 114,606 M126,360 C130,430 128,540 122,606', '#5a4870', 2.6) + net('M118,300 V334 M118,612 V650', '#c98f45', 7) + net('M118,300 c0,-18 24,-18 24,0', '#c98f45', 7),
  dao: () => net('M118,170 V664', NET, 13) + net('M118,170 V664', '#8a2a1c', 8) + khoiGon('M112,176 C84,150 82,84 118,34 C128,66 150,82 152,116 C152,146 140,166 126,176Z', '#dfe5ea') + net('M118,50 C98,88 98,140 114,170', '#9aa7b2', 3) + khoiGon('M100,172 H138 V188 H100Z', VANG) + net('M104,192 q-8,24 -2,44 M118,192 v40 M132,192 q8,24 2,44', '#e33a2c', 6) + net('M110,300 h16 M110,560 h16', VANG, 6),
  kiem: () => khoiGon('M111,206 L118,180 L125,206 L125,424 H111Z', '#e6ebef') + net('M118,200 V420', '#9aa7b2', 2.6) + khoiGon('M96,422 H140 V434 H96Z', VANG) + net('M118,436 V478', '#7a1f1a', 12) + tron(118, 484, 8, VANG, `stroke="${NET}" stroke-width="2.4"`) + net('M118,492 q-8,18 -2,38 M122,492 q8,18 2,38', '#e33a2c', 5),
  co: () => [[1, 15, 372, '#1f6f8a'], [1, 39, 278, '#d8342a']].map(([, a, dai, m]) => guong(nhom(net(`M0,0 V${-dai}`, NET, 9) + net(`M0,0 V${-dai}`, '#c98f45', 5) + to(`M0,${4 - dai} L72,${30 - dai} L0,${100 - dai}Z`, m, `stroke="${VANG}" stroke-width="4.4" stroke-linejoin="round"`) + tron(26, 40 - dai, 8, VANG_SANG) + tron(0, -dai - 3, 6, VANG), `transform="translate(20 400) rotate(${a})"`))).join(''),
};

/* ---------- giap ---------- */
export function giap(id, mau, vay, kim) {
  const vay_ = (x0, x1, y0, y1, m) => { let s = ''; for (let y = y0, h = 0; y < y1; y += 15, h++) for (let x = x0 - (h % 2) * 10; x < x1; x += 20) s += `<path d="M${x},${y} v7 q10,12 20,0 v-7Z" fill="${h % 2 ? m : sang(m, 0.16)}" stroke="${toi(m, 0.5)}" stroke-width="1.8"/>`; return s; };
  return khoi(`${id}-gv`, 'M-86,440 C-96,500 -108,556 -118,596 Q-60,616 0,616 Q60,616 118,596 C108,556 96,500 86,440Z', vay, vay_(-124, 124, 446, 600, vay) + to('M-128,576 Q-60,600 0,600 Q60,600 128,576 V630 H-128Z', kim) + net('M-128,576 Q-60,600 0,600 Q60,600 128,576', VANG, 4))
    + khoi(`${id}-gg`, 'M-34,446 H34 L42,604 Q0,618 -42,604Z', kim, net('M-26,452 H26 L33,596 Q0,606 -33,596Z', VANG, 4) + MAY(0, 500, 0.9, VANG_SANG) + MAY(0, 556, 1, VANG_SANG))
    + khoi(`${id}-gt`, 'M-24,320 C-54,322 -80,332 -88,354 C-90,390 -86,420 -84,448 Q0,466 84,448 C86,420 90,390 88,354 C80,332 54,322 24,320Z', mau, vay_(-96, 96, 330, 456, mau) + to('M-40,318 L0,392 L40,318Z', kim) + net('M-40,318 L0,392 L40,318', VANG, 5))
    + tron(0, 404, 27, VANG_DAM, `stroke="${NET}" stroke-width="2.6"`) + tron(0, 404, 20, VANG_SANG) + bau(-7, 397, 8, 5.5, '#fff')
    + to('M-88,432 Q0,456 88,432 L88,456 Q0,482 -88,456Z', toi(kim, 0.35), `stroke="${NET}" stroke-width="2.6"`) + tron(0, 458, 20, VANG, `stroke="${NET}" stroke-width="2.6"`) + net('M-9,454 q4,-6 8,0 M1,454 q4,-6 8,0 M-9,466 q9,8 18,0', VANG_DAM, 3.4);
}
export const vaiGiap = (mau) => guong(khoiGon('M56,330 C92,326 124,346 132,388 C112,398 84,396 66,384Z', mau) + net('M66,384 C84,396 112,398 132,388 M64,364 C86,376 110,378 128,370 M60,346 C84,356 104,358 118,352', VANG, 4));
export const aoChoang = (mau) => `<defs>${doc('ch' + mau.slice(1), sang(mau, 0.05), toi(mau, 0.4))}</defs>` + khoiGon('M-58,330 C-110,350 -140,470 -168,640 Q-150,664 -120,652 Q-96,668 -64,656 L64,656 Q96,668 120,652 Q150,664 168,640 C140,470 110,350 58,330Z', `url(#ch${mau.slice(1)})`) + guong(net('M92,400 C112,480 128,570 134,646 M76,420 C90,500 96,580 98,652', toi(mau, 0.5), 3, 'opacity=".6"'));

/* ---------- ao tu than, yem ---------- */
export function tuThan(id, { ao, yem, that1, that2, vay }) {
  const ta = khoi(`${id}-ta`, 'M66,338 C54,330 44,324 32,320 C38,360 32,400 24,440 L40,612 Q80,616 116,600 C104,520 88,420 78,352Z', ao, to('M120,330 L78,330 C84,430 96,530 112,620 L130,620Z', '#1c0707', 'opacity=".2"') + net('M32,320 C38,360 32,400 24,440 L40,612', sang(ao, 0.35), 6));
  return khoi(`${id}-y`, 'M-36,318 Q0,346 36,318 L60,424 L0,462 L-60,424Z', yem, net('M-30,322 Q0,346 30,322', VANG, 4) + hoa(0, 392, 15, VANG_SANG, { nhuy: '#8a1f1a' }) + to('M-70,330 L-24,330 L-14,470 H-70Z', '#1c0707', 'opacity=".16"'))
    + guong(ta) + khoiGon('M-62,430 Q0,452 62,430 L64,456 Q0,480 -64,456Z', that1)
    + khoiGon('M-14,452 C-22,500 -30,550 -26,592 L-4,590 C-4,540 -2,500 4,456Z', that1) + khoiGon('M2,454 C10,500 24,544 30,584 L50,576 C40,530 26,490 18,450Z', that2) + tron(0, 456, 13, that2, `stroke="${NET}" stroke-width="2.6"`);
}

export const khanRan = () => {
  const o = (id, d) => khoi(id, d, '#f6efe2', Array.from({ length: 22 }, (_, i) => net(`M-120,${300 + i * 13} H120`, '#2a2030', 3) + net(`M${-120 + i * 13},290 V600`, '#2a2030', 3)).join(''));
  return o('kr1', 'M-20,330 C-32,372 -44,420 -46,476 L-14,480 C-12,430 -2,380 6,336Z') + o('kr2', 'M10,330 C22,360 32,396 34,440 L60,434 C56,388 44,352 30,326Z') + o('kr3', 'M-58,316 C-34,350 34,350 58,316 L62,336 C36,372 -36,372 -62,336Z');
};
export const boTu = () => khoiGon('M-40,366 H40 V438 H-40Z', '#1a2f4d') + net('M-34,372 H34 V432 H-34Z', VANG, 3) + net('M-30,424 q10,-9 20,0 q10,-9 20,0 q10,-9 20,0', '#5fb0c9', 4) + to('M-18,412 C-16,392 -4,384 6,384 C2,378 6,370 12,374 L20,376 L12,380 C14,388 22,388 26,378 C28,396 14,410 0,410Z', '#fffaf0', `stroke="${VANG_DAM}" stroke-width="1.6"`) + tron(-20, 384, 7, '#e33a2c');
export const rongTron = (y = 408, r = 44) => tron(0, y, r, toi(VANG, 0.1), `stroke="${VANG_DAM}" stroke-width="4"`) + tron(0, y, r - 6, '#b3261e') + nhom(net('M20,-14 C8,-30 -20,-24 -22,-4 C-24,14 4,10 4,22 C4,32 -14,32 -22,24', VANG_SANG, 8) + net('M20,-14 l10,-6 M20,-14 l9,3 M-18,-14 l-9,-6 M-22,2 l-10,2 M2,14 l10,2 M-4,30 l-2,8', VANG, 4) + tron(16, 8, 5, '#fff3d0') + tron(20, -15, 2, NET), `transform="translate(0 ${y}) scale(${r / 44})"`);
export { ban };
