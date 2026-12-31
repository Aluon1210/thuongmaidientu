// Trang Recap 2026: cua cung mo -> san chau -> san khau -> tiet muc theo nhip -> tong ket -> loi cam on.
// Khung trang va chu o ⚡tong-ket-nam.blade.php; tep nay ve canh, dieu khien cuon va noi cac phan lai voi nhau.
import { Sanh } from './sanh.js';
import { SanKhau, boTriNguoi, nguoiTrongAnh } from './san-khau.js';
import { veCanhCua } from './dien.js';
import { maRieng } from './net-ve.js';
import { SO_LIEU, anhMon, tien } from './du-lieu.js';
import { dungTongKet } from './tong-ket.js';
import { ThuPhap, dungCamOn } from './thu-phap.js';
import { Loa } from './nhip.js';
import { TietMuc } from './tiet-muc.js';
import { dungQua } from './qua.js';

const $ = (s, g = document) => g.querySelector(s), $$ = (s, g = document) => [...g.querySelectorAll(s)];
const doi = (ms) => new Promise((r) => setTimeout(r, ms));
const tinh = matchMedia('(prefers-reduced-motion: reduce)').matches;
const cua = $('#cua-dien'), dien = $('#dien'), sanChau = $('#san-chau'), canh = $('.canh'), tongKetEl = $('#tong-ket');
/** ?rem=mo: quay lai trang (dang nhap xong, bam lui tu trang khac) thi vao thang san khau da mo rem. */
const daMo = new URLSearchParams(location.search).get('rem') === 'mo', NHO_CUON = 'recap-cuon';

/* ---------- san chau va san khau ---------- */
const sanh = new Sanh($('#troi'), { tinh, nguoiSanKhau: nguoiTrongAnh });
/** Tiet muc va ke hang lay cac mon cua ky mo san (nam moi nhat). Khach chua co mon nao thi rem mo kieu thuong. */
const KY = SO_LIEU?.ky[0], MON = KY?.dat ?? [];
const BANG_CUOI = KY ? [`Năm ${KY.nam} bạn đã mua`, `${KY.mon} món, ${KY.don} đơn`] : ['Chúc mừng năm mới', '2027'];
const sk = new SanKhau($('#san-khau'), {
  tinh, dien: dienTietMuc,
  khiBan: () => { if (!tinh) [[0.2, 0.2, 'mai'], [0.8, 0.16, 'dao'], [0.5, 0.12, 'mai'], [0.32, 0.3, 'dao'], [0.68, 0.32, 'mai']].forEach(([x, y, k], i) => setTimeout(() => sanh.phao.ban(x, y, k), i * 240)); },
  khiMo: () => { sk.bang(...BANG_CUOI); daMoRem(); moTongKet(); if (!KY) sk.khiBan(); },
});
let daDung = false;
/** Noi dung sau rem chi dung khi rem mo, luc do moi co be rong de ve bieu do. */
function moTongKet() {
  tongKetEl.hidden = false; if (daDung) return; daDung = true;
  canh.classList.add('co-may'); document.documentElement.classList.add('da-mo-rem');
  if (SO_LIEU) dungTongKet(tongKetEl, { tinh });
  dungQua(tongKetEl, { tinh });
  const cam = $('.cam-on'), van = $('.cam-on__van', cam); dungCamOn(cam); new ThuPhap(cam, { tinh, anh: sanh.anh });
  // khach doi ngon ngu: bo dich ghi lang vao doan van, luc do hien ban dich thay cho chu viet tay
  const doiChu = () => cam.classList.toggle('ban-dich', !!van.lang && van.lang !== 'vi'); new MutationObserver(doiChu).observe(van, { attributeFilter: ['lang'] }); doiChu();
  if (!daMo) { const u = new URL(location.href); u.searchParams.set('rem', 'mo'); history.replaceState(history.state, '', u); }
}
$('#ke').innerHTML = MON.map((_, i) => `<span class="ke__mon" style="--i:${i}"><img alt="" width="440" height="440"></span>`).join('');
$$('#ke img').forEach((o, i) => { o.src = anhMon(MON[i]); });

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
  // it mon thi ke hep lai cho cac mon dung giua
  Object.entries({ '--bh': Math.min(172, k.mai * 0.8), '--dk': Math.min(1, mieng / 800), '--ra': doc ? 240 : 170, '--ke-cot': Math.max(1, Math.min(cot, MON.length)), '--ke-o': Math.min(doc ? 206 : 150, coO(hang)), '--ke-tren': keTren }).forEach(([a, b]) => st.setProperty(a, b));
  sk.dat(sanh.sk, k); if (tmSan) napTietMuc();
}
$('#san-khau').style.setProperty('--dk', 1);

const chuDan = (a, b) => { const o = $('#chu-dan'); $('b', o).textContent = a; $('span', o).textContent = b; o.hidden = !a && !b; };
const hienNut = (...ds) => ['nut-di', 'nut-toi', 'nut-keo', 'nut-lai', 'nut-xem'].forEach((i) => { $(`#${i}`).hidden = !ds.includes(i); });
const cuoiDuong = () => sanChau.offsetHeight - canh.offsetHeight;
const daMoRem = () => { chuDan(KY ? `Tổng cộng ${tien(KY.tong)}` : 'Chúc mừng năm mới 2027', ''); hienNut(...(tmSan ? ['nut-lai'] : []), 'nut-xem'); };
const choKeo = () => { chuDan('', tmSan && !loa.tat ? 'Có tiếng trống, bạn bật loa nhé' : ''); hienNut('nut-keo'); };

/* ---------- tiet muc giat theo nhip, chay ngay khi keo rem ---------- */
const quay = $('#quay'), loa = new Loa(); let tm = null, tmSan = null;
/** Dung san trong luc khach di qua sanh. May khong ve duoc bang WebGL thi tmSan ve null, rem mo kieu thuong. */
function napTietMuc() {
  if (tinh || tm === false || !MON.length) return;
  tm ??= new TietMuc(quay, { mon: MON.map((m) => ({ ...m, anh: anhMon(m) })), tong: KY.tong, nam: KY.nam });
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
// Trinh duyet chi cho phat tieng sau khi khach cham vao trang nay, nen mo khoa ngay tu cu cham dau tien.
if (MON.length && !tinh) ['pointerup', 'touchend', 'click'].forEach((s) => addEventListener(s, () => loa.moKhoa(), { passive: true, capture: true }));

/* ---------- di trong san chau ---------- */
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
$('#nut-keo').addEventListener('click', () => sk.moMan());
$('#nut-xem').addEventListener('click', () => tongKetEl.scrollIntoView({ behavior: tinh ? 'auto' : 'smooth' }));

let sanSang = false, yTruoc = 0, cuoiCu = 0;
/** Xoay man hinh lam doi chieu dai quang duong: giu nguyen cho dang dung trong sanh. */
function giuCho() {
  const p = sanh.pDich, trongSanh = yTruoc <= cuoiCu + 2, thua = yTruoc - cuoiCu; datKichThuoc(); cuoiCu = cuoiDuong();
  scrollTo(0, trongSanh ? p * cuoiCu : cuoiCu + thua); di.y = yTruoc = scrollY; if (tinh) sanh.ve(0, 0);
}
function theoCuon() {
  if (!sanSang) return;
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

/* ---------- vao trang ---------- */
const docCuon = () => { try { return Number(sessionStorage.getItem(NHO_CUON)); } catch { return 0; } };
addEventListener('pagehide', () => { try { sessionStorage.setItem(NHO_CUON, daDung ? Math.round(scrollY) : 0); } catch { /* khong luu duoc thi lan sau dung o san khau */ } });

async function vao() {
  history.scrollRestoration = 'manual'; ['trai', 'phai'].forEach((b) => { $(`.cua-dien__canh--${b}`).innerHTML = maRieng(veCanhCua(b, Math.round((innerWidth / 2 / innerHeight) * 1000))); });
  datKichThuoc(); await Promise.all([sanh.nap(), document.fonts?.ready, doi(tinh || daMo ? 0 : 900)]);
  if (daMo) { // rem da mo tu truoc: dung ca phan duoi roi dua khach ve dung cho cu
    sk.moSan(); sk.bang(...BANG_CUOI); moTongKet(); sanSang = true; cuoiCu = cuoiDuong(); scrollTo(0, Math.max(cuoiCu, docCuon())); sanh.p = 1; yTruoc = 0; theoCuon(); if (scrollY <= sanChau.offsetHeight - 20) sanh.chay(); sanh.ve(0, 0); napTietMuc();
  } else {
    scrollTo(0, 0); sanSang = true; sanh.p = sanh.pDich = 0; chuDan('Mười hai linh thú đứng chầu', 'Bên trái là nam, bên phải là nữ'); hienNut('nut-di', 'nut-toi'); nutDi(); sanh.chay(); napTietMuc();
  }
  await Promise.all($$('#ke img').map((o) => o.decode().catch(() => {}))); if (tinh) await doi(500); // giam chuyen dong thi cua bien mat ngay, nen cho canh ben trong ve xong
  cua.classList.add('mo'); if (document.activeElement === document.body) dien.focus({ preventScroll: true });
  await doi(tinh ? 0 : 1500); if (!daMo && !tinh && !di.dang && scrollY < 8) batDi(1);
  await doi(tinh ? 0 : 800); cua.hidden = true;
}
// Canh khong ve duoc thi bo san chau, mo thang phan tong ket de khach van xem duoc nhung mon da mua.
vao().catch((e) => { console.error(e); sanh.dung(); sanChau.hidden = true; cua.hidden = true; moTongKet(); });
