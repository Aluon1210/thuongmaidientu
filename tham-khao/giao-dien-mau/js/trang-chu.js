// Tuong tac cua trang chu mau: loc san pham, gio hang, tra cuu bao hanh, chon mien cua hang
const $ = (s, goc = document) => goc.querySelector(s);
const $$ = (s, goc = document) => [...goc.querySelectorAll(s)];

// Chon khu vuc giao hang: doi ten khu vuc o cac tieu de
$('#chon-khu-vuc').addEventListener('change', (e) => {
  $$('[data-khu-vuc]').forEach((el) => { el.textContent = e.target.value; });
});

// Loc san pham theo loai + chi hien may con o cua hang gan
let loaiDangChon = '';
function locSanPham() {
  const chiGan = $('#chi-gan').checked;
  let soHien = 0;
  $$('#luoi-sp .sp').forEach((sp) => {
    const hien = (!loaiDangChon || sp.dataset.loai === loaiDangChon) && (!chiGan || sp.dataset.gan === '1');
    sp.hidden = !hien;
    if (hien) soHien++;
  });
  $('#trong').hidden = soHien > 0;
}
function chonLoai(loai) {
  loaiDangChon = loai;
  $$('.loc button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.loai === loai)));
  locSanPham();
}
$$('.loc button').forEach((b) => b.addEventListener('click', () => chonLoai(b.dataset.loai)));
$$('.danh-muc a[data-loc]').forEach((a) => a.addEventListener('click', () => chonLoai(a.dataset.loc)));
$('#chi-gan').addEventListener('change', locSanPham);

// Them vao gio: tang so, doi nut sang dau tich trong chot lat
let soGio = 0;
$$('.sp__them').forEach((nut) => nut.addEventListener('click', () => {
  soGio++;
  const so = $('#so-gio');
  so.textContent = soGio;
  so.classList.remove('nhay'); void so.offsetWidth; so.classList.add('nhay');
  nut.classList.add('da-them');
  nut.querySelector('use').setAttribute('href', '#i-dung');
  setTimeout(() => { nut.classList.remove('da-them'); nut.querySelector('use').setAttribute('href', '#i-cong'); }, 1200);
}));

// Tra cuu bao hanh: du lieu minh hoa, khong goi may chu
const ketQuaMau = `
  <div class="kq">
    <div class="kq__dau">
      <div><p class="kq__ma so">DH000456</p><p class="kq__phu">Mua ngày 14/03/2026 tại A01 Hoàn Kiếm · khách 0912 •••• 678</p></div>
    </div>
    <ul>
      <li><div>iPhone 17 256GB<small class="so">IMEI 35 •••• •••• 4821</small></div><span class="nhan nhan-con">Còn bảo hành đến 14/03/2027</span></li>
      <li><div>Sạc nhanh Anker Nano 45W<small>Đã trả lại 0/1</small></div><span class="nhan nhan-con">Còn bảo hành đến 14/09/2027</span></li>
      <li><div>Ốp lưng trong suốt<small>Không có bảo hành</small></div><span class="nhan nhan-het">Không bảo hành</span></li>
    </ul>
  </div>`;
$('#tra-cuu').addEventListener('submit', (e) => {
  e.preventDefault();
  const o = $('#o-tra-cuu');
  const gt = o.value.trim();
  const loi = $('#loi-tra-cuu');
  // chap nhan: so dien thoai (9-11 chu so), ma DH + so, hoac chuoi so/chu dai tu 6 ky tu (se-ri, IMEI)
  const hopLe = /^(0\d[\d\s.]{7,12}|DH\d{3,}|[A-Z0-9]{6,})$/i.test(gt);
  if (!hopLe) {
    loi.textContent = gt ? 'Chưa đúng dạng. Nhập số điện thoại, mã hóa đơn (DH…) hoặc số sê-ri/IMEI.' : 'Nhập một trong ba thông tin để tra cứu.';
    o.setAttribute('aria-invalid', 'true');
    o.focus();
    return;
  }
  loi.textContent = '';
  o.removeAttribute('aria-invalid');
  $('#ket-qua').innerHTML = ketQuaMau;
});

// Chon mien: loc danh sach cua hang va lam mo cac thanh pho khac tren so do
$$('.tab button').forEach((b) => b.addEventListener('click', () => {
  const mien = b.dataset.mien;
  $$('.tab button').forEach((x) => x.setAttribute('aria-selected', String(x === b)));
  $$('#ds-cua-hang li').forEach((li) => { li.hidden = !!mien && li.dataset.mien !== mien; });
  $$('.nut-tp').forEach((g) => g.classList.toggle('mo', !!mien && g.dataset.mien !== mien));
}));
