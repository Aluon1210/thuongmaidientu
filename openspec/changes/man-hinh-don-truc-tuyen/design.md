# Thiết kế

## Context

Khảo sát ngày 23/12/2026 (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- **Nơi ghi đơn duy nhất:** `app/Actions/DatHang.php` (gọi từ trang `/gio-hang`). Nó ghi `don_hang` (`cho_xac_nhan`), `chi_tiet_don_hang` (hàng bảo hành mỗi máy một dòng) và `thanh_toan` (`thu_ho`, `cho_thanh_toan`); không trừ tồn, không báo ai.
- **Nơi đọc đơn:** `app/Support/DonCuaKhach.php` (lịch sử của khách). Đã có nhãn đủ năm trạng thái, hàm `ma()`, `tien()`, `ngay()` (giờ Việt Nam) và hiện `bao_hanh_den`. Dùng lại, không viết lại.
- **Kho:** `app/Actions/NhapTonDauKy.php` là mẫu ghi `ton_kho` và `bien_dong_kho` trong một giao dịch cơ sở dữ liệu. Chưa có nơi nào khác đổi tồn.
- **Phân quyền:** quyền theo đơn vị đang làm (`SetActiveOrgUnit`), phạm vi qua `OrgUnit::queryVisibleTo()` và `User::canAccessUnit()`, mẫu lọc ở `UserResource::getEloquentQuery()`, quy tắc viết tay (`DanhMucPolicy`), quyền riêng khai trong `config/filament-shield.php`. Chủ doanh nghiệp **vượt qua mọi quy tắc phân quyền**, nên điều kiện trạng thái phải nằm trong nghiệp vụ.
- **Cấu trúc dữ liệu:** `don_hang`, `chi_tiet_don_hang`, `thanh_toan`, `ton_kho`, `bien_dong_kho`, `ca_lam` đã đủ cột cho cả bốn thao tác. Chưa có lớp dữ liệu cho đơn, chưa có bảng `notifications`.
- **Hàng đợi:** `QUEUE_CONNECTION=redis`, dự án chưa chạy tiến trình xử lý hàng đợi. Thông báo cơ sở dữ liệu của Filament 5.12 đi qua hàng đợi nếu gửi bằng `sendToDatabase()`.
- **Kiểm thử bị tác động:** `DatHangTest`, `TaiKhoanKhachTest`, `OrgScopeTest` (so quyền của vai trò mẫu), `DatabaseSchemaTest`.

**Nguồn giao diện đã xem:** `tham-khao/README.md` và thư mục `tham-khao/giao-dien-mau/` (trang quản trị cửa hàng đặt "đơn trực tuyến chờ xác nhận" lên đầu việc trong ngày; đọc ghi chép, không mở lại bản mẫu). Các tài nguyên Filament hiện có trong `app/Filament/Resources`. Kỹ năng đã gọi: `thiet-ke-chuc-nang`. Không khảo sát trang ngoài: danh sách đơn theo trạng thái là luồng phổ biến và Filament có sẵn thành phần.

## Goals / Non-Goals

**Goals:** cửa hàng biết có đơn và đưa được đơn tới kết thúc; tồn kho, tiền thu hộ, hạn bảo hành khớp với việc đã làm.

**Non-Goals:** xem mục "Ngoài phạm vi" trong đề xuất.

## Decisions

1. **Một lớp nghiệp vụ `app/Actions/XuLyDonHang.php`** với bốn hàm `xacNhan`, `hoanThanh`, `giaoThatBai`, `huy`. Mỗi hàm: mở giao dịch cơ sở dữ liệu → khóa dòng đơn (`lockForUpdate`) → kiểm tra kênh, trạng thái, quyền `XuLy:DonHang` và `canAccessUnit` → ghi. Giao diện chỉ gọi và hiện lỗi. Khi làm bán tại quầy, phần trừ tồn tách ra dùng chung; chưa tách trước.
2. **Trạng thái:**

   | Từ | Thao tác | Sang | Tồn kho | Tiền thu hộ |
   |---|---|---|---|---|
   | `cho_xac_nhan` | Xác nhận và giao | `dang_giao` | trừ | chờ |
   | `cho_xac_nhan` | Hủy đơn | `da_huy` | không đổi | `that_bai` |
   | `dang_giao` | Đã giao, đã thu tiền | `hoan_thanh` | không đổi | `da_thanh_toan` |
   | `dang_giao` | Giao không thành | `giao_that_bai` | cộng lại | `that_bai` |

   Không thêm trạng thái "đã xác nhận": xác nhận và giao cho người đi giao là một bước, đúng đặc tả `ban-hang`.
3. **Trừ tồn lúc xác nhận,** không lúc đặt và không lúc giao xong: `docs/nghiep-vu.md` mục 7 ghi cửa hàng xác nhận thì kho bị trừ, và hàng đã ra khỏi cửa hàng thì không được tính là còn.
4. **Không cho tồn âm ở đơn trực tuyến.** Thiếu hàng thì từ chối xác nhận; cửa hàng hủy đơn kèm lý do. Câu hỏi chung "có cho bán khi tồn âm không" (mục 15) vẫn để ngỏ cho bán tại quầy.
5. **Cộng gộp theo biến thể** trước khi kiểm và trừ (hàng bảo hành nằm nhiều dòng). Khóa các dòng `ton_kho` theo thứ tự `bien_the_id` để hai đơn không khóa chéo nhau. Sổ kho một dòng mỗi biến thể mỗi thao tác, `loai_chung_tu = 'don_hang'`.
6. **Giá vốn:** lúc xác nhận ghi lại `chi_tiet_don_hang.gia_von` bằng giá vốn bình quân hiện tại, để lãi gộp khớp sổ kho. Giao không thành thì nhập về theo giá vốn đó và tính lại bình quân: `(tồn × bình quân + số về × giá vốn dòng) / (tồn + số về)`, làm tròn đến đồng; tồn bằng 0 thì lấy giá vốn dòng.
7. **Sê-ri:** một ô cho mỗi dòng số lượng 1 của sản phẩm có bảo hành, ở hộp thoại xác nhận (máy quét gõ thẳng vào ô) và hộp thoại đã giao (điền sẵn, sửa được). Không bắt buộc: tra cứu bảo hành đã có số điện thoại.
8. **Hạn bảo hành** ghi lúc giao xong: ngày theo `Asia/Ho_Chi_Minh` cộng `san_pham.so_thang_bao_hanh` bằng `addMonthsNoOverflow` (31/01 cộng 1 tháng ra 28/02). Đơn có hàng bảo hành mà chưa gắn khách thì từ chối (đơn trên trang web luôn đã gắn).
9. **Tiền thu hộ:** số tiền giữ nguyên bằng tổng đơn, người thu là người giao. Gắn `ca_lam_id` nếu người giao đang mở ca ở cửa hàng đó; chưa có màn hình ca nên hiện để trống, giai đoạn 4 xử lý khoản chưa vào ca.
10. **Không đổi bảng nghiệp vụ:** lý do giao không thành lưu ở `don_hang.ly_do_huy`; ai làm gì, lúc nào ghi bằng nhật ký hoạt động (`activity()`, như `User::syncAssignments`) và `bien_dong_kho.nguoi_thuc_hien_id`. Khai thêm `don_hang` trong `Relation::morphMap`.
11. **Báo đơn mới bằng thông báo cơ sở dữ liệu của Filament** (`->databaseNotifications()`, tự làm mới 30 giây) và số đơn chờ trên thanh bên. `DatHang` tạo thông báo **sau khi** giao dịch đặt hàng xong, bọc trong `rescue()`, gửi bằng `notifyNow()` để không cần tiến trình hàng đợi. Cần bảng `notifications` chuẩn của Laravel (`php artisan make:notifications-table`), giữ nguyên tên tiếng Anh.

    *Đã cân nhắc:* chỉ hiện số đơn chờ và tự làm mới danh sách (không thêm bảng) thì người đang ở trang khác không biết; gửi thư hoặc tin nhắn thì cần dịch vụ chưa chọn.
12. **Quyền mặc định:** Quản lý và Thu ngân có `ViewAny:DonHang`, `View:DonHang`, `XuLy:DonHang`; Kế toán có hai quyền xem; Thủ kho không. Quản lý có đủ quyền của Thu ngân và Kế toán nên vẫn bổ nhiệm được hai vai trò này.

## Màn hình và thao tác

| Màn hình | Nội dung | Hành động |
|---|---|---|
| Thanh trên cùng | chuông, số chưa đọc | Mở thông báo → Xem đơn |
| `/admin/don-hang` | thẻ lọc **Chờ xác nhận** (mở sẵn), **Đang giao**, **Đã kết thúc**, **Tất cả**; cột mã, đặt lúc, người nhận và số điện thoại, tổng tiền, trạng thái có chữ, người giao, cửa hàng (chỉ khi phạm vi có nhiều cửa hàng); tìm theo mã hoặc số điện thoại; cũ nhất trước ở thẻ chờ; tự làm mới 30 giây | Mở đơn |
| `/admin/don-hang/{id}` | người nhận (số điện thoại bấm gọi được), địa chỉ, ghi chú; từng món, số lượng, đơn giá, sê-ri, hạn bảo hành, **số còn tại cửa hàng** khi đơn đang chờ; tổng phải thu; người giao, các mốc thời gian, lý do | Xác nhận và giao; Hủy đơn; Đã giao, đã thu tiền; Giao không thành |

- Nút chính mỗi trạng thái là một (Xác nhận và giao, hoặc Đã giao); nút hủy và giao không thành màu đỏ.
- Hộp thoại "Đã giao" nêu số tiền phải thu. Hộp thoại "Giao không thành" nêu: chỉ bấm khi hàng đã mang về cửa hàng.
- Điện thoại (375 px): ẩn cột đặt lúc, người giao, cửa hàng; mã, người nhận, tiền, trạng thái vẫn đọc được. Thao tác được bằng bàn phím (mặc định của Filament).
- Người có nhiều phân công mở thông báo của cửa hàng khác với nơi đang làm sẽ thấy "không tìm thấy"; thông báo ghi tên cửa hàng để họ đổi "Đang làm ở".
- Không hiện giá vốn trên màn hình này.

## Dữ liệu và quyền

`DonHangResource::getEloquentQuery()`: `kenh = truc_tuyen` và `don_vi_id` thuộc `OrgUnit::queryVisibleTo()`. Danh sách, chi tiết và số đếm cùng dùng truy vấn này. `DonHangPolicy` khai đủ mọi hàm: xem theo quyền và phạm vi; `xuLy` theo quyền và phạm vi; tạo, sửa, xóa đều từ chối. Truy vấn theo trạng thái dùng chỉ mục `don_hang(don_vi_id, trang_thai)` sẵn có.

Người giao chọn từ nhân viên đang làm việc có phân công đúng tại cửa hàng của đơn; `XuLyDonHang` kiểm tra lại.

## Risks / Trade-offs

- [Không ai mở `/admin` thì không ai biết có đơn] → chấp nhận ở bước này; khi mở cho khách thật, thêm thư hoặc tin nhắn.
- [Nhiều đơn cùng đặt món cuối] → đơn xác nhận sau bị từ chối, cửa hàng hủy và gọi khách.
- [Cửa hàng thiếu hàng không chuyển đơn đi được] → hủy, khách đặt lại.
- [Bấm nhầm trạng thái kết thúc thì không hoàn lại được] → mỗi thao tác có hộp thoại xác nhận; sửa sai chờ đơn trả hàng và kiểm kê.
- [Đơn thu tiền khác số tiền đơn] → ngoài phạm vi; không sửa được số tiền.

**Phục hồi:** bỏ phần mã và bảng `notifications`; đơn, tồn, sổ kho đã ghi vẫn hợp lệ.

**Đưa lên máy đã có dữ liệu:** `php artisan migrate`, `php artisan db:seed --class=RoleSeeder`. Đơn cũ đang `cho_xac_nhan` xử lý được ngay, không có thông báo bổ sung.

## Rà soát và kiểm chứng (23/12/2026)

**Khi viết mã, không đổi phạm vi đã duyệt:**

- Nút trên trang chi tiết hiện theo trạng thái người dùng đang thấy, để người bấm sau vẫn được báo "đơn đã được xử lý".
- Danh sách xếp chồng thành thẻ trên màn hình hẹp (`stackedOnMobile()`), thay cho việc ẩn cột: ẩn cột vẫn làm khuất trạng thái ở 375 px.
- `ProductAdminTest` đánh dấu thêm `XuLy:DonHang` ở trang Vai trò, vì ô đánh dấu gồm mọi quyền riêng.

**Đã chạy:** Pint đạt; PHPStan (`--memory-limit=1G`) không lỗi; `php artisan test` 179 kiểm thử đạt. `composer ci:check` dừng ở PHPStan vì hết 128 MB bộ nhớ trên máy này, nên chạy PHPStan riêng. Không đổi tài nguyên giao diện nên không chạy `npm run build`.

**Máy phát triển:** `php artisan migrate` (tạo bảng `notifications`), `db:seed --class=RoleSeeder`, thêm tài khoản khách thử `khach.donhang@example.com` và ba đơn thử DH000003–DH000005.

**Trên `http://khoinghiep.test` (trình duyệt trong ứng dụng):** khách đặt đơn ở A02 từ trang giỏ (hai đơn còn lại tạo bằng `DatHang`); Lan thấy chuông 3 thông báo; đổi sang A02 thấy số đơn chờ; DH000003 xác nhận (Enter trong ô sê-ri không gửi biểu mẫu) và đã giao, hạn bảo hành 23/12/2027; DH000004 giao không thành; DH000005 hủy; đổi sang A01 thì danh sách trống và đường dẫn đơn A02 trả 404; khách xem lại trạng thái, sê-ri, hạn bảo hành. Tồn, sổ kho và thanh toán trong cơ sở dữ liệu khớp. Ở 375 px danh sách và chi tiết không tràn ngang.

**Chưa kiểm:** bộ đọc màn hình; thao tác toàn bộ chỉ bằng bàn phím; máy quét thật (mới giả lập bằng phím Enter, một ô sê-ri); đơn có nhiều ô sê-ri trên trình duyệt; chuông tự hiện khi trang đang mở sẵn (mới thấy lúc tải trang); quản lý tỉnh trên trình duyệt (mới kiểm bằng kiểm thử).

**Sửa sau rà soát mã (23/12/2026), chủ duyệt bằng câu "Sửa mọi lỗi":** hai người xác nhận hai đơn có cùng món một lúc thì MariaDB báo lỗi 1020 cho người sau. Nay giao dịch trong `XuLyDonHang` thử lại tối đa 5 lần, và các nút xử lý đơn không nằm trong giao dịch của Filament (nằm trong thì Laravel không thử lại). Đã thử trên MariaDB 11.8 với 5 tiến trình bấm cùng lúc, hai lượt đều xong. Kèm theo: tìm đơn theo số điện thoại viết kiểu nào cũng ra, chi tiết đơn đọc một câu truy vấn mỗi món. Kiểm thử: `XacNhanDonCungLucTest`, `DonHangAdminTest`.

## Phê duyệt

Người yêu cầu đã duyệt ngày 23/12/2026 đề xuất, đặc tả, thiết kế và danh sách việc của thay đổi này. Nguyên văn gửi ở phiên chính "Giao diện web với OpenSpec", phiên đó chuyển lại cho phiên viết mã: "Duyệt màn hình đơn. Mình chuyển lời duyệt sang phiên màn hình xử lý đơn để có doanh thu".

**Cập nhật sau duyệt:** thay đổi `quan-ly-tinh-xep-hang-cua-hang` thêm đơn vị tỉnh. Không đổi thiết kế: phạm vi vẫn lấy từ `OrgUnit::queryVisibleTo()` và `User::canAccessUnit()`, nên quản lý tỉnh (vai trò Quản lý) xem và xử lý đơn của mọi cửa hàng trong tỉnh; thêm kiểm thử cho trường hợp này.
