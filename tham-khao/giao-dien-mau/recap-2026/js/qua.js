// Ba hop qua: moi hop mot san pham boc ngau nhien, giam nua gia, the phu hoa mai hoa dao. Giu ket qua trong phien.
import { SP, bocQua, nuaGia, tien } from './du-lieu.js';
import { banHat } from './hat-sang.js';
import { veChum, veDau, veHop, veNhanh } from './hoa-canh.js';

const $ = (s, g = document) => g.querySelector(s), $$ = (s, g = document) => [...g.querySelectorAll(s)], KHOA = 'recap-2026-qua';
const HOP = [['#ff8fa8', '#ffb3c4', '#ffd23f'], ['#ffc53a', '#ffdf83', '#e0416c'], ['#35b9a4', '#86dccd', '#ff8fa8']], THU = ['thứ nhất', 'thứ hai', 'thứ ba'];
let nho = null;
const doc = () => { if (nho) return nho; try { nho = JSON.parse(sessionStorage.getItem(KHOA)); } catch { nho = null; } if (!nho?.ma?.every((m) => SP[m])) nho = { ma: bocQua(), mo: [] }; return nho; };
const luu = () => { try { sessionStorage.setItem(KHOA, JSON.stringify(nho)); } catch { /* trinh duyet chan luu thi giu trong trang */ } };
export const quaDaMo = () => { const q = doc(); return q.ma.filter((_, i) => q.mo.includes(i)); };

/** The san pham ngay Tet: van la the .sp cua cua hang, them nhanh hoa, con dau va gia moi. */
export function theTet(ma, lop = '') {
  const s = SP[ma], moi = nuaGia(s.gia);
  return `<div class="sp sp--tet ${lop}" data-ma="${ma}"><span class="sp-tet__mai">${veNhanh('mai')}</span><span class="sp-tet__dao">${veNhanh('dao')}</span><span class="sp-tet__chum">${veChum()}</span><div class="sp__anh"><img src="${s.anh}" alt="" width="440" height="440"><span class="sp-tet__dau">${veDau('50%')}</span></div><div class="sp__than"><h3>${s.ten}</h3><p class="sp__bien-the">${s.nhom}</p><p class="sp__gia"><span class="an-chu">Giá quà </span><span class="gia-moi">${tien(moi)}</span> <s><span class="an-chu">Giá cũ </span>${tien(s.gia)}</s></p><p class="sp-tet__bot">Bớt ${tien(s.gia - moi)}</p></div></div>`;
}

export const KHUNG_QUA = `<section class="rx rx-qua" aria-labelledby="rx-qua-ten"><div class="rx-khung"><h2 id="rx-qua-ten">Ba món quà đầu năm</h2><p class="rx-mo">Mỗi hộp giấu một món giảm nửa giá, bốc ngẫu nhiên cho riêng bạn. Chạm vào hộp để mở.</p>
<ul class="qua-ds" id="qua-ds">${HOP.map((m, i) => `<li class="qua" data-i="${i}"><div class="qua__tia tia-sang" aria-hidden="true"></div><div class="qua__cot" aria-hidden="true"></div><button class="qua__hop" type="button" aria-label="Mở hộp quà ${THU[i]}">${veHop(m, `hop-${i}`)}</button><div class="qua__the" aria-live="polite"></div></li>`).join('')}</ul>
<p class="qua__cuoi"><button class="nut-trang" type="button" id="qua-lai">Bốc lại ba món khác</button><span>Nút này chỉ có ở bản xem thử.</span></p></div></section>`;

const doi = (ms) => new Promise((r) => setTimeout(r, ms));
/** So tien chay lui tu gia cu ve gia qua. */
function giaChay(o, tu, den, lau) {
  const t0 = performance.now(), khung = (t) => { const p = Math.min(1, (t - t0) / lau), e = 1 - (1 - p) ** 3; o.textContent = tien(p < 1 ? Math.round((tu + (den - tu) * e) / 500) * 500 : den); if (p < 1) requestAnimationFrame(khung); };
  requestAnimationFrame(khung);
}

export function dungQua({ tinh, khiDu = () => {} }) {
  const khu = $('.rx-qua');
  const mo = async (li, i, diu) => {
    const q = doc(), nut = $('.qua__hop', li), the = $('.qua__the', li), ma = q.ma[i]; if (li.classList.contains('mo') || nut.disabled) return; nut.disabled = true;
    if (!q.mo.includes(i)) { q.mo.push(i); luu(); }
    if (diu || tinh) { the.innerHTML = theTet(ma, 'no-san'); li.classList.add('mo'); return; }
    // hop nay len roi rung manh dan, anh sang tran qua khe nap
    khu.classList.add('toi-lai'); li.classList.add('dang-mo'); const tam = () => { const r = nut.getBoundingClientRect(); return [r.left + r.width / 2, r.top + r.height * 0.45]; };
    $('svg', nut).animate([[0, 0, 0, 1, 1], [0.07, 0, 0, 1.1, 0.86], [0.17, -46, -4, 0.94, 1.1], [0.27, 0, 0, 1.12, 0.86], [0.36, -26, 4, 0.96, 1.07], [0.45, 0, 0, 1.08, 0.92], [0.5, 0, -5, 1, 1], [0.56, 0, 6, 1.02, 1.02], [0.62, 0, -7, 1.03, 1.03], [0.68, 0, 8, 1.05, 1.05], [0.74, 0, -9, 1.07, 1.07], [0.8, 0, 9, 1.09, 1.09], [0.86, 0, -9, 1.11, 1.11], [0.93, 0, 0, 1.2, 0.8], [1, 0, 0, 1.04, 1.08]].map(([offset, y, xoay, a, b]) => ({ offset, transform: `translateY(${y}px) rotate(${xoay}deg) scale(${a}, ${b})` })), { duration: 1150, easing: 'ease-in-out' });
    setTimeout(() => banHat(...tam(), { so: 26, luc: 0.42, goc: -90, toe: 150, loai: ['vang'] }), 620); await doi(1130);
    // nap bat tung, cot sang va tia nang, phao giay
    the.innerHTML = theTet(ma); li.classList.add('mo'); const [x, y] = tam(); banHat(x, y, { so: 150, luc: 1.15, toe: 150, vong: 3 }); banHat(x, y, { so: 40, luc: 0.7, loai: ['mai', 'dao'] });
    const s = SP[ma], moi = nuaGia(s.gia), gia = $('.gia-moi', the); gia.textContent = tien(s.gia); await doi(1050); giaChay(gia, s.gia, moi, 750);
    await doi(820); const d = $('.sp-tet__dau', the).getBoundingClientRect(); banHat(d.left + d.width / 2, d.top + d.height / 2, { so: 30, luc: 0.42, vong: 1, mau: '#ff86a2', loai: ['vang', 'dao'] }); khu.classList.remove('toi-lai'); li.classList.remove('dang-mo');
    if (doc().mo.length === 3 && !$('.dang-mo', khu)) { await doi(500); [0.06, 0.94, 0.5].forEach((k, n) => setTimeout(() => banHat(innerWidth * k, innerHeight * 1.02, { so: 90, luc: 1.75, goc: [-68, -112, -90][n], toe: 44, loai: ['mai', 'dao', 'giay', 'vang'] }), n * 260)); khiDu(); }
  };
  const dat = () => $$('.qua').forEach((li, i) => { li.classList.remove('mo', 'dang-mo'); $('.qua__the', li).innerHTML = ''; $('.qua__hop', li).disabled = false; if (doc().mo.includes(i)) mo(li, i, true); });
  $$('.qua').forEach((li, i) => $('.qua__hop', li).addEventListener('click', () => mo(li, i)));
  $('#qua-lai').addEventListener('click', () => { nho = { ma: bocQua(), mo: [] }; luu(); khu.classList.remove('toi-lai'); dat(); $('.qua__hop').focus({ preventScroll: true }); });
  dat();
}
