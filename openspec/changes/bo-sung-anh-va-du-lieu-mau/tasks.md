# Danh sách việc

Thiết kế đã được xác nhận trong cuộc trao đổi ngày 29/12/2026, xem `design.md`.

## 1. Tiếp nhận và xử lý bảo hành

- [x] 1.1 Thêm bảng, mô hình, quy tắc phân quyền và quyền bảo hành; kiểm tra khóa ngoại, chỉ mục, phạm vi cửa hàng và kỹ thuật viên được phân công.
- [x] 1.2 Thêm nghiệp vụ tiếp nhận, phân công xử lý, chờ trả, bàn giao và nhật ký; kiểm thử điều kiện máy, thứ tự trạng thái, chống trùng, tương tác trả hàng và bảo toàn kho/tiền.
- [x] 1.3 Thêm màn hình danh sách, tiếp nhận, chi tiết, bộ lọc và thao tác; nối tra cứu hóa đơn và thông tin công khai trên đơn khách, kiểm thử quyền ở điểm vào và không lộ ghi chú nội bộ.

## 2. Sản phẩm, ảnh và khách hàng

- [x] 2.1 Tạo danh mục cố định 200 sản phẩm thuộc khoảng 20 loại, ít nhất 10 nhóm con mới, mô tả và biến thể đầy đủ; kiểm thử định danh ổn định và không trùng.
- [x] 2.2 Tạo ảnh riêng theo loại, nhập qua kho ảnh hiện có, bổ sung sản phẩm cũ thiếu ảnh; kiểm thử ảnh đọc được, có văn bản thay thế, không đè ảnh riêng và không tạo trùng.
- [x] 2.3 Tạo 100 tài khoản User1–User100 cùng hồ sơ đủ trường, mật khẩu cấu hình cục bộ được băm; kiểm thử liên kết, đăng nhập, phạm vi khách và chạy lại bảo toàn thay đổi.

## 3. Kịch bản vận hành

- [ ] 3.1 Thêm bộ điều phối chạy riêng, kiểm tra môi trường và xung đột, khóa lượt chạy, kế hoạch thời gian và dấu hoàn tất bền vững; kiểm thử chạy tiếp, không gửi ra ngoài và phục hồi ngữ cảnh.
- [ ] 3.2 Chủ phân công quản lý khu vực/chuỗi, quản lý phân công 4–7 nhân viên mỗi cửa hàng; thêm 4 nhà cung cấp, kiểm thử đúng tác nhân và không sửa phân công cũ.
- [x] 3.3 Tạo 20 phiếu nhập và 25 phiếu chuyển đủ trạng thái bằng nghiệp vụ hiện có, phân phối toàn bộ 200 sản phẩm; đối chiếu sổ kho, kho gửi/nhận và chạy lại.
- [ ] 3.4 Tạo 300 đơn mua đúng phân bổ, 20 đơn trả, 30 phiếu bảo hành và ít nhất 10 dòng hết hạn; kiểm thử sự kiện, ca, thanh toán, điểm, hóa đơn, thời gian và phạm vi.
- [ ] 3.5 Xuất bản kê riêng không chứa mật khẩu, cập nhật tài liệu dữ liệu mẫu, cơ sở dữ liệu, mô-đun và nghiệp vụ; nêu lệnh chạy, định danh và phục hồi.

## 4. Kiểm chứng và dữ liệu thực tế

- [ ] 4.1 Chạy kiểm thử mới, hồi quy và `composer ci:check`, biên dịch tài nguyên giao diện; ghi kết quả thật và lỗi ngoài phạm vi nếu có.
- [x] 4.2 Sao lưu cơ sở dữ liệu hiện tại, chạy tệp thêm bảng và bộ dữ liệu trên máy phát triển, đối chiếu số lượng, tồn và tiền; chạy lại xác nhận không tăng chứng từ.
- [ ] 4.3 Đi lại cửa hàng, tài khoản và bảo hành trên trình duyệt ở chiều rộng 390/1440 điểm ảnh với các vai trò liên quan; ghi bằng chứng và phần chưa xác minh.
- [ ] 4.4 Rà soát nghiệm thu, cập nhật kết quả và kiểm tra hồ sơ; dùng `openspec-archive-change` khi mọi việc hoàn tất, rồi kiểm tra toàn bộ đặc tả.