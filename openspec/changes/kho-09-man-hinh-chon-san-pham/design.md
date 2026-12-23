## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `ChonSanPham::chonDuoc`, `ChonSanPham::handle`, `SanPhamPolicy::chonHang`, cách dựng trang có bảng của `XepHangCuaHang`. Làm theo kỹ năng `thiet-ke-chuc-nang` đã nạp trong phiên.

## Quyết định

- **Luồng:** menu Hàng hóa › Chọn hàng cho cửa hàng. Chọn cửa hàng, tìm theo tên hoặc mã hàng, đánh dấu, bấm "Đưa vào cửa hàng", xác nhận.
- **Cửa hàng:** ô chọn đặt trên bảng. Điền sẵn khi đang làm ở một cửa hàng hoặc phạm vi chỉ có một cửa hàng; còn lại để trống để khỏi đưa nhầm chỗ.
- **Bảng:** mặt hàng (tên, mã, thuộc tính), giá bán, tình trạng "Đã chọn" hoặc "Chưa chọn". Dòng đã chọn không đánh dấu được. Mỗi lần tối đa 500.
- **Xác nhận:** vì chưa bỏ chọn được, hộp xác nhận ghi rõ số mặt hàng và tên cửa hàng.
- **375 điểm ảnh:** mỗi dòng thành một thẻ có ô đánh dấu; nút hiện ở đầu bảng khi đã đánh dấu.
- **Quyền:** `canAccess` dùng `can('chonHang', SanPham::class)`; loại trang khỏi `filament-shield.pages` để không sinh thêm quyền trang.

## Trạng thái và lỗi

Chưa chọn cửa hàng thì bảng trống và nhắc chọn. Không có cửa hàng trong phạm vi thì báo vậy. Mặt hàng vừa ngừng bán: máy chủ từ chối cả lô, hiện thông báo. Ngoài phạm vi: 403, không ghi gì. Bấm hai lần: lần sau không tạo thêm dòng.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc. Ghi qua nghiệp vụ sẵn có. Quay lui bằng cách bỏ trang.

## Phê duyệt

**Đã duyệt trước:** người yêu cầu đồng ý trước cho KHO-09 mục 1 khi giao việc cho phiên Con 1; CON TỔNG giao lượt 3 ngày 24/12/2026.
