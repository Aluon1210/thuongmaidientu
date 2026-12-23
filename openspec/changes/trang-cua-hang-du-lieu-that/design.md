# Thiết kế

## Context

Kết quả khảo sát (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- Điểm vào: đường dẫn `cua-hang` → thành phần Livewire `pages::cua-hang`, công khai.
- Mọi việc lọc, đếm, sắp xếp chạy trên mảng do `CuaHangMau::sanPham()` trả về.
- Nơi dùng `CuaHangMau`: thành phần trên, `layouts/cua-hang.blade.php` (nhóm hàng ở chân trang), `DemoSanPhamSeeder`, `DemoSanPhamSeederTest`.
- Chưa có lớp Eloquent cho sản phẩm.
- `StorefrontTest` đang chạy không cần cơ sở dữ liệu.

## Goals / Non-Goals

**Goals:** thay nguồn dữ liệu, giữ nguyên giao diện và cách lọc.

**Non-Goals:** màn hình quản trị sản phẩm, ảnh thật, lọc bằng câu truy vấn, bộ nhớ đệm.

## Decisions

1. **Một lớp đọc `app/Support/DanhMucWeb.php`** trả về mảng cùng khuôn với `CuaHangMau::sanPham()`, nên phần lọc và sắp xếp gần như không đổi. Dùng trình dựng truy vấn `DB`; lớp Eloquent để giai đoạn làm trang quản trị.
2. **Số câu truy vấn cố định:** sản phẩm, biến thể, tồn kho, đánh giá, lượt bán, nhóm hàng, cửa hàng. Đọc một lần cho mỗi yêu cầu.
3. **Vẫn lọc trong PHP.** Đủ cho vài trăm sản phẩm; chậm thì chuyển sang lọc bằng truy vấn.
4. **Nhóm hàng:** menu hiện hai cấp từ `nhom_hang` có `duong_dan`; sản phẩm ở cấp sâu hơn tính vào nhóm cấp 2 và cấp 1 bên trên. Biểu tượng chọn theo đường dẫn nhóm cấp 1; hình vẽ và màu theo nhóm cấp 2 nếu có khai riêng (loa, pin dự phòng, ốp lưng), không thì theo cấp 1; nhóm lạ dùng hình phụ kiện.
5. **Khu vực giao và mức giá giữ dạng hằng** trong `DanhMucWeb`; mỗi khu vực thêm tọa độ tâm. Khoảng cách tính theo đường chim bay (công thức haversine).
6. **Tên cửa hàng lấy từ `org_units.name`,** thay cho cặp quận và thành phố viết sẵn.
7. **Dữ liệu mẫu chuyển sang `database/seeders/DuLieuSanPhamMau.php`;** xóa `CuaHangMau`.

Luồng: yêu cầu → `pages::cua-hang` → `DanhMucWeb` đọc bảng → lọc, đếm, sắp xếp → giao diện. Chỉ đọc; không quyền nào đổi. Trang công khai nên lớp đọc không được lấy `gia_von`, số lượng tồn chi tiết hay thông tin người dùng ra giao diện.

## Risks / Trade-offs

- [Trang trên máy chủ thật trống vì chưa nhập được hàng] → cần màn hình sản phẩm trong `/admin` hoặc công cụ nhập riêng, làm ở thay đổi khác.
- [Sản phẩm mẫu không còn hiện số sao, lượt bán] → đúng với dữ liệu; không tạo đánh giá giả.
- [Ba cửa hàng A03, B02, A12 không có trong cây mẫu] → tồn mẫu của chúng không hiện.
- [Đường chim bay ngắn hơn đường đi thật] → chấp nhận cho việc xếp thứ tự.

## Trạng thái trên màn hình

Khách không cần đăng nhập. Bố cục điện thoại và máy tính giữ như cũ.

- Đang tải: danh sách mờ đi như cũ.
- Lọc không ra kết quả: thông báo và nút xóa bộ lọc như cũ.
- Chưa có sản phẩm đang bán: "Cửa hàng chưa có sản phẩm" (mới).
- Chưa có đánh giá: ẩn dòng sao (mới).
- Cửa hàng thiếu tọa độ: hiện tên, không hiện km, nút thêm bị tắt (mới).

## Phê duyệt

Người yêu cầu đã duyệt ngày 23/12/2026, trong cuộc trao đổi với trợ lý: trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế này để mình viết mã chứ?", áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc của thay đổi này.

## Rà soát và kiểm chứng (23/12/2026)

Đối chiếu thiết kế: đúng các quyết định ở trên; lớp đọc không lấy `gia_von` hay thông tin người dùng.

- `php artisan test`: đạt toàn bộ (114 kiểm thử); PHPStan (`--memory-limit=1G`) và Pint đạt; `npm run build` đạt.
- Mở `http://khoinghiep.test/cua-hang` trên trình duyệt trong ứng dụng: 42 sản phẩm, xem thêm ra 24, lọc nhóm Phụ kiện còn 5, đổi khu vực Quận 1 ra cửa hàng A11, màn hình 375 px hiển thị đúng.
- Lỗi tìm được khi mở trang và đã sửa: cảnh báo dùng `null` làm khóa mảng ở `DanhMucWeb`.
- Lúc kiểm tra, máy chủ Vite đang chạy bị trình duyệt trong ứng dụng chặn, nên nạp tệp giao diện đã dựng để xem.
- Chưa kiểm: bộ đọc màn hình, dữ liệu vài trăm sản phẩm.

**Sửa sau rà soát mã (23/12/2026), chủ duyệt bằng câu "Sửa mọi lỗi":** số "Đã bán" cộng lại mọi đơn ở mỗi lần mở trang, đo được 1,1 giây khi có 200.000 đơn. Nay nhớ tạm 10 phút, các lần sau khoảng 25 ms; số hiện ra có thể chậm tới 10 phút. Kiểm thử: `StorefrontTest`.
