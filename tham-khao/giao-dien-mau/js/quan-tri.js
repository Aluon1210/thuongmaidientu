// Khung chung cho 3 trang quan tri mau: thanh ben theo vai tro, bo chon "Dang lam o", bieu do SVG, duyet/xac nhan.
// Moi trang goi QT.batDau({ vaiTro, capNhat }) o cuoi trang. Du lieu sinh co dinh theo hat giong de tong khop nhau.
(() => {
  const $ = (s, g = document) => g.querySelector(s);
  const $$ = (s, g = document) => [...g.querySelectorAll(s)];
  const NGAY_CUOI = new Date(2026, 11, 22);

  // ---------- Dinh dang so ----------
  const vn = (n, le = 0) => n.toLocaleString('vi-VN', { minimumFractionDigits: le, maximumFractionDigits: le });
  const tien = (v) => v >= 1e9 ? `${vn(v / 1e9, 2)} tỷ` : v >= 1e6 ? `${vn(v / 1e6, (v / 1e6) % 1 ? 1 : 0)} tr` : `${vn(Math.round(v / 1000) * 1000)}đ`;
  const ngayNgan = (d) => `${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`;

  // ---------- Du lieu mau co dinh ----------
  function ngauNhien(hat) {
    return () => { hat = (hat + 0x6d2b79f5) | 0; let t = Math.imul(hat ^ (hat >>> 15), 1 | hat); t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t; return ((t ^ (t >>> 14)) >>> 0) / 4294967296; };
  }
  const HE_SO_THU = [1.32, 0.86, 0.9, 0.92, 0.97, 1.08, 1.22]; // Chu nhat .. Thu bay
  // Doanh thu tung ngay, ket thuc o NGAY_CUOI lui `lui` ngay
  function chuoiNgay(goc, soNgay, hat, lui = 0) {
    const r = ngauNhien(hat);
    return Array.from({ length: soNgay }, (_, i) => {
      const d = new Date(NGAY_CUOI); d.setDate(d.getDate() - (soNgay - 1 - i) - lui);
      return { d, gt: goc * HE_SO_THU[d.getDay()] * (0.9 + r() * 0.2) };
    });
  }
  const tong = (ds) => ds.reduce((s, x) => s + x.gt, 0);
  const chenh = (moi, cu) => (moi - cu) / cu * 100;

  // ---------- Bieu do duong (mot hoac vai chuoi) ----------
  function trucDep(max) {
    const buoc = 10 ** Math.floor(Math.log10(max / 4));
    const b = [1, 2, 2.5, 5, 10].map((k) => k * buoc).find((k) => max / k <= 4.5);
    return { buoc: b, dinh: Math.ceil(max / b) * b };
  }
  function veDuong(el, chuoi, { soSanh = null, cao = 260 } = {}) {
    const rong = el.clientWidth || 600;
    const tr = 52, ph = chuoi.length > 1 ? 72 : 12, tren = 12, duoi = 26;
    const n = chuoi[0].du.length;
    const max = Math.max(...chuoi.flatMap((c) => c.du.map((x) => x.gt)), ...(soSanh ? soSanh.map((x) => x.gt) : [0]));
    const { buoc, dinh } = trucDep(max);
    const X = (i) => tr + (i * (rong - tr - ph)) / Math.max(1, n - 1);
    const Y = (v) => tren + (1 - v / dinh) * (cao - tren - duoi);
    const duongCua = (du) => du.map((x, i) => `${i ? 'L' : 'M'}${X(i).toFixed(1)},${Y(x.gt).toFixed(1)}`).join('');
    let svg = `<svg viewBox="0 0 ${rong} ${cao}" role="img" aria-label="${el.dataset.moTa || 'Biểu đồ'}">`;
    for (let v = 0; v <= dinh + 1; v += buoc) svg += `<line class="luoi-ngang" x1="${tr}" x2="${rong - ph}" y1="${Y(v)}" y2="${Y(v)}"/><text class="truc-chu" x="${tr - 8}" y="${Y(v) + 4}" text-anchor="end">${v ? tien(v).replace(' ', '\u00a0') : '0'}</text>`;
    const nhay = Math.ceil(n / 7);
    chuoi[0].du.forEach((x, i) => { if (i % nhay === 0 || i === n - 1) svg += `<text class="truc-chu" x="${X(i)}" y="${cao - 6}" text-anchor="middle">${x.nhan || ngayNgan(x.d)}</text>`; });
    if (soSanh) svg += `<path class="duong-so-sanh" d="${duongCua(soSanh)}"/>`;
    if (chuoi.length === 1) svg += `<path class="vung" fill="${chuoi[0].mau}" d="${duongCua(chuoi[0].du)}L${X(n - 1)},${Y(0)}L${X(0)},${Y(0)}Z"/>`;
    chuoi.forEach((c) => { svg += `<path class="duong" stroke="${c.mau}" d="${duongCua(c.du)}"/>`; });
    // Nhan truc tiep o cuoi duong khi co nhieu chuoi (giam phu thuoc vao chu giai)
    if (chuoi.length > 1) {
      const ys = chuoi.map((c) => Y(c.du[n - 1].gt)).map((y, i) => ({ y, i })).sort((a, b) => a.y - b.y);
      ys.forEach((o, k) => { if (k && o.y - ys[k - 1].y < 14) o.y = ys[k - 1].y + 14; });
      ys.forEach((o) => { svg += `<text class="nhan-cuoi" x="${X(n - 1) + 10}" y="${o.y + 4}">${chuoi[o.i].ten}</text>`; });
    }
    svg += `<line class="vach" x1="0" x2="0" y1="${tren}" y2="${cao - duoi}" visibility="hidden"/>`;
    chuoi.forEach((c) => { svg += `<circle class="diem" r="5" fill="${c.mau}" visibility="hidden"/>`; });
    svg += `<rect x="${tr}" y="0" width="${rong - tr - ph}" height="${cao}" fill="transparent" class="vung-cham"/></svg><div class="goi-y"></div>`;
    el.innerHTML = svg;

    const vach = $('.vach', el), diem = $$('.diem', el), goiY = $('.goi-y', el);
    const hien = (i) => {
      vach.setAttribute('x1', X(i)); vach.setAttribute('x2', X(i)); vach.setAttribute('visibility', 'visible');
      chuoi.forEach((c, k) => { diem[k].setAttribute('cx', X(i)); diem[k].setAttribute('cy', Y(c.du[i].gt)); diem[k].setAttribute('visibility', 'visible'); });
      const x = chuoi[0].du[i];
      goiY.innerHTML = `${x.nhan || ngayNgan(x.d)}${x.d && !x.nhan ? ' · ' + ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][x.d.getDay()] : ''}<br>`
        + chuoi.map((c) => `${chuoi.length > 1 ? c.ten + ': ' : ''}<b>${tien(c.du[i].gt)}</b>`).join('<br>')
        + (soSanh ? `<br><span style="opacity:.7">Kỳ trước: ${tien(soSanh[i].gt)}</span>` : '');
      const yMin = Math.min(...chuoi.map((c) => Y(c.du[i].gt)));
      goiY.style.left = `${(X(i) / rong) * 100}%`; goiY.style.top = `${(yMin / cao) * el.querySelector('svg').getBoundingClientRect().height}px`;
      goiY.classList.add('hien');
    };
    const an = () => { vach.setAttribute('visibility', 'hidden'); diem.forEach((d) => d.setAttribute('visibility', 'hidden')); goiY.classList.remove('hien'); };
    const vung = $('.vung-cham', el);
    vung.addEventListener('pointermove', (e) => {
      const r = el.querySelector('svg').getBoundingClientRect();
      const x = ((e.clientX - r.left) / r.width) * rong;
      hien(Math.max(0, Math.min(n - 1, Math.round(((x - tr) / (rong - tr - ph)) * (n - 1)))));
    });
    vung.addEventListener('pointerleave', an);
    // Ban phim: mui ten trai/phai de doc tung diem
    el.tabIndex = 0; let chiSo = n - 1;
    el.onkeydown = (e) => { if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') { chiSo = Math.max(0, Math.min(n - 1, chiSo + (e.key === 'ArrowLeft' ? -1 : 1))); hien(chiSo); e.preventDefault(); } };
    el.onblur = an;
    // Bang thay the cho nguoi khong xem duoc bieu do
    const bang = el.nextElementSibling?.matches('details.bang-thay') ? el.nextElementSibling : null;
    if (bang) {
      bang.querySelector('div').innerHTML = `<table class="bang"><thead><tr><th>Ngày</th>${chuoi.map((c) => `<th class="phai">${c.ten}</th>`).join('')}</tr></thead><tbody>`
        + chuoi[0].du.map((x, i) => `<tr><td>${x.nhan || ngayNgan(x.d)}</td>${chuoi.map((c) => `<td class="phai so">${tien(c.du[i].gt)}</td>`).join('')}</tr>`).join('') + '</tbody></table>';
    }
  }

  // ---------- Cot dung (theo gio) ----------
  function veCotDung(el, du, { hienTai = du.length - 1, cao = 220 } = {}) {
    const rong = el.clientWidth || 600, tr = 52, tren = 12, duoi = 26;
    const max = Math.max(...du.map((x) => x.gt));
    const { buoc, dinh } = trucDep(max);
    const o = (rong - tr) / du.length, w = Math.min(28, o - 6);
    const Y = (v) => tren + (1 - v / dinh) * (cao - tren - duoi);
    let svg = `<svg viewBox="0 0 ${rong} ${cao}" role="img" aria-label="${el.dataset.moTa || 'Biểu đồ cột'}">`;
    for (let v = 0; v <= dinh + 1; v += buoc) svg += `<line class="luoi-ngang" x1="${tr}" x2="${rong}" y1="${Y(v)}" y2="${Y(v)}"/><text class="truc-chu" x="${tr - 8}" y="${Y(v) + 4}" text-anchor="end">${v ? tien(v).replace(' ', '\u00a0') : '0'}</text>`;
    du.forEach((x, i) => {
      const cx = tr + o * i + o / 2;
      if (i <= hienTai) {
        const h = Math.max(2, Y(0) - Y(x.gt));
        svg += `<path class="${i === hienTai ? 'cot cot-chon' : 'cot'}" data-i="${i}" d="M${cx - w / 2},${Y(0)}v${-(h - 4)}q0,-4 4,-4h${w - 8}q4,0 4,4v${h - 4}z"/>`;
      } else svg += `<rect class="cot-xam" x="${cx - w / 2}" y="${Y(0) - 2}" width="${w}" height="2" rx="1"/>`;
      if (i % 2 === 0) svg += `<text class="truc-chu" x="${cx}" y="${cao - 6}" text-anchor="middle">${x.nhan}</text>`;
    });
    el.innerHTML = svg + '</svg><div class="goi-y"></div>';
    const goiY = $('.goi-y', el);
    $$('path.cot', el).forEach((p) => {
      const i = +p.dataset.i, x = du[i];
      const hien = () => { const r = el.querySelector('svg').getBoundingClientRect(); goiY.innerHTML = `${x.nhan}–${x.den}${i === hienTai ? ' (đang diễn ra)' : ''}<br><b>${tien(x.gt)}</b> · ${x.don} đơn`; goiY.style.left = `${((tr + o * i + o / 2) / rong) * 100}%`; goiY.style.top = `${(Y(x.gt) / cao) * r.height}px`; goiY.classList.add('hien'); };
      p.addEventListener('pointerenter', hien);
      p.addEventListener('pointerleave', () => goiY.classList.remove('hien'));
    });
  }

  // ---------- Cot ngang (doanh thu theo don vi) ----------
  function veCotNgang(ul, du) {
    const max = Math.max(...du.map((x) => x.gt));
    ul.innerHTML = du.map((x) => `<li><span class="cot-ngang__ten">${x.ma ? `<b class="ma-dv">${x.ma}</b>` : ''}${x.ten}</span><span class="cot-ngang__ray"><i style="width:${(x.gt / max) * 100}%"></i></span><span class="cot-ngang__gt">${tien(x.gt)}${x.phu ? `<small>${x.phu}</small>` : ''}</span></li>`).join('');
  }

  // ---------- Thanh ben + thanh tren ----------
  const MENU = [
    { muc: [{ ten: 'Tổng quan', bt: 'i-tong-quan', vai: '*', dangXem: true }] },
    { nhom: 'Bán hàng', muc: [
      { ten: 'Bán tại quầy', bt: 'i-qr', vai: ['cua-hang'], sau: 'GĐ 4' },
      { ten: 'Đơn hàng', bt: 'i-don', vai: '*' },
      { ten: 'Đơn trực tuyến', bt: 'i-xe', vai: ['vung', 'cua-hang'], dem: 'truc-tuyen' },
      { ten: 'Tra cứu hóa đơn', bt: 'i-khien', vai: '*' },
      { ten: 'Ca làm và chốt két', bt: 'i-tien', vai: ['vung', 'cua-hang'] },
      { ten: 'Khách hàng', bt: 'i-nguoi', vai: '*' },
    ] },
    { nhom: 'Kho', muc: [
      { ten: 'Tồn kho', bt: 'i-hop', vai: '*' },
      { ten: 'Còn hàng ở đâu', bt: 'i-ghim', vai: '*' },
      { ten: 'Phiếu nhập', bt: 'i-kho', vai: '*' },
      { ten: 'Chuyển kho', bt: 'i-chuyen', vai: '*' },
      { ten: 'Kiểm kê', bt: 'i-kiem-ke', vai: '*' },
      { ten: 'Nhà cung cấp', bt: 'i-nhom', vai: ['chu', 'vung'] },
    ] },
    { nhom: 'Sản phẩm', muc: [
      { ten: 'Danh mục chung', bt: 'i-nhan', vai: ['chu'] },
      { ten: 'Sản phẩm của cửa hàng', bt: 'i-nhan', vai: ['cua-hang'] },
    ] },
    { nhom: 'Điều hành', muc: [
      { ten: 'Chờ duyệt', bt: 'i-dung', vai: '*', dem: 'duyet' },
      { ten: 'Báo cáo', bt: 'i-tang', vai: '*' },
      { ten: 'Chỉ tiêu, hoa hồng', bt: 'i-nhan', vai: '*', sau: 'chờ chốt' },
    ] },
    { nhom: 'Tổ chức', muc: [
      { ten: 'Cơ cấu tổ chức', bt: 'i-cay', vai: '*' },
      { ten: 'Nhân viên', bt: 'i-nhom', vai: '*' },
      { ten: 'Vai trò', bt: 'i-khien', vai: ['chu'] },
    ] },
    { nhom: 'Hệ thống', muc: [{ ten: 'Cài đặt', bt: 'i-cai-dat', vai: ['chu'] }] },
  ];
  const PHAN_CONG = [
    { vai: 'chu', ma: 'DN', ten: 'Công ty Demo', chucVu: 'Chủ doanh nghiệp', href: 'quan-tri-chu.html', nguoi: 'H' },
    { vai: 'vung', ma: 'A-MB', ten: 'Miền Bắc · Chuỗi A', chucVu: 'Quản lý vùng', href: 'quan-tri-vung.html', nguoi: 'B' },
    { vai: 'cua-hang', ma: 'A01', ten: 'A01 Hoàn Kiếm', chucVu: 'Quản lý cửa hàng', href: 'quan-tri-cua-hang.html', nguoi: 'L' },
    { vai: 'thu-ngan', ma: 'A02', ten: 'A02 Cầu Giấy', chucVu: 'Thu ngân · màn hình bán chưa vẽ', href: '#', tat: true },
  ];
  const bt = (id, lop = 'bt') => `<svg class="${lop}" aria-hidden="true"><use href="#${id}"/></svg>`;

  function veKhung(vaiTro, dem) {
    const pc = PHAN_CONG.find((p) => p.vai === vaiTro);
    $('#qt-ben').innerHTML = `
      <div class="qt-ben__logo"><a class="logo" href="index.html">ghé<span>.</span></a><small>quản trị</small></div>
      ${MENU.map((g) => {
        const muc = g.muc.filter((m) => m.vai === '*' || m.vai.includes(vaiTro));
        if (!muc.length) return '';
        return `<nav class="qt-nhom" aria-label="${g.nhom || 'Chính'}">${g.nhom ? `<h2>${g.nhom}</h2>` : ''}${muc.map((m) => `<a href="#"${m.dangXem ? ' aria-current="page"' : ''}>${bt(m.bt)}${m.ten}${m.dem && dem[m.dem] ? `<span class="dem so" data-dem="${m.dem}">${dem[m.dem]}</span>` : ''}${m.sau ? `<span class="sau">${m.sau}</span>` : ''}</a>`).join('')}</nav>`;
      }).join('')}
      <p class="qt-ben__chan">Menu đổi theo vai trò ở phân công đang dùng. Bản mẫu, chưa nối dữ liệu.</p>`;
    $('#qt-tren').innerHTML = `
      <button class="qt-tren__menu" type="button" aria-label="Mở menu" aria-expanded="false" aria-controls="qt-ben">${bt('i-menu')}</button>
      <label class="qt-tim">${bt('i-tim', 'bt-nho')}<input type="search" placeholder="Tìm đơn, sản phẩm, số điện thoại…" aria-label="Tìm nhanh"><kbd>Ctrl K</kbd></label>
      <div class="qt-tren__phai">
        <div class="dang-lam">
          <button class="dang-lam__nut" type="button" aria-haspopup="true" aria-expanded="false" aria-controls="ds-dang-lam">
            <span class="dang-lam__ma">${pc.ma}</span><span class="dang-lam__chu"><small>Đang làm ở</small><b>${pc.ten}</b></span>${bt('i-xuong', 'bt-nho')}
          </button>
          <div class="dang-lam__ds" id="ds-dang-lam" hidden>
            <p>Chọn phân công. Quyền và dữ liệu đổi theo nơi bạn chọn.</p>
            ${PHAN_CONG.map((p) => `<a href="${p.href}"${p.vai === vaiTro ? ' aria-current="true"' : ''}${p.tat ? ' aria-disabled="true"' : ''}><span class="dang-lam__ma">${p.ma}</span><span class="dang-lam__chu"><b>${p.ten}</b><small>${p.chucVu}</small></span></a>`).join('')}
            <p class="ghi">Bản mẫu gộp phân công của nhiều người để chuyển trang. Thực tế chỉ hiện nơi bạn được phân công, ví dụ Lan: Quản lý A01 và Thu ngân A02.</p>
          </div>
        </div>
        <button class="nut-tron an-nho" type="button" aria-label="Thông báo">${bt('i-chuong', 'bt')}<i class="cham-do"></i></button>
        <span class="anh-dai-dien" aria-hidden="true">${pc.nguoi}</span>
      </div>`;

    // Mo/dong bo chon phan cong
    const nut = $('.dang-lam__nut'), ds = $('#ds-dang-lam');
    const dong = () => { ds.hidden = true; nut.setAttribute('aria-expanded', 'false'); };
    nut.addEventListener('click', (e) => { e.stopPropagation(); ds.hidden = !ds.hidden; nut.setAttribute('aria-expanded', String(!ds.hidden)); if (!ds.hidden) ds.querySelector('a[aria-current]')?.focus(); });
    document.addEventListener('click', (e) => { if (!e.target.closest('.dang-lam')) dong(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !ds.hidden) { dong(); nut.focus(); } });
    // Menu tren dien thoai
    const menu = $('.qt-tren__menu'), ben = $('#qt-ben');
    menu.addEventListener('click', (e) => { e.stopPropagation(); const mo = ben.classList.toggle('mo'); menu.setAttribute('aria-expanded', String(mo)); });
    const dongBen = () => { ben.classList.remove('mo'); menu.setAttribute('aria-expanded', 'false'); };
    document.addEventListener('click', (e) => { if (ben.classList.contains('mo') && !ben.contains(e.target)) dongBen(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && ben.classList.contains('mo')) { dongBen(); menu.focus(); } });
    // Ctrl K: dua con tro vao o tim
    document.addEventListener('keydown', (e) => { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); $('.qt-tim input')?.focus(); } });
  }

  // ---------- Thong bao nho ----------
  let hen;
  function thongBao(chu) {
    let tb = $('.thong-bao');
    if (!tb) { tb = document.createElement('div'); tb.className = 'thong-bao'; tb.setAttribute('role', 'status'); document.body.append(tb); }
    tb.innerHTML = `${bt('i-dung')}${chu}`;
    tb.classList.add('hien'); clearTimeout(hen); hen = setTimeout(() => tb.classList.remove('hien'), 2600);
  }

  // ---------- Duyet / tu choi / xac nhan don ----------
  function ganHanhDong() {
    document.addEventListener('click', (e) => {
      const nut = e.target.closest('[data-hanh-dong]');
      if (!nut) return;
      const li = nut.closest('li');
      const ten = li.querySelector('h3')?.textContent || '';
      const hd = nut.dataset.hanhDong;
      if (hd === 'xac-nhan') { // don truc tuyen: Cho xac nhan -> Dang giao
        const tt = li.querySelector('.tt');
        tt.className = 'tt tt-xanh-du-lieu'; tt.textContent = 'Đang giao';
        nut.replaceWith(Object.assign(document.createElement('span'), { className: 'ghi-chu-qt', textContent: `Giao: ${li.dataset.nguoiGiao || 'Minh'}` }));
        giamDem('truc-tuyen');
        thongBao(`Đã xác nhận ${ten}, chuyển sang Đang giao`);
        return;
      }
      li.classList.add('xong');
      setTimeout(() => {
        const ds = li.parentElement; li.remove();
        if (!ds.children.length) ds.insertAdjacentHTML('afterend', '<p class="ds-viec__trong">Hết việc cần duyệt.</p>');
      }, 250);
      giamDem(li.dataset.dem || 'duyet');
      thongBao(hd === 'duyet' ? `Đã duyệt: ${ten}` : hd === 'nhan' ? `${ten}: đã nhận, tồn kho được cộng.` : `Đã từ chối: ${ten}. Người gửi sẽ nhận thông báo.`);
    });
  }
  function giamDem(loai) {
    $$(`[data-dem="${loai}"]`).forEach((el) => { const n = Math.max(0, parseInt(el.textContent, 10) - 1); el.textContent = n; if (!n && el.classList.contains('dem')) el.remove(); });
  }

  // ---------- Khoi dong trang ----------
  function batDau({ vaiTro, dem = {}, capNhat, kyMacDinh }) {
    veKhung(vaiTro, dem);
    ganHanhDong();
    if (!capNhat) return;
    let ky = kyMacDinh;
    const ve = () => capNhat(ky);
    $$('.doan[data-ky] button').forEach((b) => b.addEventListener('click', () => {
      ky = b.dataset.gt;
      $$('.doan[data-ky] button').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
      ve();
    }));
    ve();
    let cho; window.addEventListener('resize', () => { clearTimeout(cho); cho = setTimeout(ve, 150); });
  }

  // Gan gia tri vao moi phan tu [data-kpi=khoa]; the chenh lech luon co mui ten + dau, khong chi dua vao mau
  const dat = (khoa, html) => $$(`[data-kpi="${khoa}"]`).forEach((el) => { el.innerHTML = html; });
  const theChenh = (pt) => `<span class="chenh ${pt >= 0 ? 'chenh-tang' : 'chenh-giam'}">${bt(pt >= 0 ? 'i-tang' : 'i-giam', 'bt-nho')}${pt >= 0 ? '+' : '−'}${vn(Math.abs(pt), 1)}%</span>`;

  window.QT = { batDau, chuoiNgay, tong, chenh, tien, vn, ngayNgan, veDuong, veCotDung, veCotNgang, ngauNhien, thongBao, bt, dat, theChenh, NGAY_CUOI };
})();
