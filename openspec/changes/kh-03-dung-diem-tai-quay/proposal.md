## Why

Khách quen muốn dùng điểm để trừ tiền ngay lúc trả (thẻ KH-03, bước 2). Phần máy chủ `DoiDiem` đã có nhưng màn hình bán chưa gọi.

## What Changes

- Hộp thu tiền hiện số điểm của khách quen, số tối đa dùng được và ô nhập số điểm.
- Giao dịch bán gọi `DoiDiem::tru`, lưu `tien_tru_diem`; tổng tiền, tiền thối, tiền vào ca theo số sau trừ điểm.
- Không làm: trả lại điểm khi hủy đơn (KH-05), đổi điểm trên trang web.

## Capabilities

### Modified Capabilities

- `ban-tai-quay`: thêm dùng điểm khi thu tiền.

## Impact

`BanTaiQuay`, trait `ThuTien`, giao diện `thu-tien`. Không đổi cơ sở dữ liệu, không thêm quyền.
