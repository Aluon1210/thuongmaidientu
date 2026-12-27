# Đề xuất

## Why

Đơn chuyển khoản hiện hoàn thành ngay khi thu ngân bấm "Thu tiền", không có gì chứng minh tiền đã vào tài khoản công ty. Tiền thiếu, thừa hay sai nội dung không ai theo dõi.

## What Changes

- Đơn có khoản chuyển khoản tại quầy chỉ hoàn thành khi tiền về đã ghi nhận đúng bằng số tiền chuyển khoản. Thẻ và ví điện tử giữ nguyên.
- Thu ngân xem ứng dụng ngân hàng, nhập mã giao dịch và số tiền, bấm "Đã nhận tiền"; hộp thu tiền tự đổi trạng thái khi có thông báo tự động.
- Trang "Tiền về chưa khớp" cho người có quyền `XuLy:TienVe` ở đơn vị gốc.
- Đường dẫn công khai nhận thông báo tiền về, kiểm chữ ký. Chưa đặt khóa thì tắt.
- Không làm: hoàn tiền tự động, lưu mật khẩu ngân hàng, phần đọc thông báo riêng của ngân hàng thật (chờ QĐ-13), đơn trang web (WEB-03), ghép tay khoản tiền vào đơn khác.

## Capabilities

### New Capabilities

- `xac-nhan-tien-ve`: ghi nhận, đối chiếu và xử lý khoản tiền chuyển khoản đã về.

### Modified Capabilities

(không có)

## Impact

Bảng mới `tien_ve`; `DoiChieuTienVe`, `TienVe` (mô-đun ThanhToan), `GhiThanhToan`, `BanTaiQuay::hoanThanh`, `ThuTien`, `partials/thu-tien`, `RoleSeeder`, `routes/web.php`, `bootstrap/app.php`, `config/services.php`.
