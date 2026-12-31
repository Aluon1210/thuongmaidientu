// So lieu may chu gui kem trang (TongKetNam::cua); null khi khach chua dang nhap hoac chua mua mon nao.
const o = document.getElementById('so-lieu');
export const SO_LIEU = o && JSON.parse(o.textContent);

const so = (n, kieu) => n.toLocaleString('vi-VN', kieu);
export const tien = (n) => `${so(n)} ${SO_LIEU?.kyHieu ?? '₫'}`;
/** Rut gon cho nhan bieu do: 26.990.000 thanh "27 triệu". */
export const tienGon = (n) => {
  const [chia, chu] = n >= 1e9 ? [1e9, ' tỷ'] : n >= 1e6 ? [1e6, ' triệu'] : [1, ''];
  return so(n / chia, { maximumFractionDigits: 1 }) + chu;
};

const hinhVe = new Map();
/** Duong dan anh cua mon. San pham chua co anh thi lay hinh ve theo nhom hang trong bo bieu tuong cua trang. */
export function anhMon({ anh, hinh, mau }) {
  if (anh) return anh;
  const khoa = `${hinh} ${mau}`;
  if (!hinhVe.has(khoa)) {
    const [, than, man, phu] = mau, net = (document.getElementById(hinh)?.innerHTML ?? '').replace(/var\(--(than|man|phu)\)/g, (_, k) => ({ than, man, phu })[k]);
    hinhVe.set(khoa, `data:image/svg+xml,${encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="440" height="440">${net}</svg>`)}`);
  }
  return hinhVe.get(khoa);
}
