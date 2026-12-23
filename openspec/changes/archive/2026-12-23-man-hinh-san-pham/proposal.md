# Đề xuất

## Why

`/admin` chưa có màn hình sản phẩm, nên máy chủ thật không có cách nhập hàng và trang cửa hàng trống. Cơ sở dữ liệu đã có đủ bảng nhóm hàng, sản phẩm, biến thể, kho ảnh và tồn kho.

## What Changes

- Thêm mục **Hàng hóa** trong `/admin`: Nhóm hàng, Sản phẩm (kèm biến thể), Kho ảnh và Album.
- Sản phẩm có trạng thái đăng web (nháp, chờ duyệt, đã đăng) và thời điểm đăng, ảnh đại diện, bộ ảnh có thứ tự; mỗi biến thể có một ảnh riêng.
- **Nhập tồn đầu kỳ** cho từng cửa hàng hoặc kho, ghi thành phiếu kiểm kê và sổ kho.
- Trang cửa hàng hiện ảnh đại diện; sản phẩm chưa có ảnh vẫn dùng hình vẽ.
- Không sửa cấu trúc dữ liệu.

**Tác nhân:** chủ doanh nghiệp (tạo và quản lý). Người được chủ cấp quyền xem thì chỉ xem.

**Mục tiêu nghiệp vụ:** đưa được hàng thật lên hệ thống và trang web mà không cần người lập trình.

**Lựa chọn của người yêu cầu (23/12/2026):** có tồn đầu kỳ; làm đủ bộ ảnh.

**Ngoài phạm vi:** nhập từ Excel; phiếu nhập hàng, chuyển kho, kiểm kê định kỳ; cửa hàng chọn sản phẩm vào cửa hàng mình; trang chi tiết sản phẩm, SEO, đánh giá; in mã vạch.

**Lưu ý trước khi duyệt:** trang web chưa có trang chi tiết sản phẩm, nên bộ ảnh và ảnh biến thể **được lưu nhưng khách chưa thấy**; khách chỉ thấy ảnh đại diện.

**Tiêu chí nghiệm thu:**

1. Chủ tạo nhóm hàng, sản phẩm có biến thể và ảnh, đăng lên thì thấy trên `/cua-hang` đúng tên, giá và ảnh đại diện.
2. Nhập tồn đầu kỳ xong thì trang cửa hàng báo còn hàng tại đúng cửa hàng đó; tổng sổ kho bằng tồn kho.
3. Người không ở đơn vị gốc hoặc không có quyền thì không tạo, sửa, xóa được, kể cả khi mở thẳng đường dẫn.
4. Không xóa được sản phẩm, biến thể đã có tồn kho hay chứng từ, nhóm còn sản phẩm, ảnh đang dùng.
5. Chỉ tải lên được ảnh JPG, PNG, WebP tối đa 5 MB.

## Năng lực

### Năng lực mới

- `quan-tri-san-pham`: màn hình quản trị nhóm hàng, sản phẩm, biến thể, kho ảnh và tồn đầu kỳ.

### Năng lực sửa đổi

Không có.

## Tác động

Mới: lớp dữ liệu trong `app/Models`, trang quản trị trong `app/Filament/Resources`, quy tắc phân quyền trong `app/Policies`, `app/Actions/NhapTonDauKy.php`, kiểm thử. Sửa: `AdminPanelProvider`, `AppServiceProvider`, `config/filament-shield.php`, `app/Support/DanhMucWeb.php`, `pages::cua-hang`, `DemoSanPhamSeeder`, tài liệu.
