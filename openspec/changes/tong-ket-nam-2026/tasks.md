# Danh sách việc

Nhóm 1 đến 3 là phần 1 (trang Recap). Nhóm 4 đến 6 là phần 2 (quà), chỉ bắt đầu khi chủ đã duyệt câu hỏi 1 đến 4 trong `design.md`.

## 1. Mùa, đường dẫn và số liệu

- [ ] 1.1 Thêm `config/tong-ket-nam.php` và `TongKetNam::dangMo()`. Xong khi kiểm thử đạt ở bốn mốc giờ Việt Nam: 30/12/2026 23:59, 31/12/2026 00:00, 05/02/2027 23:59, 06/02/2027 00:00.
- [ ] 1.2 Thêm đường dẫn `/tong-ket-nam` và trang Livewire kế thừa `TrangMuaHang`. Xong khi trong mùa mở được cả lúc chưa đăng nhập, ngoài mùa báo không tìm thấy.
- [ ] 1.3 Viết `TongKetNam::cua(User)` từ `DonCuaKhach::truyVan()`: danh sách món theo năm, năm món đắt nhất, tiền từng tháng, bốn câu chuyện. Xong khi `TongKetNamTest` có đủ kịch bản của đặc tả "Cách tính tổng kết", "Năm món đắt nhất", "Khách chưa mua món nào": đơn đang giao, trả một phần sang tháng sau, trả hết, đơn đúng nửa đêm 31/12 theo giờ Việt Nam, hai nước, cùng giá, hơn 60 dòng.
- [ ] 1.4 Kiểm thử quyền: hai khách không thấy số liệu của nhau; đơn quầy chỉ có khi đã xác minh số điện thoại; đơn nhân viên lập ở quầy không tính; trang không chứa giá vốn hay tên nhân viên.

## 2. Các cảnh và menu

- [ ] 2.1 Chuyển bản mẫu `tham-khao/giao-dien-mau/recap-2026` sang `resources/js/tong-ket-nam` và `resources/css/tong-ket-nam.css`, thêm vào `vite.config.js` cùng phông Phudu, chỉ nạp ở trang này. Gồm cả ba tệp của tiết mục: `may-quay.js`, `nhip.js`, `tiet-muc.js`. Bỏ số liệu mẫu, nút "Bốc lại ba món khác" và khung cửa hàng giả. Xong khi `npm run build` chạy sạch và trang chủ không tải thêm tệp nào.
- [ ] 2.2 Nối số liệu máy chủ vào kệ sau rèm, dây phơi, bảng vàng, cánh diều và câu chuyện. Các năm trong bộ lọc lấy từ số liệu. Xong khi số trên trang khớp trang "Đơn hàng đã mua" của tài khoản thử.
- [ ] 2.3 Ba trạng thái sau rèm: chưa đăng nhập, chưa mua gì, có số liệu. Đăng nhập xong quay lại trang với rèm đã mở. Xong khi có kiểm thử cho cả ba.
- [ ] 2.4 Thêm mục "Recap 2026" vào `components/dau-trang`: dải ngang 44 px từ 860 px trở xuống, nút trong hàng đầu khi rộng hơn. Xong khi đầu trang không tràn ngang ở 360, 390, 768, 1024 và 1280 px, cả lúc đã đăng nhập và trang web đang nhận đơn.
- [ ] 2.5 Bản dịch của lời cảm ơn hiện khi khách chọn ngôn ngữ khác; các cảnh vẽ không bị bộ dịch sửa. Xong khi xem bằng tiếng Anh thấy đủ.
- [ ] 2.6 Nối tiết mục sau rèm với số liệu của năm đang mở: tối đa 12 món đắt nhất, tổng tiền, số món, số đơn. Không dựng tiết mục khi chưa đăng nhập hoặc chưa có món nào. Kệ căn giữa khi có một đến ba món. Xong khi các kịch bản của "Tiết mục giật theo nhịp" đạt trên trình duyệt với tài khoản có một món, ba món và hơn 12 món, và đo lại ở bảy cỡ màn hình không vùng nào chớp quá ba lần một giây.

## 3. Nghiệm thu phần 1

- [ ] 3.1 Đi lại trên trình duyệt qua đúng mục menu, với dữ liệu mẫu, ở 375 px cầm dọc, 844×390 cầm ngang và 1280 px: tài khoản có nhiều đơn, tài khoản chưa mua gì, chưa đăng nhập, giao diện tối, giảm chuyển động, chỉ dùng bàn phím; xem hết tiết mục sau rèm, bỏ qua, tắt tiếng, xem lại. Ghi kết quả vào `design.md`.
- [ ] 3.2 Chủ mở trên iPhone thật: cảnh chạy mượt, kéo dây được, tiết mục giật khớp với tiếng trống và không gây khó chịu, chữ viết tay hiện đủ dấu. Ghi kiểu máy và kết quả vào `design.md`.
- [ ] 3.3 Sửa `docs/nghiep-vu.md` mục 7, `docs/ca-su-dung.md` và `docs/ca-su-dung.html` (thêm ca sử dụng xem Recap), `tham-khao/README.md` (trang trí theo mùa). Xong khi tài liệu khớp với trang.

## 4. Quà: dữ liệu, cài đặt và mở hộp

- [ ] 4.1 Tệp thay đổi cơ sở dữ liệu mới tạo bảng `qua_nam_moi`. Xong khi `DatabaseSchemaTest` có kiểm thử hai khóa không trùng, xóa tài khoản thì để trống, xóa sản phẩm thì xóa theo; chạy được cả trên MariaDB kiểm thử. Không dựng lại cơ sở dữ liệu dùng chung.
- [ ] 4.2 Ba cài đặt mới, mục "Quà năm mới" trong trang Cài đặt kèm số hộp đã mở, số quà đã dùng, tổng tiền đã giảm. Thêm mô-đun `qua_nam_moi` cho Việt Nam trong `config/quoc-gia.php`. Xong khi có kiểm thử: mặc định tắt, giá từ lớn hơn giá đến thì báo lỗi, người không phải chủ bị từ chối.
- [ ] 4.3 `MoQuaNamMoi::handle(User, int $hop)`. Xong khi `QuaNamMoiTest` có đủ kịch bản của "Khi nào có quà", "Ai được mở quà", "Mỗi hộp mở một lần", "Món nào được bốc", kể cả hai yêu cầu cùng lúc và khi không còn món phù hợp.

## 5. Quà: giỏ hàng, đặt hàng và thẻ sản phẩm

- [ ] 5.1 `QuaNamMoi` tính giá quà; `GioHang::chiTiet()` và trang giỏ hàng hiện giá quà, dòng giải thích khi có nhiều chiếc, và câu báo khi quà hết hạn. Xong khi kiểm thử đạt với một chiếc, ba chiếc, giá lẻ, chưa đăng nhập, đổi nước, qua ngày hết hạn.
- [ ] 5.2 `DatHang` tách dòng giá quà, ghi `don_hang_id` và `tien_giam` trong cùng giao dịch, khóa dòng quà. Xong khi kiểm thử đạt: tổng tự sửa bị từ chối, đơn thứ hai tính giá thường, hủy, giao không thành và hết hạn trả tiền thì quà dùng lại được, tên hàng dài 255 ký tự vẫn đặt được, trả bằng QR đúng số tiền. `DatHangTest` và `GiaBanTheoNuocTest` vẫn đạt.
- [ ] 5.3 Kiểm thử hồi quy, không sửa mã: trả riêng món quà trong đơn lớn hoàn đúng 250.000 ₫, hóa đơn điện tử có hai dòng đúng giá, điểm và doanh thu tính theo số thực trả, thư báo đơn ghi đúng hai dòng.
- [ ] 5.4 Thẻ phủ hoa mai, hoa đào ở trang Recap, trang chủ, trang cửa hàng; dòng giá quà ở trang sản phẩm; nút "Thêm vào giỏ" kèm các trạng thái tạm hết hàng, đã dùng. Xong khi khách khác vẫn thấy thẻ thường, và mỗi trang danh sách chỉ thêm một truy vấn, chỉ khi đã đăng nhập và trong mùa.

## 6. Nghiệm thu phần 2

- [ ] 6.1 Đi lại trên trình duyệt ở 375 px và 1280 px với tài khoản khách mẫu có đơn hoàn thành: chủ bật công tắc, khách mở ba hộp, thêm vào giỏ, đặt hàng, cửa hàng xem đơn, khách hủy rồi đặt lại, chủ xem tổng đã giảm rồi tắt công tắc. Ghi kết quả vào `design.md`.
- [ ] 6.2 Sửa `docs/nghiep-vu.md` mục 6.3, 9.2 và 14, `docs/ca-su-dung.md` và bản `.html` (UC-406 và ca sử dụng mở quà), `docs/co-so-du-lieu.md`, `docs/api-contract.md`, `docs/ke-hoach-agile-scrum.md`: ghi ngoại lệ, người duyệt và ngày duyệt.
- [ ] 6.3 Kế toán xác nhận thủ tục khuyến mại. Chưa có xác nhận thì công tắc trên trang thật để tắt.

## 7. Kiểm chứng chung

- [ ] 7.1 `composer ci:check` và `npm run build` đạt; kiểm thử MariaDB của các nhóm bị tác động đạt.
- [ ] 7.2 Người khác rà phần chạm tiền (`DatHang`, `GioHang`, `QuaNamMoi`) trước khi gộp `main`.
- [ ] 7.3 `openspec validate tong-ket-nam-2026 --strict`, ghi kết quả rà soát, rồi `openspec archive tong-ket-nam-2026`.
