## 1. Xác nhận
- [ ] 1.1 Ghi nhận người duyệt và tham chiếu xác nhận phạm vi ở bước 6.
- [ ] 1.2 Đối chiếu phạm vi đơn của khách, thời gian lưu dữ liệu và đơn trả trước khi viết phần đọc.

## 2. Triển khai
- [ ] 2.1 Viết phần dữ liệu dùng chung, kiểm thử tính điểm, chi tiêu, mốc hạng, kỳ 12 tháng, đơn trả và ngưỡng không hợp lệ.
- [ ] 2.2 Bổ sung đường dẫn và trang thành viên có phân trang, lọc, trạng thái chưa xác minh, rỗng và lỗi.
- [ ] 2.3 Bổ sung thẻ và điều hướng dùng chung, làm mới sau xác minh, giữ nguyên luồng sửa thông tin và đơn đã mua.
- [ ] 2.4 Cập nhật kiểm thử đang yêu cầu ẩn điểm, thêm kiểm thử truy cập dữ liệu chéo tài khoản và đổi liên kết.

## 3. Kiểm chứng và bàn giao
- [ ] 3.1 Chạy kiểm thử tài khoản khách, khách hàng, đơn đã mua và bộ `composer ci:check`; chạy `npm run build` khi đổi tài nguyên.
- [ ] 3.2 Đi lại luồng trên máy tính và điện thoại, thao tác bàn phím, kiểm tra ba trạng thái chưa liên kết, 0 điểm, có lịch sử bằng dữ liệu kiểm thử.
- [ ] 3.3 Ghi kết quả thật, cập nhật tài liệu, lưu trữ hồ sơ và chạy `openspec validate --all --strict`.
