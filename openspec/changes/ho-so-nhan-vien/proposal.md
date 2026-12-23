# Đề xuất

## Why

Nhân viên hiện chỉ có họ tên, email, mã PIN và cờ "Đang làm việc" trong bảng `users`. Chủ doanh nghiệp cần thêm hồ sơ nhân viên gồm **mã nhân viên** và **số căn cước công dân (CCCD)**. Mã nhân viên còn dùng về sau làm mã giới thiệu cho đơn trực tuyến và in trên hóa đơn (mục 11 của `docs/nghiep-vu.md`).

## What Changes

- **Mã nhân viên:** mỗi nhân viên có một mã không trùng, ví dụ `NV0012`. Màn hình Nhân viên bắt buộc nhập, điền sẵn mã kế tiếp, sửa được. Tài khoản khách mua hàng trên trang web không có mã.
- **Số CCCD:** số căn cước (12 chữ số), ngày cấp, nơi cấp; không bắt buộc. Số CCCD được mã hóa khi lưu vào cơ sở dữ liệu.
- **Giới hạn người xem CCCD:** chỉ người sửa được nhân viên đó (quản lý trong phạm vi, chủ) thấy và sửa trong biểu mẫu Nhân viên. CCCD không hiện trong danh sách và không ghi vào nhật ký thay đổi.
- **Nhân viên tự xem, không tự sửa:** trang hồ sơ cá nhân hiện mã nhân viên và CCCD của chính mình ở dạng chỉ đọc.
- **Bổ sung dữ liệu cũ:** nhân viên đang có phân công được cấp mã `NV` + số thứ tự tài khoản (4 chữ số); dữ liệu mẫu cũng có mã.
- Một tệp thay đổi cơ sở dữ liệu mới: 4 cột cho phép trống trên `users`. Chỉ thêm; không đổi, không bỏ cột nào.

**Tác nhân:** chủ doanh nghiệp duyệt thiết kế. Người dùng: quản lý và chủ (nhập, sửa hồ sơ), nhân viên (tự xem).

**Phạm vi:** tệp thay đổi cơ sở dữ liệu, lớp `User`, biểu mẫu và danh sách Nhân viên, trang hồ sơ cá nhân, dữ liệu mẫu, kiểm thử, đặc tả, tài liệu và sơ đồ cơ sở dữ liệu.

**Ngoài phạm vi (thêm sau bằng cột cho phép trống):** số điện thoại, địa chỉ, ngày sinh, giới tính, ngày vào làm và nghỉ việc, ảnh đại diện, ảnh chụp CCCD, tài khoản ngân hàng, liên hệ khẩn cấp, tìm nhân viên theo số CCCD.

**Tiêu chí nghiệm thu:**

1. `php artisan migrate` chạy thành công trên MariaDB; `php artisan migrate:rollback --step=1` gỡ hết 4 cột mới của `users`, rồi chạy lại được.
2. Toàn bộ kiểm thử hiện có vẫn đạt.
3. Cơ sở dữ liệu từ chối hai tài khoản trùng mã nhân viên; nhiều tài khoản chưa có mã (khách) vẫn lưu được.
4. Tạo nhân viên trên màn hình Nhân viên: thiếu mã thì báo lỗi; mã trùng thì báo lỗi tiếng Việt; số CCCD không đủ 12 chữ số hoặc ngày cấp ở tương lai thì báo lỗi.
5. Giá trị lưu trong cột `so_cccd` không phải số CCCD gốc, nhưng đọc qua lớp `User` ra đúng số gốc.
6. Người chỉ có quyền xem nhân viên (vai trò Kế toán) không mở được biểu mẫu sửa nên không thấy CCCD; danh sách nhân viên không có cột CCCD; nhật ký thay đổi ghi mã nhân viên nhưng không ghi CCCD.
7. Nhân viên mở trang hồ sơ cá nhân thấy mã nhân viên và CCCD của mình, không có ô sửa.
8. Sau `php artisan migrate:fresh --seed`, mọi nhân viên mẫu có mã nhân viên.

## Năng lực

### Năng lực mới

- `ho-so-nhan-vien`: mã nhân viên không trùng, số CCCD mã hóa khi lưu, giới hạn người xem CCCD, nhân viên tự xem hồ sơ.

### Năng lực sửa đổi

Không có.
