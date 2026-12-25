## Why

Khách muốn trả một phần tiền mặt, phần còn lại bằng thẻ, ví hoặc chuyển khoản (thẻ QUAY-09).

## What Changes

- `BanTaiQuay::hoanThanh` nhận danh sách khoản trả thay cho một số tiền mặt; mỗi khoản một dòng `thanh_toan` gắn ca.
- Hủy đơn hoàn đúng từng hình thức.
- Tiền trong ca ở "Công việc của tôi" chỉ cộng tiền mặt và thu hộ.
- Không làm: mã QR, tự báo nhận tiền (QUAY-15, 16), in hóa đơn.

## Capabilities

### Modified Capabilities

- `ban-tai-quay`: thêm trả bằng nhiều cách.

## Impact

`BanTaiQuay`, `HuyDonTaiQuay`, `GhiThanhToan`, `CongViecCuaToi`, hộp thu tiền, "Đơn trong ca". Không đổi cơ sở dữ liệu (mã hình thức mới: `the`, `vi`, `chuyen_khoan`), không thêm quyền.
