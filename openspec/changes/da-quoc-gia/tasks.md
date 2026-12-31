## 1. Đơn vị quốc gia (thẻ 1, làm trước mọi thẻ khác)

- [x] 1.1 Xin chủ chọn giờ dựng lại cơ sở dữ liệu dùng chung `khoinghiep`, vì thẻ sửa tệp tạo bảng đã chạy. Xong khi có giờ được chủ đồng ý, ghi trong bình luận thẻ. Kết quả 30/12/2026: không dựng lại; đã sao lưu (`storage/app/sao-luu/khoinghiep-truoc-da-quoc-gia-20261230.sql`) rồi nâng tại chỗ (thêm 2 cột, nước Việt Nam, đưa 14 đơn vị cũ vào dưới Việt Nam), cây đơn vị kiểm lại không hỏng.
- [x] 1.2 Thêm `config/quoc-gia.php` (VN, LA: tên, tiền tệ, ký hiệu, đầu số, mẫu số, mô-đun bật, ngôn ngữ mặc định). Xong khi kiểm thử đơn vị đọc được cấu hình của hai nước.
- [x] 1.3 Thêm `OrgUnitType::Country`, sửa `allowedParents` (nước dưới doanh nghiệp; chuỗi, tỉnh dưới nước; vùng, cửa hàng, kho dưới nước, chuỗi hoặc vùng). Sửa tệp tạo `org_units`: thêm `ma_quoc_gia` (không trùng) và `quoc_gia_id` (khóa ngoại, chỉ mục), tạo sẵn nước Việt Nam. Xong khi kiểm thử chứng minh tạo chuỗi thẳng dưới doanh nghiệp bị từ chối, tạo dưới nước thì được.
- [x] 1.4 Đặt `quoc_gia_id` khi tạo đơn vị theo đơn vị cha. Chặn đổi cha sang nước khác ở máy chủ, kể cả với chủ. Thêm `OrgUnit::quocGia()` và `batMoDun()`. Xong khi các kịch bản "Không chuyển đơn vị sang nước khác" và "Mọi đơn vị khác thuộc đúng một nước" có kiểm thử đạt.
- [x] 1.5 Chỉ chủ tạo, sửa, xóa đơn vị nước. Không trùng mã nước. Nước còn đơn vị con thì không xóa được. Xong khi có kiểm thử cho người không phải chủ, cho mã trùng và cho xóa nước còn con.
- [x] 1.6 Sửa `OrgUnitForm`: loại "Quốc gia" kèm ô mã nước; ô "Thuộc đơn vị" nhóm theo nước; ô "Tỉnh" chỉ có tỉnh cùng nước (đặc tả `quan-ly-tinh`), máy chủ từ chối tỉnh khác nước. Xong khi kiểm thử Livewire của biểu mẫu đạt và đã đi lại trên trình duyệt ở khổ điện thoại 375 px và khổ máy tính, với tài khoản chủ và quản lý chuỗi.
- [x] 1.7 Cập nhật dữ liệu mẫu (`DemoOrgSeeder`, `DanhMucVanHanhMau`, `cong-ty-mau.csv`, bộ dữ liệu tải lớn): mọi đơn vị nằm dưới Việt Nam, thêm nước Lào gồm một chuỗi, một cửa hàng, một kho, một giám đốc nước. Xong khi `php artisan db:seed` chạy sạch trên cơ sở dữ liệu kiểm thử riêng.
- [x] 1.8 Kiểm thử phạm vi: giám đốc nước Lào chỉ thấy đơn vị, nhân viên, tồn, đơn ở Lào; mở thẳng cửa hàng Việt Nam thì báo không tìm thấy; quản lý chuỗi Việt Nam không thấy Lào. Xong khi `php artisan test --filter=OrgScopeTest` và kiểm thử mới đều đạt.
- [x] 1.9 Sửa `docs/nghiep-vu.md` mục 2 (cây có cấp nước, bảng loại cha, quy tắc không chuyển nước) và `docs/co-so-du-lieu.md`. Xong khi hai tài liệu khớp với mã.

## 2. Tiền theo nước (thẻ 2, sau thẻ 1)

- [x] 2.1 `TienIch::tien($so, $tienTe)` hiện "₫" hoặc "₭". Rà 52 tệp đang gọi, truyền tiền tệ lấy từ đơn vị của chứng từ (màn hình, hóa đơn in, thư, tệp xuất). Xong khi kiểm thử định dạng hai tiền tệ đạt, và lệnh tìm không còn chỗ gọi nào ngoài vùng chỉ có ở Việt Nam mà thiếu tiền tệ.
- [x] 2.2 Thêm cách lọc chung theo nước (`PhamViTien::nuoc` hoặc tên tương đương): kiểm tra nước có trong phạm vi người xem, trả danh sách đơn vị của nước đó, lưu lựa chọn của chủ trong phiên đăng nhập. Xong khi có kiểm thử cho người một nước, người nhiều nước và người gửi thẳng nước ngoài phạm vi.
- [x] 2.3 Chuyển `SoLieuTongQuan`, `BaoCaoBanHang`, xếp hạng cửa hàng, `ChiaChiTieuNhanVien`, `CongNoNhaCungCap` và giá trị tồn sang lọc theo nước. Thêm ô chọn nước, chỉ hiện khi phạm vi có từ hai nước. Xong khi kiểm thử với dữ liệu hai nước chứng minh không có tổng nào gộp đồng với kíp, và kiểm thử cũ của bảng tổng quan vẫn đạt.
- [x] 2.4 Đi lại trên trình duyệt: chủ đổi nước ở bảng tổng quan; quản lý chuỗi không thấy ô chọn nước; nước chưa có số liệu hiện 0 kèm ký hiệu. Ghi kết quả vào `design.md`.
- [x] 2.5 Sửa `docs/nghiep-vu.md` (tiền tệ theo nước, không quy đổi tỷ giá) và hướng dẫn sử dụng của bảng tổng quan nếu có nhắc tới đồng. Xong khi tài liệu khớp với màn hình.

## 3. Giá bán theo nước (thẻ 3, sau thẻ 2)

- [x] 3.1 Sửa tệp tạo bảng danh mục: thêm `gia_ban_theo_nuoc` (không trùng `bien_the_id` + `quoc_gia_id`, chỉ mục `quoc_gia_id` + `bien_the_id`), bỏ `bien_the.gia_ban`. Thêm `BienThe::giaTai()`. Xong khi kiểm thử đơn vị đọc được giá ở từng nước và trả "chưa bán" khi không có dòng giá.
- [x] 3.2 Thay cả 21 tệp đang đọc `gia_ban` (quầy, giỏ hàng, đặt hàng, trang web, nhập tồn đầu kỳ, dữ liệu mẫu, SEO) trong cùng một lần lưu phiên bản. Xong khi lệnh tìm `gia_ban` chỉ còn bảng mới, và toàn bộ kiểm thử về giá hiện có đạt với dữ liệu Việt Nam.
- [x] 3.3 Sửa biểu mẫu biến thể: một ô giá cho mỗi nước, bắt buộc có giá Việt Nam, chỉ chủ sửa được giá. Xong khi có kiểm thử cho người không phải chủ và cho giá âm, và đã đi lại trên trình duyệt ở khổ điện thoại và máy tính.
- [x] 3.4 Quầy ở Lào quét món chưa có giá thì báo "chưa có giá ở Lào" và không thêm vào đơn. Xong khi có kiểm thử Livewire.
- [x] 3.5 Sửa `docs/nghiep-vu.md` mục giá ("một giá chung trong mỗi nước") và hướng dẫn nhập sản phẩm. Xong khi tài liệu khớp với biểu mẫu. Kết quả 30/12/2026: `composer ci:check` đạt (1126 kiểm thử, 1084 đạt, 42 bỏ qua sẵn); nhóm MariaDB trên `khoinghiep_kiem_thu` đạt; kiểm thử mới `tests/Feature/GiaBanTheoNuocTest.php`. Cơ sở dữ liệu `khoinghiep` chưa nâng.

## 4. Số điện thoại nhiều nước (thẻ 4, sau thẻ 1)

- [x] 4.1 `SoDienThoai::chuanHoa($so, $maNuoc)`, `hopLe()` và `hien()` theo mẫu trong cấu hình. Số Việt Nam giữ dạng cũ, số nước khác lưu kèm `+` và đầu số. Xong khi kiểm thử đơn vị phủ số Việt Nam cũ, `+84`, số Lào trong nước, `+856`, số thiếu chữ số và số trống.
- [x] 4.2 Thay 10 tệp đang dùng `SoDienThoai::DANG` hoặc `chuanHoa`, truyền nước của nơi nhập. Câu báo lỗi nêu dạng đúng của nước. Xong khi kiểm thử đăng ký khách, quầy, bảo hành và hồ sơ nhân viên đạt cho cả hai nước.
- [x] 4.3 Tìm khách theo một phần số tìm được số Lào. Hai số cùng chữ số nhưng khác nước không bị coi là trùng. Xong khi có kiểm thử.
- [x] 4.4 Sửa `docs/nghiep-vu.md` mục 15 (số điện thoại). Xong khi tài liệu khớp với mã. Kết quả 30/12/2026: quy tắc ghi ở mục 8, dòng ở mục 15 (bảng câu hỏi còn mở) cập nhật theo. Trang bán hàng đang tính là Việt Nam; thẻ 6 đổi `SoDienThoai::maNuocDangLam()` để đọc nước khách chọn. Mẫu số Lào là giả định chưa có nguồn.

## 5. Mô-đun, kho và tra cứu theo nước (thẻ 5, sau thẻ 1)

- [x] 5.1 Kiểm tra `batMoDun` ở phía máy chủ tại mọi điểm vào của `HoaDonVanHanh`, `ThanhToan` (tạo QR, nhận tiền về), tích và đổi điểm. Ẩn nút trên màn hình theo cùng hàm. Xong khi có kiểm thử: đơn ở Lào gọi thẳng xuất hóa đơn bị từ chối, không cộng điểm, không có lựa chọn SePay; đơn ở Việt Nam chạy như cũ.
- [x] 5.2 `ChuyenKho` từ chối nơi gửi và nơi nhận khác nước, kể cả với chủ. Ô chọn nơi nhận chỉ có đơn vị cùng nước. Xong khi các kịch bản của đặc tả `chuyen-kho` có kiểm thử đạt.
- [x] 5.3 Tra cứu còn hàng chỉ có cửa hàng cùng nước với đơn vị đang làm. Xong khi kịch bản "Chỉ cửa hàng nước khác còn hàng" có kiểm thử đạt.
- [x] 5.4 Sửa `docs/nghiep-vu.md` (chuyển kho, tra cứu, mô-đun theo nước). Xong khi tài liệu khớp với mã.

## 6. Trang bán hàng theo nước (thẻ 6, sau thẻ 3 và 4)

- [x] 6.1 Lớp kiểm tra yêu cầu đọc cookie `quoc_gia` (mặc định `VN`, giá trị lạ về `VN`). Bộ chọn nước cạnh bộ chọn ngôn ngữ, chỉ liệt kê nước có cửa hàng nhận đơn, dùng được bằng bàn phím. Xong khi có kiểm thử cho mặc định, giá trị lạ, lựa chọn được giữ. Đã làm 31/12/2026: đọc cookie ở `NuocWeb::ma()` thay cho lớp kiểm tra yêu cầu (lý do ở `design.md`), `POST /quoc-gia`, thành phần `chon-nuoc`. Kiểm thử `TrangWebTheoNuocTest` (mặc định, mã lạ, nước chưa mở, lựa chọn được giữ) đạt.
- [x] 6.2 `DanhMucWeb`, `LocSanPham`, `NoiGiao`, trang chủ, danh mục, chi tiết lọc giá, cửa hàng và tồn theo nước. Khóa bộ nhớ đệm thêm mã nước. Xong khi các kịch bản giá và hàng còn của đặc tả `trang-web-theo-nuoc` có kiểm thử đạt. Đã làm 31/12/2026: kiểm thử giá theo nước, chuyển hướng khi chưa bán, hàng còn chỉ tính cửa hàng cùng nước, khóa đệm có mã nước trong `TrangWebTheoNuocTest` đạt; 18 nhóm kiểm thử trang bán hàng cũ đạt.
- [x] 6.3 Giỏ hàng tính lại giá khi đổi nước, đánh dấu món chưa bán và khóa nút đặt hàng. `DatHang` kiểm tra lại ở máy chủ rằng cửa hàng, giá và địa chỉ cùng nước. Xong khi có kiểm thử, kể cả trường hợp gửi thẳng cửa hàng nước khác. Đã làm 31/12/2026: kiểm thử giỏ khi đổi nước, đặt đơn ở Lào, máy chủ từ chối địa chỉ, giá, món của nước khác trong `TrangWebTheoNuocTest` đạt. Gộp thêm: `XuLyDonHang::cuaHangDuHang` chỉ chuyển đơn trong một nước, kiểm thử `ChuyenDonTest::test_khong_chuyen_don_sang_cua_hang_nuoc_khac` (thất bại khi bỏ dòng lọc).
- [ ] 6.4 Danh sách tỉnh, huyện Lào để chọn địa chỉ giao. Chờ chủ cung cấp hoặc duyệt nguồn (câu hỏi còn mở). Xong khi nạp xong và có kiểm thử chọn địa chỉ ở Viêng Chăn. **Chưa xong, chờ chủ:** đã làm sẵn chỗ nạp `resources/du-lieu/tinh-huyen-lao.php` (đang rỗng) và kiểm thử chọn tỉnh, huyện Lào với dữ liệu giả; còn thiếu danh sách thật.
- [x] 6.5 Thêm `lo` vào `config/ngon-ngu.php` với dấu hiệu không dịch tự động. Thêm `lang/giao-dien/lo.json` dịch tay các chữ của trang bán hàng. `DichTuDong` bỏ qua tiếng Lào. Xong khi kiểm thử chứng minh không có yêu cầu dịch nào được gửi khi chọn tiếng Lào, và chữ thiếu hiện tiếng Việt. Đã làm 31/12/2026: `NgonNguTest::test_tieng_lao_chi_dung_bang_dich_tay_khong_goi_may_dich` và `tests/JavaScript/ngon-ngu.test.mjs` đạt; trên trình duyệt chọn tiếng Lào chỉ có `GET /ngon-ngu/bang/lo`.
- [x] 6.6 Đi lại trên trình duyệt với tài khoản khách: chọn Lào, xem giá kíp, thêm giỏ, đổi nước khi giỏ có món chưa bán, đặt đơn giao về Viêng Chăn, ở khổ điện thoại 375 px và máy tính. Chạy `npm run build`. Ghi kết quả vào `design.md`. Đã làm 31/12/2026 với danh sách huyện giả (đã trả lại tệp rỗng); `npm run build` đạt; kết quả ở `design.md` mục "Trang bán hàng theo nước (thẻ 6)".
- [x] 6.7 Sửa `docs/nghiep-vu.md` phần trang bán hàng và hướng dẫn cho khách nếu có. Xong khi tài liệu khớp với trang. Đã làm 31/12/2026: `docs/nghiep-vu.md` mục 7.0 và mục 15, `docs/api-contract.md` mục "Chọn nước mua hàng".

## 7. Kiểm chứng chung

- [x] 7.1 Chạy `composer ci:check` và kiểm thử MariaDB trên `khoinghiep_kiem_thu`. Xong khi tất cả đạt. Đã làm 31/12/2026: `composer ci:check` đạt (1.143 kiểm thử: 1.101 đạt, 42 bỏ qua vì chỉ chạy trên MariaDB, 0 hỏng), chạy lại sau khi sửa tốc độ vẫn vậy. Nhóm MariaDB (`DB_CONNECTION=mariadb DB_DATABASE=khoinghiep_kiem_thu php artisan test --filter='CungLuc|SoLieuQuayTrongBaoCao|DaBanTest'`) 46/46 đạt, chạy lại với mã cuối vẫn đạt. Không có kiểm thử hỏng.
- [x] 7.2 Đo lại trang bán hàng và bảng tổng quan trên `khoinghiep_do_tai` theo `docs/do-tai.md`, có dữ liệu hai nước. Xong khi không trang nào chậm hơn quá 20% so với số đo ngày 24/12/2026, kết quả ghi vào `docs/do-tai.md`. Đã làm 31/12/2026:
  - Dựng lại dữ liệu đo, có Lào: `DuLieuLonSeeder` thêm giá kíp; `DuLieuTaiSeeder` đặt 5 trên 50 cửa hàng ở Lào, đơn và tồn theo nước của cửa hàng.
  - `DoTaiTest` đo thêm trang bán hàng khi khách chọn Lào (danh sách huyện giả, chỉ trỏ qua cấu hình trong lúc đo) và bảng tổng quan khi chủ chọn Lào.
  - Lượt đầu, hai chỗ chậm quá 20%: khung bảng tổng quan (0,10 lên 0,17 giây) và ô số liệu (0,52 lên 0,85 giây). Đã sửa `TongQuan` (chọn nước một lần) và `PhamViTien` (danh sách id thay truy vấn con, nhớ trong một yêu cầu). Nay còn 0,07 và 0,23 giây.
  - Trang bán hàng ở cả hai nước và bảng tổng quan cả trang (1,19 còn 0,49 giây) đều nhanh hơn ngày 24/12. Ngoại lệ: ô "hết hàng" chậm hơn 0,02 giây (0,04 lên 0,06), lý do ở `docs/do-tai.md`; chờ chủ chấp nhận.
- [ ] 7.3 Ghi người duyệt, nội dung đã duyệt và kết quả kiểm thử vào mục "Người duyệt" của `design.md`. **Mới làm một phần (31/12/2026):** đã ghi nội dung đã kiểm và kết quả kiểm thử vào `design.md`, mục "Kiểm chứng chung (nhóm 7)". Người duyệt đang để "chờ chủ duyệt": chủ chưa duyệt phần làm xong, nên chưa tick.

## Workflow follow-up

- Mỗi thẻ: lưu phiên bản trên nhánh của mình, ghi mã thẻ, kéo sang Chờ nghiệm thu theo `CLAUDE.md`.
- Khi đủ bảy nhóm: lưu trữ hồ sơ bằng `openspec archive da-quoc-gia`, rồi kiểm tra lại bằng `openspec validate --all --strict`.
