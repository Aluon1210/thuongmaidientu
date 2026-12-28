## 1. Dữ liệu và nghiệp vụ

- [x] 1.1 Bảng `yeu_cau_giam_gia`, hai cài đặt mới, mặc định 20%
- [x] 1.2 `DuyetGiamGia`, `BanTaiQuay::hoanThanh`, `PhieuThuChi::lap`

## 2. Giao diện

- [x] 2.1 Màn bán: gửi duyệt, chờ, kết quả
- [x] 2.2 Trang "Duyệt giảm giá", sổ quỹ, Cài đặt

## 3. Kiểm chứng

- [x] 3.1 Kiểm thử trên/dưới ngưỡng, gửi, duyệt, từ chối, tự duyệt, ngoài phạm vi, bấm hai lần
- [x] 3.2 Đi lại trên trình duyệt 375px: thu ngân gửi, quản lý duyệt, thu ngân thu tiền
- [x] 3.3 Hướng dẫn thu ngân, quản lý cửa hàng và tài liệu nghiệp vụ

## Rà soát trước khi lưu trữ

NM-14, 28/12/2026, mã tại `c9da14a` (`main`). Danh sách việc đã tick đủ. Chạy lại trên SQLite kiểm thử của hồ sơ: `DuyetGiamGiaTest`, `SoQuyTest`; đạt (chung một lượt 7 hồ sơ: 77 kiểm thử, 76 đạt, 1 bỏ qua). Đặc tả chính được cập nhật bằng `openspec archive`.
