# Thiết kế

## Context

Kết quả khảo sát ngày 23/12/2026 (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- Trang cửa hàng: `pages::cua-hang` (Livewire, công khai), đọc qua `app/Support/DanhMucWeb.php`, khung `layouts/cua-hang.blade.php`, kiểu `resources/css/cua-hang.css`. Nút giỏ chỉ tăng biến `gio` của Alpine.
- Đăng nhập, đăng ký: `Fortify` với giao diện `pages/auth/*` trên `layouts::auth` (nền tối, chữ tiếng Anh), đăng nhập xong về `/dashboard`. Đăng ký đã có `x-honeypot`; `CreateNewUser` và `ProfileValidationRules` dùng lại được.
- Bảng `don_hang`, `chi_tiet_don_hang`, `thanh_toan`, `khach_hang`, `ton_kho` đã đủ cột. Chưa có nghiệp vụ hay màn hình nào ghi đơn.
- `khach_hang.tai_khoan_id` chưa được mã nào ghi, nên chỉ cần ghi sau khi xác minh thì có liên kết tức là đã xác minh.
- `lang/` chưa có bản tiếng Việt; ngôn ngữ mặc định là `en`.
- Kiểm thử bị tác động: `tests/Feature/Auth/*`, `ExampleTest`, `StorefrontTest`, `Settings/*`.

**Nguồn giao diện đã xem:** `tham-khao/README.md` (màu, chữ, bo góc, bỏ cửa sổ quảng cáo) và `resources/css/cua-hang.css`. Kỹ năng đã gọi: `thiet-ke-chuc-nang`. Không khảo sát thêm trang ngoài: giỏ, lịch sử đơn và tài khoản là luồng phổ biến, dùng lại kiểu đã có.

## Goals / Non-Goals

**Goals:** khách bỏ giỏ, đặt thu hộ, xem đơn, sửa thông tin, đăng ký, đăng nhập trong cùng một giao diện.

**Non-Goals:** xem mục "Ngoài phạm vi" trong đề xuất. Không đổi cấu trúc dữ liệu, không thêm thư viện.

## Decisions

1. **Giỏ lưu trong phiên đăng nhập** (`app/Support/GioHang.php`: `bien_the_id` => số lượng, tối đa 20 dòng). Không thêm bảng. Đăng xuất thì mất giỏ.
2. **Chọn biến thể bằng hộp thoại** `<dialog>` trên trang cửa hàng khi sản phẩm có từ hai biến thể; một biến thể thì thêm ngay.
3. **Đặt hàng ở `app/Actions/DatHang.php`,** một giao dịch cơ sở dữ liệu: đọc lại giá → chọn cửa hàng → tìm hoặc tạo `khach_hang` → ghi `don_hang`, `chi_tiet_don_hang`, `thanh_toan`. Khóa theo tài khoản để chặn bấm đúp. Hàng có bảo hành ghi mỗi máy một dòng (để sau này ghi sê-ri).
4. **Khách hàng của đơn:** tài khoản đã xác minh thì dùng khách đã liên kết; chưa thì tìm hoặc tạo theo số người nhận, **không** liên kết tài khoản.
5. **Cửa hàng:** gần tâm khu vực "Giao đến" nhất, cách dưới 100 km và đủ mọi món; không tách đơn. Khu vực lưu trong phiên để giỏ dùng cùng lựa chọn. Không ghi `vi_do_giao`, `kinh_do_giao` vì chưa biết vị trí thật.
6. **Xác minh số điện thoại** ở `app/Actions/XacMinhSoDienThoai.php`: mã lưu dạng băm trong bộ nhớ đệm 5 phút; gửi tối đa 1 lần mỗi phút và 5 lần mỗi ngày, theo tài khoản và theo số. Gửi qua một lớp `app/Support/TinNhan.php`: môi trường `local`, `testing` ghi nhật ký; môi trường khác coi là chưa mở cho đến khi có nhà cung cấp. Số được chuẩn hóa (chỉ giữ chữ số, `+84` thành `0`).
7. **Địa chỉ cá nhân lưu ở `khach_hang.dia_chi`,** nên chỉ sửa được sau khi xác minh số.
8. **Đăng nhập xong về `/`** (`fortify.home`), ưu tiên trang đang cần. Trang `/dashboard` giữ nguyên. Nhân viên cũng đăng nhập ở `/login`; `/admin/login` chuyển về đó (sửa ngày 23/12/2026, xem cuối tài liệu).
9. **Giao diện:** `layouts::auth` đổi sang nền sáng theo `cua-hang.css`, nên mọi trang `pages/auth/*` đổi theo. Đầu trang cửa hàng tách thành một thành phần dùng chung. Đặt ngôn ngữ mặc định `vi`, thêm `lang/vi.json` và `lang/vi/{auth,passwords,validation}.php`.
10. **Đổi mật khẩu, khóa truy cập, xác thực hai lớp, xóa tài khoản:** liên kết sang trang `settings` sẵn có, chỉ dịch chữ, không vẽ lại.

## Màn hình và thao tác

| Đường dẫn | Ai | Nội dung chính | Hành động chính |
|---|---|---|---|
| `/`, `/cua-hang` | mọi người | như hiện tại; số trên giỏ là số thật | Thêm vào giỏ |
| `/gio-hang` | mọi người | dòng hàng, số lượng, tạm tính; khu vực giao; người nhận, địa chỉ, ghi chú; thu hộ | Đặt hàng (chưa đăng nhập: Đăng nhập để đặt) |
| `/tai-khoan` | đã đăng nhập | họ tên, email, số nhận hàng, địa chỉ; xác minh số; liên kết bảo mật; đăng xuất | Lưu |
| `/tai-khoan/don-hang` | đã đăng nhập | mã `DH000123`, ngày, cửa hàng, kênh, trạng thái có chữ, tổng tiền; 10 đơn mỗi trang | Mở đơn |
| `/tai-khoan/don-hang/{id}` | chủ đơn | từng món, số lượng, giá, hạn bảo hành; người nhận nếu tự đặt | Quay lại |
| `/login`, `/register` | chưa đăng nhập | biểu mẫu một cột | Đăng nhập, Tạo tài khoản |

Trên điện thoại: một cột; giỏ đặt tổng tiền và nút đặt hàng cuối trang; danh sách đơn thành thẻ. Trên máy tính: giỏ hai cột (hàng bên trái, thông tin giao bên phải). Nút bị khóa trong lúc đang gửi; lỗi nằm cạnh ô sai; mọi thao tác làm được bằng bàn phím.

## Dữ liệu và quyền

Luồng đặt hàng: biểu mẫu → `DatHang` → đọc `san_pham`, `bien_the`, `ton_kho`, `org_units` → ghi bốn bảng đơn. Luồng đọc lịch sử: lọc ở máy chủ theo `nguoi_tao_id = tài khoản` hoặc `khach_hang_id = khách đã liên kết`; ngoài điều kiện đó trả 404. Không thêm quyền `Spatie` nào; đây là quyền sở hữu của khách, không phải phạm vi đơn vị. Không đưa `gia_von`, số tồn, mã nhân viên ra giao diện.

## Risks / Trade-offs

- [Đơn đặt không ai xử lý vì chưa có màn hình cửa hàng] → chưa mở đặt hàng cho khách thật; làm màn hình đơn hàng ở thay đổi kế tiếp.
- [Hai khách cùng đặt món cuối vì không trừ tồn lúc đặt] → đúng nghiệp vụ hiện tại (cửa hàng xác nhận mới trừ); cửa hàng hủy đơn thiếu hàng.
- [Số điện thoại được cấp lại cho người khác sẽ thấy lịch sử của chủ cũ] → chấp nhận; cửa hàng gỡ liên kết khi có khiếu nại.
- [Người lạ đặt đơn bằng số của người khác] → đơn hiện ở lịch sử của chủ số, không kèm địa chỉ người đặt.
- [Khu vực giao chỉ có bốn lựa chọn cố định] → giữ như trang cửa hàng hiện tại.
- [Đổi `/` làm mất trang chào] → đã được người yêu cầu chọn.

Phục hồi: không đổi cấu trúc dữ liệu, quay lui bằng cách bỏ phần mã; đơn đã tạo vẫn hợp lệ.

## Quyết định người yêu cầu đã trả lời (23/12/2026)

- Giỏ hàng: "Đặt được hàng, thu hộ".
- Lịch sử đơn: "Cả đơn tại quầy" (đi kèm xác minh bằng mã qua tin nhắn).
- Trang chủ: "Chủ = trang sản phẩm". Sau đó người yêu cầu đổi sang trang chủ riêng (thay đổi `trang-chu`).

## Bổ sung: số điện thoại và địa chỉ lúc đăng ký (23/12/2026)

Thay quyết định 7 và phần "không đổi cấu trúc dữ liệu". `users` thêm `so_dien_thoai`, `dia_chi` (cho trống trong bảng vì tài khoản nhân viên và tài khoản cũ; bắt buộc ở đăng ký và khi lưu ở `/tai-khoan`). Đây là thông tin **tự khai, chưa xác minh**: chỉ để điền sẵn khi đặt hàng, không dùng để liên kết `khach_hang` hay mở đơn tại quầy, không ghi vào nhật ký hoạt động. Duyệt: người dùng chọn "Bắt buộc cả hai" cho câu hỏi nêu đúng phương án này (23/12/2026).

Kiểm chứng: 180 kiểm thử, Pint, PHPStan, `npm run build` đạt. Trên trình duyệt (rộng 390 px) đăng ký tài khoản thử rồi mở `/tai-khoan` thấy đúng số và địa chỉ; việc điền sẵn ở giỏ hàng chưa xem trên trình duyệt. Máy phát triển thêm hai cột bằng `Schema::table`, không dựng lại cơ sở dữ liệu.

## Phê duyệt

Người yêu cầu đã duyệt ngày 23/12/2026, trong cuộc trao đổi với trợ lý: trả lời "Duyệt" cho câu hỏi "Bạn duyệt thiết kế này để mình viết mã chứ?", áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc của thay đổi này.

## Rà soát và kiểm chứng (23/12/2026)

**Điều chỉnh khi viết mã, đã được xác nhận:** thiết kế duyệt ban đầu không giới hạn khoảng cách; khi viết mã chỉ gán cho cửa hàng cách khu vực giao dưới 100 km (quyết định 5 đã sửa theo). Ngày 23/12/2026 người yêu cầu trả lời "Giữ 100 km" cho câu hỏi "Bạn giữ giới hạn giao trong 100 km khi gán đơn cho cửa hàng chứ?". Lý do: trang cửa hàng đang coi từ 100 km trở lên là không giao được, và không giới hạn thì đơn ở Hà Nội có thể gán cho cửa hàng ở TP.HCM.

Đối chiếu khác: lịch sử chỉ tính đơn "tự đặt" khi kênh là trực tuyến, để đơn nhân viên lập tại quầy không hiện trong tài khoản của nhân viên. Trang đơn hàng không đọc `gia_von` hay thông tin nhân viên. Không đổi cấu trúc dữ liệu, không thêm thư viện.

- `php artisan test`, Pint, PHPStan (`--memory-limit=1G`) và `npm run build` đều đạt.
- Trên `http://khoinghiep.test` bằng Playwright, dữ liệu mẫu: bỏ giỏ khi chưa đăng nhập, đăng ký, giỏ còn nguyên, xác nhận email qua Mailpit, đặt hai đơn thu hộ (gán A02), xác minh số bằng mã trong nhật ký, xem lịch sử và chi tiết.
- Ở 375 px: giỏ, tài khoản, lịch sử không tràn ngang; sửa lỗi thành tiền lệch hàng và giá bị xuống dòng trong hộp chọn. Bằng bàn phím: thêm vào giỏ qua hộp chọn, tiêu điểm trở về nút cũ, gửi biểu mẫu thiếu địa chỉ thì hiện lỗi.
- Chưa kiểm: bộ đọc màn hình, đi hết mọi trang chỉ bằng bàn phím, thư đặt lại mật khẩu, khóa truy cập và xác thực hai lớp trên giao diện mới, gửi tin nhắn thật.

**Sửa sau rà soát mã (23/12/2026), chủ duyệt bằng câu "Sửa mọi lỗi":** khách đã đặt hàng xóa tài khoản thì gặp lỗi máy chủ vì khóa ngoại `don_hang.nguoi_tao_id`. Nay đơn trực tuyến khách tự đặt được gỡ liên kết trong cùng giao dịch xóa, không đổi cấu trúc dữ liệu. Kiểm thử: `DatHangTest`.

**Sửa sau rà soát toàn kho mã (23/12/2026), chủ duyệt bằng câu "Sửa 1, 2, 3":**

- Bỏ trang đăng nhập riêng của Filament vì nó không hỏi mã xác thực hai lớp của Fortify. `/admin` khi chưa đăng nhập thì về `/login`, đăng nhập xong quay lại `/admin`.
- Đổi email ở `/tai-khoan` và `/settings/profile` phải nhập mật khẩu hiện tại. Quy tắc nằm ở `ProfileValidationRules::doiEmailRules()`; ô mật khẩu chỉ hiện khi email khác email đang dùng.
- Bật `authenticateSessions()` cho mọi trang: đổi mật khẩu thì phiên ở máy khác bị đăng xuất.
- Chủ mở tài khoản của mình trong mục nhân viên thì ô email bị khóa, ô mật khẩu ẩn, kèm liên kết sang `/tai-khoan` (chủ duyệt bằng câu "Chặn luôn").
- Kiểm chứng: 216 kiểm thử, Pint, PHPStan đạt. Trên `http://khoinghiep.test`: `/admin/login` khi chưa đăng nhập về `/login`; ô mật khẩu hiện ở cả hai trang; ở `/tai-khoan` nhập sai mật khẩu thì báo lỗi và không lưu. Chưa xem trên trình duyệt: nhập mã hai lớp bằng ứng dụng thật, đăng nhập quản trị bằng khóa truy cập.
