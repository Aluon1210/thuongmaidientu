# Thiết kế

## Ngoại lệ phạm vi

Chỉ lớp `TraCuuConHang` đọc tồn ngoài phạm vi, bằng truy vấn riêng lấy đúng các cột được phép. `OrgUnit::queryVisibleTo`, các quy tắc phân quyền và sổ kho giữ nguyên.

## Ai dùng được

Tài khoản còn hoạt động **và** có ít nhất một phân công (đúng điều kiện vào trang quản trị). Khách hàng và nhân viên đã khóa bị từ chối. **Không thêm quyền riêng:** thẻ ghi "mọi nhân viên", thêm quyền chỉ tạo chỗ để cấp thiếu.

## Hàm

- `tim(User, string $tuKhoa)`: khớp đúng `ma_vach`, không có thì đúng `ma_hang`, không có nữa thì tên sản phẩm chứa từ khóa (tối đa 20 mặt hàng để chọn). Từ khóa trống hoặc quá 255 ký tự bị từ chối. Mỗi mặt hàng có cờ `ngung_ban`.
- `noiCon(User, int $bienTheId)`: cửa hàng đang hoạt động có `so_luong > 0`, kèm `ten`, `dia_chi`, `dien_thoai`, `so_con`, `km`, `la_noi_dang_lam`, và `xep_theo` (`khoang_cach` hoặc `ten`).

Mã lạ: danh sách rỗng. Ngừng bán: `tim` vẫn thấy và đánh dấu, `noiCon` từ chối "Mặt hàng đã ngừng bán". Không nơi nào còn: danh sách rỗng.

## Kho: không tính

Thẻ ghi "cửa hàng"; khách không đến kho mua. Muốn gồm kho thì đổi một điều kiện.

## Khoảng cách

Đường chim bay từ tọa độ đơn vị đang làm, dùng chung công thức với trang bán hàng. Gần trước; cửa hàng thiếu tọa độ xếp cuối theo tên, `km` trống. Đơn vị đang làm chưa có tọa độ (thường là cấp công ty, chuỗi) thì xếp theo tên, `xep_theo = ten`.

## Hiệu năng

Mỗi hàm số truy vấn cố định, không tăng theo số cửa hàng.
