# Thiết kế dùng lại trình soạn bài viết

## Khảo sát và căn cứ

Đã dùng `codegraph explore` ở lượt khảo sát trước để tìm `MoTaSanPham`, `SanPhamResource`, `BaiVietResource` và các kiểm thử. Đã đối chiếu mã hiện hành:

- `app/Filament/Resources/SanPham/Schemas/SanPhamForm.php`: thêm/sửa cùng gọi `KhungSoan::make('mo_ta')`, chưa bật chế độ bài viết; giới hạn 10.000 ký tự.
- `app/Filament/Resources/BaiViet/Schemas/BaiVietForm.php`, `app/Filament/Forms/KhungSoan.php`: chế độ `baiViet: true` đã gói kéo thả, thanh công cụ, kích thước ảnh và mô tả ảnh. Dùng lại nguyên cấu hình này, không sao chép bộ soạn.
- `app/Support/NoiDungBaiViet.php`: lọc HTML và cho phép các kiểu dáng an toàn. `MoTaSanPham` hiện chỉ lọc HTML tổng quát; cần gọi cùng bộ lọc bài viết sau khi chuyển văn bản cũ thành HTML.
- `app/Filament/Resources/SanPham/Pages/EditSanPham.php` nạp mô tả cũ qua `MoTaSanPham::html`; `Pages/Concerns/LuuSanPham.php` kiểm tra 65.535 byte trước khi lưu.
- `app/Support/DanhMucWeb.php`, `resources/views/pages/⚡san-pham.blade.php`: mô tả đã xuất hiện ở vùng dưới, có xem thêm, thu gọn và lớp `bai__noi-dung` dùng chung với tin tức.
- `resources/css/cua-hang.css`: ảnh co vừa chiều rộng, bảng có cuộn ngang, màu chữ đã có quy tắc dùng chung.
- `routes/web.php`: đường dẫn sản phẩm công khai qua Livewire; `SanPhamPolicy` kế thừa `DanhMucPolicy`, tạo/sửa cần quyền và đơn vị gốc.
- `docs/nghiep-vu.md` mục 7.1, 13.7–13.8; `docs/bai-viet.md`; đặc tả `quan-tri-san-pham`, `chi-tiet-san-pham`; thiết kế `them-san-pham-kieu-wordpress`: nhất quán với một mô tả, đã dùng khung soạn chung.

Kỹ năng áp dụng: đọc và thực hiện `thiet-ke-chuc-nang`, dùng quy trình `openspec-apply-change` và `ego-browser`. Căn cứ giao diện là biểu mẫu và trang hiện tại; chưa có quan sát trình duyệt tại lúc viết thiết kế.

## Quyết định và luồng dữ liệu

1. Bật `baiViet: true` cho `mo_ta`, nhãn “Mô tả chi tiết”, hướng dẫn nội dung sẽ hiện bên dưới sản phẩm và cách chuyển khối bằng bàn phím. Giữ bố cục hai cột; màn hình hẹp một cột như hiện tại.
2. Tái sử dụng `NoiDungBaiViet::hien(MoTaSanPham::html(...))` khi xuất mô tả. Giữ nhận diện rỗng của `MoTaSanPham`; không sao chép quy tắc lọc sang một nơi thứ ba.
3. Luồng lưu giữ nguyên: biểu mẫu → kiểm tra độ dài và quyền → lưu `san_pham.mo_ta`; đọc → `DanhMucWeb::chiTiet` → `MoTaSanPham::hien` → vùng mô tả trang khách. SEO tiếp tục lấy văn bản từ mô tả đã lọc.
4. Không cần đổi bảng, thêm liên kết với bài viết, tệp thay đổi cơ sở dữ liệu hoặc giao dịch mới. Việc gắn bản ghi tin tức riêng được loại vì người dùng chọn mô tả thuộc sản phẩm.
5. Lỗi nhập được báo tại ô mô tả, người dùng sửa rồi lưu lại; các nút lưu nháp, đăng, hẹn giờ, cập nhật giữ nguyên. Dữ liệu rỗng ẩn trên trang khách. Ảnh từ kho giữ quy tắc chống xóa ảnh đang dùng.

## Rủi ro và kiểm chứng

- Bộ soạn có phần chạy trong trình duyệt: kiểm thử PHP chỉ chứng minh lưu/đọc, cần thao tác thực tế định dạng, chuyển khối và ảnh trên màn hình rộng/hẹp.
- Lọc định dạng có thể làm đổi khoảng trắng HTML: kiểm tra nội dung hiển thị, thứ tự, màu/căn lề/kích thước ảnh và mô tả cũ; không bắt buộc chuỗi HTML giống từng byte.
- Giới hạn hiện có vẫn áp dụng; không tự mở rộng dung lượng cột.
- Kiểm thử: `ThemSanPhamTest`, `TrangSanPhamTest`, `ProductAdminTest`, `BaiVietWordpressTest`, `OrgScopeTest`; chạy bộ kiểm tra chung theo dự án. Nếu đổi tài nguyên giao diện thì chạy `npm run build`.
- Quay lui: khôi phục mã thay đổi; HTML vẫn ở cột cũ, không xóa hay chuyển đổi dữ liệu hàng loạt.

## Phê duyệt

- Người chọn: người yêu cầu trong cuộc trao đổi ngày 25/12/2026.
- Phương án đã trình: dùng lại `KhungSoan` của bài viết, có tiêu đề, ảnh, định dạng chữ và kéo thả; lựa chọn 1 là “Một phần mô tả chi tiết, soạn như bài viết và hiện bên dưới sản phẩm”.
- Xác nhận thực tế: người dùng trả lời “1” ngay sau hai lựa chọn. Triển khai trong đúng phạm vi một mô tả đã chọn; không thêm mô tả ngắn, quyền mới hay bảng mới.
