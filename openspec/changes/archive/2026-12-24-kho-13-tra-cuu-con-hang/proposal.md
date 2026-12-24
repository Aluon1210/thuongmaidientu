# Đề xuất: KHO-13 tra cứu "còn hàng ở đâu" (máy chủ)

**Trạng thái:** chủ đồng ý ngày 24/12/2026 (chỉ cửa hàng, không tính kho, không thêm quyền).

## Why

Khách hỏi món cửa hàng không có, nhân viên không biết nơi nào còn để chỉ khách.

## What Changes

- Tìm theo mã vạch, mã hàng hoặc tên; trả các cửa hàng của **mọi chuỗi** còn hàng, gần nhất trước.
- Chỉ trả tên, địa chỉ, điện thoại, số còn và khoảng cách; không giá vốn, giá trị tồn, doanh thu.

Không làm: giao diện (mục 1, CON 1), tra hóa đơn và bảo hành (QUAY-11), đổi phạm vi đơn vị hay quy tắc phân quyền chung.

## Capabilities

### New Capabilities

- `tra-cuu-con-hang`: nhân viên xem cửa hàng nào còn một mặt hàng.

### Modified Capabilities

Không có.

## Impact

Thêm `app/Support/TraCuuConHang.php`; tách phần tính khoảng cách của `DanhMucWeb` để dùng chung. Không đổi cấu trúc dữ liệu, không thêm quyền.
