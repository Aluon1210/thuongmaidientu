## Context

`don_hang` đã có `tien_giam_gia`; báo cáo lãi đã chia giảm giá theo tiền hàng từng dòng.

## Goals / Non-Goals

Giảm trên cả đơn. Không giảm từng dòng, không mã khuyến mãi, không duyệt trước.

## Decisions

- `BanTaiQuay::tienGiam` là chỗ duy nhất đổi ô nhập thành số tiền; % là số nguyên, làm tròn xuống đồng.
- Vượt ngưỡng: `tien_giam * 100 > tien_hang * nguong`.
- Chuông gửi sau giao dịch, lỗi gửi chỉ ghi nhật ký; người nhận theo `QuyTacDuyet::nguoiNhanBao`, trừ người bán; dẫn tới trang tra cứu hóa đơn vì trang đơn trực tuyến không mở đơn quầy.

## Migration Plan

Sửa thẳng tệp tạo bảng. Cơ sở dữ liệu đã có: `ALTER TABLE don_hang ADD COLUMN ly_do_giam_gia VARCHAR(255) NULL AFTER nguoi_duyet_giam_gia_id;` trước khi chạy mã mới.
