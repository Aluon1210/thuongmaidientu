# Đề xuất

## Why

Đêm 31/12/2026 chủ muốn mời khách xem lại một năm mua sắm bằng một câu chuyện cung đình ngày xuân: cửa cung mở, mười hai linh thú đứng chầu hai bên, Ngọ 2026 trao năm mới cho Mùi 2027, khách kéo rèm xem những món đã mua giật theo nhịp trống như video ngắn của các thần tượng trên Douyin, mở ba món quà nửa giá, rồi đọc lời cảm ơn viết tay. Trang bán hàng hiện chỉ có danh sách đơn đã mua, chưa có chỗ nào tổng kết cả năm và chưa có lý do để khách quay lại đầu năm.

Người dùng là khách của trang bán hàng. Khách có tài khoản thấy số liệu của chính mình, gồm cả đơn mua tại quầy nếu đã xác minh số điện thoại. Chủ bật, tắt phần quà trong trang Cài đặt.

## What Changes

**Phần 1: trang Recap.** Không đổi cơ sở dữ liệu, không đổi cách tính tiền.

- Đầu trang bán hàng có mục "Recap 2026", từ 31/12/2026 đến hết 05/02/2027 (29 tháng Chạp, trước mùng 1 Tết Đinh Mùi một ngày). Khách vào trang mới `/tong-ket-nam` từ mục này.
- Trang gồm các cảnh nối nhau: sảnh mười hai linh thú và pháo hoa, sân khấu chuyển giao, kéo rèm, tiết mục giật theo nhịp, tổng kết mua sắm, lời cảm ơn viết tay.
- Tiết mục dài khoảng 11 giây: rèm mở hết rồi mới hiện "RECAP 2026", đếm 3, 2, 1, rồi Ngọ và Mùi lần lượt đưa ra các món đã mua kèm giá, cộng dồn tới tổng tiền cả năm. Có tiếng trống, nút tắt tiếng, nút bỏ qua và nút xem lại.
- Tổng kết có: các món đã mua theo từng năm, năm món đắt nhất, số tiền từng tháng, bốn câu chuyện do linh thú kể. Số liệu lấy từ đơn đã hoàn thành của chính khách, đã trừ hàng trả.

**Phần 2: ba món quà.** Đổi cơ sở dữ liệu, cách tính tiền của đơn trên trang web, và một quy tắc nghiệp vụ.

- Khách đã từng mua hàng mở ba hộp quà. Mỗi hộp là một sản phẩm bốc ngẫu nhiên, giảm 50% cho một chiếc. Thẻ của món đó phủ hoa mai, hoa đào.
- Giá quà được tính trong giỏ hàng và khi đặt hàng trên trang web, mỗi món quà một lần.
- Trang Cài đặt có công tắc "Quà năm mới giảm 50%" (mặc định tắt), khoảng giá gốc được bốc, và số quà đã mở, đã dùng, tổng tiền đã giảm.
- **Quy tắc bị đổi, cần chủ duyệt riêng:** `docs/nghiep-vu.md` mục 6.3 và mục 14 đang ghi "không có chương trình khuyến mãi", `docs/ca-su-dung.md` UC-406 ghi "không giảm từng dòng". Ba món quà là một ngoại lệ, chỉ trên trang web và chỉ trong mùa này.

**Không làm:** mã giảm giá, đồng hồ đếm ngược, vòng quay, quà cho đơn tại quầy, nhạc có bản quyền, xuất tiết mục thành video, nút chia sẻ, thư mời, trang trí các trang khác theo mùa (trừ thẻ của món quà).

**Tiêu chí nghiệm thu**

1. Trên điện thoại cầm dọc, khách bấm "Recap 2026" ở đầu trang và đi hết các cảnh tới lời cảm ơn mà không phải cuộn ngang hay gặp nút không bấm được.
2. Rèm mở hết rồi mới hiện "RECAP 2026", đếm 3, 2, 1 theo ba nhịp, rồi tới các món. Khách bỏ qua, tắt tiếng và xem lại được. Máy đang bật giảm chuyển động thì rèm mở kiểu thường.
3. Số liệu của một khách khớp với trang "Đơn hàng đã mua" của chính khách đó. Khách khác và người chưa đăng nhập không thấy được.
4. Khách chưa mua món nào vẫn xem được các cảnh và thấy lời nhắn phù hợp, không thấy biểu đồ trống.
5. Món quà giá gốc 119.000 ₫ vào giỏ thành 59.500 ₫. Đặt hàng, hóa đơn và trả hàng đều dùng đúng số tiền này.
6. Mở lại hộp, tải lại trang hoặc đổi máy vẫn ra đúng ba món đã bốc. Mỗi món quà chỉ dùng được cho một đơn.
7. Tắt công tắc quà thì phần 1 vẫn chạy đủ.

## Capabilities

### New Capabilities

- `tong-ket-nam`: trang "Recap 2026", gồm menu theo mùa, các cảnh, tiết mục giật theo nhịp, quyền xem và cách tính tổng kết mua sắm.
- `qua-nam-moi`: ba món quà giảm 50%, gồm ai được nhận, cách bốc, giá, dùng một lần, hết hạn và phần chủ quản lý.

### Modified Capabilities

(không có)

## Impact

- **Mới:** `config/tong-ket-nam.php`; `Support/TongKetNam`, `Support/QuaNamMoi`, `Actions/MoQuaNamMoi` trong mô-đun `DonTrucTuyen`; bảng `qua_nam_moi`; trang `pages/tong-ket-nam`; tài nguyên giao diện `resources/js/tong-ket-nam`, `resources/css/tong-ket-nam.css`; phông chữ Phudu chỉ nạp ở trang này.
- **Sửa:** `DatHang`, `GioHang`, `NuocWeb`, `BusinessSettings`, trang Cài đặt, `config/quoc-gia.php`, `components/dau-trang`, `partials/the-san-pham`, `pages/gio-hang`, `pages/san-pham`, `routes/web.php`, `vite.config.js`, `cua-hang.css`.
- **Chịu tác động nhưng không sửa mã, chỉ thêm kiểm thử:** trả hàng, hóa đơn điện tử, tích điểm, báo cáo bán hàng, thư báo tình trạng đơn, hủy đơn.
- **Tài liệu:** `docs/nghiep-vu.md`, `docs/ca-su-dung.md` và bản `.html`, `docs/co-so-du-lieu.md`, `docs/api-contract.md`, `docs/ke-hoach-agile-scrum.md`, `tham-khao/README.md`.
- **Phối hợp:** theo `docs/phan-cong-the.md`, phần khách mua của `DonTrucTuyen` do Con 3 giữ, `Nen` do Con 1 giữ. Việc chạm tiền phải có người khác rà trước khi gộp `main`.
