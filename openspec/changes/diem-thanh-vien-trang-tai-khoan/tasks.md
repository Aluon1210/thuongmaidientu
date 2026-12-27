## 1. Xác nhận
- [x] 1.1 Người duyệt: Phiên điều phối duyệt thay theo lời chủ ngày 27/12/2026.
- [x] 1.2 Đối chiếu phạm vi đơn của khách (`DonCuaKhach::truyVan`), kỳ 12 tháng và đơn trả (`KhachHang::hang()`) trước khi viết phần đọc.

## 2. Triển khai
- [x] 2.1 Viết phần đọc trong mô-đun `KhachHang`, dùng lại `diem()` và `hang()`; kiểm thử điểm, chi tiêu, mốc hạng, đơn trả trên trang.
- [x] 2.2 Bổ sung đường dẫn và trang thành viên có phân trang, lọc, trạng thái chưa xác minh, rỗng và lỗi.
- [x] 2.3 Bổ sung thẻ và điều hướng dùng chung, làm mới sau xác minh, giữ nguyên luồng sửa thông tin và đơn đã mua.
- [x] 2.4 Cập nhật kiểm thử đang yêu cầu ẩn điểm, thêm kiểm thử truy cập dữ liệu chéo tài khoản và đổi liên kết.

## 3. Kiểm chứng và bàn giao
- [ ] 3.1 Chạy kiểm thử tài khoản khách, khách hàng, đơn đã mua và bộ `composer ci:check`; chạy `npm run build` khi đổi tài nguyên.
  - 27/12/2026: 58 kiểm thử lọc theo tài khoản khách, khách hàng, hạng, thu hồi điểm, ranh giới phân hệ đều đạt; Pint đạt; `npm run build` đạt. Chưa chạy `composer ci:check` (máy yếu, phiên điều phối chạy khi gộp).
- [x] 3.2 Đi lại luồng trên máy tính (1009px) và điện thoại (375px), lọc lịch sử bằng bàn phím, đủ ba trạng thái chưa liên kết, 0 điểm, có lịch sử bằng tệp SQLite tạm (27/12/2026).
- [ ] 3.3 Ghi kết quả thật, cập nhật tài liệu, lưu trữ hồ sơ và chạy `openspec validate --all --strict`.
