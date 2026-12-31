// 12 linh thu dung hai ben sanh: moi con mot cap nam (ben trai) va nu (ben phai), moi vai mot bo trang phuc.
// Mao o Viet Nam la con meo. Ve bang SVG, khong can tep anh.
import { NET, VANG, VANG_DAM, VANG_SANG, bau, guong, hoa, net, nhom, sang, to, toi, tron } from './net-ve.js';
import { veDau } from './dau-thu.js';
import * as T from './trang-phuc.js';

const { CHAN, MU, DO, HOA_VAN } = T;

export const CON_GIAP = [
  { ma: 'ty', chi: 'Tý', con: 'Chuột', nam: 'Quan trạng vinh quy', nu: 'Cô dâu khăn vành' },
  { ma: 'suu', chi: 'Sửu', con: 'Trâu', nam: 'Nhà nông được mùa', nu: 'Cô gái hái sen' },
  { ma: 'dan', chi: 'Dần', con: 'Hổ', nam: 'Võ tướng', nu: 'Nữ tướng' },
  { ma: 'mao', chi: 'Mão', con: 'Mèo', nam: 'Áo bà ba, khăn rằn', nu: 'Áo bà ba, nón lá' },
  { ma: 'thin', chi: 'Thìn', con: 'Rồng', nam: 'Vua mặc long bào', nu: 'Hoàng hậu áo Nhật Bình' },
  { ma: 'ti', chi: 'Tỵ', con: 'Rắn', nam: 'Thầy đồ cho chữ', nu: 'Cầm ca đàn nguyệt' },
  { ma: 'ngo', chi: 'Ngọ', con: 'Ngựa', nam: 'Áo gấm, khăn đóng', nu: 'Áo dài, khăn vành' },
  { ma: 'mui', chi: 'Mùi', con: 'Dê', nam: 'Áo ngọc, cành mai', nu: 'Áo dài hồng, cành đào' },
  { ma: 'than', chi: 'Thân', con: 'Khỉ', nam: 'Kép tuồng', nu: 'Đào tuồng' },
  { ma: 'dau', chi: 'Dậu', con: 'Gà', nam: 'Liền anh quan họ', nu: 'Liền chị quan họ' },
  { ma: 'tuat', chi: 'Tuất', con: 'Chó', nam: 'Đánh trống hội', nu: 'Đánh chiêng hội' },
  { ma: 'hoi', chi: 'Hợi', con: 'Heo', nam: 'Phú ông mâm ngũ quả', nu: 'Phú bà bánh chưng' },
];

/** Moi bo tra ve cac lop: sau (sau dau va than), than, dau truoc/sau mu, truoc (do cam, tay). l = mau long tay. */
const BO = {
  ty: {
    nam: (id, l) => ({
      than: CHAN.quan('#f6ecd9', '#241620') + T.thanAo(id, 'nam', '#1d5b8a', { ho: 'tron', vien: '#143a5c', van: HOA_VAN.may('#7fc0dd') , trong: '' }) + T.boTu(),
      co: net('M-36,316 C-24,344 24,344 36,316', '#f6ecd9', 9), mu: MU.canhChuon(), truoc: T.tayThung(id, '#1d5b8a', '#f6ecd9', l), tren: DO.hot() + T.hai(l, 13, 462),
    }),
    nu: (id, l) => ({
      than: CHAN.lua('#fff1e0', '#c4261c') + T.thanAo(id, 'nu', '#c8251f', { vien: '#e2a13a', van: HOA_VAN.tho('#f3c45c') }), co: T.coDung('#c8251f') + T.kieng(), halo: MU.man('#e6ac3c'),
      truoc: T.tayChen('#c8251f', '#e2a13a') + DO.quatTron('#f4e2c0') + T.hai(l, 16, 474),
    }),
  },
  suu: {
    nam: (id, l) => ({
      than: CHAN.dat('#4a3122', l) + T.thanAo(id, 'ngan', '#9a6236', { ho: 'giua', nut: '#e8cf96' }) + net('M-90,498 Q0,526 90,498', '#c4261c', 15), co: net('M-26,322 L0,372 L26,322', sang('#9a6236', 0.35), 7), mu: MU.khanRiu('#8a4a2c'),
      truoc: DO.lua() + T.tayChen('#9a6236', '#7c4a28') + T.hai(l, 18, 460),
    }),
    nu: (id, l) => ({
      than: CHAN.vay('#2f1d2b', '#8a4a2c') + T.tuThan(id, { ao: '#a86a3d', yem: '#d8342a', that1: '#5f9a4a', that2: '#f0a3b0' }), co: T.kieng(), hoa: MU.tram('#f78fa7'),
      truoc: DO.sen() + T.tayChen('#a86a3d', '#d9b06a') + T.hai(l, 16, 470),
    }),
  },
  dan: {
    nam: (id, l) => ({
      sau: T.aoChoang('#b3211c'), than: CHAN.ung('#5c1a16', '#2c1a1c') + T.giap(id, '#c9922e', '#a8302a', '#7a1a18'), co: net('M-44,320 C-30,346 30,346 44,320', '#b3211c', 14), mu: MU.tru('#a8302a', '#e33a2c'),
      truoc: DO.dao() + T.tayGay('#8a2320', VANG, l) + T.vaiGiap('#c9922e') + T.banGay(l),
    }),
    nu: (id, l) => ({
      sau: T.aoChoang('#e08a24'), than: CHAN.ung('#7a3a16', '#3a2016') + T.giap(id, '#b9c3cc', '#d9902e', '#1f5c74'), co: net('M-44,320 C-30,346 30,346 44,320', '#e8a030', 14), mu: MU.khanDo('#f2b632', '#c4261c'), hoa: '',
      truoc: DO.kiem() + T.tayGay('#d9902e', '#1f5c74', l) + T.vaiGiap('#b9c3cc') + T.banGay(l),
    }),
  },
  mao: {
    nam: (id, l) => ({
      than: CHAN.guoc('#2a2030', '#a8692a') + T.thanAo(id, 'ngan', '#2f7f8f', { ho: 'giua', nut: '#f6efe2' }), co: T.khanRan(), hoa: '',
      truoc: DO.den('#e33a2c') + T.tayGay('#2f7f8f', '#256572', l) + T.banGay(l),
    }),
    nu: (id, l) => ({
      sau2: MU.nonLa(), than: CHAN.guoc('#f6ecd9', '#c98f45') + T.thanAo(id, 'ngan', '#e0588a', { ho: 'giua', nut: '#fff3d0', van: HOA_VAN.cham('#f7a8c4') }), co: net('M-28,320 L0,360 L28,320', '#fbd0dd', 6),
      truoc: DO.gio() + T.tayChen('#e0588a', '#c23f70') + T.hai(l, 44, 462),
    }),
  },
  thin: {
    nam: (id, l) => ({
      than: CHAN.quan('#c4261c', '#c98f45') + T.thanAo(id, 'nam', '#eeb02c', { ho: 'tron', van: HOA_VAN.may('#c4761c') + HOA_VAN.thuyBa() }) + T.rongTron(), co: net('M-38,316 C-24,346 24,346 38,316', '#c4261c', 11), mu: MU.mienVua(),
      truoc: T.tayThung(id, '#eeb02c', '#1f5c74', l) + DO.an() + T.hai(l, 46, 470),
    }),
    nu: (id, l) => ({
      than: CHAN.lua('#fff1e0', '#c98f45') + T.thanAo(id, 'nam', '#e0702a', { ho: 'khong', vien: '#1f7a63', van: HOA_VAN.tho('#ffd98a') }) + to('M-32,318 H32 V404 H-32Z', '#fff1d6') + net('M-34,320 V404 H34 V320', VANG, 9) + net('M0,408 V600', VANG, 7) + CO_NHAT_BINH, co: T.kieng(), halo: MU.man('#2f5fa8', '#e33a2c'),
      truoc: T.tayThung(id, '#e0702a', '#1f7a63', l, { van: ['#c4261c', '#f3e2b8', '#2f5fa8', '#e8b04a'].map((m, i) => net(`M${28 - i * 2},${452 - i * 9} L${126 + i * 3},${510 - i * 12}`, m, 9)).join('') }) + DO.ngoc() + T.hai(l, 36, 470),
    }),
  },
  ti: {
    nam: (id, l) => ({
      than: CHAN.duoi(id, l) + T.thanAo(id, 'goi', '#f3ead6', { vien: '#d8c9a2', van: HOA_VAN.may('#d9c79a') }), co: T.coDung('#f3ead6'), mu: MU.khanDong('#2a2438'),
      truoc: T.tayChen('#f3ead6', '#d8c9a2', { ong: 46 }) + DO.thu() + T.hai(l, 58, 462) + net('M70,452 L96,372', NET, 9) + net('M70,452 L96,372', '#a8692a', 5) + to('M92,376 C90,356 98,340 106,328 C110,346 108,366 100,380Z', '#241620', `stroke="${NET}" stroke-width="2"`),
    }),
    nu: (id, l) => ({
      than: CHAN.duoi(id, l) + T.thanAo(id, 'goi', '#1f8a78', { vien: '#f0c25e', van: HOA_VAN.sen('#a8e0cf') }), co: T.coDung('#1f8a78') + T.kieng(), halo: MU.man('#c4307a', '#ffe9a3'),
      truoc: DO.dan() + T.tayChen('#1f8a78', '#f0c25e') + T.ban(30, 446, l, -30) + T.ban(-40, 480, l, 200),
    }),
  },
  ngo: {
    nam: (id, l) => ({
      than: CHAN.quan('#fff1e0', '#2a1614') + T.thanAo(id, 'nam', '#cf2a20', { vien: '#8a1814', van: HOA_VAN.tho('#f3c45c') }), co: T.coDung('#cf2a20'), mu: MU.khanDong('#8a1814'),
      truoc: DO.den('#f0a22c') + T.tayGay('#cf2a20', '#f3c45c', l, { ong: 46 }) + T.banGay(l),
    }),
    nu: (id, l) => ({
      than: CHAN.lua('#fff6ea', '#e2a13a') + T.thanAo(id, 'nu', '#e8542e', { vien: '#f3c45c', van: HOA_VAN.mai('#ffe39a') }), co: T.coDung('#e8542e') + T.kieng(), halo: MU.man('#c4261c', '#fff3d0'),
      truoc: T.tayChen('#e8542e', '#f3c45c') + DO.quat('#c4261c') + T.hai(l, 15, 470),
    }),
  },
  mui: {
    nam: (id, l) => ({
      than: CHAN.quan('#fff6ea', '#12433f') + T.thanAo(id, 'nam', '#1f8f86', { vien: '#0f5a58', van: HOA_VAN.may('#a5e3d4') }), co: T.coDung('#1f8f86'), mu: MU.khanDong('#0f5a58'),
      truoc: DO.canh('mai') + T.tayChen('#1f8f86', '#f3c45c', { ong: 46 }) + T.hai(l, 15, 474),
    }),
    nu: (id, l) => ({
      than: CHAN.lua('#fffaf2', '#e2a13a') + T.thanAo(id, 'nu', '#ef7f9b', { vien: '#ffd98a', van: HOA_VAN.mai('#fff0c8') }), co: T.coDung('#ef7f9b') + T.kieng(), halo: MU.man('#f0b63c', '#e8486c'),
      truoc: DO.canh('dao') + T.tayChen('#ef7f9b', '#ffd98a') + T.hai(l, 14, 474),
    }),
  },
  than: {
    nam: (id, l) => ({
      sau: DO.co(), than: CHAN.ung('#f6ecd9', '#241620') + T.giap(id, '#2f8a5a', '#d8342a', '#241620'), co: net('M-44,320 C-30,346 30,346 44,320', '#f6ecd9', 14), mu: MU.tru('#241620', '#f2b632'),
      veMat: guong(to('M8,-34 C28,-58 66,-50 66,-14 C62,8 44,14 26,10 C14,2 6,-16 8,-34Z', '#d8342a') + to('M44,28 C56,24 62,34 58,48 C50,60 40,64 34,62 C44,52 46,40 44,28Z', '#241620')) + to('M-7,-60 L0,-30 L7,-60 L0,-76Z', '#241620'),
      truoc: T.tayChen('#d8342a', '#f2b632') + T.vaiGiap('#2f8a5a') + T.hai(l, 15, 459),
    }),
    nu: (id, l) => ({
      than: CHAN.ung('#fff1e0', '#8a1f3a') + T.giap(id, '#ef7f9b', '#2f6fb0', '#8a1f3a'), co: net('M-44,320 C-30,346 30,346 44,320', '#fff1e0', 14), sauMu: MU.tri('#e8486c'), mu: MU.tru('#2f6fb0', '#ef7f9b'),
      veMat: guong(to('M10,-26 C24,-46 62,-44 64,-14 C58,2 40,6 26,4 C16,-4 10,-14 10,-26Z', '#f58aa0')),
      truoc: T.tayChen('#2f6fb0', '#fff1e0') + T.vaiGiap('#ef7f9b') + DO.quat('#2f6fb0') + T.hai(l, 15, 470),
    }),
  },
  dau: {
    nam: (id, l) => ({
      than: CHAN.quan('#fff6ea', '#241620') + T.thanAo(id, 'nam', '#3a3158', { vien: '#5b4c86', van: HOA_VAN.tho('#7a6aa8'), nut: '#e8cf96' }), co: '', mu2: MU.khanDong('#2a2344'),
      truoc: DO.o() + T.tayGay('#3a3158', '#f6ecd9', l, { ong: 46 }) + T.banGay(l),
    }),
    nu: (id, l) => ({
      than: CHAN.vay('#2f1d2b', '#c98f45') + T.tuThan(id, { ao: '#7a3560', yem: '#e8542e', that1: '#f0a3b0', that2: '#7cc06a' }), co: '', hoa: MU.tram('#ffc21a'),
      truoc: DO.nonThao() + T.tayChen('#7a3560', '#f0a3b0') + T.hai(l, 56, 462),
    }),
  },
  tuat: {
    nam: (id, l) => ({
      than: CHAN.xaCap('#8a1814', '#f2b632', '#241620') + T.thanAo(id, 'goi', '#e0402a', { ho: 'giua', vien: '#f2b632', nut: VANG_SANG }), co: net('M-34,320 L0,366 L34,320', '#f2b632', 9), mu: MU.khanDo('#e0402a', '#f2b632'),
      truoc: DO.trong() + T.tayChen('#e0402a', '#f2b632') + DO.dui() + T.hai(l, 58, 452),
    }),
    nu: (id, l) => ({
      than: CHAN.xaCap('#163f6b', '#f2b632', '#241620') + T.thanAo(id, 'goi', '#2a6fb5', { ho: 'giua', vien: '#f2b632', nut: VANG_SANG }), co: net('M-34,320 L0,366 L34,320', '#f2b632', 9), mu: MU.khanDo('#2a6fb5', '#f2b632'),
      truoc: DO.chieng() + T.tayChen('#2a6fb5', '#f2b632') + T.hai(l, 34, 446),
    }),
  },
  hoi: {
    nam: (id, l) => ({
      than: CHAN.quan('#fff1e0', '#2a1614') + T.thanAo(id, 'nam', '#8f2f6b', { vien: '#5a1a44', van: HOA_VAN.tho('#f3b45c') }), co: T.coDung('#8f2f6b'), mu: MU.khanDong('#5a1a44'),
      truoc: DO.ngocQua() + T.tayChen('#8f2f6b', '#f3c45c', { ong: 46 }) + T.hai(l, 70, 464),
    }),
    nu: (id, l) => ({
      than: CHAN.vay('#2f1d2b', '#c98f45') + T.tuThan(id, { ao: '#f08aa0', yem: '#c4261c', that1: '#6fb35a', that2: '#ffc21a' }), co: '', sauMu: '', mu: MU.moQua('#33202e'),
      truoc: DO.banhChung() + T.tayChen('#f08aa0', '#c4261c') + T.hai(l, 78, 470),
    }),
  },
};
/** Hai linh thu tren san khau: Ngo (quan Hanh khien nam cu) va Mui (nam moi). Tay phia giua tach rieng de cu dong.
 * dang = [goc tay phai, goc tay trai] khi nhay: ca hai tay deu dua ra. */
const haiTay = (id, dang, ...a) => `<g transform="translate(-74 360) scale(-1 1) rotate(${dang[1]})">${T.tayDua(id, ...a)}</g><g transform="translate(74 360) rotate(${dang[0]})">${T.tayDua(id, ...a)}</g>`;
const SOC_NHAT_BINH = ['#c4261c', '#fff0c8', '#2f5fa8', '#e8b04a'].map((m, i) => net(`M${74 - i * 11},-22 C${80 - i * 11},16 ${74 - i * 11},60 ${54 - i * 10},${94 - i * 8}`, m, 9)).join('');
const BO_SAN_KHAU = {
  ngo: (id, l, dang) => ({
    than: CHAN.quan('#fff1e0', '#241620') + T.thanAo(id, 'nam', '#c4201a', { ho: 'tron', vien: '#1f5c74', van: HOA_VAN.may('#f3b94c') + HOA_VAN.thuyBa() }) + tron(0, 398, 40, VANG_DAM, `stroke="${NET}" stroke-width="2.6"`) + tron(0, 398, 34, '#1f5c74') + T.CHU_THO(0, 398, 25, VANG_SANG) + net('M-88,452 Q0,474 88,452', NET, 21) + net('M-88,452 Q0,474 88,452', '#1f7a63', 15) + [-52, -26, 0, 26, 52].map((x) => tron(x, 460 - Math.abs(x) * 0.06, 6, VANG_SANG)).join(''),
    co: net('M-38,316 C-24,346 24,346 38,316', '#fff1e0', 10), mu: MU.canhChuon(),
    truoc: dang ? haiTay(id, dang, '#c4201a', '#1f5c74', l) : T.tayBung('#c4201a', '#1f5c74', l) + `<g transform="translate(74 360)">${T.tayDua(id, '#c4201a', '#1f5c74', l)}</g>`,
  }),
  mui: (id, l, dang) => ({
    than: CHAN.lua('#fffaf2', '#e2a13a') + T.thanAo(id, 'nam', '#ec6f92', { ho: 'khong', vien: '#1f8a78', van: HOA_VAN.mai('#ffe39a') }) + to('M-32,318 H32 V404 H-32Z', '#fff6ea') + net('M-34,320 V404 H34 V320', VANG, 9) + net('M0,408 V600', VANG, 7) + CO_NHAT_BINH,
    co: T.kieng(), halo: MU.man('#f0b63c', '#e8486c'),
    truoc: dang ? haiTay(id, dang, '#ec6f92', '#1f8a78', l, SOC_NHAT_BINH) : `<g transform="scale(-1 1)">${T.tayBung('#ec6f92', '#1f8a78', l)}</g><g transform="translate(-74 360) scale(-1 1)">${T.tayDua(id, '#ec6f92', '#1f8a78', l, SOC_NHAT_BINH)}</g>`,
  }),
};
const CO_NHAT_BINH = guong(net('M34,322 V404 H4', '#c4261c', 3));

/**
 * Ve mot linh thu. Tra ve chuoi <svg>. "song" them lop CSS de chop mat, tho; ban tinh dung cho canvas.
 * Khung nhin rong 420, cao 760; chan cham dat o y = 672.
 * Rieng san khau: dang = goc hai tay khi nhay, nghieng = goc nghieng dau, nham = mat nham, khung = khung nhin khac.
 */
export function veLinhThu(ma, gioi, { song = false, sanKhau = false, gocTay = null, dang = null, nghieng = 0, nham = 0, khung = [-210, -80, 420, 760] } = {}) {
  const id = `${ma}-${gioi}${sanKhau ? '-sk' : ''}${song ? '-s' : ''}`, nu = gioi === 'nu';
  const mauLong = veDau(ma, { id: `${id}-x`, nu }).long;
  const b = (sanKhau ? BO_SAN_KHAU[ma] : BO[ma][gioi])(id, mauLong, dang);
  const d = veDau(ma, { id, nu, nham, veMat: b.veMat }), xoayDau = nghieng ? ` transform="rotate(${nghieng} 0 330)"` : '';
  const o = (s) => (s ? nhom(s, 'transform="translate(0 212)"') : '');
  // Mu nam giua hai tai, nen ve sau dau; vong man thi nam sau dau.
  return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="${khung.join(' ')}" width="${khung[2]}" height="${khung[3]}" class="linh-thu${song ? ' linh-thu--song' : ''}" aria-hidden="true">`
    + `<g class="lt-sau"${xoayDau}>${b.sau ?? ''}${o(d.sau)}${o(b.sau2)}</g><g class="lt-than">${to('M-30,282 H30 L38,336 Q0,356 -38,336Z', toi(mauLong, 0.24), `stroke="${NET}" stroke-width="2.6"`)}${b.than}</g>`
    + `<g class="lt-dau"${xoayDau}>${o(b.halo)}${o(b.sauMu)}${b.co ?? ''}${o(d.dau)}${o(b.mu ?? b.mu2)}${o(b.hoa)}</g><g class="lt-tay">${gocTay === null ? b.truoc : b.truoc.replace('class="tay-dua"', `transform="rotate(${gocTay})"`)}${b.tren ?? ''}</g></svg>`;
}
