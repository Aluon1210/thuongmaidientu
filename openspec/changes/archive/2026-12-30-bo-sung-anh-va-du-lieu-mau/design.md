# Thiết kế dữ liệu vận hành và chức năng bảo hành

## Bối cảnh và nguồn đã kiểm tra

Mục tiêu và tiêu chí nghiệm thu ở [đề xuất](proposal.md). Đây là thiết kế trình duyệt, chưa phải kết quả triển khai.

| Nguồn đã xem | Kết quả và quyết định áp dụng |
| --- | --- |
| `codegraph explore "Product Customer User DatabaseSeeder product images categories username customer seeders"` | Xác định các bộ dữ liệu hiện có và kiểm thử phụ thuộc; sau đó đối chiếu trực tiếp mã hiện hành. |
| `database/seeders/DatabaseSeeder.php`, `DemoSanPhamSeeder.php`, `DuLieuSanPhamMau.php` | Bộ mặc định chỉ tạo dữ liệu phát triển khi `local`; danh sách mẫu có 56 sản phẩm, nhiều kiểm thử dùng lại. Tạo bộ mở rộng riêng để không làm chậm tất cả kiểm thử đang dùng bộ nhỏ. |
| `database/seeders/DuLieuLonSeeder.php` | Dành cho đo tốc độ, ghi tồn trực tiếp, không phù hợp thử nghiệp vụ kho. Không tái sử dụng bộ này. |
| `app/Models/SanPham.php`, `Anh.php`, tệp tạo bảng sản phẩm | Ảnh đại diện qua `anh_dai_dien_id`; ảnh thật qua `media`, bộ `tep`, đĩa `public`, ảnh thu nhỏ 400 điểm ảnh. Tái sử dụng đúng kho ảnh này. |
| `resources/views/partials/the-san-pham.blade.php`, `routes/web.php`, `DanhMucWeb.php` | Thẻ đã hiện ảnh khi có dữ liệu; đường dẫn cửa hàng và chi tiết dùng Livewire; không cần sửa bố cục. Khi ghi trực tiếp phải gọi `DanhMucWeb::xoaDem()` sau giao dịch. |
| `User.php`, `KhachHang.php`, các tệp tạo bảng `users`, `khach_hang` | Tài khoản khách không có phân công; `tai_khoan_id` và điện thoại không trùng. Hồ sơ nhân viên không áp dụng cho khách. |
| `config/fortify.php`, `FortifyServiceProvider.php`, biểu mẫu đăng nhập, `AppServiceProvider.php` | Đăng nhập bằng email; nhà cung cấp `active-users` chặn tài khoản đã tắt. Người dùng chọn tên hiển thị nên giữ nguyên cơ chế này. |
| `NhapTonDauKy.php`, `DemoSanPhamSeederTest.php` | Nhập tồn đầu kỳ đã ghi phiếu, sổ và tồn trong giao dịch; chỉ nhập một lần cho từng cặp đơn vị–biến thể. |
| `docs/nghiep-vu.md` mục 7.1, 8, 13.7; `tham-khao/README.md` | Kho ảnh chung, một giá, màu Cherry trầm. Khách được nhận diện bằng điện thoại; không tự tạo doanh thu hoặc điểm. |
| `openspec/specs/tai-khoan-khach/spec.md`, `khach-hang/spec.md`, `danh-muc-san-pham/spec.md`, `toc-do-du-lieu-lon/spec.md` | Giữ quyền và luồng đăng nhập; bộ mở rộng phục vụ thử nghiệp vụ trên máy phát triển, tách khỏi dữ liệu đo tốc độ. |
| Truy vấn chỉ đọc qua `php artisan tinker` ngày 29/12/2026 | Môi trường `local`: 57 sản phẩm, 57 thiếu ảnh, 36 nhóm, 2 khách. Chưa kiểm tra dữ liệu cá nhân hay thay đổi các bản ghi. |

Kỹ năng thực dùng: đọc và thực hiện `thiet-ke-chuc-nang`, `openspec-propose`, `openspec-update-change`, `imagegen`. Công cụ `Skill` không có trong phiên; dùng trực tiếp hướng dẫn trên đĩa. Chưa nghiệm thu ứng dụng bằng trình duyệt.

Khảo sát bổ sung ngày 29/12/2026 sau yêu cầu mở rộng:

| Nguồn | Kết quả áp dụng |
| --- | --- |
| CodeGraph với `PhieuNhap ChuyenKho DatHang XuLyDon TraHang BaoHanh StaffAssignment DemoOrgSeeder`, sau đó đọc mã hiện hành | Tái sử dụng các lớp nghiệp vụ ở dưới; không ghi trực tiếp trạng thái cuối và tổng báo cáo. |
| `User::canAssign()`, `syncAssignments()`, `RoleSeeder` | Quản lý chỉ phân công vai trò có quyền nằm trong quyền của mình và trong phạm vi; quản lý ngang cấp chỉ được bổ nhiệm ở đơn vị con. |
| `NhapHang`, `ChuyenKho`, đặc tả nhập hàng/chuyển kho/duyệt | Tồn chỉ tăng sau phiếu nhập hoàn thành hoặc nhận chuyển; chuyển khác chuỗi phải do người bao trùm cả hai nơi lập. |
| `DatHang`, `XuLyDonHang`, `BanTaiQuay`, `CaLamViec`, `TraHang`, `TraHangDonTrucTuyenTest` | Đặt trực tuyến chọn cửa hàng theo tọa độ và tồn; xác nhận trừ kho; hoàn thành thu tiền; trả trong 7 ngày tại cửa hàng gốc và phải có ca hợp lệ. |
| `TraCuuBaoHanh`, `TraCuuHoaDon`, `DonCuaKhach`, `docs/nghiep-vu.md` mục 6.5 | Chỉ có tra cứu hạn/sê-ri, chưa có phiếu giữ máy. Tra cứu xuyên cửa hàng cần đúng số/đơn/sê-ri, không được đưa danh sách đơn toàn hệ thống ra biểu mẫu. |
| `DonHoanThanh`, `TichDiem`, `TinhHoaHong`, `LapHoaDonKhiDonXong`, `GuiThu`, `DuongTruyenHoaDonGiaLap` | Sự kiện hoàn thành chạy nghiệp vụ điểm/hoa hồng/hóa đơn; thư và việc gửi hóa đơn chạy sau giao dịch. Giữ sự kiện, cô lập đường gửi và hàng đợi. |
| `AdminPanelProvider`, `PhieuNhapHangPolicy`, `docs/co-so-du-lieu.md`, `app/Modules/README.md` | Mô-đun mới phải đăng ký đường dẫn tìm thành phần Filament rõ ràng và quy tắc phân quyền; bảng mới theo tên tiếng Việt, không cần sửa bảng cũ. |
| Truy vấn chỉ đọc dữ liệu hiện tại | Có 5 cửa hàng A01, A02, A11, B01, B02; 3 khu vực A-MB, A-MN, B-MT; kho A-KHO. B02 nằm trực tiếp dưới Chuỗi B. Có 8 đơn cũ, 2 nhà cung cấp; nhận đơn trực tuyến bật, chưa cấu hình tài khoản nhận QR. |

Một số đặc tả cũ về giảm giá còn ghi không cần duyệt, trong khi mã và tài liệu nghiệp vụ hiện tại yêu cầu duyệt vượt ngưỡng. Kịch bản không tạo giảm giá vượt ngưỡng; giữ nghiệp vụ hiện hành và không chỉnh quy tắc đó trong thay đổi này.

## Ranh giới thực hiện

`DuLieuMauBanHangSeeder` điều phối dữ liệu sản phẩm, ảnh, khách, nhân sự và các bước vận hành. Dữ liệu và bộ dựng kịch bản ở `database/seeders/`, ảnh nguồn tại `database/seeders/assets/san-pham/`. Chức năng bảo hành thật nằm trong `app/Modules/BaoHanh`, dùng chung bởi Filament và bộ dữ liệu mẫu. Thêm bảng `phieu_bao_hanh`; giữ cấu trúc tài khoản và đăng nhập bằng email.

Bộ mặc định tiếp tục tạo bộ nhỏ hiện có. Kịch bản vận hành lớn chỉ chạy khi gọi rõ `php artisan db:seed --class=DuLieuMauBanHangSeeder`, tránh việc tạo hàng trăm giao dịch mỗi lần chạy dữ liệu thông thường. Bộ này kiểm tra `local`/`testing`, các đơn vị và tài khoản tác nhân trước khi ghi; không chạy lại `DemoOrgSeeder` trên cơ sở dữ liệu đang dùng.

## Quyết định về sản phẩm và nhóm

Tạo đúng 200 sản phẩm mới, chia khoảng 20 loại, mỗi loại khoảng 10 mẫu tên có ý nghĩa, khác kiểu dáng, công dụng, dung tích hoặc quy cách. Biến thể màu và dung lượng không được tính là sản phẩm riêng chỉ để đạt số lượng. Mô tả nêu rõ dữ liệu và ảnh minh họa; giá, thuế và thông số là dữ liệu thử, không phải thông tin thương mại đã kiểm chứng.

Tận dụng nhóm hiện có cho điện thoại, máy tính xách tay, máy tính bảng, đồng hồ, tai nghe, loa, củ sạc, pin dự phòng, nước giải khát và thực phẩm. Bổ sung các nhóm con: màn hình, bàn phím, chuột, thiết bị mạng, ấm đun nước, nồi cơm điện, quạt điện, hộp bảo quản, sổ tay, bút viết. Nhóm cha mới khi cần là Thiết bị máy tính, Gia dụng và Văn phòng phẩm. Mỗi nhóm có đường dẫn ổn định; không đổi tên hay cha của nhóm đã có.

Mỗi sản phẩm có ít nhất một biến thể, giá nguyên đồng, mã hàng tiền tố `MAU-`, mã vạch riêng dùng Code 128, mô tả, bảo hành hợp loại, trạng thái `da_dang`, thời điểm đăng không nằm trong tương lai. Đường dẫn sản phẩm có tiền tố `mau-`. Tồn của 200 sản phẩm mới đi qua nhập hàng và chuyển kho theo kịch bản bên dưới; không cộng thêm tồn đầu kỳ vào cùng bộ hàng. Chứng từ và tồn cũ của bộ nhỏ giữ nguyên.

## Thiết kế ảnh

[Bản mẫu phong cách](mau-anh-san-pham.png) đã tạo bằng công cụ `image_gen` tích hợp. Ảnh là bảng 16 ô để duyệt tạo hình, chưa phải 16 tệp ảnh đã nhập ứng dụng. Nội dung yêu cầu tạo ảnh lưu tại [hướng dẫn ảnh](yeu-cau-tao-anh.md).

Ảnh cuối là ảnh riêng theo loại hàng: vật thể 3D tượng trưng, nền trắng tinh (chủ đổi từ nền kem ngày 29/12/2026), bóng mềm, màu Cherry `#A9566A` cùng xanh xô thơm và xanh xám; không logo, chữ giá hoặc tên thương hiệu. Vật thể nằm giữa, đủ khoảng trống, không cắt cạnh. Có thể dùng chung ảnh phù hợp cho nhiều sản phẩm cùng loại; không hứa 200 ảnh hoàn toàn riêng biệt. Danh sách ánh xạ bao phủ cả 200 sản phẩm mới và 57 sản phẩm thiếu ảnh hiện tại, gồm các loại tạp hóa không nằm trong bảng mẫu.

Tạo từng ảnh nguồn PNG/WebP vuông khoảng 1024 điểm ảnh, dưới 5 MB và 4096 điểm ảnh mỗi cạnh; lưu trong kho mã để máy mới chạy dữ liệu không cần dịch vụ tạo ảnh. Nhập qua `Anh::taoTuTep()` từ bản sao tạm ở `tai-len/`, có mô tả như “Ảnh tượng trưng điện thoại”. Ảnh mới đặt vào album dữ liệu mẫu; nhận diện từng ảnh bằng khóa ổn định trong `media.custom_properties` cùng tên album chuyên biệt.

Chỉ gắn ảnh khi `anh_dai_dien_id` còn trống. Với sản phẩm cũ, ưu tiên ánh xạ theo nhóm và tên; trường hợp chưa nhận diện dùng ảnh chung trung tính có ghi rõ là minh họa trong văn bản thay thế. Không tự điền bộ ảnh hoặc ảnh biến thể bằng cùng một tệp nhiều lần.

## Dữ liệu khách hàng

Người dùng đã xác nhận trong câu trả lời ngày 29/12/2026: “Chỉ đặt tên hiển thị User1–User100; đăng nhập bằng user1@example.test đến user100@example.test.”

| Bảng và trường | Nội dung |
| --- | --- |
| `users.name` | `User1` đến `User100` đúng chữ hoa |
| `users.email` | `user1@example.test` đến `user100@example.test` |
| `users.password` | Băm mật khẩu chung người dùng đã cung cấp; nhận từ cấu hình dữ liệu mẫu cục bộ, không ghi mật khẩu rõ vào tài liệu hay nhật ký |
| `users.email_verified_at`, `is_active` | Mốc xác nhận mẫu và `true` để thử đặt hàng |
| `users.so_dien_thoai`, `dia_chi` | Số 10 chữ số bắt đầu bằng 0, không trùng; địa chỉ Việt Nam giả lập có ghi nhận là mẫu |
| `khach_hang.tai_khoan_id` | Liên kết đúng tài khoản tương ứng, tạo cả hai trong cùng giao dịch |
| `khach_hang.ten`, `email`, `so_dien_thoai`, `dia_chi` | Họ tên tiếng Việt đa dạng; email và thông tin liên hệ thống nhất với tài khoản |
| `khach_hang.ngay_sinh`, `ghi_chu` | Ngày hợp lệ, phân bố nhiều tháng; ghi chú nhận diện bộ dữ liệu mẫu và số thứ tự |
| `khach_hang.ngung_nhan_thu_at` | `null`, đúng trạng thái chưa ngừng nhận thư |
| `created_at`, `updated_at` | Mốc hợp lệ và nhất quán |
| `ma_nhan_vien`, `so_cccd`, `ngay_cap_cccd`, `noi_cap_cccd`, `two_factor_*`, `remember_token` | `null`, vì không áp dụng hoặc chưa phát sinh |

Không gửi email hoặc mã xác minh. Liên kết trực tiếp chỉ tạo cho hồ sơ giả lập mới, không chiếm hồ sơ điện thoại có sẵn. Đây là chuẩn bị trạng thái dữ liệu thử; luồng xác minh số của ứng dụng vẫn nguyên vẹn. Hạng và điểm được tính từ nghiệp vụ hiện có, không phải trường điền tùy ý.

## Nhận diện, giao dịch và chạy lại

1. Kiểm tra môi trường, tài nguyên ảnh, cấu hình mật khẩu và các điều kiện phụ thuộc trước khi ghi. Đọc trước danh sách định danh dự kiến và phát hiện xung đột.
2. Đối với lần đầu, email hoặc điện thoại đã tồn tại đều là xung đột, không được đặt lại mật khẩu. Lần sau nhận diện khách bằng ghi chú bộ dữ liệu cùng liên kết tài khoản; sản phẩm bằng đường dẫn và mã hàng quy ước; ảnh bằng khóa bộ dữ liệu. Nếu một phần bị sửa gây mất nhận diện, dừng và báo thay vì suy đoán chủ sở hữu.
3. Nhập và đối chiếu ảnh trong giai đoạn riêng, ghi danh sách ảnh đã tạo ở lần chạy. Ghi các bước bằng khóa cố định trong nhật ký `activity_log` với tên nhật ký `du_lieu_mau`, gắn mã kịch bản, phiên bản, mốc thời gian, mã bước và bản ghi kết quả. Cùng mã khởi tạo `20261229` tạo lại cùng lựa chọn; đọc kế hoạch đã lưu khi chạy tiếp, không chọn lại theo ngày hiện tại.
4. Giữ khóa riêng theo cơ sở dữ liệu trong lượt chạy, các hành động dùng giao dịch của nghiệp vụ. Với thao tác cho phép bọc giao dịch, lưu dấu hoàn tất cùng giao dịch để lỗi không để lại nửa bước. `CaLamViec::mo()` yêu cầu không gọi trong giao dịch đã đọc dữ liệu: thực hiện riêng, nhận diện ca bằng tài khoản mẫu và thời điểm cố định, đối chiếu để phục hồi nếu ngắt trước khi ghi dấu. Không bọc toàn kịch bản trong một giao dịch lớn. Nếu lỗi, dừng và báo bước đã hoàn tất; không xóa chứng từ thành công. Ảnh mới chưa dùng được dọn hoặc nhận diện lại khi chạy tiếp.
5. Sau khi hoàn tất gọi `DanhMucWeb::xoaDem()`; ghi tổng số tạo mới, bỏ qua và bổ sung ảnh. Chạy lại giữ mật khẩu, hồ sơ, giá, trạng thái và tồn đã được người dùng chỉnh. Xuất bản kê riêng trong `storage/app/private/du-lieu-mau/` gồm tài khoản/vai trò, mã phiếu/đơn/sê-ri và liên kết để xem; không chứa mật khẩu rõ. Nếu nhật ký và dữ liệu không khớp, dừng bước đó thay vì tự đặt lại trạng thái.

## Kịch bản tổ chức và hàng hóa

Chủ đang hoạt động ở đơn vị gốc là tác nhân khởi tạo; không tạo thêm tài khoản chủ hoặc sửa mật khẩu chủ cũ. Chủ phân công quản lý mẫu ở ba khu vực. Quản lý khu vực dùng `syncAssignments()` để tạo phân công cho nhân sự cửa hàng con; riêng B02 do quản lý Chuỗi B phân công vì cửa hàng chưa thuộc một khu vực. Không tự chuyển B02 sang khu vực khác.

Mỗi cửa hàng có 4–7 nhân viên mới, tối thiểu một quản lý, một thủ kho, một thu ngân và một kỹ thuật viên; số thêm và họ tên ngẫu nhiên có thể tái tạo. Email mẫu có mã cửa hàng/vai trò/thứ tự và miền `example.test`; mật khẩu cho tài khoản mẫu mới dùng cấu hình cục bộ giống bộ khách. Người giao là nhân viên có phân công tại đúng cửa hàng. Quản lý cấp trên chỉ cấp được vai trò có đủ quyền trong phạm vi của mình; vai trò kỹ thuật viên không có quyền quản trị tổ chức.

Tạo 4 nhà cung cấp mẫu. Dự kiến 20 phiếu nhập: 15 hoàn thành, 3 chờ duyệt, 2 bản nháp. Các phiếu chờ phải thực sự vượt hạn mức hiện hành; nếu không thể tạo trong giới hạn dữ liệu thì báo điều kiện chưa đáp ứng, không sửa hạn mức toàn hệ thống. Chủ/thủ kho lập, người đủ quyền khác duyệt theo luật; chủ được dùng ngoại lệ tự duyệt có sẵn.

Nhập vào A-KHO rồi phân phối tới 5 cửa hàng: 25 phiếu chuyển, gồm 15 đã nhận, 5 đang chuyển, 3 chờ duyệt và 2 nháp. Chuyển tới Chuỗi B do chủ lập vì kho thuộc Chuỗi A. Người nhận là thủ kho cửa hàng đích. Mỗi cửa hàng nhận khoảng 60–100 mẫu hàng, phân bố khác nhau nhưng hợp của các cửa hàng bao phủ đủ 200 sản phẩm. Kế hoạch nhu cầu tính cả đơn đã bán, đang giao, đang giữ và hàng trên đường; dự trữ đủ trước khi chạy đơn, không sửa tồn trực tiếp khi gặp thiếu.

## Kịch bản đơn hàng, thanh toán và thời gian

| Trạng thái cuối của đơn mua | Trực tuyến | Tại quầy | Tổng |
| --- | ---: | ---: | ---: |
| Chờ xác nhận | 40 | 0 | 40 |
| Đang giao | 60 | 0 | 60 |
| Hoàn thành, đã giao/đã bán | 120 | 50 | 170 |
| Giao thất bại | 15 | 0 | 15 |
| Đã hủy | 15 | 0 | 15 |
| Tổng | 250 | 50 | 300 |

Mỗi khách có 3 đơn mua, ít nhất một đơn trực tuyến. Phân bố có kiểm soát để mọi cửa hàng đều có đơn đang giao, hoàn thành và khách riêng. Sản phẩm, số lượng, nhân viên và ngày giờ ngẫu nhiên trong các ràng buộc. 20 đơn trả là bản ghi thêm, không nằm trong 300 đơn mua; 10 trả một phần, 10 trả toàn bộ, từ các đơn hoàn thành còn trong 7 ngày tại thời điểm trả.

Đơn trực tuyến tạo qua `DatHang::handle()`, tọa độ gần cửa hàng dự kiến và giỏ chỉ gồm hàng đủ tại cửa hàng đó; chấp nhận và ghi nhận cửa hàng thực sự được nghiệp vụ chọn, không ghi đè `don_vi_id`. Xác nhận, giao xong, giao thất bại, hủy đi qua `XuLyDonHang`. Đơn tại quầy qua `BanTaiQuay::hoanThanh()`, có ca, người bán và thanh toán. Trả hàng qua `TraHang::tra()`, thu hộ đã vào ca hoặc nhận thu hộ qua nghiệp vụ hiện có trước khi hoàn tiền.

Phương thức mẫu chính là thu hộ và tiền mặt; chưa tạo hai trạng thái QR `cho_tra_tien`/`het_han` vì hệ thống hiện chưa cấu hình tài khoản nhận tiền và yêu cầu này tập trung vận hành giao hàng. Không thay cấu hình ngân hàng chỉ để làm mẫu.

Phần lớn giao dịch trải trong 60 ngày gần đây, có đơn hôm nay, tuần này và tháng trước. Một nhóm đơn cũ hơn thời hạn bảo hành tạo trường hợp hết hạn tra cứu; hàng phải được nhập và phân phối trước thời điểm bán. Dùng đồng hồ giả lập trong tiến trình tạo dữ liệu, chạy sự kiện đúng thứ tự thời gian, rồi phục hồi đồng hồ trong `finally`; không sửa ngày sau khi đã tính điểm, thuế, hạn bảo hành hoặc ca. Kế hoạch, ngày khởi tạo và toàn bộ lịch được lưu trước khi chạy để lần sau không đổi lịch.

Các khóa chống bấm lặp và giới hạn đặt hàng của `DatHang` phải được giữ nguyên với người dùng thật. Trong tiến trình dữ liệu mẫu dùng kho đệm/giới hạn riêng, chỉ giải phóng khóa của tài khoản mẫu sau bước đã hoàn tất; phục hồi dịch vụ sau chạy. Không xóa toàn bộ bộ nhớ đệm hoặc hạ giới hạn toàn hệ thống.

Giữ `DonHoanThanh` và các lớp nghe tính điểm, hoa hồng, hóa đơn. Khi chạy, dùng đường truyền hóa đơn `gia_lap`, thư lưu bộ nhớ và xử lý hàng đợi đồng bộ trong tiến trình để không để lại thư thật chờ gửi; giữ thông báo trong cơ sở dữ liệu. Đối chiếu hóa đơn gốc và điều chỉnh trong cùng phiên giả lập, không gọi lệnh quét mọi hóa đơn cũ. Kết thúc kiểm tra không có việc gửi thật thuộc lượt chạy còn tồn đọng; phục hồi cấu hình và tác nhân đăng nhập/quyền trong `finally`.

## Chức năng tiếp nhận bảo hành

Người dùng đã chọn rõ: “Bổ sung cả chức năng tiếp nhận bảo hành, đang xử lý và trả máy cho khách.” Phạm vi đề xuất lần đầu là bảo hành cho hàng đã mua còn hạn; chưa có sửa chữa tính phí, thay máy, cấp linh kiện hoặc giao tiếp hãng. Các đơn hết hạn vẫn tra cứu được nhưng từ chối tiếp nhận bảo hành miễn phí, kèm lý do.

### Mô-đun và luồng

Tạo `App\Modules\BaoHanh\Models\PhieuBaoHanh`, `Actions\XuLyBaoHanh`, `Policies\PhieuBaoHanhPolicy`, thành phần Filament và phần đọc trạng thái công khai cho khách. Filament chỉ kiểm tra dữ liệu đầu vào, gọi nghiệp vụ, hiển thị phản hồi; bộ dữ liệu mẫu gọi cùng nghiệp vụ. Đăng ký mô-đun rõ trong `AdminPanelProvider`, đăng ký quy tắc phân quyền, ánh xạ đa hình và cấu hình Shield khi cần; không cho Shield ghi đè điều kiện phạm vi.

Trạng thái: `tiep_nhan` → `dang_xu_ly` → `cho_tra` → `da_tra`. Lúc tiếp nhận ghi tình trạng, phụ kiện đi kèm, lỗi khách mô tả và ngày hẹn. Bắt đầu xử lý cần kỹ thuật viên đang hoạt động tại cửa hàng tiếp nhận; chuyển chờ trả cần kết quả xử lý công khai; trả khách cần người nhận máy và thời điểm bàn giao. Ghi nhật ký tác nhân, trạng thái trước/sau trong cùng giao dịch. Không xóa hoặc sửa ngược phiếu đã trả; có thể tiếp nhận lần mới cho máy còn đủ điều kiện sau khi lần trước đóng.

Tiếp nhận từ `/admin/bao-hanh/create`: tìm đúng số điện thoại, mã hóa đơn hoặc sê-ri bằng ranh giới `TraCuuHoaDon`; chọn dòng hàng hoàn thành, chưa trả lại và còn hạn theo `bao_hanh_den` đã lưu. Một phiếu tương ứng một máy, dòng hàng số lượng 1. Sê-ri có thể thiếu trên đơn cũ; khi đó dùng dòng gốc làm định danh, ghi tình trạng nhận rõ ràng. Nếu nhập sê-ri khác với số đã có trên đơn thì từ chối, không sửa số gốc.

Được tiếp nhận tại cửa hàng khác nơi bán theo quyền tra cứu xuyên cửa hàng hiện có, nhưng phải tìm đúng chứng từ; không mở danh sách mua hàng toàn hệ thống. Phạm vi quản lý phiếu theo **cửa hàng tiếp nhận**, không phải cửa hàng bán. Phiếu không ghi giá vốn và không tự lấy địa chỉ riêng của khách từ kết quả tra cứu xuyên cửa hàng; thông tin liên hệ nhận máy do nhân viên ghi và kiểm tra hợp lệ.

### Cấu trúc dữ liệu

Thêm một tệp tạo bảng `phieu_bao_hanh` sau các bảng bán hàng. Các cột:

- `id`, `created_at`, `updated_at`; mã hiển thị `BH` nối `id` có đệm số, không cần lưu trùng mã.
- `don_vi_id` → `org_units`, `chi_tiet_don_hang_id` → `chi_tiet_don_hang`, `khach_hang_id` → `khach_hang`: bắt buộc, khóa ngoại chặn xóa; khách phải đúng đơn gốc. Đơn gốc và biến thể đi qua dòng gốc, không thêm cột lặp dễ lệch.
- `nguoi_tiep_nhan_id`, `nguoi_phu_trach_id`, `nguoi_tra_id` → `users`; hai cột sau cho trống trước khi phát sinh, khóa ngoại chặn xóa khi có giá trị.
- `trang_thai` mặc định `tiep_nhan`, `ten_hang`, `so_seri` cho trống khi đơn không có, `bao_hanh_den`: chép thông tin tại lúc nhận để giữ lịch sử.
- `ten_nguoi_giao`, `so_dien_thoai_lien_he`, `mo_ta_loi`, `tinh_trang_tiep_nhan`, `phu_kien_kem_theo` cho trống, `ngay_hen_tra` cho trống, `ket_qua_xu_ly` cho trống trước khi xong, `ghi_chu_noi_bo` cho trống.
- `tiep_nhan_luc`, `bat_dau_xu_ly_luc`, `san_sang_tra_luc`, `tra_luc`, `ten_nguoi_nhan_lai`; các mốc sau cho trống tới bước tương ứng.

Chỉ mục `(don_vi_id, trang_thai, created_at)` cho danh sách; `(chi_tiet_don_hang_id, trang_thai)` cho kiểm tra máy đang giữ; `(nguoi_phu_trach_id, trang_thai)` cho danh sách kỹ thuật viên; `so_seri` cho tra cứu. Tên chỉ mục ngắn theo giới hạn MariaDB. Dữ liệu cũ không phải bổ sung; bảng mới bắt đầu rỗng. Nhật ký dùng `activity_log` hiện có.

### Quyền, chống trùng và liên kết trả hàng

Quyền đề xuất: `ViewAny:PhieuBaoHanh`, `View:PhieuBaoHanh`, `Create:PhieuBaoHanh`, `XuLy:PhieuBaoHanh`, `TraMay:PhieuBaoHanh`. Quản lý có đủ quyền để phân công và xử lý trong phạm vi. Thu ngân được xem, tiếp nhận và bàn giao; kỹ thuật viên được xem và xử lý phiếu mình phụ trách tại cửa hàng, không được phân công người khác. Chủ có quyền toàn hệ thống nhưng các điều kiện trạng thái vẫn kiểm tra trong nghiệp vụ.

Nhân viên tiếp nhận cần cả quyền tạo phiếu và quyền tra cứu đơn; cửa hàng nhận phải hoạt động và thuộc phạm vi. Kỹ thuật viên nhận việc phải có phân công và quyền xử lý tại đúng cửa hàng. Mọi danh sách và mở thẳng bản ghi đều kiểm tra phạm vi; giới hạn trường bảo mật vẫn áp dụng khi dùng quyền chủ vượt quy tắc.

Để ngăn nhận trùng hoặc vừa trả tiền vừa nhận bảo hành, hai luồng khóa cùng đơn gốc và dòng hàng theo cùng thứ tự, sau đó kiểm tra lại số đã trả và phiếu còn mở. Chỉ có một phiếu chưa `da_tra` cho một dòng máy. `TraHang` bổ sung kiểm tra các dòng khách muốn trả: từ chối dòng còn phiếu giữ máy; không cản món khác trong cùng đơn. Kiểm tra này ở nghiệp vụ dùng chung, không chỉ ẩn nút. Chuyển trạng thái bảo hành khóa phiếu và đọc lại trạng thái trước khi ghi; yêu cầu lặp bị từ chối, không ghi lịch sử hai lần.

Nhận/xử lý/bàn giao bảo hành không gọi `GhiKho`, không ghi thanh toán, không sinh đơn trả hay doanh thu. Máy khách đang gửi là tài sản đang giữ xử lý, không phải hàng tồn sẵn bán.

### Màn hình và hợp đồng

- `/admin/bao-hanh`: thẻ trạng thái và số đếm trong phạm vi; tìm theo mã, sê-ri, điện thoại; lọc cửa hàng, kỹ thuật viên và hẹn trả. Rỗng có lời hướng dẫn phù hợp quyền.
- `/admin/bao-hanh/create`: tìm chứng từ, chọn máy, nhập tình trạng/phụ kiện/liên hệ/ngày hẹn. Không tìm thấy hoặc hết hạn báo lý do; lỗi tại ô và giữ dữ liệu nhập; thành công chuyển tới trang xem phiếu.
- `/admin/bao-hanh/{record}`: thông tin máy, khách liên hệ, trạng thái, người phụ trách, hẹn trả và dòng thời gian. Thao tác phân công/bắt đầu/chờ trả/bàn giao chỉ hiện khi được phép. Lỗi quyền trả phản hồi cấm truy cập; bản ghi ngoài phạm vi không lộ nội dung. Thao tác trên trạng thái cũ báo tải lại phiếu.
- Từ trang tra cứu hóa đơn có nút tiếp nhận cho dòng đủ điều kiện. Không đổi đường dẫn tra cứu cũ.
- Khách xem khối “Bảo hành” trong `/tai-khoan/don-hang/{don}` sau khi đơn được lọc qua `DonCuaKhach::truyVan()`: mã phiếu, cửa hàng nhận, trạng thái, ngày hẹn, kết quả công khai. Không hiện ghi chú nội bộ, tài khoản kỹ thuật viên hoặc phiếu của người khác. Không thêm chức năng khách tự lập phiếu trong đợt này.

Máy tính dùng bảng và vùng chi tiết rõ hành động tiếp theo; điện thoại 390 điểm ảnh dùng một cột, nút không che nội dung, thao tác được bằng bàn phím và thông báo lỗi gắn đúng ô. Chưa có bản chụp màn hình mới; thiết kế dựa trên thành phần Filament và các trang chứng từ đã đọc, cần nghiệm thu trực tiếp sau triển khai.

### Dữ liệu bảo hành mẫu

Tạo 30 phiếu trên các dòng máy khác nhau đủ điều kiện: 8 tiếp nhận, 10 đang xử lý, 6 chờ trả, 6 đã trả; phân bố đủ 5 cửa hàng, có trường hợp nhận khác nơi bán. Kỹ thuật viên, lỗi, phụ kiện, hẹn trả và kết quả đa dạng, đúng thứ tự thời gian. Tối thiểu 10 dòng hàng đã hết hạn để tra cứu và kiểm tra bị từ chối; các dòng này không lập phiếu bảo hành mới. Mẫu trả hàng và mẫu máy còn đang bảo hành không dùng cùng dòng.

## Giao diện và quyền

Luồng khách: vào `/cua-hang`, lọc loại hàng, xem ảnh và giá, mở chi tiết, chọn biến thể và thêm vào giỏ. Dữ liệu ảnh dùng thành phần sẵn có. Kiểm tra ở chiều rộng 390 và 1440 điểm ảnh, ảnh không méo hoặc che thao tác; thử cuộn tải thêm, một bộ lọc có kết quả và một bộ lọc rỗng.

Luồng tài khoản: mở `/login`, nhập email mẫu và mật khẩu chung, về trang được yêu cầu hoặc `/`; `/tai-khoan` có tên hiển thị và liên hệ. Sai mật khẩu vẫn báo lỗi hiện hành. Khách mở `/admin` bị từ chối. Chủ xem đủ hồ sơ trong quản trị; quản lý thấy khách có đơn trong phạm vi kịch bản, nhưng không thấy khách chỉ mua ở khu vực khác, kể cả khi mở thẳng bản ghi. Khi kiểm thử vẫn giữ một khách không có đơn riêng để xác minh ranh giới này.

## Rủi ro và phục hồi

- Ảnh dùng chung có thể không giống mẫu hàng cụ thể: ghi rõ là ảnh tượng trưng, chọn đúng loại và không gắn thương hiệu.
- Giao dịch cơ sở dữ liệu không quay lui tệp: dùng danh sách ảnh tạo trong lượt chạy và chỉ dọn ảnh chưa được tham chiếu.
- Dữ liệu khác vô tình trùng tên/email/mã: kiểm tra trước, dừng lượt chạy, không ghi đè.
- Dữ liệu đã phát sinh chứng từ không xóa để quay lui: trước lượt chạy trên dữ liệu phát triển có sẵn, lưu bản sao phục hồi cùng danh sách bản ghi mới; lỗi giữa chừng quay lui bước đang làm, giữ bước hoàn tất để chạy tiếp. Muốn gỡ toàn bộ dùng bản sao trước chạy hoặc thao tác nghiệp vụ phù hợp, không xóa cưỡng bức chứng từ.
- Bảng bảo hành mới trỏ tới chứng từ cũ: tệp tạo bảng chỉ thêm, không `migrate:fresh`; khi quay lui mã phải ngừng điểm vào bảo hành trước. Chỉ quay lui bảng khi rỗng; nếu đã có phiếu cần sao lưu/xuất dữ liệu và phương án phục hồi được duyệt, không xóa lịch sử khách.
- Bộ nhỏ được dùng nhiều nơi: giữ nguyên `DemoSanPhamSeeder` và kiểm thử phụ thuộc; bộ mở rộng được kiểm thử riêng. Không chạy `migrate:fresh` trên cơ sở dữ liệu hiện tại.

## Kiểm chứng dự kiến

Kiểm thử mới cho số lượng, định danh, đủ trường, băm mật khẩu, liên kết, chạy lại/chạy tiếp, bảo toàn thay đổi, xung đột, từ chối môi trường thật, không gửi ngoài và sổ kho khớp từng biến thể. Bảo hành kiểm thử vòng đời, điều kiện nhận, phân công, phạm vi, trường công khai/nội bộ, thao tác đồng thời và tương tác trả hàng; kiểm tra khóa ngoại/chỉ mục trong `DatabaseSchemaTest`.

Hồi quy: `DemoSanPhamSeederTest`, `AuthenticationTest`, `OrgScopeTest`, `PhanCongDonViTest`, `NhapHangTest`, `ChuyenKhoTest`, `DatHangTest`, `XuLyDonHangTest`, `TraHangTest`, `TraHangDonTrucTuyenTest`, `CaLamTest`, `NhanThuHoTest`, `TraCuuHoaDonTest`, `KhachHangTest`, `TrangSanPhamTest`, `StorefrontTest`, `DanhMucDemTest`, `HoaDonDieuChinhTest`; sau đó `composer ci:check`. Chạy `npm run build` khi thay tài nguyên giao diện cần Vite.

Sau kiểm thử độc lập, chạy trên môi trường `local` theo yêu cầu; xuất bảng đối chiếu số mới: 200 sản phẩm, 100 khách/tài khoản, 20 phiếu nhập, 25 phiếu chuyển, 300 đơn mua, 20 đơn trả, 30 phiếu bảo hành. Đối chiếu kho vật lý và hàng đang chuyển riêng, giữ hàng chờ xác nhận, thu/hoàn tiền, điểm, ca, hóa đơn, doanh thu. Thử chủ, quản lý khu vực, quản lý cửa hàng, thu ngân, kỹ thuật viên và `User1`, `User50`, `User100` trên điểm vào thực tế; ghi phần chưa kiểm chứng.

## Ghi nhận phê duyệt

- Người yêu cầu: người dùng trong cuộc trao đổi ngày 29/12/2026.
- Đã xác nhận: 100 tên hiển thị và email tương ứng; mật khẩu chung từ yêu cầu đầu; yêu cầu mô phỏng phân công/nhập/phân phối/đặt đơn và lựa chọn thêm chức năng tiếp nhận–xử lý–trả máy trong cuộc trao đổi ngày 29/12/2026.
- Câu xác nhận tiếp tục của người dùng ngày 29/12/2026: “tiếp tục cho tôi”. Câu xác nhận trong cuộc trao đổi này cho phép triển khai thiết kế hiện hành sau phần lựa chọn chức năng bảo hành.
- Trạng thái: đã xác nhận bước 6; chuyển sang `openspec-apply-change`, giữ các điều kiện bảo toàn dữ liệu và kiểm chứng ở trên.

## Kết quả chuẩn bị ngày 29/12/2026

- Đã tạo bản mẫu ảnh và lưu cùng hồ sơ; đã xem kết quả trực tiếp từ công cụ tạo ảnh.
- Lần kiểm tra hồ sơ trước yêu cầu mở rộng đã đạt; cần kiểm tra lại phiên bản hiện hành sau khi cập nhật đủ đặc tả và danh sách việc.
- Chưa sửa mã ứng dụng, chưa tạo tài khoản hoặc sản phẩm trong cơ sở dữ liệu, chưa chạy kiểm thử triển khai; các việc này chờ phê duyệt thiết kế.

## Kết quả nghiệm thu ngày 30/12/2026

- **Kiểm thử:** trọn bộ chạy theo hai nhóm: nhóm một 536 bài (40 bỏ qua, 1 lỗi), nhóm hai 524 bài (2 bỏ qua, không lỗi). Lỗi duy nhất là `tests/Tai/DoTaiTest.php`: bài đo tải nằm ngoài `phpunit.xml`, chỉ chạy trên cơ sở dữ liệu `*_do_tai`, bị gọi nhầm vì liệt kê theo tệp. `DuLieuMauBanHangTest` được bổ sung sau khi trọn bộ bắt đầu nên chạy riêng, đạt 3/3 (54 điều kiện). Pint, PHPStan và `npm run build` đạt. Chạy từng lệnh thay cho `composer ci:check` vì PHP mặc định của máy là 8.2; bộ kiểm tra tự động trên GitHub chạy đúng lệnh này và đạt ở phiên bản `b852334`.
- **Kiểm thử dữ liệu mẫu bao gồm:** ngắt giữa chừng rồi chạy tiếp, phục hồi đồng hồ và cấu hình, không gọi đường gửi thư thật, người phân công, phân công cũ giữ nguyên, 170 lượt tích điểm và 20 lượt trừ, 170 hóa đơn gốc và 20 hóa đơn điều chỉnh giả lập, thu hoàn khớp tổng đơn, ca đã đóng, phạm vi xem khách và phiếu bảo hành của quản lý cửa hàng.
- **Dữ liệu máy phát triển:** 257 sản phẩm, không thiếu ảnh; 300 đơn mua đúng phân bổ, 20 đơn trả, 30 phiếu bảo hành, 18 dòng hết hạn bảo hành; tồn khớp sổ, không tồn âm. Chạy lần hai không thêm dòng nào.
- **Trình duyệt:** chủ, quản lý khu vực, quản lý cửa hàng, thu ngân, kỹ thuật viên, `User1`, `User21`, `User50`, `User100` mở được trang của mình, không ảnh hỏng; các trang đo ở 390 không tràn ngang. Khách vào `/admin` và kỹ thuật viên vào trang nhân viên đều bị từ chối. Mỗi vai trò xem một vài trang, không phải trang nào cũng xem ở cả hai chiều rộng; chưa bấm hết các thao tác ghi bằng tay, phần đó dựa vào kiểm thử tự động.
