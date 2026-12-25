## Why

Máy chủ đã nhận, chặn rác, duyệt và trả lời đánh giá được (thẻ ND-06 mục 1 phần máy chủ, 3, 4), nhưng khách chưa có chỗ gửi và chủ chưa có chỗ duyệt.

## What Changes

- **Trang sản phẩm:** khách bấm "Viết đánh giá" ở phần "Đánh giá", chọn 1–5 sao, viết nội dung rồi gửi. Khách vãng lai nhập thêm họ tên và email. Phần "Đánh giá" luôn hiện, kể cả khi chưa có đánh giá nào.
- **Trang quản trị:** thêm Nội dung › Đánh giá (`/admin/danh-gia`): danh sách theo trạng thái, nút Duyệt, Từ chối, Trả lời.
- **Quyền:** bốn quyền `*:DanhGia` chuyển từ `custom_permissions` sang `resources.manage`, tên không đổi.

**Tác nhân:** khách vãng lai hoặc có tài khoản; chủ hoặc người được cấp quyền, đang làm ở đơn vị gốc.

**Không làm:** ảnh trong đánh giá, sửa đánh giá đã gửi, nút xóa đánh giá, đổi quy tắc ở máy chủ, bình luận tin tức (ND-07).

**Nghiệm thu:** gửi xong chưa hiện, duyệt xong mới hiện và điểm trung bình đổi; không thấy email trong mã nguồn trang; cửa hàng trả lời một lần; người không có quyền mở thẳng địa chỉ thì bị từ chối; dùng được ở 375 điểm ảnh.

## Capabilities

### Modified Capabilities

- `danh-gia-san-pham`: thêm biểu mẫu gửi và màn hình duyệt.

## Impact

`⚡san-pham.blade.php`, `cua-hang.css`, một tài nguyên Filament mới, `config/filament-shield.php`. Không sửa `GuiDanhGia`, `KiemDuyetNoiDung`, mô hình, quy tắc phân quyền hay cơ sở dữ liệu. Không cần chạy lại `RoleSeeder`.
