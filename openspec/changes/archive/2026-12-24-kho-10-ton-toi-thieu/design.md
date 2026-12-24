## Khảo sát và tái dùng

- Cột `ton_kho.ton_toi_thieu` đã có. Dòng tồn của cặp cửa hàng, biến thể chính là "cửa hàng bán mặt hàng này" (KHO-09).
- Thêm `ChonSanPham::datMucToiThieu()`, dùng chung phần kiểm quyền và cửa hàng với việc chọn hàng.
- Khóa dòng bằng `GhiKho::khoa()` (cùng thứ tự với mọi chỗ ghi tồn nên không khóa chéo), rồi chỉ cập nhật cột `ton_toi_thieu`.

## Quyết định

- Dùng quyền có sẵn `ChonHang:SanPham`: đúng nhóm người của QĐ-07 (chỉ vai trò Quản lý), không phải chạy lại `RoleSeeder`. Đổi nhãn quyền cho đúng nghĩa.
- Chỉ cửa hàng đang hoạt động; kho chưa đặt được vì thẻ và QĐ-07 chỉ nói cửa hàng.
- Mặt hàng chưa có dòng tồn bị từ chối: tạo dòng ở đây là đường chọn hàng thứ hai, bỏ qua kiểm tra "còn bán". Mặt hàng đã chọn nhưng chưa nhập hàng có dòng tồn 0 nên đặt được.
- Mức 0: không cảnh báo "Sắp hết"; tồn 0 vẫn báo "Hết hàng". Khối trên bảng tổng quan giữ nguyên.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
