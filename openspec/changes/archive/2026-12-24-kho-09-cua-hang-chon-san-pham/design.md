# Thiết kế

## Chọn sản phẩm

`App\Actions\ChonSanPham::handle` tự kiểm quyền, phạm vi, loại đơn vị và biến thể, rồi `insertOrIgnore` vào `ton_kho`. Khóa không trùng (`don_vi_id`, `bien_the_id`) lo việc chọn lại và hai người cùng chọn: dòng đã có giữ nguyên số lượng và giá vốn. Chỉ cửa hàng được chọn; kho nhận dòng tồn khi nhập hàng.

`ChonSanPham::chonDuoc()` là truy vấn biến thể đang bán của sản phẩm còn kinh doanh, dùng chung cho phép kiểm và màn hình của CON 1. Không đụng `san_pham`, nên quản lý không tạo được sản phẩm mới.

Chọn không ghi sổ kho (không đổi số tồn), nên đối soát không báo lệch: 0 bằng tổng rỗng.

## Tồn đầu kỳ

`NhapTonDauKy` khóa dòng tồn qua `GhiKho::khoa` trước, rồi mới đọc `bien_dong_kho`; có dòng sổ thì từ chối. Thứ tự này giữ cho hai người cùng nhập chỉ một lần được ghi:

- Dòng tồn đã có (đã chọn): người sau chờ khóa, rồi thấy dòng sổ của người trước.
- Dòng chưa có: MariaDB khóa chéo một người, lần thử lại thấy dòng sổ.

## Hệ quả

- Biến thể đã chọn có dòng tồn nên sản phẩm không xóa được nữa (đã có sẵn: tắt "Còn kinh doanh").
- Bảng "Hết và sắp hết hàng" hiện cả hàng vừa chọn chưa về (tồn 0). Để nguyên, mức tối thiểu thuộc KHO-10.

Quay lui: gỡ mã; dòng tồn 0 để lại không ảnh hưởng số liệu.
