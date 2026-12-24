# Giám sát truy cập

## Why

Chủ doanh nghiệp cần biết lúc nào lượng yêu cầu tăng, đường dẫn nào chậm hoặc phát sinh lỗi và IP nào liên quan để quyết định chặn tạm thời. Bảng tổng quan kinh doanh hiện phân theo đơn vị, trong khi một yêu cầu của khách có thể chưa thuộc đơn vị nào.

## What Changes

- Thêm mục Hệ thống → Giám sát truy cập cho chủ doanh nghiệp trên toàn dự án.
- Theo dõi số yêu cầu, thời gian phản hồi, lỗi, đường dẫn và IP. Cho phép đi từ biểu đồ đến các yêu cầu liên quan.
- Chặn có thời hạn, gỡ sớm và tra cứu lịch sử. Chưa tự động chặn hoặc gửi cảnh báo ra ngoài.

## Năng lực mới

`giam-sat-truy-cap` áp dụng cho yêu cầu tới `Laravel`. Tệp do máy chủ web trả trực tiếp nằm ngoài phạm vi. Giữ nguyên bảng tổng quan kinh doanh.

## Ảnh hưởng và nghiệm thu

Thêm trang quản trị, lớp kiểm tra yêu cầu, dữ liệu và lịch dọn dẹp. Nghiệm thu khi chủ xác định được đường dẫn lỗi, chặn đúng một IP, thấy lượt bị từ chối và khôi phục truy cập. Nhân viên không được xem hoặc sửa kể cả qua liên kết trực tiếp.
