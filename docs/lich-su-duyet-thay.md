# Lịch sử việc CON TỔNG làm thay chủ

**Căn cứ:** chủ nhắn lúc 02:05 ngày 24/12/2026, nguyên văn: "THƯC HIỆN PHE DUYỆT THAY TÔI VÀ GHHI LICH SƯR NHỮNG CÔNG VIỆC BBẠN THỰC HIỆN THAY TÔI , TÔI ĐI NGỦ NÊN KHÔNG THƯC HIẸN THAY ĐƯỢC".

**Được duyệt thay:** kế hoạch ở bước c và thiết kế ở bước 6 của các thẻ trong hàng đợi (`dieu-phoi.md`); kết quả từng lượt trước khi gộp vào `main` trên máy.

**Để lại cho chủ:** hộp xin quyền của ứng dụng, thẻ QĐ, kéo thẻ sang Increment, push và triển khai, các lệnh xóa dữ liệu hoặc lịch sử mã, sửa `.env`. Đây là các điều chủ đã cấm trước đó và chưa gỡ, hoặc việc chỉ chủ được bấm.

Mỗi dòng là một việc. Chỉ thêm dòng mới, không sửa dòng cũ.

| Giờ | Loại | Việc | Căn cứ và bằng chứng | Muốn đổi lại |
|---|---|---|---|---|
| 01:31 | Giao việc | CON 1 làm KHO-08 giao diện; gửi nguyên văn thẻ vì phiên đó chưa đăng nhập Trello | Danh sách lượt chủ giao | – |
| 01:47 | Xếp thứ tự | Thêm 13 thẻ vào hàng đợi sau lượt 6, bỏ mọi thẻ vướng QĐ | Chủ nhắn "kiểm tra Agile + Scrum và Trello để giao việc tự động" | Sửa dòng "Hàng đợi" trong `dieu-phoi.md` |
| 01:53 | Trả lại | KHO-08 lần 1: quyền xem sổ kho khai ở hai nơi nên thu hồi không có tác dụng | `config/filament-shield.php`, đã xem diff | – |
| 01:54 | Duyệt và gộp | KHO-08 vào `main`, `1de15b1` | 329 kiểm thử: 321 đạt, 8 bỏ qua; Pint, PHPStan, bản dựng đạt | `git revert -m 1 1de15b1` |
| 01:58 | Giao việc | CON 2 làm KHO-09 phần máy chủ, kèm sửa hồ sơ `quyen-kho` | Danh sách lượt chủ giao | – |
| 02:04 | Quy định | Mọi con đọc Scrum trước khi làm thẻ | Chủ yêu cầu | – |
| 02:05 | Cập nhật tệp | Trạng thái 16 thẻ trong `ke-hoach-agile-scrum.xlsx`; không ghi "Xong" thẻ nào. Chưa lưu phiên bản | Chủ nhắn "Cập nhật Excel"; 843 công thức giữ nguyên | `git restore docs/ke-hoach-agile-scrum.xlsx` |
| 02:12 | Duyệt thiết kế | KHO-09 máy chủ: chọn hàng tạo dòng tồn 0, chỉ cho cửa hàng (kho không chọn), chưa bỏ chọn được; tồn đầu kỳ xét theo sổ kho | Đã đọc `design.md` và toàn bộ diff; khớp mục 2, 3, 4 và nghiệm thu của thẻ | Nêu điểm cần đổi, giao lại CON 2 |
| 02:14 | Duyệt và gộp | KHO-09 máy chủ vào `main`, `92bcddd` | 335 kiểm thử: 326 đạt, 9 bỏ qua; Pint, PHPStan, bản dựng đạt. Kiểm thử hai người cùng nhập trên MariaDB do CON 2 chạy, tôi không chạy lại | `git revert -m 1 92bcddd` |
| 02:14 | Cấp quyền | Chạy `RoleSeeder` trên cơ sở dữ liệu `khoinghiep`: vai trò Quản lý thêm "Chọn sản phẩm cho cửa hàng" (31 → 32 quyền), các vai trò khác không đổi | Đã xem trước: chỉ thiếu đúng quyền này | Bỏ dấu quyền đó ở `/admin/shield/roles` |
| 02:14 | Giao việc | CON 1 làm KHO-09 giao diện (mục 1) | Danh sách lượt chủ giao | – |
| 02:24 | Duyệt thiết kế | KHO-09 giao diện: trang "Chọn hàng cho cửa hàng", nhiều cửa hàng thì phải chọn trước, hộp xác nhận ghi rõ số mặt hàng và tên cửa hàng, mỗi lần tối đa 500 | Đã đọc `design.md` và toàn bộ diff; khớp mục 1 và hai tiêu chí nghiệm thu | Nêu điểm cần đổi, giao lại CON 1 |
| 02:26 | Duyệt và gộp | KHO-09 giao diện vào `main`, `a0079a5` | 339 kiểm thử: 330 đạt, 9 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 1 thử trên trang thật ở 375 và 1440 điểm ảnh | `git revert -m 1 a0079a5` |
| 02:26 | Duyệt nội dung | BC-11: dùng đúng bảng gợi ý trong thẻ cho chủ, quản lý, thu ngân, thủ kho; kế toán giữ nguyên | Thẻ ghi "chủ chốt khi duyệt kế hoạch"; chủ giao duyệt thay | Báo CON TỔNG nội dung muốn đổi |
| 02:26 | Giao việc | CON 2 làm BC-11 máy chủ (mục 1, 2) | Danh sách lượt chủ giao | – |
| 02:35 | Duyệt nội dung, chỉnh lại | BC-11: chủ giữ đủ 7 khối đang có; quản lý giữ các khối đang có, trừ bảng so sánh giữa các chuỗi; nhân viên và kế toán theo thẻ. Trả CON 2 sửa | Làm đúng từng chữ gợi ý thì chủ mất giá trị tồn kho, hàng bán chạy, hàng hết và kế toán thấy nhiều hơn chủ; thẻ ghi "gồm", không bảo bỏ ô nào | Sửa danh sách khối trong `app/Support/BangTongQuan.php` |
| 02:38 | Duyệt và gộp | BC-11 máy chủ vào `main`, `d2e9bd1` | 346 kiểm thử: 337 đạt, 9 bỏ qua; Pint, PHPStan, bản dựng đạt | `git revert -m 1 d2e9bd1` |
| 02:38 | Giao việc | CON 1 làm BC-11 giao diện (mục 3, 4) | Danh sách lượt chủ giao | – |
| 02:49 | Duyệt thiết kế | BC-11 bố cục: quản lý thấy đơn chờ và hàng hết trước, tiền sau; chủ và kế toán giữ thứ tự cũ; người không có quyền nào thì hiện câu giải thích | Đã đọc `design.md` và toàn bộ diff; khớp mục 3, 4 và bốn tiêu chí nghiệm thu | Sửa `BangTongQuan::viecTruoc` hoặc nêu thứ tự muốn đổi |
| 02:51 | Duyệt và gộp | BC-11 giao diện vào `main`, `e9bd159`; thẻ xong đủ 4 mục | 347 kiểm thử: 338 đạt, 9 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 1 thử 5 tài khoản ở 375 và 1440 điểm ảnh, doanh thu trùng "Xếp hạng cửa hàng" | `git revert -m 1 e9bd159` |
| 02:51 | Giao việc | CON 2 làm KHO-11 máy chủ (mục 1, 4, 5) | Danh sách lượt chủ giao; không thẻ QĐ nào chặn | – |
| 03:12 | Duyệt thiết kế | KHO-11 máy chủ: chênh lệch = số đếm trừ số hệ thống lúc đếm; người ghi số đếm cuối cũng không tự duyệt (trừ chủ); mỗi nơi một phiếu đang mở; phiếu không lệch thì hoàn thành luôn; hàng thừa lấy giá vốn bình quân, chưa từng có giá vốn thì từ chối; từ chối phiếu thì xóa số đếm của dòng lệch để đếm lại | Đã đọc `design.md` và toàn bộ diff; khớp mục 1, 4, 5 và hai tiêu chí nghiệm thu | Nêu điểm cần đổi, giao lại CON 2 |
| 03:14 | Duyệt và gộp | KHO-11 máy chủ vào `main`, `12da475` | 359 kiểm thử: 348 đạt, 11 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 2 báo kiểm thử hai người cùng bấm trên MariaDB 11/11 | `git revert -m 1 12da475` |
| 03:14 | Đổi cơ sở dữ liệu chung | Thêm cột trên `khoinghiep`: `phieu_kiem_ke.loai`, `nguoi_sua_id`, `ly_do_tu_choi`; `chi_tiet_phieu_kiem_ke.so_luong_he_thong_luc_dem`; cho `so_luong_dem` để trống | Câu lệnh trong `design.md`, cách làm như KHO-02, KHO-03. Đã sao lưu trước; 8 phiếu, 138 dòng cũ giữ nguyên | `DROP COLUMN` bốn cột đó (gỡ khóa ngoại `nguoi_sua_id` trước) |
| 03:14 | Cấp quyền vai trò mẫu | Chạy RoleSeeder: Thủ kho và Quản lý thêm 4 quyền phiếu kiểm kê, Kế toán thêm 2 quyền xem | Quản lý 32→36, Kế toán 19→21, Thủ kho 10→14, Thu ngân giữ 3; chỉ thêm, không gỡ | Bỏ tích ở `/admin/shield/roles` |
| 03:14 | Giao việc | CON 2 làm KHO-05 (mục 3); từ đây là hàng đợi sau 6 lượt | Chủ nhắn "KIỂM TRA AGILE+ SCRUM VÀ TRELLO ĐỂ GIAO VIÊC TỰ ĐÔNG"; thẻ không vướng QĐ | – |
| 03:24 | Duyệt và gộp | KHO-05 mục 3 vào `main`, `d19deb1`: bảng 24 trang × 6 tài khoản, không thấy chỗ sai quyền | 359 kiểm thử: 348 đạt, 11 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 2 gọi đường dẫn qua ứng dụng, chưa gõ mật khẩu đăng nhập trên trình duyệt | `git revert -m 1 d19deb1` |
| 03:24 | Giao việc | CON 1 làm KHO-11 giao diện (mục 2, 3) | Hàng đợi tự động; phần máy chủ đã gộp | – |
| 03:26 | Duyệt không dùng được | CON 1 không nhận lời duyệt thay cho KHO-11 giao diện, chờ chính chủ đồng ý ở phiên của nó; chưa viết mã. CON TỔNG không ép, không giao người khác làm thay | Chủ mới đồng ý trực tiếp với CON 1 cho KHO-08, KHO-09, BC-11 | Chủ nhắn ở phiên CON 1: "Đồng ý làm KHO-11 mục 2, 3" |
| 03:26 | Duyệt và giao việc | CON 2 thêm vào `KiemKe`: hàm cộng dồn số đếm, và kiểm số cũ khi ghi số đếm | CON 1 đề nghị để hai người cùng đếm không âm thầm mất số; thuộc KHO-11 mục 1 chủ đã đồng ý cho CON 2 | Báo CON TỔNG |
| 03:37 | Duyệt và gộp | KHO-11 thêm `congSoDem` và kiểm số cũ khi ghi số đếm, vào `main`, `9cb3922` | 362 kiểm thử: 350 đạt, 12 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 2 báo kiểm thử hai người cùng quét trên MariaDB đạt | `git revert -m 1 9cb3922` |
| 03:37 | Giao việc | CON 2 làm KHO-13 máy chủ (mục 2, 3, 4) | Hàng đợi tự động; không vướng QĐ | – |
| 03:39 | Duyệt không dùng được | CON 2 cũng chờ chính chủ đồng ý ở phiên của nó cho KHO-13; mới có đề xuất và thiết kế `f70d629`, chưa có mã, chưa gộp | Chủ mới đồng ý trực tiếp với CON 2 cho KHO-09, BC-11, KHO-11 | Chủ nhắn ở phiên CON 2: "Đồng ý làm KHO-13 mục 2, 3, 4" |
| 03:39 | Cập nhật Excel | KHO-05, KHO-09 sang Chờ nghiệm thu; KHO-11 sang Đang làm; sửa ghi chú KHO-05, thêm ghi chú KHO-11 | Chủ nhắn "Cập nhật Excel"; 843 công thức giữ nguyên, không ô lỗi; chưa commit | `git restore docs/ke-hoach-agile-scrum.xlsx` (bỏ cả lần cập nhật 02:05) |
| 03:39 | Dừng giao việc | Mọi thẻ còn lại đều chờ chủ đồng ý trực tiếp với CON 1 hoặc CON 2 | Hai mục trên | – |
| 07:57 | Ủy quyền lại | Chủ nhắn CON TỔNG sáng 24/12: "BẠN CỨ GIAO CHO 3 CON CÔNG VIỆC CỦA TRELLLO VÀ ĐỒNG Ý PHÊ DUYỆT GIÚP TÔI , LÀM XONGG VIỆC NÀY MỚI ĐẾN VIỆC KHÁC" | Áp dụng cho kế hoạch, thiết kế, kết quả của thẻ trong hàng đợi. Không gồm thẻ QĐ, cột Increment, đẩy mã, triển khai, bấm hộp xin quyền của phiên khác | Chủ nhắn dừng |
| 07:57 | Ghi nhận | Chủ tự đồng ý KHO-11 giao diện ở phiên CON 1 và KHO-13 máy chủ ở phiên CON 2; hai con đang làm, không giao lại | Lời nhắn của chủ trong hai phiên đó | – |
| 07:57 | Sửa hàng đợi | Thêm ND-03, ND-05, ND-06 để CON 3 có việc sau ND-02 | Chủ muốn giao cả ba con; các thẻ này không vướng QĐ | Sửa dòng "Hàng đợi" trong `docs/dieu-phoi.md` |
| 07:59 | Ghi quyết định của chủ | QĐ-06, QĐ-07, QĐ-08, QĐ-09 chốt theo gợi ý; xóa bốn mã khỏi cột "Quyết định đang chặn" | Chủ nhắn "Chốt cả bốn. Ghi QĐ-06 đến QĐ-09, thêm KHO-06, KHO-07, KHO-10, QUAY-03 vào hàng đợi" | Chủ đổi quyết định; sửa phần 1 của `docs/phan-cong-the.md` |
| 07:59 | Sửa hàng đợi | KHO-06, KHO-07, KHO-10 (đợt 2) xếp trước đợt 3; QUAY-03 sau QUAY-02 | Thứ tự đợt trong kế hoạch | Sửa dòng "Hàng đợi" trong `docs/dieu-phoi.md` |
| 08:06 | Duyệt và gộp | KHO-13 máy chủ (mục 2, 3, 4) vào `main`, `194dab8` | Chủ đồng ý thiết kế trực tiếp ở phiên CON 2. 367 kiểm thử: 355 đạt, 12 bỏ qua; Pint, PHPStan, bản dựng đạt | `git revert -m 1 194dab8` |
| 08:06 | Giao việc | CON 2 làm KHO-06 máy chủ (mục 1, 3, 4, 5, 6) | Chủ đã chốt QĐ-06 và bảo thêm KHO-06 vào hàng đợi | – |
| 08:07 | Ghi nhận | CON 2 làm luôn mọi thẻ được giao, không chờ chủ duyệt từng thẻ; KHO-06 không chờ duyệt thiết kế | Chủ nhắn ở phiên CON 2: "TỰ ĐỘNG LÀM CHO TÔI". Vẫn dừng khi phải đổi bảng đã chạy hoặc gặp thẻ QĐ chưa chốt | Chủ nhắn lại ở phiên CON 2 |
| 08:07 | Duyệt thiết kế | KHO-06: duyệt phiếu cũng là xuất hàng; đang chuyển thì không hủy, phải nhận rồi chuyển ngược; khác chuỗi chỉ người bao trùm cả hai nơi mới lập được; Thủ kho và Quản lý lập, nhận, Kế toán chỉ xem; từ chối thì về nháp, không lưu lý do | Khớp thẻ và QĐ-06; không đổi cấu trúc dữ liệu | Nhắn CON TỔNG trước khi gộp; sau khi gộp thì thành thẻ sửa |
| 08:14 | Duyệt và gộp | KHO-11 giao diện (mục 2, 3) vào `main`, `d6ebd4d` | Chủ đồng ý trực tiếp ở phiên CON 1. 374 kiểm thử: 362 đạt, 12 bỏ qua; Pint, PHPStan, bản dựng đạt. Chưa thử máy quét thật và điện thoại thật | `git revert -m 1 d6ebd4d` |
| 08:14 | Giao việc | CON 1 làm KHO-13 giao diện (mục 1) | Hàng đợi; phần máy chủ đã gộp | – |
| 08:14 | Ghi việc mới | Ô quét của phiếu nhập (`LapPhieu::quetMa`) có thể rơi lượt khi quét nhanh cùng một mã; chưa tái hiện, chưa giao | CON 1 báo khi làm KHO-11; không có thẻ Trello nên chờ chủ | – |
| 08:16 | Duyệt không dùng được | CON 1 không nhận lời duyệt chuyển qua CON TỔNG cho KHO-13 giao diện, chờ chính chủ; chưa viết mã | CON 1 báo thẻ này ngoài phạm vi chủ đã duyệt cho phiên đó. Không ép, không giao con khác làm thay | Chủ nhắn ở phiên CON 1 |
| 08:18 | Sửa hàng đợi | ND-01 lên đầu: CON 2 làm phần máy chủ ngay sau KHO-06, rồi CON 1 làm giao diện. Thẻ đang làm không đổi | Chủ chọn "Đẩy ND-01 lên sớm" ở phiên CON 3 | Sửa dòng "Hàng đợi" trong `docs/dieu-phoi.md` |
| 08:28 | Sửa hàng đợi | ND-02 và ND-03 lên ngay sau ND-01, trước các thẻ kho và quầy | Chủ nhắn "Đẩy cả ba" để CON 3 có việc | Sửa dòng "Hàng đợi" trong `docs/dieu-phoi.md` |
| 08:29 | Trả lại | KHO-06 máy chủ xung đột với KHO-11 ở `config/filament-shield.php`; CON 2 gộp `main` vào nhánh rồi báo lại | Quy tắc của chủ: xung đột thì con đó xử lý; mới gộp thử, `main` chưa bị đụng | – |
| 08:32 | Duyệt và gộp | KHO-13 giao diện (mục 1) vào `main`, `554cdcf` | Chủ đồng ý trực tiếp ở phiên CON 1. 377 kiểm thử: 365 đạt, 12 bỏ qua; Pint, PHPStan, bản dựng đạt. Đơn vị mẫu chưa có địa chỉ, điện thoại | `git revert -m 1 554cdcf` |
| 08:32 | Giao việc | CON 1 làm KHO-12 (mục 1, 2, 3), sớm hơn thứ tự trong hàng đợi | Màn hình ND-01 và KHO-06 đều chờ phần máy chủ; KHO-12 không chờ gì | – |
| 08:49 | Duyệt và gộp | KHO-06 máy chủ (mục 1, 3, 4, 5, 6) vào `main`, `990afbf` | 384 kiểm thử: 371 đạt, 13 bỏ qua; Pint, PHPStan, bản dựng đạt. CON 2 báo kiểm thử MariaDB đạt, tôi không chạy lại | `git revert -m 1 990afbf` |
| 08:49 | Cấp quyền vai trò mẫu | Chạy RoleSeeder: Thủ kho và Quản lý thêm 4 quyền phiếu chuyển kho, Kế toán thêm 2 quyền xem | Đã xem trước: chỉ thiếu các quyền này. Quản lý 36→40, Kế toán 21→23, Thủ kho 14→18, Thu ngân giữ 3 | Bỏ tích ở `/admin/shield/roles` |
| 08:49 | Giao việc | CON 2 làm ND-01 máy chủ (mục 1, 3, 5, 6) | Chủ nhắn "Đẩy cả ba" | – |
| 08:49 | Ghi nhận | KHO-12: chủ đồng ý kế hoạch trực tiếp ở phiên CON 1 | Nguyên văn "Đồng ý làm" | – |
| 08:49 | Quyết thay chủ | ND-01: mặc định chỉ chủ soạn và đăng bài; vai trò khác do chủ tự tích | Làm giống sản phẩm; ít quyền hơn thì an toàn hơn | Tích quyền bài viết ở `/admin/shield/roles` |
| 09:00 | Duyệt và gộp | KHO-12 (mục 1, 2, 3) vào `main`, `37f4930` | Chủ đồng ý trực tiếp ở phiên CON 1. 389 kiểm thử: 376 đạt, 13 bỏ qua; Pint, PHPStan, bản dựng đạt. Chuông chỉ kêu khi máy chủ bật `schedule:run` | `git revert -m 1 37f4930` |
| 09:00 | Giao việc | CON 1 làm màn hình chuyển kho KHO-06 (mục 2, 5 và các nút) | Màn hình ND-01 còn chờ phần máy chủ | – |
| 09:15 | Duyệt và gộp | ND-01 máy chủ (mục 1, 3, 5, 6) vào `main`, `e7a25e9` | 393 kiểm thử: 380 đạt, 13 bỏ qua; Pint, PHPStan, bản dựng đạt. Ai sửa được bài thì đăng được, giống sản phẩm; "chờ duyệt" chỉ là nhãn | `git revert -m 1 e7a25e9` |
| 09:15 | Giao việc | CON 2 làm KHO-10 máy chủ (mục 1, 2) trước KHO-07 | KHO-07 cần KHO-06 xong trọn, màn hình KHO-06 còn chờ chủ đồng ý; KHO-10 không bị chặn | – |
| 09:37 | Duyệt và gộp | KHO-10 máy chủ (mục 1, 2) vào `main`, `81141ef` | 396 kiểm thử: 382 đạt, 14 bỏ qua; Pint, PHPStan, bản dựng đạt. Dùng lại quyền "Chọn hàng", chỉ cửa hàng đặt được mức, kho thì chưa | `git revert -m 1 81141ef` |
| 09:37 | Duyệt | Màn hình KHO-06 của CON 1 (`98d9964`), chưa gộp vì xung đột cấu hình quyền | Chủ đồng ý trực tiếp ở phiên CON 1: "Đồng ý làm. Làm theo kế hoạch; thử trên trang thật chỉ lập nháp rồi hủy" | – |
| 09:37 | Giao việc | CON 2 làm QUAY-01 máy chủ (mục 1 đến 5) trước KHO-07 | KHO-07 cần KHO-06 gộp trọn; QUAY-01 không cần thẻ nào xong trước | – |
| 09:50 | Gộp | Màn hình KHO-06 (mục 2, 5 và các nút) vào `main`, `cfdeaa3`; KHO-06 đủ mọi mục | CON 1 gỡ xung đột ở `b50985f`, mã màn hình không đổi so với bản đã soát. 399 kiểm thử: 385 đạt, 14 bỏ qua; Pint, PHPStan, bản dựng đạt | `git revert -m 1 cfdeaa3` |
| 09:50 | Giao việc | CON 1 làm màn hình soạn bài viết ND-01 (mục 2, 3, 4) | Chủ nhắn "Đẩy cả ba" cho ND-01, ND-02, ND-03 | – |
| 10:02 | Duyệt và gộp | QUAY-01 máy chủ (mục 1 đến 5) vào `main`, `15ab311` | 404 kiểm thử: 389 đạt, 15 bỏ qua; Pint, PHPStan, bản dựng đạt. Quên đóng ca thì ca vẫn mở và vẫn bán được, chưa ai đóng hộ được; tạm dùng quyền xử lý đơn đến QUAY-04 | `git revert -m 1 15ab311` |
| 10:02 | Giao việc | CON 2 làm KHO-07 máy chủ (mục 1, 4) | KHO-03, KHO-06 đã gộp trọn | – |
| 10:02 | Ghi nhận | CON 1 làm màn hình ND-01 theo kế hoạch đã trình | Chủ nhắn trực tiếp ở phiên CON 1: "Đồng ý làm" | – |
| 10:02 | Đẩy lên git | `main` từ `2cee591` đến `5bb64a2` (144 commit) lên `origin/main`. Từ nay đẩy sau mỗi thẻ đã gộp và kiểm tra đạt | Chủ nhắn: "tôi muốn cứ xong 1 task trello / agile + scrum thì tự động ci / cd lên git để các con khác cập nhật được nguồn code mới nhất tránh lỗi sau này". Đã quét, không thấy mật khẩu, khóa, email thật | Quay lui bằng `git revert` rồi đẩy tiếp; nội dung đã công khai thì không thu lại được |
| 10:04 | Ghi nhận | Kho GitHub giữ công khai; vẫn tự đẩy sau mỗi thẻ | Chủ nhắn: "Giữ công khai. Để nguyên, vẫn tự đẩy và quét thông tin riêng trước mỗi lần" | Chủ đổi sang riêng tư trong phần cài đặt của kho trên GitHub |
| 10:14 | Ghi Trello | Tạo nhãn "CON 1 đang làm", "CON 2 đang làm"; gắn vào ND-01, KHO-07; bình luận phân công ở 15 thẻ (ND-01, 02, 03, 05, 06; KHO-07, 10; QUAY-01, 02, 03, 06, 11; VH-06; KH-01; WEB-04) | Chủ nhắn: "ở trello , con nào làm việc gì thì ghi tên con đó vào để khi con khác nhảy vào thì biết nên làm gì để tránh làm trùng gây xung đột code". Không đổi mô tả, hạn, cột | Xóa nhãn, xóa bình luận trên từng thẻ |
| 10:21 | Duyệt kết quả, gộp | ND-01 màn hình (mục 2, 3, 4) vào main `c8e16aa` | Đủ mục, 408 kiểm thử: 393 đạt, 15 bỏ qua; Pint, PHPStan, build đạt. Chưa thử xóa ảnh đang chèn trên trang thật (máy chủ chặn, đã có kiểm thử) | `git revert -m 1 c8e16aa` |
| 10:21 | Duyệt thiết kế và kết quả, gộp | KHO-07 máy chủ (mục 1, 4) vào main `6e2532f`. Danh sách chỉ gồm phiếu ở đơn vị đang làm việc; chuông báo mọi quản lý bao trùm cửa hàng, không có ai thì báo chủ | Đủ mục, 412 kiểm thử: 397 đạt, 15 bỏ qua; OpenSpec 35/35 | `git revert -m 1 6e2532f` |
| 10:26 | Đẩy lên git | `main` từ `5bb64a2` đến `b57e87a` (12 commit), quét sạch, CI GitHub đạt | Lời chủ cho đẩy sau mỗi thẻ | `git revert` rồi đẩy tiếp |
| 10:26 | Ghi Trello, Excel | Gỡ nhãn ở ND-01, KHO-07; gắn CON 1 vào ND-02, CON 2 vào QUAY-02; bình luận cả bốn thẻ. Excel: 5 thẻ đổi trạng thái hoặc ghi chú, chưa commit | Lời chủ cho ghi tên con lên Trello và cập nhật Excel | Sửa lại trên thẻ; `git restore` tệp Excel |
| 10:26 | Giao việc | ND-02 cho CON 1, QUAY-02 mục 4 cho CON 2 | Theo hàng đợi. ND-03 mục 4 chờ ND-02 nên CON 2 làm QUAY-02 trước | Nhắn con đó dừng |
| 12:45 | Kéo thẻ Trello | Sang Chờ nghiệm thu: KHO-05, 06, 08, 09, 11, 12, 13, BC-11, ND-01. Sang Đang làm: KHO-07, KHO-10, QUAY-01, QUAY-02, ND-02 | Chủ chọn "Kéo đúng cột" | KHO-05, KHO-08 trước đó ở Đang làm, 12 thẻ còn lại ở Product Backlog; kéo ngược lại |
| 12:51 | Lời ủy quyền | Tự giao thẻ kế cho con rảnh, được mở phiên mới khi cần | Chủ nhắn: "theo dõi trello và agile scrum cho tôi , con nào xong thì tự động giao thêm việc hoặc tạo phiên làm viẹc mới mà không cần tôi duyệt" | Chủ nhắn dừng là dừng |
| 12:51 | Duyệt và gộp | QUAY-02 máy chủ (mục 4): quét mã, tìm tên, đọc lại giá và số còn của giỏ | 417 kiểm thử, 402 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 44ace2f` |
| 12:56 | Duyệt thiết kế | ND-03 máy chủ: trang chuyên mục cha gồm cả bài của chuyên mục con; không lưu đệm | Hồ sơ `nd-03-tin-tuc-trang-web`, `3a51569` | Nhắn CON 2 đổi trước khi gộp |
| 12:56 | Đổi người làm | KHO-10 mục 1 (giao diện), 3: CON 1 sang CON 3 | Chủ hỏi "con 3 đâu"; CON 3 rảnh, CON 1 đang dồn bốn màn hình | Sửa lại `docs/phan-cong-the.md` và nhắn hai con |
| 12:59 | Duyệt và gộp | ND-02 trọn thẻ: chuyên mục tin tức cha con, bài viết chọn nhiều chuyên mục, chặn xóa kèm lý do | 421 kiểm thử, 406 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 2129254` |
| 12:59 | Giao việc | KHO-07 mục 2, 3 cho CON 1; CON 2 viết mã ND-03 mục 4 | Lời ủy quyền trưa 24/12 | Nhắn con dừng |
| 13:03 | Duyệt kế hoạch | KHO-10 của CON 3: trang "Mức tồn tối thiểu", tách phần chọn cửa hàng của trang Chọn hàng ra dùng chung | Không đổi quyền, không đổi bảng dữ liệu | Nhắn CON 3 trước khi gộp |
| 13:03 | Cập nhật Excel | ND-02 Chờ nghiệm thu; ND-03 Đang làm; ghi chú KHO-10, QUAY-02 | 843 công thức giữ nguyên, không lỗi | `git restore docs/ke-hoach-agile-scrum.xlsx` (về bản gốc trước mọi cập nhật) |
| 13:13 | Duyệt và gộp | ND-03 máy chủ (mục 4): truy vấn tin tức đang hiện cho trang web | 424 kiểm thử, 409 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 9c9a227` |
| 13:13 | Giao việc | QUAY-06 mục 1 (máy chủ), 3, 4 cho CON 2 | Lời ủy quyền trưa 24/12; NM-07 đã xong, thẻ không chờ quyết định nào | Nhắn CON 2 dừng |
| 13:22 | Cập nhật Excel | QUAY-06 Đang làm; ghi chú ND-03 | 843 công thức giữ nguyên, không lỗi | `git restore docs/ke-hoach-agile-scrum.xlsx` (về bản gốc trước mọi cập nhật) |
| 13:29 | Duyệt thiết kế | QUAY-06: chọn tên người duyệt rồi nhập PIN 6 số; sai 5 lần trong 15 phút thì khóa theo cặp thu ngân và người duyệt, không thêm giới hạn chung cho mỗi quản lý | Giới hạn chung sẽ để một thu ngân bấm bừa khóa luôn quản lý ở mọi máy | Nói "thêm giới hạn chung cho mã PIN" |
| 13:29 | Duyệt và gộp | QUAY-06 máy chủ (mục 1 máy chủ, 3, 4) | 430 kiểm thử, 415 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 bb2fe32` |
| 13:29 | Giao việc | QUAY-11 mục 1, 2 (máy chủ), 4 cho CON 2 | Lời ủy quyền trưa 24/12; thẻ không chờ thẻ hay quyết định nào | Nhắn CON 2 dừng |
| 13:47 | Duyệt và gộp | QUAY-11 máy chủ (mục 1, 2 máy chủ, 4): tra cứu hóa đơn ở mọi cửa hàng, chỉ đơn đã hoàn thành, không trả giá hay thông tin khách | 435 kiểm thử, 420 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 f4c07d2` |
| 13:47 | Giao việc | VH-06 mục 1, 2, 4 cho CON 2 | Lời ủy quyền trưa 24/12; WEB-11 đã xong nên thẻ không còn chờ gì | Nhắn CON 2 dừng |
| 13:50 | Chạy dữ liệu | RoleSeeder trên cơ sở dữ liệu chung: chỉ thêm quyền "Tra cứu hóa đơn" cho Quản lý và Thu ngân | Đã so trước khi chạy: không quyền nào khác thay đổi | Bỏ chọn quyền này ở màn hình Vai trò |
| 13:50 | Sửa lệnh quét | Bước quét trước khi đẩy bỏ qua thêm một số điện thoại mẫu dùng trong kiểm thử | Số này đã công khai trong kho từ 23/12, không phải số của ai; phần còn lại của dòng vẫn bị quét | Nói "quét cả số mẫu" |
| 13:50 | Trả lại | KHO-07 của CON 1 đạt thẻ nhưng xung đột tệp đặc tả với QUAY-06 | Quy tắc: xung đột thì con đó tự xử lý | – |
| 13:57 | Duyệt và gộp | KHO-07 màn hình và chuông (mục 2, 3), thẻ đủ mọi mục; kế hoạch do chủ duyệt trực tiếp ở phiên CON 1 | 437 kiểm thử, 422 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 7d61422` |
| 13:57 | Giao việc | QUAY-01 mục 1, 3 (màn hình) cho CON 1 | Lời ủy quyền trưa 24/12; phần máy chủ đã ở main | Nhắn CON 1 dừng |
| 14:07 | Duyệt và gộp | KHO-10 màn hình đặt mức tồn (mục 1, 3), thẻ đủ mọi mục | 443 kiểm thử, 428 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 c87db8c` |
| 14:07 | Giao việc | ND-03 mục 1, 2, 3, 5 (trang khách) cho CON 3 | Lời ủy quyền trưa 24/12; phần máy chủ đã ở main | Nhắn CON 3 dừng |
| 14:09 | Duyệt thiết kế | ND-03: ba trang `/tin-tuc`, `/tin-tuc/chuyen-muc/…`, `/tin-tuc/…`; liên kết đầu trang; khối "Tin mới" 3 bài ở trang chủ, ẩn khi chưa có tin | Hồ sơ `nd-03-trang-tin-tuc` ở `63024b8`; lời ủy quyền 24/12 | Nhắn CON 3 trước khi gộp |
| 14:22 | Duyệt và gộp | QUAY-01 màn hình mở, đóng ca (mục 1, 3), thẻ đủ mọi mục; kế hoạch do chủ duyệt trực tiếp ở phiên CON 1 | 447 kiểm thử, 432 đạt, 15 bỏ qua (cần MariaDB); Pint, build đạt; PHPStan lần đầu dừng vì hai phiên giành tệp đệm, chạy lại đạt | `git revert -m 1 33799ab` |
| 14:22 | Giao việc | QUAY-02 mục 1, 2, 3, 5 (màn hình bán) cho CON 1 | Lời ủy quyền trưa 24/12; phần máy chủ đã ở main | Nhắn CON 1 dừng |
| 14:29 | Duyệt và gộp | VH-06 thử với dữ liệu lớn, thẻ đủ mọi mục (mục 3 đã làm ở WEB-11). CON 2 dựng thêm một MariaDB riêng trong Docker, tên `khoinghiep-do-tai`, đang tắt; không đụng cơ sở dữ liệu chung | 449 kiểm thử, 434 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt; số đo ở `docs/do-tai.md` | `git revert -m 1 20fe824` |
| 14:29 | Giao việc | KH-01 mục 1, 4 (máy chủ) cho CON 2 | Lời ủy quyền trưa 24/12 | Nhắn CON 2 dừng |
| 14:32 | Duyệt thiết kế | KH-01: Quản lý xem và sửa khách đã có đơn trong phạm vi của mình; Chủ thấy mọi khách và là người duy nhất xóa được; Thu ngân, Kế toán, Thủ kho không xem được danh sách; khách có đơn hoặc có điểm thì không ai xóa được; khách có tài khoản web thì nhân viên không đổi được số điện thoại; mọi lần sửa phải ghi nhật ký | Đề xuất của CON 2 lúc 14:30; lời ủy quyền 24/12 | Bật, tắt quyền ở màn hình Vai trò; muốn đổi phạm vi thì nhắn CON TỔNG |
| 14:37 | Duyệt và gộp | ND-03 trang tin tức (mục 1, 2, 3, 5), thẻ đủ mọi mục | 454 kiểm thử, 439 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 656d6f5` |
| 14:37 | Giao việc | ND-05 cả thẻ cho CON 3 | Lời ủy quyền trưa 24/12; ND-03 đã vào main | Nhắn CON 3 dừng |
| 14:40 | Duyệt thiết kế | ND-05: tiêu đề, mô tả, ảnh chia sẻ lấy từ dữ liệu sẵn có, không thêm ô nhập; sơ đồ trang chỉ gồm trang đang hiện; giỏ hàng, tài khoản, đăng nhập, quản trị không cho máy tìm kiếm lập chỉ mục; tắt nhận đơn trực tuyến thì hàng ghi là chỉ bán tại cửa hàng | Kế hoạch của CON 3; lời ủy quyền 24/12 | Nhắn CON TỔNG trước khi gộp, hoặc quay lui lần gộp ND-05 |
| 14:46 | Duyệt thiết kế | QUAY-02 màn hình bán: theo thiết kế CON 1 trình, chọn "Thêm giữ giỏ" (tải lại trang giỏ vẫn còn; giỏ theo người đăng nhập và cửa hàng); chưa mở ca vẫn quét được kèm lời nhắc | Chủ nhắn ở phiên CON TỔNG, nguyên văn: "Làm cho tôi", trả lời câu nhắc duyệt QUAY-02 | Nhắn CON 1 hoặc CON TỔNG trước khi gộp |
| 14:46 | Ghi nhận | CON 1 không nhận lời duyệt chuyển lại, QUAY-02 vẫn chưa viết mã; cần chủ nhắn thẳng ở phiên CON 1, hoặc cho phép giao thẻ cho CON 2 | Trả lời của CON 1 | – |
| 14:55 | Duyệt và gộp | KH-01 mục 1, 4 (máy chủ khách hàng) | 460 kiểm thử, 445 đạt, 15 bỏ qua (cần MariaDB); Pint, PHPStan, build đạt | `git revert -m 1 d74a841` |
| 14:55 | Cơ sở dữ liệu chung | Chạy `RoleSeeder`: vai trò Quản lý có thêm ba quyền xem danh sách, xem hồ sơ và sửa khách hàng; vai trò khác không đổi | So trước và sau khi chạy | Tắt ba quyền ở màn hình Vai trò |
| 14:55 | Giao việc | WEB-04 mục 1 (máy chủ), 2, 3, 4 cho CON 2 | Lời ủy quyền trưa 24/12; thẻ không chờ thẻ nào | Nhắn CON 2 dừng |
| 14:55 | Ghi nhận | Lần đẩy có KH-01 máy chủ đã dừng: bộ quét thấy 7 số điện thoại mẫu trong `KhachHangTest.php`. Chưa đẩy, chờ chủ; các con vẫn lấy được main trên máy | Kết quả của lệnh quét; không nới bộ quét khi chủ chưa đồng ý | – |
| 14:57 | Duyệt thiết kế | WEB-04: người đang xử lý được đơn thì chuyển được đơn còn chờ xác nhận sang cửa hàng khác đủ hàng, trong bán kính giao, kể cả cửa hàng ngoài phạm vi của họ; danh sách chỉ có tên và số km; ghi nhật ký ai chuyển, cửa hàng cũ và mới; báo chuông cửa hàng mới | Thiết kế của CON 2; lời ủy quyền 24/12 | Nhắn CON TỔNG trước khi gộp |
