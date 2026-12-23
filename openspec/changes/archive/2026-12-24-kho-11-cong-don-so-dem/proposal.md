# Đề xuất: KHO-11 cộng dồn số đếm

## Why

`ghiSoDem` nhận số tổng, lần sau đè lần trước: hai thẻ trình duyệt hoặc hai người cùng đếm một phiếu sẽ âm thầm mất số.

## What Changes

- `KiemKe::congSoDem`: cộng thêm vào số đang có.
- `KiemKe::ghiSoDem` nhận thêm số người dùng đang thấy; số đã đổi thì không ghi.

Không làm giao diện (CON 1).

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `kiem-ke`: ghi số đếm không làm mất số của người khác.

## Impact

`app/Actions/KiemKe.php`. Không đổi cấu trúc dữ liệu, không thêm quyền.
