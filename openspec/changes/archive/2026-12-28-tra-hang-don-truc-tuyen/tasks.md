## 1. Nghiệp vụ

- [x] 1.1 `TraHang` nhận đơn web, cách hoàn tiền
- [x] 1.2 Màn đổi trả, "Đơn trong ca", "Cần hoàn tiền"
- [x] 1.3 Trang đơn hàng của khách

- [x] 1.4 Hoàn tiền mặt đơn đã trả trước phải duyệt: cột `thanh_toan`, `HoanTienMat`, trang "Hoàn tiền mặt"

## 2. Kiểm thử và tài liệu

- [x] 2.1 Kiểm thử các kịch bản, có chạy đồng thời
- [x] 2.2 Đoạn đổi trả của `noi-dung:tao-trang-chinh-sach`, hai trang hướng dẫn
- [x] 2.3 Đi lại trên trình duyệt ở 375px (NM-14, 28/12/2026, cơ sở dữ liệu tạm SQLite: trả đơn thu hộ hoàn tiền mặt; trả đơn đã chuyển khoản chọn tiền mặt, quản lý duyệt, thu ngân đưa tiền; khách thấy "Đã trả một phần"; không phải sửa mã)

## Rà soát trước khi lưu trữ

NM-14, 28/12/2026, mã tại `c9da14a` (`main`). Danh sách việc đã tick đủ. Chạy lại trên SQLite kiểm thử của hồ sơ: `TraHangDonTrucTuyenTest`, `TraHangTest`, `HoanTienMatTest`, `ThuHoiDiemTest`; `HoanTienMatCungLucTest` bị bỏ qua vì cần MariaDB, lần này không chạy lại; đạt (chung một lượt 7 hồ sơ: 77 kiểm thử, 76 đạt, 1 bỏ qua). Đặc tả chính được cập nhật bằng `openspec archive`.
