## 1. Máy chủ

- [x] 1.1 Bảng `hoa_don_dien_tu`, mô hình
- [x] 1.2 `LapHoaDon`, lớp nghe, việc chạy nền, lịch `hoa-don:gui-sot`

## 2. Giao diện

- [x] 2.1 Ô người mua ở hộp thu tiền
- [x] 2.2 Trang "Hóa đơn chưa gửi được", quyền `XuLy:HoaDon`
- [x] 2.3 Số và mã tra cứu trên hóa đơn giấy

- [x] 2.4 Nút "Sửa người mua" cho hóa đơn lỗi, `LapHoaDon::suaNguoiMua`, nhật ký, kiểm thử

## 3. Kiểm chứng

- [x] 3.1 Kiểm thử `HoaDonDienTuTest`, ranh giới, ma trận quyền, bán tại quầy, in hóa đơn
- [x] 3.2 Cập nhật README mô-đun, `docs/phan-he.md`, `docs/api-contract.md`
- [ ] 3.3 Đi lại luồng trên trình duyệt (cần phiên điều phối chạy `migrate` và `RoleSeeder`)
