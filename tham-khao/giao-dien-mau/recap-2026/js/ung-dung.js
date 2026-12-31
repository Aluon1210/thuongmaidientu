// Noi cac canh lai voi nhau: cua hang -> cua dien -> san chau -> san khau -> tiet muc theo nhip -> tong ket -> qua -> loi cam on.
import { Sanh } from './sanh.js';
import { SanKhau, boTriNguoi, nguoiTrongAnh } from './san-khau.js';
import { veCanhCua, veDamMay } from './dien.js';
import { veNhanh } from './hoa-canh.js';
import { veLinhThu } from './linh-thu.js';
import { maRieng } from './net-ve.js';
import { SP, tien, tongKet } from './du-lieu.js';
import { KHUNG, dungTongKet, vienMay } from './tong-ket.js';
import { KHUNG_QUA, dungQua, quaDaMo, theTet } from './qua.js';
import { KHUNG_CAM_ON, ThuPhap } from './thu-phap.js';
import { Loa } from './nhip.js';
import { TietMuc } from './tiet-muc.js';

const $ = (s, g = document) => g.querySelector(s), $$ = (s, g = document) => [...g.querySelectorAll(s)];
const doi = (ms) => new Promise((r) => setTimeout(r, ms));
const tinh = matchMedia('(prefers-reduced-motion: reduce)').matches;
const cuaHang = $('#cua-hang'), cua = $('#cua-dien'), dien = $('#dien'), sanChau = $('#san-chau'), canh = $('.canh'), tongKetEl = $('#tong-ket');

/* ---------- trang cua hang ---------- */
const BAN_CHAY = ['iphone-17', 'jbl-720', 'macbook-air', 'g7', 'pin', 'watch8', 'omo', 'airpods'];
export function theSanPham(ma, { giaMoi = 0, lop = '', trangTri = '' } = {}) {
  const s = SP[ma];
  return `<li class="sp ${lop}" data-ma="${ma}">${trangTri}<div class="sp__anh"><img src="${s.anh}" alt="" width="440" height="440"></div><div class="sp__than"><h3>${s.ten}</h3><p class="sp__bien-the">${s.nhom}</p>${giaMoi ? `<p class="sp__gia so"><s><span class="an-chu">Giá cũ </span>${tien(s.gia)}</s> ${tien(giaMoi)}</p>` : `<p class="sp__gia so">${tien(s.gia)}</p>`}<p class="sp__con con-xanh"><i class="cham cham-xanh"></i><span>Còn hàng</span></p></div></li>`;
}
/** Mon qua da mo nam dau luoi, khoac the ngay Tet; con lai la the thuong. */
function veLuoi() { const q = quaDaMo(); $('#ch-luoi').innerHTML = q.map((m) => `<li>${theTet(m, 'no-san')}</li>`).join('') + BAN_CHAY.filter((m) => !q.includes(m)).map((m) => theSanPham(m)).join(''); }
veLuoi();
/** Chen SVG voi lop CSS rieng, bo kich thuoc va lop co san. */
const lopSvg = (svg, lop) => maRieng(svg).replace(/<svg [^>]*>/, (t) => t.replace(/ (class|width|height)="[^"]*"/g, '').replace('<svg ', `<svg class="${lop}" `));
$('.ch-moi__canh').innerHTML = lopSvg(veNhanh('dao'), 'ch-moi__nhanh') + ['ngo', 'mui'].map((m) => lopSvg(veLinhThu(m, m === 'ngo' ? 'nam' : 'nu'), `ch-moi__lt ch-moi__lt--${m}`)).join('') + lopSvg(veDamMay(0), 'ch-moi__may') + lopSvg(veDamMay(1), 'ch-moi__may ch-moi__may--2');
const veCua = () => ['trai', 'phai'].forEach((b) => { $(`.cua-dien__canh--${b}`).innerHTML = maRieng(veCanhCua(b, Math.round((innerWidth / 2 / innerHeight) * 1000))); });

/* ---------- san chau va san khau ---------- */
const sanh = new Sanh($('#troi'), { tinh, nguoiSanKhau: nguoiTrongAnh });
const nam2026 = tongKet(2026), MON = [...nam2026.mon].sort((a, b) => b.sp.gia - a.sp.gia).slice(0, 12);
const BANG_CUOI = ['Năm 2026 bạn đã mua', `${nam2026.mon.length} món, ${nam2026.don.length} đơn`];
const sk = new SanKhau($('#san-khau'), {
  tinh, dien: dienTietMuc,
  khiBan: () => { if (!tinh) [[0.2, 0.2, 'mai'], [0.8, 0.16, 'dao'], [0.5, 0.12, 'mai'], [0.32, 0.3, 'dao'], [0.68, 0.32, 'mai']].forEach(([x, y, k], i) => setTimeout(() => sanh.phao.ban(x, y, k), i * 240)); },
  khiMo: () => { sk.bang(...BANG_CUOI); daMoRem(); moTongKet(); },
});
let daDung = false, thuPhap = null;
/** Noi dung sau rem chi dung khi rem mo, luc do moi co be rong de ve bieu do. */
function moTongKet() {
  tongKetEl.hidden = false; if (daDung) return; daDung = true;
  canh.classList.add('co-may'); tongKetEl.innerHTML = `${vienMay('#a9dbf4')}${KHUNG}${vienMay('#ffeaf0')}${KHUNG_QUA}${vienMay('#58b9f0')}${KHUNG_CAM_ON}`; dungTongKet(tongKetEl, { tinh }); dungQua({ tinh }); thuPhap = new ThuPhap($('.cam-on'), { tinh, anh: sanh.anh });
}
$('#ke').innerHTML = MON.map(({ sp }, i) => `<span class="ke__mon" style="--i:${i}"><img src="${sp.anh}" alt="" width="440" height="440"></span>`).join('');

let co = '';
const coCanh = () => `${canh.clientWidth}x${canh.clientHeight}`;
function datKichThuoc() {
  const w = canh.clientWidth || innerWidth, h = canh.clientHeight || innerHeight; if (!w || `${w}x${h}` === co) return; co = `${w}x${h}`;
  if (w !== sanh.w || h !== sanh.h) sanh.kichThuoc(w, h);
  const k = sanh.kSK, dv = sanh.sk.w / 1000, doc = k.h > 900, mieng = k.duoiMieng - k.trenMieng, st = $('#san-khau').style;
  // Ke hang chi dung phan khong bi chu dan va nut o day che; thieu cho thi bot mot hang.
  const keTren = k.man + (doc ? 22 : 14), dayTrong = h - Math.max(54, innerWidth * 0.0595) - (h <= 460 ? 60 : 134), cao = Math.min(k.duoiMieng, (dayTrong - sanh.sk.y) / dv) - k.trenMieng - keTren;
  const cot = doc ? 3 : 5, coO = (hang) => (cao / hang - 26) / 0.92, hang = !doc ? 2 : coO(4) >= 135 ? 4 : 3;
  $$('.ke__mon').forEach((m, i) => { m.hidden = i >= cot * hang; });
  Object.entries({ '--bh': Math.min(172, k.mai * 0.8), '--dk': Math.min(1, mieng / 800), '--ra': doc ? 240 : 170, '--ke-cot': cot, '--ke-o': Math.min(doc ? 206 : 150, coO(hang)), '--ke-tren': keTren }).forEach(([a, b]) => st.setProperty(a, b));
  sk.dat(sanh.sk, k); if (tmSan) napTietMuc();
}
$('#san-khau').style.setProperty('--dk', 1);

const chuDan = (a, b) => { const o = $('#chu-dan'); $('b', o).textContent = a; $('span', o).textContent = b; o.hidden = !a && !b; };
const hienNut = (...ds) => ['nut-di', 'nut-toi', 'nut-keo', 'nut-lai', 'nut-xem'].forEach((i) => { $(`#${i}`).hidden = !ds.includes(i); });
const cuoiDuong = () => sanChau.offsetHeight - canh.offsetHeight;
const daMoRem = () => { chuDan(`Tổng cộng ${tien(nam2026.tong)}`, ''); hienNut(...(tmSan ? ['nut-lai'] : []), 'nut-xem'); };
const choKeo = () => { chuDan('', tmSan && !loa.tat ? 'Có tiếng trống, bạn bật loa nhé' : ''); hienNut('nut-keo'); };

/* ---------- tiet muc giat theo nhip, chay ngay khi keo rem ---------- */
const quay = $('#quay'), loa = new Loa(); let tm = null, tmSan = null;
/** Dung san trong luc khach di qua sanh. May khong ve duoc bang WebGL thi tmSan ve null, rem mo kieu thuong. */
function napTietMuc() {
  if (tinh || tm === false || !MON.length) return;
  tm ??= new TietMuc(quay, { mon: MON.map(({ sp, sl }) => ({ ten: sp.ten, gia: sp.gia, anh: sp.anh, sl })), tong: nam2026.tong });
  tmSan = tm.napSanKhau({ w: sanh.w, h: sanh.h, k: sanh.kSK, sk: sanh.sk, dk: Math.min(1, (sanh.kSK.duoiMieng - sanh.kSK.trenMieng) / 800) }).then(() => loa.nap()).then(() => true).catch(() => { tm = false; tmSan = null; veNutTieng(); return false; });
  veNutTieng();
}
async function dienTietMuc(moRem = () => {}) {
  if (!tmSan || !(await Promise.race([tmSan, doi(1800).then(() => false)])) || tm.may.hong) return false;
  await loa.cho(); const { x, y, w } = sanh.sk, dv = w / 1000, { s, lech, chan } = boTriNguoi(sanh.kSK), ra = parseFloat(sk.goc.style.getPropertyValue('--ra')), [dx, dy, dt] = sk.tay(30, 1), g0 = canh.getBoundingClientRect(), nut = $('.nut-ve');
  // tu day toi het khung dau tien phai chay lien mot mach de khach khong thay trang that phia duoi doi trang thai
  moRem(); dungDi(); sanh.dung(); scrollTo(0, (cuoiCu = cuoiDuong())); yTruoc = scrollY; sanh.p = sanh.pDich = 1; sanh.ve(performance.now() / 1000, 0);
  tm.chuanBi({
    canh: sanh.cv, bang: [['Chúc mừng năm mới', '2027'], BANG_CUOI], den: [x + (dx + ra) * dv, y + dy * dv, 240 * dt * dv],
    nguoi: { ngo: x + (500 - lech) * dv, mui: x + (500 + lech) * dv, y: y + chan * dv, cao: 760 * s * dv, ra: ra * dv },
    ke: $$('.ke__mon:not([hidden])').map((o) => { const r = o.getBoundingClientRect(); return { x: r.left - g0.left, y: r.top - g0.top, w: r.width, h: r.height }; }),
  });
  sk.bang(...BANG_CUOI); quay.classList.add('dang'); canh.classList.add('dang-quay'); nut.classList.add('an'); $('#nut-bo').hidden = false;
  const giuTieuDiem = document.activeElement === document.body || canh.contains(document.activeElement); if (giuTieuDiem) $('#nut-bo').focus({ preventScroll: true });
  const an = () => document.hidden && boQua(); document.addEventListener('visibilitychange', an); await tm.dien(loa.phat()); document.removeEventListener('visibilitychange', an);
  if (coCanh() !== co) giuCho(); // chieu cao da doi trong luc dien
  // khung cuoi con dung tren man hinh trong luc dung phan ben duoi, nen khach khong thay khung lai
  moTongKet(); daMoRem(); canh.classList.remove('dang-quay'); $('#nut-bo').hidden = true; if (giuTieuDiem) $('#nut-xem').focus({ preventScroll: true });
  await doi(60); quay.classList.remove('dang'); nut.classList.remove('an'); sanh.chay(); sk.khiBan(); return true;
}
function boQua() { loa.dung(); if (tm) tm.ketThuc?.(); }
$('#nut-bo').addEventListener('click', boQua); quay.addEventListener('wheel', (e) => e.preventDefault(), { passive: false });
$('#nut-lai').addEventListener('click', () => { loa.moKhoa(); if (!tm?.dangChay) dienTietMuc(); });
/** Nut tieng chi co o san khau, va chi khi may dien duoc tiet muc. */
function veNutTieng() { const n = $('#nut-tieng'); n.hidden = !tmSan || !sk.goc.classList.contains('hien'); n.setAttribute('aria-pressed', String(!loa.tat)); $('use', n).setAttribute('href', loa.tat ? '#i-loa-tat' : '#i-loa'); }
$('#nut-tieng').addEventListener('click', () => { loa.moKhoa(); loa.datTat(!loa.tat); veNutTieng(); if (sk.buoc === 'cho-keo') choKeo(); }); veNutTieng();

const TEN = (c) => [`${c.chi}, đôi ${c.con.toLowerCase()}`, `${c.nam} và ${c.nu.charAt(0).toLowerCase()}${c.nu.slice(1)}`];
sanh.khiGan = (c) => { if (!sk.goc.classList.contains('hien') && c) chuDan(...TEN(c)); };

const di = { dang: false, y: 0, toc: 1, t: 0 };
function buocDi(t) {
  if (!di.dang) return; const dt = Math.min(0.05, (t - (di.t || t)) / 1000); di.t = t;
  di.y = Math.min(cuoiDuong(), di.y + (cuoiDuong() / 17) * di.toc * dt); scrollTo(0, di.y);
  if (di.y >= cuoiDuong()) return dungDi(); requestAnimationFrame(buocDi);
}
function batDi(toc = 1) { if (tinh) { scrollTo(0, cuoiDuong()); return; } di.toc = toc; di.y = scrollY; di.t = 0; if (!di.dang) { di.dang = true; requestAnimationFrame(buocDi); } nutDi(); }
function dungDi() { di.dang = false; nutDi(); }
function nutDi() { const n = $('#nut-di'); $('use', n).setAttribute('href', di.dang ? '#i-ngung' : '#i-chay'); $('span', n).textContent = di.dang ? 'Dừng lại' : 'Đi tiếp'; }
['wheel', 'touchmove'].forEach((s) => addEventListener(s, () => di.dang && dungDi(), { passive: true }));
addEventListener('keydown', (e) => { if (di.dang && ['ArrowDown', 'ArrowUp', 'PageDown', 'PageUp', 'Home', 'End', ' '].includes(e.key) && !e.target.closest('button')) dungDi(); });
$('#nut-di').addEventListener('click', () => (di.dang ? dungDi() : batDi()));
$('#nut-toi').addEventListener('click', () => batDi(5));
$('#nut-keo').addEventListener('click', () => { loa.moKhoa(); sk.moMan(); }); $('.day-keo').addEventListener('click', () => loa.moKhoa(), true);
$('#nut-xem').addEventListener('click', () => $('#tong-ket').scrollIntoView({ behavior: tinh ? 'auto' : 'smooth' }));

let trongDien = false, yTruoc = 0;
/** Xoay man hinh lam doi chieu dai quang duong: giu nguyen cho dang dung trong sanh. */
function giuCho() {
  const p = sanh.pDich, trongSanh = yTruoc <= cuoiCu + 2, thua = yTruoc - cuoiCu; datKichThuoc(); cuoiCu = cuoiDuong();
  scrollTo(0, trongSanh ? p * cuoiCu : cuoiCu + thua); di.y = yTruoc = scrollY; if (tinh) sanh.ve(0, 0);
}
let cuoiCu = 0;
function theoCuon() {
  if (!trongDien) return;
  if (tm && tm.dangChay) { // dang dien: thanh cong cu trinh duyet co gian thi giu nguyen cho dung va dien tiep; xoay may hoac cuon di thi ket thuc som
    const [w, h] = co.split('x').map(Number), lech = Math.abs(canh.clientHeight - h);
    if (lech && canh.clientWidth === w && lech < h * 0.2) { if (cuoiCu !== cuoiDuong()) { cuoiCu = cuoiDuong(); scrollTo(0, cuoiCu); yTruoc = scrollY; } return; }
    if (coCanh() === co && Math.abs(scrollY - yTruoc) < 60) return; boQua();
  }
  if (co && coCanh() !== co) return giuCho(); const c = (cuoiCu = cuoiDuong());
  if (scrollY !== yTruoc) $('.nut-ve').classList.toggle('an', scrollY > sanChau.offsetHeight - 120 && scrollY > yTruoc); yTruoc = scrollY; // cho dung khong doi thi nut giu nguyen
  // o san khau co vung giu: ngon tay truot nhe luc bam khong lam roi san khau, phai vuot lui han moi roi
  const p = Math.max(0, Math.min(1, scrollY / c)); sanh.pDich = p > (sk.goc.classList.contains('hien') ? 0.96 : 0.9975) ? 1 : p; if (tinh) sanh.ve(0, 0);
  if (scrollY > sanChau.offsetHeight - 20) sanh.dung(); else if (!sanh.dangChay) sanh.chay();
}
addEventListener('scroll', theoCuon, { passive: true });
sanh.khiToi = (p) => {
  const toi = p > 0.9975, g = sk.goc.classList; if (toi === g.contains('hien')) return; g.toggle('hien', toi); veNutTieng();
  if (toi) {
    if (sk.buoc === 'cho') { chuDan('Ngọ 2026 trao đèn cho Mùi 2027', ''); hienNut(); sk.chuyenGiao().then(() => Promise.race([tmSan, doi(6000)])).then(() => { if (g.contains('hien') && sk.buoc === 'cho-keo') choKeo(); }); } // may yeu thi doi tiet muc dung xong roi moi moi khach keo
    else if (sk.buoc === 'cho-keo') choKeo(); else if (sk.buoc === 'mo') daMoRem();
  } else { hienNut('nut-di', 'nut-toi'); nutDi(); }
};
new ResizeObserver(theoCuon).observe(canh);

/* ---------- vao va ra ---------- */
let dangChuyen = false, tuNut = null;
async function vao(e) {
  if (dangChuyen) return; dangChuyen = true; tuNut = e?.currentTarget ?? null; if (!tinh) loa.moKhoa();
  veCua(); cua.hidden = false; void cua.offsetWidth; cua.classList.add('dong'); await doi(tinh ? 0 : 760);
  cuaHang.hidden = true; dien.hidden = false; trongDien = true; document.documentElement.classList.add('trong-dien'); scrollTo(0, 0); sanh.p = sanh.pDich = 0; datKichThuoc();
  if (sk.buoc === 'cho') { chuDan('Mười hai linh thú đứng chầu', 'Bên trái là nam, bên phải là nữ'); hienNut('nut-di', 'nut-toi'); }
  await Promise.all([sanh.nap(), document.fonts?.ready, doi(tinh ? 0 : 850)]);
  sanh.chay(); napTietMuc(); cua.classList.add('mo'); dien.focus({ preventScroll: true }); await doi(tinh ? 0 : 1500); batDi(tinh ? 0 : 1); if (tinh) scrollTo(0, 0);
  await doi(tinh ? 0 : 800); cua.hidden = true; cua.classList.remove('dong', 'mo'); dangChuyen = false;
}
async function ve() {
  if (dangChuyen) return; dangChuyen = true; dungDi();
  veCua(); cua.hidden = false; void cua.offsetWidth; cua.classList.add('dong'); await doi(tinh ? 0 : 760);
  dien.hidden = true; cuaHang.hidden = false; trongDien = false; document.documentElement.classList.remove('trong-dien'); sanh.dung(); if (tm) tm.traHinh(); tmSan = null; veLuoi(); scrollTo(0, 0);
  cua.classList.add('mo'); (tuNut ?? $('[data-vao]')).focus({ preventScroll: true }); await doi(tinh ? 0 : 1900); cua.hidden = true; cua.classList.remove('dong', 'mo'); dangChuyen = false;
}
$$('[data-vao]').forEach((n) => n.addEventListener('click', vao));
document.addEventListener('click', (e) => { if (e.target.closest('[data-ve]')) ve(); });

/* Ve san linh thu luc khach con xem cua hang, bam menu la vao ngay. */
setTimeout(() => { if (!sanh.w) sanh.kichThuoc(innerWidth, innerHeight); sanh.nap().catch(() => {}); }, 500);
if (location.hash === '#thu') Object.assign(window, { sanh, sk, vao, batDi, boTriNguoi, moThu: moTongKet, camOn: () => thuPhap, loa, tietMuc: () => tm, tmSan: () => tmSan });
export { $, $$, doi, tinh, sanh, sk };
