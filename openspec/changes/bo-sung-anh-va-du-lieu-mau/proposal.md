# Ảnh, dữ liệu vận hành toàn hệ thống và tiếp nhận bảo hành

## Why

Cơ sở dữ liệu phát triển được kiểm tra ngày 29/12/2026 có 57 sản phẩm chưa có ảnh, 36 nhóm hàng, 2 hồ sơ khách, 5 cửa hàng và 8 đơn hàng. Người dùng muốn xem toàn bộ hoạt động từ chủ phân công, nhập và phân phối hàng, quản lý khu vực tạo nhân viên, đến khách mua, nhận hàng, bảo hành và trả hàng.

## What Changes

- Thêm bộ dữ liệu cố định gồm 200 sản phẩm khác nhau, trải trên khoảng 20 loại hàng, bổ sung ít nhất 10 nhóm con phù hợp. Giữ 57 sản phẩm hiện có; tổng dự kiến là 257 khi không có thay đổi dữ liệu khác.
- Thiết kế ảnh tượng trưng theo loại hàng, nền sáng, vật thể rõ, đồng nhất với màu Cherry; nhập vào kho ảnh hiện có và gắn cho sản phẩm mới, đồng thời bổ sung ảnh cho sản phẩm cũ đang thiếu.
- Thêm 100 tài khoản khách cùng 100 hồ sơ khách liên kết một-một, có họ tên, email, điện thoại, địa chỉ, ngày sinh và ghi chú mẫu; sử dụng mật khẩu chung do người dùng cung cấp, lưu bằng cơ chế băm mật khẩu của Laravel.
- Giữ đúng ý nghĩa trường: các trường nhân viên, xác thực hai bước và mã ghi nhớ chưa phát sinh được để trống; khách không có phân công và không vào được trang quản trị.
- Mô phỏng chủ phân công quản lý, quản lý khu vực/chuỗi tạo 4–7 nhân viên mẫu cho mỗi cửa hàng: quản lý cửa hàng, thủ kho, thu ngân và kỹ thuật viên. Giữ đúng quyền và phạm vi, không sửa phân công cũ.
- Thay khởi tạo tồn mới bằng phiếu nhập từ nhà cung cấp vào kho và phiếu chuyển tới cửa hàng. Mỗi cửa hàng nhận danh mục ngẫu nhiên khác nhau; vẫn có phiếu nháp, chờ duyệt, đang chuyển để tiếp tục thao tác.
- Tạo 300 đơn mua: 250 đơn trực tuyến và 50 đơn tại quầy; có chờ xác nhận, đang giao, hoàn thành, giao thất bại và đã hủy. Mỗi khách mẫu có khoảng 3 đơn; ngày mua, giỏ, người bán và cửa hàng đa dạng.
- Tạo 20 lượt trả hàng, gồm trả một phần và toàn bộ, qua nghiệp vụ có sẵn để hoàn tiền, hoàn kho và điều chỉnh điểm, doanh thu, hóa đơn.
- Bổ sung chức năng phiếu bảo hành: tiếp nhận → đang xử lý → chờ trả → đã trả; phân công kỹ thuật viên, ghi tình trạng và kết quả, lịch sử thao tác, kiểm tra quyền theo cửa hàng tiếp nhận. Tạo 30 phiếu mẫu cùng dữ liệu tra cứu còn/hết hạn bảo hành.
- Chạy lại không sinh trùng hoặc ghi đè dữ liệu đã sửa. Dữ liệu ngẫu nhiên có mã khởi tạo cố định, có dấu vết tác nhân và ghi nhận từng bước để chạy tiếp khi gián đoạn. Chỉ chạy trên môi trường `local` hoặc `testing`.
- Người dùng đã chọn: `User1`–`User100` là tên hiển thị, đăng nhập bằng `user1@example.test`–`user100@example.test`. Họ tên tiếng Việt nằm ở hồ sơ khách hàng liên kết. Giữ nguyên cấu trúc tài khoản và luồng đăng nhập bằng email.

## Năng lực

### Năng lực mới

- `du-lieu-mau-ban-hang`: kịch bản vận hành mẫu từ tổ chức, hàng hóa đến giao dịch và hậu mãi, có định danh ổn định và khả năng chạy lại.
- `tiep-nhan-bao-hanh`: tiếp nhận, phân công xử lý, theo dõi và bàn giao lại thiết bị đã bán, có phạm vi quyền và lịch sử thao tác.

### Năng lực hiện có

- Tái sử dụng `tai-khoan-khach`, `khach-hang`, `danh-muc-san-pham`, `phan-cong-nhan-vien`, `phieu-nhap-hang`, `chuyen-kho`, `quy-tac-duyet` và nghiệp vụ đơn hàng. Quy tắc bảo hành mới bổ sung điều kiện không trả hàng để hoàn tiền khi máy còn đang được giữ xử lý; không thay nghĩa các trạng thái đơn hàng.

## Phạm vi ảnh hưởng

- Điểm chạy riêng: `php artisan db:seed --class=DuLieuMauBanHangSeeder`; giữ nguyên bộ nhỏ trong `DatabaseSeeder`.
- Tái sử dụng `User::syncAssignments()`, `NhapHang`, `ChuyenKho`, `DatHang`, `XuLyDonHang`, `BanTaiQuay`, `CaLamViec`, `TraHang`, kho ảnh và `DanhMucWeb::xoaDem()`. Không dùng bộ đo tốc độ hoặc ghi trực tiếp tồn/số tiền để tạo trạng thái cuối.
- Tệp ảnh nguồn dự kiến tại `database/seeders/assets/san-pham/`; bản mẫu thiết kế ở hồ sơ thay đổi, chưa gắn vào ứng dụng.
- Thêm mô-đun `app/Modules/BaoHanh`, bảng `phieu_bao_hanh`, quy tắc phân quyền, vai trò kỹ thuật viên và màn hình `/admin/bao-hanh`; cập nhật tra cứu hóa đơn, chi tiết đơn của khách và điều kiện trả hàng khi đang giữ máy.
- Điểm nghiệm thu gồm sản phẩm, nhân viên, phiếu nhập/chuyển, đơn trực tuyến, ca làm, đổi trả, bảo hành, bảng tổng quan và lịch sử khách. Khách thấy thông tin bảo hành công khai trên chi tiết đơn thuộc mình.
- Hóa đơn dùng bộ giả lập có sẵn; không gửi thư hay gọi ngân hàng thật. Điểm, doanh thu và công nợ mẫu phát sinh từ chứng từ hợp lệ, không điền tay tổng số báo cáo.

## Tiêu chí nghiệm thu

1. Trên dữ liệu hiện tại, thêm đúng 200 sản phẩm có tên và đường dẫn riêng, ảnh đại diện mở được, biến thể có giá và mã hàng không trùng.
2. Có đủ 100 tài khoản mang tên hiển thị `User1`–`User100`, đăng nhập bằng email tương ứng, mật khẩu chung hoạt động, 100 hồ sơ liên kết đủ trường nghiệp vụ khách hàng.
3. Mỗi cửa hàng có đủ vai trò để vận hành, danh mục hàng khác nhau, phiếu nhập và chuyển có người lập/duyệt/nhận đúng phạm vi.
4. Có 300 đơn mua, 20 đơn trả liên kết đơn gốc; tồn, thanh toán, điểm, hóa đơn, ca và báo cáo đối chiếu được. Dữ liệu cũ được giữ nguyên.
5. Có 30 phiếu bảo hành ở bốn trạng thái; thực hiện được cả vòng tiếp nhận–xử lý–bàn giao trên màn hình, không tăng kho bán hoặc doanh thu khi nhận máy.
6. Chạy lại hoặc chạy tiếp không tạo trùng chứng từ, không đặt lại mật khẩu, không đè thay đổi đã làm trên màn hình.

## Trạng thái

Phạm vi vận hành và bổ sung chức năng bảo hành được người dùng yêu cầu ngày 29/12/2026, sau đó xác nhận “tiếp tục cho tôi”. Ghi nhận phê duyệt và kết quả triển khai tại `design.md`.
