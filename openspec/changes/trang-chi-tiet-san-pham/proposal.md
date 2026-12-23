# Đề xuất

## Why

Khách chỉ thấy thẻ sản phẩm ở trang chủ và `/cua-hang`: bấm vào không đi đâu. Mô tả, bộ ảnh, ảnh theo phiên bản và đánh giá đã nhập trong `/admin` nhưng khách không xem được, và khách không biết phiên bản mình muốn còn ở cửa hàng nào.

## What Changes

- Thêm trang `/san-pham/{duong_dan}`: ảnh, giá, chọn phiên bản, tình trạng còn hàng theo từng cửa hàng, thêm vào giỏ, bảo hành, mô tả, đánh giá đã duyệt.
- Ảnh và tên trên thẻ sản phẩm (trang chủ, `/cua-hang`) dẫn tới trang này; nút "+" giữ nguyên.

Ngoài phạm vi: viết đánh giá, "Mua ngay", sản phẩm liên quan, so sánh, phóng to ảnh.

## Capabilities

### New Capabilities

- `chi-tiet-san-pham`: khách xem một sản phẩm, chọn phiên bản, biết nơi còn hàng và thêm vào giỏ.

### Modified Capabilities

Không có đặc tả chính nào đổi.

## Impact

Thêm một đường dẫn công khai, một trang Livewire (dùng lại phần chung `TrangMuaHang`), hàm đọc trong `DanhMucWeb`, sửa thẻ sản phẩm và CSS. Không đổi cơ sở dữ liệu, không thêm thư viện, không đổi quyền.

## Đợt 2: thiết kế lại theo Thế Giới Di Động và CellphoneS (đã duyệt)

Người yêu cầu muốn làm lại trang theo hai trang tham khảo. Thêm so với đợt 1: chọn phiên bản theo từng thuộc tính, "Mua ngay", thanh mua dính đáy, sản phẩm cùng nhóm. Ba mục này thay cho phần "Ngoài phạm vi" tương ứng ở trên. Không đổi cơ sở dữ liệu, không thêm thư viện.
