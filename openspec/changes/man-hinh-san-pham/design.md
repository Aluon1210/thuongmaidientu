# Thiết kế

## Context

Kết quả khảo sát (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- `/admin` là Filament, tự nạp trang trong `app/Filament/Resources`; đã có mẫu ở `OrgUnits` và `Users`.
- Quyền theo Shield, tính theo đơn vị đang làm; `super_admin` được mọi thao tác. Quy tắc phân quyền viết tay, xem `OrgUnitPolicy`.
- Chưa có lớp Eloquent cho nhóm hàng, sản phẩm, biến thể, ảnh.
- Đã cài phần bổ trợ `media-library` cho Filament; PHP có `gd`; `public/storage` đã liên kết.
- `DemoSanPhamSeeder` đang tự ghi tồn đầu kỳ.
- Thư viện ảnh mặc định xử lý ảnh thu nhỏ qua hàng đợi; dự án chưa chạy tiến trình xử lý hàng đợi.
- `tham-khao/giao-dien-mau` không có màn hình sản phẩm, nên theo mẫu màn hình Filament đang có.

## Goals / Non-Goals

**Goals:** chủ tự nhập được hàng thật, gồm ảnh và tồn đầu kỳ.

**Non-Goals:** như mục ngoài phạm vi của đề xuất.

## Decisions

1. **Lớp dữ liệu:** `NhomHang`, `SanPham`, `BienThe`, `Anh`, `AlbumAnh`, khai tên bảng và khóa ngoại rõ ràng. `SanPham`, `BienThe`, `NhomHang` ghi `activity_log`.
2. **Tên ngắn cho quan hệ đa hình dùng `Relation::morphMap`, không dùng `enforceMorphMap`** như `docs/co-so-du-lieu.md` đang ghi: bắt buộc ánh xạ sẽ làm hỏng các dòng phân công đang lưu `App\Models\User`. Sửa tài liệu theo.
3. **Biến thể là danh sách lặp trong biểu mẫu sản phẩm,** có nút nhân bản. Dòng đã lưu không có nút xóa. Không tự sinh tổ hợp thuộc tính.
4. **Kho ảnh:** mỗi ảnh một bản ghi `anh` với một tệp ở bộ sưu tập `tep`, đĩa `public`. Ảnh thu nhỏ 400px tạo ngay, không qua hàng đợi, giữ định dạng gốc. Chọn ảnh bằng ô chọn có hình, kèm "tải ảnh mới"; bộ ảnh là danh sách kéo sắp thứ tự ghi vào `san_pham_anh.thu_tu`.
5. **Tồn đầu kỳ** là một nút trên trang sửa sản phẩm, mở bảng nhập theo đơn vị. Nghiệp vụ nằm ở `app/Actions/NhapTonDauKy.php`; `DemoSanPhamSeeder` gọi chung. Phiếu kiểm kê ghi thẳng `hoan_thanh`, người tạo cũng là người duyệt.
6. **Quyền:** quy tắc viết tay cho bốn lớp dữ liệu; tạo, sửa, xóa cần quyền **và** đang làm ở đơn vị gốc. Quyền riêng `NhapTonDauKy:SanPham` khai trong `custom_permissions`. `RoleSeeder` không cấp thêm cho vai trò nào.
7. **Chặn xóa ở lớp dữ liệu** (`NhomHang`, `SanPham`, `BienThe`, `Anh`) bằng cách kiểm tra chứng từ và nơi dùng; trang quản trị báo lý do thay cho lỗi khóa ngoại. Không đặt ở quy tắc phân quyền vì chủ doanh nghiệp vượt qua mọi quy tắc đó.
8. **Trang web:** `DanhMucWeb` thêm hai câu truy vấn cố định (ảnh và tệp) lấy ảnh đại diện; giao diện dùng thẻ ảnh khi có, hình vẽ khi không.

Luồng chính: chủ → Hàng hóa → tạo nhóm → tạo sản phẩm, biến thể, ảnh → lưu → nhập tồn đầu kỳ → chọn "đã đăng" → khách thấy ở `/cua-hang`.

Hợp đồng và dữ liệu: chỉ thêm trang dưới `/admin`; không thêm đường dẫn công khai, không sửa cấu trúc dữ liệu. Lưu sản phẩm cùng biến thể và bộ ảnh trong một giao dịch (trang quản trị đã bật `databaseTransactions`).

## Trạng thái trên màn hình

- Danh sách rỗng: gợi ý tạo mục đầu tiên hoặc đổi từ khóa, bộ lọc. Có ô tìm theo tên, mã hàng; lọc theo nhóm và trạng thái.
- Lỗi nhập: báo tại ô; thao tác được bằng bàn phím theo thành phần sẵn có của Filament.
- Không xóa được: thông báo lý do.
- Màn hình hẹp: bố cục một cột sẵn có của Filament.

## Risks / Trade-offs

- [Nhập tay từng sản phẩm chậm khi có nhiều hàng] → nhập từ Excel làm ở thay đổi sau.
- [Ảnh nằm trên đĩa máy chủ] → máy chủ thật phải chạy `php artisan storage:link` và sao lưu thư mục `storage/app/public`.
- [Tải tệp độc hại] → chỉ nhận JPG, PNG, WebP, kiểm tra ở máy chủ; không nhận SVG.
- [Nhập sai tồn đầu kỳ] → sửa bằng phiếu kiểm kê khi có phần kho; đợt này chưa có, nên màn hình yêu cầu xác nhận trước khi ghi.
- [Thay đổi lớn] → làm theo bốn phần trong danh sách việc, phần nào xong kiểm được phần đó.

## Phê duyệt

Người yêu cầu đã duyệt ngày 23/12/2026, trong cuộc trao đổi với trợ lý: trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế này để mình viết mã chứ?", áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc của thay đổi này.

## Điều chỉnh khi viết mã (23/12/2026)

Những điểm khác bản đã duyệt. Đã báo người yêu cầu khi bàn giao, chưa có xác nhận riêng cho từng điểm.

- **Thêm giới hạn 4096 điểm ảnh mỗi cạnh.** Ảnh lớn hơn làm PHP hết bộ nhớ khi tạo ảnh thu nhỏ. Đo ở 4096 × 4096: JPG 114 MB, WebP 116 MB, PNG 162 MB. Mã tự nâng giới hạn bộ nhớ lên 256 MB trong lúc xử lý ảnh.
- **Dung lượng tối đa** là mức thấp hơn giữa 5 MB và giới hạn tải lên của PHP. Máy phát triển hiện cho 2 MB. Mỗi lần tải lên kho tối đa 10 tệp.
- **Ảnh thu nhỏ giữ định dạng gốc,** vì đổi sang JPG làm nền trong suốt thành đen.
- **Chặn xóa ở lớp dữ liệu** (quyết định 7), tính cả ảnh đại diện của bài viết.
- **Trang Vai trò hiện thêm thẻ quyền tùy chỉnh** (`shield_resource.tabs.custom_permissions`), nếu không thì chủ không cấp được quyền nhập tồn đầu kỳ.
- `phpunit.xml` cho kiểm thử dùng 512 MB bộ nhớ; `scripts/setup-dev.ps1` tạo liên kết `public/storage`.

## Rà soát và kiểm chứng (23/12/2026)

Đối chiếu thiết kế: đúng các quyết định ở trên. Quyền được kiểm tra ở máy chủ cho cả danh sách lẫn mở thẳng đường dẫn. Trang quản trị và dữ liệu mẫu cùng gọi `NhapTonDauKy`.

- `php artisan test`: đạt toàn bộ (129 kiểm thử, chạy trên SQLite). PHPStan (`--memory-limit=1G`), Pint và `npm run build` đạt.
- Chạy cả bộ trên một MariaDB 11.8 tạm, tách khỏi cơ sở dữ liệu đang dùng: 128/129 đạt, gồm mọi kiểm thử của thay đổi này. Kiểm thử còn lại (`StaffProfileTest`, thuộc `ho-so-nhan-vien`) giả định tài khoản đầu tiên có mã `NV0001`, trong khi MariaDB không đếm lại số thứ tự giữa các kiểm thử; không phải lỗi ứng dụng.
- Trên trình duyệt trong ứng dụng, bằng tài khoản chủ: tạo nhóm hàng; tạo sản phẩm hai biến thể, tải ảnh mới và chọn ảnh có sẵn ngay trong biểu mẫu; lỗi biến thể trùng hiện tại ô; nhập tồn 5 cái ở A01 rồi `/cua-hang` hiện ảnh, chữ mô tả và "Còn ở Cửa hàng A01"; xóa nhóm còn sản phẩm bị từ chối kèm lý do; tải hai ảnh một lần vào kho, xóa ảnh thì tệp cũng mất. Không có lỗi trong bảng điều khiển trình duyệt.
- Kích thước màn hình: trang quản trị ở 1024, 693 và 375 điểm ảnh, không tràn ngang; trang cửa hàng có ảnh ở 1280 điểm ảnh.
- Lỗi tìm được khi chạy thử và đã sửa: thiếu quyền nhập tồn ở trang Vai trò; ảnh lớn làm hết bộ nhớ; nền trong suốt thành đen; thẻ có ảnh cao hơn thẻ hình vẽ; khung tải ảnh ghi 5 MB khi PHP chỉ nhận 2 MB; tìm không ra kết quả mà báo như chưa có dữ liệu.
- Dữ liệu thử đã xóa, tổng tồn vẫn bằng tổng sổ kho. Nhật ký hoạt động còn hai dòng về nhóm hàng thử.
- Chưa kiểm: bộ đọc màn hình; kho vài trăm ảnh (ô chọn ảnh đang nạp cả kho); mở trên trình duyệt bằng tài khoản không phải chủ (mới có kiểm thử tự động).

**Sửa sau rà soát mã (23/12/2026), chủ duyệt bằng câu "Sửa mọi lỗi":** nhập tồn đầu kỳ quên giá vốn thì ghi 0đ. Nay ô giá vốn để trống sẵn và bắt buộc khi số lượng lớn hơn 0; hàng tặng gõ 0. Kiểm thử: `ProductAdminTest`.
