// Ba hop qua: moi hop mot san pham boc ngau nhien, giam nua gia, the phu hoa mai hoa dao. Giu ket qua trong phien.
import { SP, bocQua, nuaGia, tien } from './du-lieu.js';
import { tungCanh, veChum, veDau, veHop, veNhanh } from './hoa-canh.js';

const $ = (s, g = document) => g.querySelector(s), $$ = (s, g = document) => [...g.querySelectorAll(s)], KHOA = 'recap-2026-qua';
const HOP = [['#ff8fa8', '#ffb3c4', '#ffd23f'], ['#ffc53a', '#ffdf83', '#e0416c'], ['#35b9a4', '#86dccd', '#ff8fa8']], THU = ['thứ nhất', 'thứ hai', 'thứ ba'];
let nho = null;
const doc = () => { if (nho) return nho; try { nho = JSON.parse(sessionStorage.getItem(KHOA)); } catch { nho = null; } if (!nho?.ma?.every((m) => SP[m])) nho = { ma: bocQua(), mo: [] }; return nho; };
const luu = () => { try { sessionStorage.setItem(KHOA, JSON.stringify(nho)); } catch { /* trinh duyet chan luu thi giu trong trang */ } };
export const quaDaMo = () => { const q = doc(); return q.ma.filter((_, i) => q.mo.includes(i)); };

/** The san pham ngay Tet: van la the .sp cua cua hang, them nhanh hoa, con dau va gia moi. */
export function theTet(ma, lop = '') {
  const s = SP[ma], moi = nuaGia(s.gia);
  return `<div class="sp sp--tet ${lop}" data-ma="${ma}"><span class="sp-tet__mai">${veNhanh('mai')}</span><span class="sp-tet__dao">${veNhanh('dao')}</span><span class="sp-tet__chum">${veChum()}</span><div class="sp__anh"><img src="${s.anh}" alt="" width="440" height="440"><span class="sp-tet__dau">${veDau('50%')}</span></div><div class="sp__than"><h3>${s.ten}</h3><p class="sp__bien-the">${s.nhom}</p><p class="sp__gia"><span class="an-chu">Giá quà </span>${tien(moi)} <s><span class="an-chu">Giá cũ </span>${tien(s.gia)}</s></p><p class="sp-tet__bot">Bớt ${tien(s.gia - moi)}</p></div></div>`;
}

export const KHUNG_QUA = `<section class="rx rx-qua" aria-labelledby="rx-qua-ten"><div class="rx-khung"><h2 id="rx-qua-ten">Ba món quà đầu năm</h2><p class="rx-mo">Mỗi hộp giấu một món giảm nửa giá, bốc ngẫu nhiên cho riêng bạn. Chạm vào hộp để mở.</p>
<ul class="qua-ds" id="qua-ds">${HOP.map((m, i) => `<li class="qua" data-i="${i}"><button class="qua__hop" type="button" aria-label="Mở hộp quà ${THU[i]}">${veHop(m, `hop-${i}`)}</button><div class="qua__the" aria-live="polite"></div></li>`).join('')}</ul>
<p class="qua__cuoi"><button class="nut-trang" type="button" id="qua-lai">Bốc lại ba món khác</button><span>Nút này chỉ có ở bản xem thử.</span></p></div></section>`;

export function dungQua({ tinh, khiDu = () => {} }) {
  const mo = (li, i, diu) => {
    const q = doc(), nut = $('.qua__hop', li), the = $('.qua__the', li); if (li.classList.contains('mo')) return;
    if (!diu && !tinh) { const r = nut.getBoundingClientRect(); tungCanh(r.left + r.width / 2, r.top + r.height * 0.42); }
    the.innerHTML = theTet(q.ma[i]); if (diu) the.firstElementChild.classList.add('no-san'); li.classList.add('mo'); nut.disabled = true;
    if (!q.mo.includes(i)) { q.mo.push(i); luu(); } if (q.mo.length === 3) khiDu();
  };
  const dat = () => $$('.qua').forEach((li, i) => { li.classList.remove('mo'); $('.qua__the', li).innerHTML = ''; $('.qua__hop', li).disabled = false; if (doc().mo.includes(i)) mo(li, i, true); });
  $$('.qua').forEach((li, i) => $('.qua__hop', li).addEventListener('click', () => mo(li, i)));
  $('#qua-lai').addEventListener('click', () => { nho = { ma: bocQua(), mo: [] }; luu(); dat(); $('.qua__hop').focus({ preventScroll: true }); });
  dat();
}
