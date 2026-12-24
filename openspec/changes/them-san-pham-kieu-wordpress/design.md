## Khảo sát và tái dùng

- Điểm vào: `CreateSanPham`, `EditSanPham`, cùng dùng `SanPhamForm`. Quy tắc biến thể (mã không trùng, không trùng tổ hợp, đã lưu không xóa được) giữ nguyên trong `SanPhamForm::bienThe()` và `BienThe`.
- Khung soạn của bài viết (`BaiVietResource`) tách ra `App\Filament\Forms\KhungSoan` để hai nơi dùng chung.
- Mô tả chỉ đọc ở `DanhMucWeb::chiTiet()`, từ đó đến trang sản phẩm và `TheSeo`.
- Bảng `seo` có sẵn, chưa màn hình nào ghi.

## Quyết định

- **Không đổi cấu trúc dữ liệu.** Cột `mo_ta` (TEXT, 65.535 byte) nay chứa HTML. Văn bản cũ được nhận ra vì không mở đầu bằng thẻ khối; `MoTaSanPham::html()` mã hóa và đổi xuống dòng thành đoạn khi hiện và khi mở để sửa. Quá sức chứa của cột thì báo lỗi trên biểu mẫu.
- **Lọc mã độc lúc hiện**, giống bài viết (`Str::sanitizeHtml`).
- **Nút lưu đặt trạng thái rồi gọi `create()` hoặc `save()`** nên vẫn qua kiểm quyền và kiểm lỗi cũ. Lưu không được thì trả lại trạng thái cũ, để lần lưu sau không vô tình đăng lên web.
- **Tạo biến thể** (`ToHopBienThe`) chỉ thêm dòng vào biểu mẫu, chưa ghi cơ sở dữ liệu. Giữ mọi dòng đã lưu và dòng đã đủ thuộc tính. Không tự gán thuộc tính cho biến thể đã lưu, vì nó có thể đang có tồn thật; chỉ nhắc người dùng. Tối đa 50 tổ hợp mỗi lần.
- **SEO** không gắn `HasSEO` (ghi một dòng cho mỗi sản phẩm). Bỏ trống cả hai ô thì xóa dòng.
- Thẻ "Giá và biến thể" đứng đầu và mở sẵn, để hàng một loại không phải tìm ô giá.

## Kỹ năng và nguồn

Theo `thiet-ke-chuc-nang`. Phiên này không có `ui-ux-pro-max`, `impeccable`; đã dùng thành phần Filament sẵn có và đối chiếu với cách bố trí của trang soạn sản phẩm WooCommerce theo hiểu biết chung, không mở trang mẫu.

## Phê duyệt

| Mục | Nội dung |
|---|---|
| **Người duyệt** | Chủ doanh nghiệp (người yêu cầu) |
| **Nội dung trình duyệt** | Phương án hai cột, khung soạn, tạo biến thể, nhóm hàng, ảnh, album |
| **Trạng thái** | Duyệt ngày 24/12/2026: "Duyệt, bắt đầu viết"; chọn thêm "Hộp SEO", không chọn "Mô tả ngắn" |
