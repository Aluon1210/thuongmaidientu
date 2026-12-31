// Phan tong ket sau rem: day phoi cac mon da mua, bang vang 5 mon dat nhat, canh dieu theo thang, linh thu ke chuyen.
// Khung va chu tinh nam o trang Blade; o day chi dien so lieu cua ky dang chon.
import { SO_LIEU, anhMon, tien, tienGon } from './du-lieu.js';
import { banHat } from './hat-sang.js';
import { veLinhThu } from './linh-thu.js';
import { maRieng } from './net-ve.js';

const $ = (s, g = document) => g.querySelector(s), $$ = (s, g = document) => [...g.querySelectorAll(s)];
const the = (ten, lop, chu) => { const e = document.createElement(ten); if (lop) e.className = lop; if (chu !== undefined) e.textContent = chu; return e; };
const HANG = ['Trạng nguyên', 'Bảng nhãn', 'Thám hoa', 'Hoàng giáp', 'Đồng tiến sĩ'], DEM = ['Món', 'Hai món', 'Ba món', 'Bốn món', 'Năm món'];
const hinh = (m) => { const anh = new Image(440, 440); anh.src = anhMon(m); anh.alt = ''; anh.loading = 'lazy'; return anh; };

export function dungTongKet(goc, { tinh }) {
  let ky = SO_LIEU.ky[0];
  const dau = (ma, g) => maRieng(veLinhThu(ma, g)).replace('viewBox="-210 -80 420 760"', 'viewBox="-150 60 300 300"').replace('width="420" height="760"', '');

  function vePhoi(t) {
    const ds = []; let truoc = '';
    for (const m of t.dong) {
      const k = `${m.nam}-${m.thang}`, li = the('li', 'to-tranh'), to = the('article', 'to-tranh__giay');
      if (k !== truoc) { li.append(the('span', 'to-tranh__thang', t.nam ? `Tháng ${m.thang}` : `Tháng ${m.thang}/${m.nam}`)); truoc = k; }
      to.append(hinh(m), the('h3', '', m.ten), the('p', 'to-tranh__gia', tien(m.tien)), the('p', 'to-tranh__sl', `${m.sl > 1 ? `Số lượng ${m.sl}, ` : ''}${m.ngay}`)); li.append(to); ds.push(li);
    }
    $('#phoi ul').replaceChildren(...ds); $('#phoi').scrollLeft = 0;
    $('#rx-mon-mo').textContent = `${t.don} đơn, ${t.mon} món, tổng cộng ${tien(t.tong)}.`; $('#rx-mon-nua').hidden = !t.conNua; nutPhoi();
  }
  function veVang(t) {
    const nam = t.dat.slice(0, 5), max = nam[0].gia || 1; $('#rx-vang-ten').textContent = `${DEM[nam.length - 1]} đắt nhất`;
    $('#bang-vang').replaceChildren(...nam.map((m, i) => {
      const li = the('li', i ? '' : 'bang-vang__nhat'), chu = the('div', 'bang-vang__chu'), thanh = the('div', 'bang-vang__thanh'), o = the('i'), khung = the('div', 'bang-vang__anh');
      chu.append(the('span', 'bang-vang__hang', HANG[i]), the('h3', '', m.ten), the('p', 'bang-vang__gia', tien(m.gia)));
      thanh.setAttribute('aria-hidden', 'true'); o.style.setProperty('--ti', m.gia / max); thanh.append(o); khung.append(hinh(m)); li.append(khung, chu, thanh); return li;
    }));
  }
  function veDieu(t) {
    $('.rx-dieu').hidden = !t.tong; const hop = $('#dieu'), w = hop.clientWidth; if (w < 200 || !t.tong) return;
    const h = w < 700 ? 340 : 400, le = Math.max(0, (w - 1120) / 2), L = w < 700 ? 66 : le + 72, R = w < 700 ? 14 : le + 10, T = 34, B = 58, max = Math.max(...t.thang), muoi = 10 ** Math.floor(Math.log10(max)), buoc = [0.2, 0.5, 1, 2, 5].map((b) => b * muoi).find((b) => max / b <= 4.2), tran = Math.ceil((max * 1.04) / buoc) * buoc, y0 = h - B;
    const X = (i) => L + ((w - L - R) / 12) * (i + 0.5), Y = (v) => y0 - (v / tran) * (y0 - T), cao = t.thang.indexOf(max), ns = 'http://www.w3.org/2000/svg';
    const vach = Array.from({ length: Math.round(tran / buoc) }, (_, i) => (i + 1) * buoc);
    const co = w < 700 ? 0.82 : 1.15, dieu = (y, mau = '#e0416c') => `${y0 - y > 58 * co ? '<path d="M0,15 C10,22 -8,30 3,39 C9,45 -4,49 0,56" fill="none" stroke="#e0416c" stroke-width="2" stroke-linecap="round"/>' : ''}<path d="M0,-17 L13,-2 L0,17 L-13,-2Z" fill="${mau}" stroke="#fff" stroke-width="2.4" stroke-linejoin="round"/><path d="M0,-17 V17 M-13,-2 H13" stroke="#fff" stroke-width="1.4"/>`;
    const doi = Array.from({ length: 25 }, (_, i) => `${i ? 'L' : 'M'}${(w * i) / 24},${y0 - 5 - 5 * Math.sin(i * 0.9)}`).join(' ');
    $('.dieu__ve').innerHTML = `<svg xmlns="${ns}" viewBox="0 0 ${w} ${h}" width="${w}" height="${h}" role="group" aria-label="Biểu đồ số tiền mua theo tháng, cao nhất tháng ${cao + 1}: ${tien(max)}">
      ${vach.map((v) => `<path d="M${L},${Y(v)} H${w - R}" stroke="#143b57" stroke-opacity=".14"/><text x="${L - 8}" y="${Y(v) + 4}" text-anchor="end" class="dieu__truc">${tienGon(v).replace(' triệu', ' tr')}</text>`).join('')}
      <path d="${doi} V${h} H0Z" fill="#8fd08a"/><path d="${doi} V${h} H0Z" fill="#6fbf72" transform="translate(0 16)"/>
      ${t.thang.map((v, i) => `<text x="${X(i)}" y="${h - 14}" text-anchor="middle" class="dieu__thang">${i + 1}</text>`).join('')}
      ${t.thang.map((v, i) => `<g class="dieu__mot" tabindex="0" role="img" data-i="${i}" aria-label="Tháng ${i + 1}: ${v ? tien(v) : 'không mua'}"><rect x="${X(i) - (w - L - R) / 24}" y="${T - 20}" width="${(w - L - R) / 12}" height="${y0 - T + 30}" fill="transparent"/><path class="dieu__day" fill="none" stroke="#143b57" stroke-opacity=".55" stroke-width="1.6"/><g class="dieu__canh">${v ? dieu(Y(v)) : dieu(y0, '#a7bfcc')}</g><text class="dieu__tien" text-anchor="middle" opacity="0">${v ? tienGon(v) : ''}</text></g>`).join('')}
      <text x="${Math.min(Math.max(X(cao), L + 52), w - R - 52)}" y="${Y(max) - (w < 700 ? 22 : 30)}" text-anchor="middle" class="dieu__dinh">${tienGon(max)}</text></svg>`;
    datDieu($$('.dieu__mot').map((g) => { const i = +g.dataset.i; return { i, v: t.thang[i], x: X(i), y: Y(t.thang[i]), xoay: (t.thang[i] ? 9 : 64) * (i % 2 ? 1 : -1), canh: $('.dieu__canh', g), day: $('.dieu__day', g), tien: $('.dieu__tien', g), thang: $$('.dieu__thang')[i] }; }), { y0, co, w, dinh: cao, tong: t.tong, ten: t.nam ? `Cả năm ${t.nam}` : 'Tất cả' });
    $('#rx-dieu-mo').textContent = `Diều bay càng cao, tháng đó bạn mua càng nhiều${t.nam ? '' : ' (cộng các năm)'}. Cao nhất là tháng ${cao + 1}. Chạm vào một cánh diều để xem số tiền.`;
    $('.dieu__bang tbody').replaceChildren(...t.thang.map((v, i) => { const tr = the('tr'), th = the('th', '', `Tháng ${i + 1}`); th.scope = 'row'; tr.append(th, the('td', '', v ? tien(v) : 'Không mua')); return tr; }));
    const chu = $('.dieu__chu'), hien = (g) => { const i = +g.dataset.i, v = t.thang[i]; chu.replaceChildren(the('strong', '', v ? tien(v) : 'Không mua'), the('span', '', `Tháng ${i + 1}`)); chu.hidden = false; const rc = chu.offsetWidth / 2 + 8; chu.style.left = `${Math.max(rc, Math.min(w - rc, X(i)))}px`; const tren = Y(v) - 30 - chu.offsetHeight; chu.style.top = `${tren < -20 ? Y(v) + 58 * co : tren}px`; $$('.dieu__mot').forEach((m) => m.classList.toggle('chon', m === g)); }, an = () => { chu.hidden = true; $$('.dieu__mot').forEach((m) => m.classList.remove('chon')); };
    an(); $$('.dieu__mot').forEach((g) => { g.addEventListener('pointerenter', () => hien(g)); g.addEventListener('click', () => hien(g)); g.addEventListener('focus', () => hien(g)); g.addEventListener('blur', an); g.addEventListener('pointerleave', (e) => e.pointerType === 'mouse' && an()); });
  }
  /* Dieu bay len lan luot tung thang: moi canh cat canh sau canh truoc 0,55 giay, len toi noi thi dung dua theo gio. */
  const NHIP_DIEU = 0.55, LEN = 1.35, dem = $('.dieu__dem'), bay = { ds: [], t: 0, chay: false, thay: false };
  function datDieu(ds, o) { Object.assign(bay, { ds, o, t: tinh ? 99 : 0, dang: -1 }); $('#dieu').classList.toggle('dang-bay', !tinh); khungDieu(0); if (bay.thay) chayDieu(); }
  function khungDieu(dt) {
    const { ds, o } = bay, t = (bay.t += dt), het = ds.length * NHIP_DIEU + LEN;
    ds.forEach((d, n) => {
      const p = Math.max(0, Math.min(1, (t - n * NHIP_DIEU) / LEN)), e = 1 + 2.2 * (p - 1) ** 3 + 1.2 * (p - 1) ** 2, yen = tinh || !d.v, gio = yen ? 0 : Math.sin(t * 1.5 + d.i * 0.9), lac = Math.sin(p * 9 + d.i) * (1 - p) * 15, hien = p > 0 ? 1 : 0;
      const x = d.x + lac + gio * 3.4 * o.co * p, y = o.y0 - (o.y0 - d.y) * e + (yen ? 0 : Math.cos(t * 1.9 + d.i) * 2.2 * p);
      d.canh.setAttribute('transform', `translate(${x} ${y}) rotate(${d.xoay * p + lac * 2.4 + gio * 5}) scale(${o.co * Math.min(1, 0.35 + p * 1.6)})`); d.canh.setAttribute('opacity', hien); d.day.setAttribute('opacity', hien);
      d.day.setAttribute('d', `M${d.x},${o.y0} Q${(d.x + x) / 2 + 7 + lac * 0.6 + gio * 5},${(o.y0 + y) / 2} ${x},${Math.min(y + 12 * o.co, o.y0)}`);
      const luc = t - n * NHIP_DIEU - LEN * 0.45; d.tien.setAttribute('opacity', tinh || d.i === o.dinh ? 0 : Math.max(0, Math.min(1, luc * 5, (1.25 - luc) * 3))); d.tien.setAttribute('x', Math.max(28, Math.min(o.w - 28, x))); d.tien.setAttribute('y', y - 24 * o.co);
    });
    const n = t >= het - 0.5 ? ds.length : Math.floor(t / NHIP_DIEU); if (n === bay.dang) return;
    // bang dem doi theo thang dang cat canh, cuoi cung la ca nam
    bay.dang = n; const d = ds[n], cao = ds.find((k) => k.i === o.dinh); ds.forEach((k, j) => k.thang.classList.toggle('dang', j === n)); $('b', dem).textContent = d ? `Tháng ${d.i + 1}` : o.ten; $('span', dem).textContent = d && !d.v ? 'Không mua' : tien(d ? d.v : o.tong); if (d) dem.setAttribute('aria-hidden', 'true'); else dem.removeAttribute('aria-hidden'); dem.classList.remove('nay'); void dem.offsetWidth; dem.classList.add('nay');
    if (!d) { $('#dieu').classList.remove('dang-bay'); if (!tinh && cao && bay.thay) { const r = $('#dieu').getBoundingClientRect(); banHat(r.left + cao.x, r.top + cao.y, { so: 46, luc: 0.5, vong: 1, loai: ['vang', 'dao', 'mai'] }); } }
  }
  function chayDieu() { if (bay.chay || tinh) return; bay.chay = true; let truoc = 0; const v = (now) => { if (!bay.thay) { bay.chay = false; return; } khungDieu(Math.min(0.05, truoc ? (now - truoc) / 1000 : 0)); truoc = now; requestAnimationFrame(v); }; requestAnimationFrame(v); }
  new IntersectionObserver(([e]) => { bay.thay = e.intersectionRatio > 0.4; if (bay.thay) chayDieu(); }, { threshold: [0, 0.41] }).observe($('#dieu'));
  /** Cau nao khong co so lieu thi bo han, khong ke cau trong. */
  function veKe({ nhieu, nhom, lon, mon }) {
    const { diem } = SO_LIEU, CAU = [
      ['ty', 'nam', nhieu.sl > 1 ? ['Chuột đếm từng món: bạn mua nhiều nhất là ', nhieu.ten, `, số lượng ${nhieu.sl.toLocaleString('vi-VN')}.`] : mon > 1 ? ['Chuột đếm từng món: bạn mua ', `${mon} món khác nhau`, ', mỗi món một lần.'] : ['Chuột đếm đi đếm lại: bạn mua đúng một món, ', nhieu.ten, '.']],
      nhom && ['thin', 'nu', nhom.motMinh ? ['Rồng để ý: mọi món bạn mua đều thuộc nhóm ', nhom.ten.toLowerCase(), '.'] : ['Rồng để ý: ', nhom.ten.toLowerCase(), ` chiếm ${nhom.phanTram}% số tiền, nhiều hơn mọi nhóm hàng khác.`]],
      lon && ['ngo', 'nu', ['Ngựa nhớ ngày chạy đơn lớn nhất: ', lon.ngay, `, trị giá ${tien(lon.tien)}.`]],
      diem && ['hoi', 'nam', ['Heo giữ ống tiết kiệm: bạn đang có ', `${diem.so.toLocaleString('vi-VN')} điểm`, `, đổi được ${tien(diem.tien)}.`]],
    ].filter(Boolean);
    $('#ke-chuyen').replaceChildren(...CAU.map(([ma, g, [a, b, c]]) => { const li = the('li'), h = the('span', 'ke-chuyen__mat'), p = the('p'); h.innerHTML = dau(ma, g); p.append(a, the('strong', '', b), c); li.append(h, p); return li; }));
  }
  function ve() { vePhoi(ky); veVang(ky); veDieu(ky); veKe(ky); }
  const phoi = $('#phoi'), nut = $$('[data-phoi]');
  function nutPhoi() { nut[0].disabled = phoi.scrollLeft < 8; nut[1].disabled = phoi.scrollLeft > phoi.scrollWidth - phoi.clientWidth - 8; }
  phoi.addEventListener('scroll', nutPhoi, { passive: true });
  nut.forEach((n) => n.addEventListener('click', () => phoi.scrollBy({ left: +n.dataset.phoi * Math.max(210, phoi.clientWidth * 0.72), behavior: tinh ? 'auto' : 'smooth' })));
  $$('.chon-nam button').forEach((n) => n.addEventListener('click', () => { ky = SO_LIEU.ky.find((k) => k.nam === +n.dataset.nam); $$('.chon-nam button').forEach((m) => m.setAttribute('aria-pressed', m === n)); ve(); }));
  let w0 = 0; new ResizeObserver(() => { const w = $('#dieu').clientWidth; if (w > 200 && w !== w0) { w0 = w; veDieu(ky); nutPhoi(); } }).observe($('#dieu'));
  ve();
}
