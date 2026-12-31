// So lieu mau cua mot khach, lay ten va gia tu database/seeders/DuLieuSanPhamMau.php. Khi gan that: doc tu DonCuaKhach (don hoan thanh, tru hang tra).
export const SP = Object.fromEntries([
  ['iphone-17', 'iPhone 17 256GB', 22990000, 'dien-thoai', 'Điện thoại', 'chiếc'],
  ['macbook-air', 'MacBook Air M5 13 inch 16GB/256GB', 26990000, 'may-tinh', 'Laptop', 'chiếc'],
  ['ideapad', 'Lenovo IdeaPad Slim 3 R5 16GB/512GB', 13990000, 'may-tinh', 'Laptop', 'chiếc'],
  ['ipad-air', 'iPad Air M4 11 inch Wi-Fi 128GB', 16990000, 'may-tinh-bang', 'Máy tính bảng', 'chiếc'],
  ['ipad-11', 'iPad 11 inch Wi-Fi 128GB', 9490000, 'may-tinh-bang', 'Máy tính bảng', 'chiếc'],
  ['watch8', 'Samsung Galaxy Watch8 44mm', 7490000, 'dong-ho', 'Đồng hồ', 'chiếc'],
  ['airpods', 'Tai nghe AirPods Pro 3', 6790000, 'tai-nghe-nhet', 'Âm thanh', 'chiếc'],
  ['jbl-720', 'Tai nghe JBL Tune 720BT', 1490000, 'tai-nghe', 'Âm thanh', 'chiếc'],
  ['jbl-flip', 'Loa JBL Flip 7', 3490000, 'loa', 'Âm thanh', 'chiếc'],
  ['marshall', 'Loa Marshall Emberton III', 4990000, 'loa', 'Âm thanh', 'chiếc'],
  ['sac-anker', 'Sạc nhanh Anker Nano 45W USB-C', 550000, 'sac', 'Phụ kiện', 'cái'],
  ['sac-apple', 'Củ sạc Apple 20W USB-C', 490000, 'sac', 'Phụ kiện', 'cái'],
  ['cap', 'Cáp sạc Ugreen USB-C sang USB-C 1m', 120000, 'cap', 'Phụ kiện', 'sợi'],
  ['pin', 'Pin dự phòng Anker 10.000mAh 22,5W', 690000, 'pin-du-phong', 'Phụ kiện', 'cục'],
  ['op', 'Ốp lưng iPhone 17 trong suốt MagSafe', 290000, 'op', 'Phụ kiện', 'cái'],
  ['coca', 'Coca-Cola lon 320ml', 11000, 'nuoc-uong', 'Tạp hóa', 'lon'],
  ['lavie', 'Nước suối Lavie 500ml', 6000, 'nuoc-uong', 'Tạp hóa', 'chai'],
  ['sua', 'Sữa tươi tiệt trùng TH true MILK 180ml', 9500, 'sua', 'Tạp hóa', 'hộp'],
  ['g7', 'Cà phê hòa tan G7 3 trong 1', 78000, 'ca-phe', 'Tạp hóa', 'hộp'],
  ['mi', 'Mì Hảo Hảo tôm chua cay', 4500, 'mi', 'Tạp hóa', 'gói'],
  ['gao', 'Gạo ST25 túi 5kg', 165000, 'gao', 'Tạp hóa', 'túi'],
  ['oreo', 'Bánh Oreo socola 133g', 23000, 'banh', 'Tạp hóa', 'gói'],
  ['keo', 'Kẹo Alpenliebe caramel 90g', 18000, 'banh', 'Tạp hóa', 'gói'],
  ['dau-an', 'Dầu ăn Simply đậu nành 1 lít', 52000, 'dau-an', 'Tạp hóa', 'chai'],
  ['nuoc-mam', 'Nước mắm Nam Ngư 750ml', 49000, 'nuoc-mam', 'Tạp hóa', 'chai'],
  ['dau-goi', 'Dầu gội Clear bạc hà 650g', 119000, 'dau-goi', 'Tạp hóa', 'chai'],
  ['ps', 'Kem đánh răng P/S ngừa sâu răng 180g', 42000, 'kem-danh-rang', 'Tạp hóa', 'tuýp'],
  ['omo', 'Nước giặt OMO Matic cửa trên 3,6kg', 185000, 'nuoc-giat', 'Tạp hóa', 'túi'],
  ['giay', 'Giấy vệ sinh Watersilk 10 cuộn', 68000, 'giay', 'Tạp hóa', 'túi'],
].map(([ma, ten, gia, anh, nhom, dv]) => [ma, { ma, ten, gia, anh: `anh/${anh}.webp`, nhom, dv }]));

const DON = [
  ['2025-02-12', { 'sac-apple': 1, cap: 1 }], ['2025-04-20', { 'jbl-720': 1 }], ['2025-06-18', { ideapad: 1 }], ['2025-09-02', { marshall: 1 }],
  ['2025-09-28', { 'ipad-11': 1 }], ['2025-12-24', { keo: 5, g7: 2 }],
  ['2026-01-04', { g7: 2, oreo: 3 }], ['2026-02-08', { gao: 2, 'dau-an': 2, 'nuoc-mam': 1, coca: 24 }], ['2026-02-28', { 'iphone-17': 1, op: 1 }],
  ['2026-03-15', { omo: 1, giay: 2 }], ['2026-04-05', { airpods: 1 }], ['2026-05-02', { 'sac-anker': 1, cap: 1 }], ['2026-06-14', { 'macbook-air': 1 }],
  ['2026-07-05', { mi: 30, sua: 12 }], ['2026-08-16', { watch8: 1 }], ['2026-09-20', { pin: 1, 'jbl-flip': 1 }], ['2026-10-18', { 'dau-goi': 1, ps: 3 }],
  ['2026-11-11', { 'ipad-air': 1 }], ['2026-12-06', { g7: 2, oreo: 4 }], ['2026-12-27', { lavie: 24, coca: 24 }],
].map(([ngay, mon]) => ({ ngay, nam: +ngay.slice(0, 4), thang: +ngay.slice(5, 7), mon: Object.entries(mon).map(([ma, sl]) => ({ sp: SP[ma], sl })) }));

export const tien = (n) => `${n.toLocaleString('vi-VN')}đ`;
/** Rut gon cho nhan bieu do: 26.990.000 -> 27 triệu. */
export const tienGon = (n) => (n >= 1e6 ? `${(n / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 })} triệu` : `${Math.round(n / 1000).toLocaleString('vi-VN')} nghìn`);
export const ngayVN = (n) => `${+n.slice(8)}/${+n.slice(5, 7)}/${n.slice(0, 4)}`;

/** Tong ket theo nam; nam = 0 la tat ca. */
export function tongKet(nam) {
  const don = DON.filter((d) => !nam || d.nam === nam), gop = new Map(), thang = Array(12).fill(0), nhom = new Map();
  for (const d of don) for (const { sp, sl } of d.mon) {
    const m = gop.get(sp.ma) ?? { sp, sl: 0, lan: 0 }; m.sl += sl; m.lan += 1; gop.set(sp.ma, m);
    thang[d.thang - 1] += sp.gia * sl; nhom.set(sp.nhom, (nhom.get(sp.nhom) ?? 0) + sp.gia * sl);
  }
  const mon = [...gop.values()], tong = thang.reduce((a, b) => a + b, 0);
  return {
    nam, don, mon, tong, thang,
    dat: mon.toSorted ? mon.toSorted((a, b) => b.sp.gia - a.sp.gia).slice(0, 5) : [...mon].sort((a, b) => b.sp.gia - a.sp.gia).slice(0, 5),
    nhieu: [...mon].sort((a, b) => b.sl - a.sl)[0], nhom: [...nhom].sort((a, b) => b[1] - a[1])[0], diem: Math.floor(tong / 10000),
  };
}

/** Ro qua cua ban mau: phu kien, am thanh, tap hoa. Muc tran va nhom hang that la dieu chu cua hang quyet. */
const RO_QUA = ['jbl-720', 'sac-anker', 'sac-apple', 'cap', 'pin', 'op', 'g7', 'gao', 'oreo', 'dau-goi', 'omo'];
export function bocQua(n = 3) {
  const r = [...RO_QUA], anh = new Set(), kq = [];
  while (kq.length < n && r.length) { const sp = SP[r.splice(Math.floor(Math.random() * r.length), 1)[0]]; if (!anh.has(sp.anh)) { anh.add(sp.anh); kq.push(sp.ma); } }
  return kq;
}
/** Dung mot nua gia; gia le thi lam tron len mot dong, nen khong bao gio giam qua 50%. */
export const nuaGia = (g) => Math.ceil(g / 2);
