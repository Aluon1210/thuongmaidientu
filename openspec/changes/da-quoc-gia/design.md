## Bối cảnh

Lý do và phạm vi xem `proposal.md`. Khảo sát ngày 30/12/2026, đọc trực tiếp mã (thư mục `.codegraph/` có nhưng tra bằng tìm kiếm thường):

- **Cây đơn vị.** `org_units` lưu theo nested set (`parent_id`, `_lft`, `_rgt`). Loại đơn vị ở `OrgUnitType`: `company`, `chain`, `region`, `province`, `store`, `warehouse`. Loại cha cho phép ở `OrgUnitType::allowedParents()`: chuỗi và tỉnh dưới doanh nghiệp; vùng, cửa hàng, kho dưới doanh nghiệp, chuỗi hoặc vùng. Tỉnh gom cửa hàng xuyên chuỗi qua `org_units.province_id`, không phải quan hệ cha con.
- **Giới hạn quyền.** `OrgUnit::queryVisibleTo`, `queryWithin` (khoảng `_lft`–`_rgt`, riêng tỉnh dùng `province_id`) và `baoTrum`. Chủ thấy tất cả. Ngữ cảnh quyền Spatie bật `teams`, đơn vị đang làm chọn qua `active-unit.switch` và `SetActiveOrgUnit`. Các bảng chứng từ gắn đơn vị (`don_vi_id`): bán hàng, kho, chấm công, chỉ tiêu tháng, hoa hồng, phiếu bảo hành.
- **Tiền.** Mọi cột tiền là `bigInteger` tính bằng đồng. Định dạng tập trung ở `TienIch::tien` (52 tệp gọi). Giá nằm ở `bien_the.gia_ban` ("một giá chung", 21 tệp đọc). Báo cáo cộng thẳng: `SoLieuTongQuan`, `BaoCaoBanHang`, `ChiaChiTieuNhanVien`, `CongNoNhaCungCap`.
- **Số điện thoại.** `SoDienThoai::DANG = /^0\d{9}$/`, `chuanHoa` đổi `+84` thành `0` (10 tệp dùng). `khach_hang.so_dien_thoai` không được trùng.
- **Trang bán hàng.** `DanhMucWeb`, `LocSanPham`, `NoiGiao`, `TinhPhuong` (danh sách tỉnh, phường của Việt Nam), `GioHang`, `DatHang`. Ngôn ngữ ở `config/ngon-ngu.php` (15 tiếng, không có tiếng Lào). LibreTranslate 1.11 đang chạy cũng không có `lo`.
- **Nghiệp vụ đã ghi.** `docs/nghiep-vu.md` mục 2 vẽ cây không có cấp nước. Mục giá ghi "Một giá chung cho mọi chuỗi và mọi cửa hàng", điểm ghi "10.000đ = 1 điểm". Thay đổi này sửa cả hai mục.

## Mục tiêu và ngoài phạm vi

**Mục tiêu:** dùng lại tối đa cách giới hạn quyền theo cây đang có. Mỗi quy tắc theo nước nằm ở một chỗ. Dữ liệu Việt Nam đang có không đổi nghĩa.

**Ngoài phạm vi (ở mức thiết kế):** không tách cơ sở dữ liệu hay máy chủ theo nước; không thêm thư viện tiền tệ hay số điện thoại; không có bảng tỷ giá.

## Quyết định

1. **Nước là một cấp trong cây, không phải cột rời.** Thêm `OrgUnitType::Country = 'country'`. `allowedParents`: nước dưới doanh nghiệp; chuỗi và tỉnh dưới nước; vùng, cửa hàng, kho dưới nước, chuỗi hoặc vùng. Nhờ vậy `queryWithin` của đơn vị nước tự ra "mọi đơn vị trong nước", không phải viết thêm quy tắc phân quyền.
   *Phương án bỏ:* thêm cột `quoc_gia` vào cửa hàng rồi lọc chéo như tỉnh. Cách này phải sửa mọi quy tắc phân quyền và truy vấn đang dùng `queryWithin`.
2. **Thông số mỗi nước nằm trong cấu hình.** `config/quoc-gia.php` khai báo theo mã nước: tên, tiền tệ (`VND`, `LAK`), ký hiệu (`₫`, `₭`), đầu số (`84`, `856`), mẫu số trong nước, danh sách mô-đun bật (`hoa_don_dien_tu`, `sepay`, `diem_thanh_vien`), mã ngôn ngữ mặc định. Đơn vị nước lưu `org_units.ma_quoc_gia` (không trùng). Lý do: số nước ít, và mỗi thông số đi kèm mã xử lý riêng (mẫu số, mô-đun), nên bảng nhập tay trên màn hình không có ích.
3. **Mỗi đơn vị ghi sẵn nước của nó.** Cột `org_units.quoc_gia_id` (khóa ngoại tới chính `org_units`, có chỉ mục) được đặt khi tạo đơn vị, lấy theo đơn vị cha, và không đổi được (quy tắc "không chuyển nước"). Đơn vị nước trỏ vào chính nó, doanh nghiệp để trống. Báo cáo lọc `don_vi_id IN (đơn vị có quoc_gia_id = X)` mà không phải duyệt cây. `OrgUnit::quocGia()` trả cấu hình của nước.
4. **Tiền tệ suy từ nước, không lưu trên từng chứng từ.** Vì đơn vị không bao giờ đổi nước, tiền tệ của một chứng từ luôn là tiền tệ của nước chứa đơn vị lập nó, nên không thêm cột `tien_te` vào khoảng 15 bảng chứng từ.
   *Phương án bỏ:* lưu `tien_te` trên mỗi chứng từ. An toàn hơn nếu sau này cho đổi nước, nhưng phải sửa mọi chỗ ghi chứng từ, và hai nguồn sự thật dễ lệch nhau.
   *Điều kiện đi kèm:* kiểm thử khóa chặt quy tắc không chuyển nước.
5. **Định dạng tiền nhận tiền tệ.** `TienIch::tien($so, $tienTe = 'VND')`. Nơi gọi truyền tiền tệ lấy từ đơn vị của chứng từ. Rà đủ 52 tệp; chỗ nào chỉ có ở Việt Nam (hóa đơn điện tử, SePay) giữ mặc định.
6. **Một nước cho mỗi lần tính tổng.** Thêm một cách lọc chung, ví dụ `PhamViTien::nuoc(User, ?maNuoc)`: trả nước được xem (kiểm tra thuộc phạm vi người xem) và danh sách đơn vị của nước đó. Mọi lớp báo cáo nhận danh sách này thay vì tự lấy `queryVisibleTo`. Người chỉ ở một nước thì luôn ra nước của họ. Lựa chọn của chủ lưu trong phiên đăng nhập.
7. **Bảng giá theo nước.** Bảng mới `gia_ban_theo_nuoc`: `id`, `bien_the_id`, `quoc_gia_id`, `gia_ban` (bigInteger), `created_at`, `updated_at`. Không trùng (`bien_the_id`, `quoc_gia_id`), có chỉ mục (`quoc_gia_id`, `bien_the_id`) cho trang danh mục. Bỏ `bien_the.gia_ban`. Đọc giá qua một chỗ, ví dụ `BienThe::giaTai(OrgUnit|maNuoc)`, rồi thay 21 tệp đọc cột cũ. Chưa có dòng giá nghĩa là chưa bán ở nước đó.
   *Phương án bỏ:* giữ `gia_ban` làm giá Việt Nam và thêm bảng chỉ cho Lào. Ít sửa hơn nhưng có hai cách đọc giá, dễ lẫn.
8. **Số điện thoại.** `SoDienThoai` nhận mã nước: `chuanHoa($so, $maNuoc)` và `hopLe($so, $maNuoc)` dùng mẫu trong `config/quoc-gia.php`. Số Việt Nam lưu như cũ (`0` + 9 chữ số). Số nước khác lưu dạng `+` + đầu số + số (ví dụ `+8562055551234`), nên không trùng được với số Việt Nam và không phải đổi dữ liệu cũ. `hien($so, $maNuocNguoiXem)` lo phần hiện.
9. **Mô-đun theo nước.** `OrgUnit::batMoDun('sepay')` đọc danh sách mô-đun của nước. Các điểm vào của `HoaDonVanHanh` (xuất, gửi lại, điều chỉnh), `ThanhToan` (tạo QR, nhận thông báo tiền về), tích và đổi điểm (`KhachHang`) đều kiểm tra ở phía máy chủ. Nút trên màn hình ẩn theo cùng hàm.
10. **Chuyển kho và tra cứu.** `ChuyenKho` từ chối khi `quoc_gia_id` của nơi gửi khác nơi nhận, đặt ở chỗ kiểm tra người lập. Tra cứu còn hàng lọc theo `quoc_gia_id` của đơn vị đang làm.
11. **Trang bán hàng.** Nước đang chọn lưu trong cookie `quoc_gia` (mặc định `VN`, giá trị lạ thì về `VN`). Một lớp kiểm tra yêu cầu chung đặt nước vào yêu cầu. `DanhMucWeb`, `LocSanPham`, `NoiGiao` và `DatHang` nhận nước để lọc giá, cửa hàng và tồn. `DatHang` kiểm tra lại ở máy chủ rằng cửa hàng giao, giá và địa chỉ cùng nước. Khóa bộ nhớ đệm trang (`DanhMucWeb`, `TrangTinh`) thêm mã nước.
12. **Tiếng Lào.** Thêm `lo` vào `config/ngon-ngu.php` kèm dấu hiệu "không dịch tự động", và tệp `lang/giao-dien/lo.json` dịch tay. Lớp dịch tự động (`DichTuDong`) bỏ qua ngôn ngữ có dấu hiệu này. Chữ thiếu thì trả tiếng Việt, đúng cách hiện có.

## Giao diện

Đã gọi kỹ năng dự án `thiet-ke-chuc-nang` (đọc hướng dẫn) ở bước khảo sát. Thiết kế chi tiết từng màn hình làm trong thẻ tương ứng, khi bắt đầu thẻ đó. Ở đây chỉ chốt luồng chính:

| Màn hình | Ai, vào từ đâu | Thay đổi | Trạng thái cần lo |
|---|---|---|---|
| Đơn vị (`/admin` → Cơ cấu tổ chức) | Chủ | Loại "Quốc gia" kèm ô chọn mã nước. Ô "Thuộc đơn vị" nhóm theo nước. Ô "Tỉnh" chỉ có tỉnh cùng nước. | Đổi cha sang nước khác thì báo lỗi ở ô "Thuộc đơn vị". Nước còn đơn vị con thì không xóa được. |
| Sản phẩm, phần biến thể | Chủ | Mỗi biến thể có một ô giá cho mỗi nước, ghi ký hiệu tiền. Để trống là chưa bán ở nước đó. | Phải có giá Việt Nam như hiện nay. Ô giá nhận số nguyên dương. |
| Bảng tổng quan, xếp hạng, báo cáo | Chủ, giám đốc nước | Ô chọn nước ở đầu trang, chỉ hiện khi phạm vi có từ hai nước. | Nước chưa có số liệu thì hiện 0 kèm ký hiệu. |
| Quầy bán hàng | Thu ngân | Giá và tổng tiền theo nước, ẩn chuyển khoản, hóa đơn và điểm ở nước chưa bật. | Quét món chưa có giá thì báo "chưa có giá ở Lào". |
| Trang bán hàng | Khách | Bộ chọn nước cạnh bộ chọn ngôn ngữ ở đầu trang. Trên điện thoại gộp cả hai vào cùng một nút ở góc phải. | Giỏ có món không bán ở nước mới thì khóa nút đặt hàng, ghi lý do. |

Người dùng là nhân viên cửa hàng và khách ở cả hai nước. Mọi bộ chọn mới phải dùng được bằng bàn phím và có nhãn đọc được bằng trình đọc màn hình, như bộ chọn ngôn ngữ hiện có.

### Biểu mẫu đơn vị (thẻ 1)

Chỉ chủ thấy loại "Quốc gia"; chọn loại này thì ô "Thuộc đơn vị" điền sẵn doanh nghiệp và hiện ô "Mã nước" (khóa sau khi tạo). Ô "Thuộc đơn vị" nhóm theo tên nước; người đứng ở gốc không còn được điền sẵn doanh nghiệp. Khi sửa, ô chỉ có đơn vị cùng nước, gửi giá trị khác thì báo lỗi ngay ở ô. Ô "Tỉnh" lọc theo nước của đơn vị cha đang chọn. Không thêm màn hình hay thành phần mới.

**Kết quả kiểm chứng thẻ 1 (30/12/2026).** `composer ci:check` đạt: Pint, PHPStan, 1110 kiểm thử (1068 đạt, 42 bỏ qua sẵn). Nhóm kiểm thử đơn vị, phạm vi, nạp công ty chạy thêm trên MariaDB `khoinghiep_kiem_thu` đạt 59/59; `migrate:fresh --seed` chạy sạch ở đó. Đi lại trên trình duyệt với máy chủ thử dùng SQLite: ở 375 px, chủ thấy ô "Thuộc đơn vị" nhóm "Việt Nam" và "Lào", chọn Chuỗi Lào thì ô "Tỉnh" không có tỉnh Việt Nam; quản lý chuỗi không có loại "Quốc gia", "Tỉnh", ô cha hiện "Chuỗi A", mở thẳng cửa hàng Lào thì 404. Ở khổ máy tính, chủ chọn "Quốc gia" thì đơn vị cha điền sẵn, mã nước trùng báo "Nước này đã có". Chưa đi lại bằng trình đọc màn hình.

### Tiền theo nước (thẻ 2)

Ô chọn nước là nút "Nước: …" ở đầu trang, mở danh sách nước trong phạm vi; chọn xong tải lại trang.

Đi lại trên trình duyệt ngày 30/12/2026 (khung 1024×768, máy chủ thử `php -S` trên SQLite riêng, dữ liệu mẫu `DemoOrgSeeder`):

- Chủ: mặc định "Nước: Việt Nam", doanh thu 550.000 ₫; đổi sang Lào thì 900.000 ₭.
- Giám đốc nước Lào khi nước chưa có đơn: không có ô chọn nước; doanh thu, lãi gộp, giá trị tồn là 0 ₭.
- Quản lý chuỗi A: không có ô chọn nước.
- Phát hiện: ký hiệu tiền bị rớt xuống dòng trong ô số liệu hẹp; đã thêm CSS giữ trên một dòng ở trang quản trị.
- Chưa đi lại: khung điện thoại, thao tác bằng bàn phím, các trang báo cáo khác (chỉ có kiểm thử tự động).

### Giá bán theo nước (thẻ 3)

Mỗi biến thể có ô "Giá bán Việt Nam (₫)" (bắt buộc) và "Giá bán Lào (₭)" ngay trong dòng biến thể, không thêm màn hình. Người không phải chủ chỉ đặt được giá Việt Nam cho biến thể mới. Trang web đọc giá Việt Nam; tem, cột "Giá từ" và trang chọn hàng lấy giá nước của nơi đang làm; giá trị tồn theo giá bán lấy giá nước của nơi giữ hàng.

Đi lại trên trình duyệt ngày 30/12/2026 (`php -S` trên SQLite riêng, tài khoản chủ): ở 375 px hai ô giá xếp dọc, không tràn ngang; ở 1280×800 giá Lào âm báo "Giá bán Lào (₭) phải từ 0 trở lên.", giá hợp lệ lưu và còn nguyên sau khi tải lại. Quầy ở Lào chỉ kiểm bằng kiểm thử Livewire. Chưa đi lại bằng bàn phím và trình đọc màn hình.

### Trang bán hàng theo nước (thẻ 6)

Đã gọi kỹ năng `thiet-ke-chuc-nang` khi khảo sát. Luồng: khách mở trang, chọn nước ở nút "Nước mua hàng" cạnh bộ chọn ngôn ngữ, trang tải lại theo nước đó; thêm giỏ, chọn nơi giao theo danh sách của nước, đặt đơn. Các quyết định trợ lý tự chốt ngày 31/12/2026:

- **Đọc cookie ở `NuocWeb::ma()` thay cho lớp kiểm tra yêu cầu riêng.** Yêu cầu Livewire cập nhật cũng mang cookie, nên mọi lối vào (trang, Livewire, `SoDienThoai`) đọc cùng một chỗ, ghi nhớ trong thuộc tính của yêu cầu. Nếu làm lớp kiểm tra yêu cầu thì phải gắn thêm vào đường dẫn Livewire.
- **Nước chỉ mở trên trang web khi có cửa hàng nhận đơn trực tuyến và có danh sách nơi giao.** Thiếu danh sách tỉnh, huyện thì khách không chọn được địa chỉ, nên Lào chưa hiện ở bộ chọn cho tới khi chủ đưa danh sách. Bộ chọn ẩn khi chỉ một nước mở.
- **Danh sách nơi giao mỗi nước một tệp** (`config/quoc-gia.php` khóa `noi_giao`: tệp, nhãn cấp 1, cấp 2, nơi mặc định). Lào: `resources/du-lieu/tinh-huyen-lao.php`, đang rỗng, dạng giống tệp Việt Nam. Nơi giao đã chọn lưu trong phiên theo từng nước (`phuong_giao`, `phuong_giao_LA`) để mã huyện Lào không bị đọc như mã phường Việt Nam.
- **Bộ chọn dùng `details`/`summary` và nút gửi biểu mẫu**, không cần JavaScript, mở và chọn được bằng bàn phím (Enter, Tab). Đổi nước gửi `POST /quoc-gia` rồi về lại trang đang xem. Không gộp chung nút với bộ chọn ngôn ngữ như bảng trên dự tính: ở 375 px hai nút vẫn vừa một hàng.
- **Mở thẳng sản phẩm chưa bán ở nước đang chọn** thì về trang cửa hàng kèm câu "Sản phẩm này chưa bán ở Lào.", giống cách trang đang báo sản phẩm ngừng bán. Sản phẩm không có ở nước nào vẫn báo không tìm thấy như cũ.
- **Giỏ giữ món chưa bán** (giá `null`, không tính vào tổng), nút đặt hàng khóa kèm lý do; món ngừng bán hẳn vẫn bị bỏ khỏi giỏ như cũ. `DatHang` kiểm lại: nơi giao phải nằm trong danh sách của nước đang chọn, giá đọc theo nước đó, cửa hàng chỉ lấy trong nước đó.
- **Chuyển đơn chỉ trong một nước:** `XuLyDonHang::cuaHangDuHang` lọc cửa hàng cùng `quoc_gia_id` với cửa hàng đang giữ đơn (lỗi thẻ 5 tìm thấy).
- Ở nước chưa bật SePay, giỏ không hiện lựa chọn chuyển khoản QR. Dữ liệu sản phẩm cho máy tìm kiếm ghi tiền tệ theo nước đang chọn. Ô giá tự nhập ở trang cửa hàng ghi "triệu kíp" khi ở Lào.
- **Tiếng Lào:** `lo` trong `config/ngon-ngu.php` với `'dich_may' => false`; `DichTuDong` trả nguyên văn khi nguồn hoặc đích là ngôn ngữ chỉ dịch tay. Bảng `lang/giao-dien/lo.json` có 170 chữ: chữ của trang bán hàng có trong bảng chung, thêm chữ mới của thẻ này. Bản dịch do trợ lý soạn, **cần người đọc tiếng Lào rà lại**.

Đi lại trên trình duyệt ngày 31/12/2026 (máy chủ thử `php -S` trên SQLite riêng, dữ liệu mẫu, L01 bật nhận đơn, danh sách huyện Lào **giả** chỉ dùng để thử rồi trả lại tệp rỗng, tài khoản khách tạo trên SQLite đó):

- 375 px: đầu trang một hàng gồm ngôn ngữ, "VN", giao diện, giỏ, tài khoản; không tràn ngang. Mở bộ chọn nước bằng Enter, Tab tới "Lào", Enter: trang tải lại, nhãn thành "LA", nơi xem là huyện thử, trang chủ chỉ có giá ₭ và cửa hàng L01.
- Đang ở Lào mở thẳng củ sạc (chỉ bán ở Việt Nam): về trang cửa hàng, báo "Sản phẩm này chưa bán ở Lào.".
- Về Việt Nam, thêm củ sạc và iPhone 17, đổi sang Lào ngay trên trang iPhone (giữ trang, giá 19.158.000 ₭). Giỏ: iPhone giá kíp, củ sạc "Chưa bán ở Lào", thành tiền "—", nút "Đặt hàng" khóa kèm lý do, ô địa chỉ "Tỉnh"/"Huyện", không có QR. Bỏ củ sạc, số `020 5555 1234`, đặt hàng: đơn của L01, 19.158.000 ₭, số lưu `+8562055551234`.
- 1280×800: chọn tiếng Lào, nhãn có trong bảng hiện tiếng Lào, phần còn lại tiếng Việt, tên sản phẩm giữ nguyên; chỉ có yêu cầu `GET /ngon-ngu/bang/lo`, không có `POST /ngon-ngu/dich`.
- Phát hiện và đã sửa: câu "Chưa bán ở Lào" dính liền tên món trong giỏ, nay xuống dòng riêng.
- Chưa đi lại: trình đọc màn hình, chế độ tối của bảng chọn nước, danh sách tỉnh, huyện Lào thật (chưa có).

## Rủi ro và đánh đổi

- [Sót một chỗ cộng tiền hoặc hiện tiền] → Kiểm thử dữ liệu hai nước cho từng lớp báo cáo. Tìm mọi chỗ gọi `sum(` trên cột tiền và mọi chỗ gọi `TienIch::tien` trong danh sách việc.
- [Có người cần chuyển cửa hàng sang nước khác thật] → Không hỗ trợ. Đóng cửa hàng cũ và tạo cửa hàng mới. Ghi vào `docs/nghiep-vu.md`.
- [Bỏ `bien_the.gia_ban` làm vỡ nhiều chỗ cùng lúc] → Làm bảng giá thành một thẻ riêng, thay hết 21 tệp trong cùng một lần lưu phiên bản. Kiểm thử hiện có về giá phải đạt nguyên vẹn với dữ liệu Việt Nam.
- [Mẫu số điện thoại Lào chưa đúng thực tế] → Mẫu nằm trong cấu hình, sửa không cần đổi mã. Xem câu hỏi còn mở.
- [Truy vấn báo cáo thêm điều kiện nước bị chậm] → `quoc_gia_id` có chỉ mục, danh sách đơn vị của một nước nhỏ. Đo lại trên `khoinghiep_do_tai` theo `docs/do-tai.md`.
- [Ba phiên làm song song cùng sửa `OrgUnit` và các tệp tạo bảng] → Làm theo thứ tự thẻ, thẻ 1 xong và gộp vào `main` rồi mới mở thẻ sau.

## Kế hoạch chuyển dữ liệu

Máy chủ thật chưa chạy, nên theo quy ước dự án sửa thẳng tệp tạo bảng và dữ liệu mẫu, không viết tệp thay đổi bổ sung:

1. Tệp tạo `org_units`: thêm `ma_quoc_gia` (không trùng, cho phép trống) và `quoc_gia_id`. Lúc tạo bảng, ngoài doanh nghiệp `id = 1`, tạo sẵn đơn vị nước Việt Nam.
2. Dữ liệu mẫu (`DemoOrgSeeder`, `DanhMucVanHanhMau`, `cong-ty-mau.csv` và các bộ khác): chuỗi và tỉnh đặt dưới nước Việt Nam. Thêm một nước Lào nhỏ (một chuỗi, một cửa hàng, một kho) cho kiểm thử và chạy thử.
3. Tệp tạo bảng danh mục: thêm `gia_ban_theo_nuoc`, bỏ `bien_the.gia_ban`. Dữ liệu mẫu ghi giá vào bảng mới cho Việt Nam.
4. Cơ sở dữ liệu `khoinghiep` dùng chung giữa ba phiên. Đổi tệp tạo bảng đã chạy thì phải dựng lại cơ sở dữ liệu, mà việc này không được tự làm (xem `docs/co-so-du-lieu.md`). Trước thẻ 1 phải dừng và xin chủ chọn giờ dựng lại.
5. Quay lui: trả lại nhánh trước thay đổi rồi dựng lại cơ sở dữ liệu từ dữ liệu mẫu. Chưa có dữ liệu thật nên không mất gì.

## Câu hỏi còn mở

Các câu dưới đây không đổi đặc tả hay cách chia việc đã viết, nên trả lời sau được:

- Hai nước là một hay hai pháp nhân? Câu này ảnh hưởng tới hóa đơn và thuế của Lào, đã để ngoài phạm vi.
- Ở Lào khách trả tiền bằng cách nào ngoài tiền mặt? Có quy định hóa đơn nào bắt buộc không?
- Tỷ lệ tích và đổi điểm ở Lào bằng kíp. Chừng nào chưa có, điểm chỉ bật ở Việt Nam.
- Dạng số điện thoại Lào cần nhận: tạm lấy di động `020` + 8 chữ số. Có cần nhận số bàn không?
- Danh sách tỉnh, huyện của Lào để chọn địa chỉ giao: chủ cung cấp, hoặc duyệt một nguồn công khai. Thẻ 6 đã làm sẵn chỗ nạp (`resources/du-lieu/tinh-huyen-lao.php`); nạp xong thì Lào hiện ở bộ chọn nước. Mục 6.4 chờ câu này.
- Lào có bắt lưu dữ liệu khách trên máy chủ đặt tại Lào không? Câu này ảnh hưởng tới thẻ QĐ-17, không ảnh hưởng mã.
- Sau này có cần báo cáo gộp hai nước theo tỷ giá không? Nếu có thì thêm bảng tỷ giá ở một thay đổi khác.

## Người duyệt

Các quyết định thiết kế ở trên do trợ lý chốt ngày 30/12/2026, theo quyền chủ đã giao từ 28/12/2026.

Chủ duyệt ngày 30/12/2026 trong phiên điều phối. Trợ lý trình phương án gồm 6 quyết định chính (cấp nước trong cây; tiền tệ suy từ nước, không chuyển nước; bảng giá theo nước; số Việt Nam lưu như cũ; hóa đơn, SePay, điểm chỉ bật ở Việt Nam; không quy đổi tỷ giá) và hỏi duyệt hay đổi. Chủ trả lời "Thẻ 1": cho làm nhóm việc 1, không đổi quyết định nào.

Mục 1.1 (giờ dựng lại `khoinghiep`) dời tới lúc gộp nhánh thẻ 1 vào `main`. Phiên làm thẻ chỉ kiểm thử trên cơ sở dữ liệu kiểm thử.

### Kiểm chứng chung (nhóm 7, 31/12/2026)

**Người duyệt phần làm xong: chờ chủ duyệt.** Phần dưới do trợ lý ghi. Chủ chưa xem kết quả này.

Đã kiểm trên nhánh tách từ `main` ở `89ce178` (đã gộp nhóm 1 đến 6), cộng phần sửa tốc độ của nhóm 7:
- **`composer ci:check`** (Pint, PHPStan cấp 7, PHPUnit trên SQLite): đạt. 1.143 kiểm thử, 1.101 đạt, 0 hỏng, 42 bỏ qua. 42 bài bỏ qua là các bài chỉ chạy trên MariaDB. Chạy hai lần, trước và sau khi sửa tốc độ, cùng kết quả.
- **Nhóm kiểm thử MariaDB** trên `khoinghiep_kiem_thu` (`--filter='CungLuc|SoLieuQuayTrongBaoCao|DaBanTest'`, gồm 8 tệp chỉ chạy trên MariaDB và `DaBanTest`): 46/46 đạt, chạy lại với mã cuối vẫn đạt.
- **Đo tải** trên `khoinghiep_do_tai` với dữ liệu hai nước (100.000 đơn, 12.031 đơn ở Lào, 2.577 giá kíp): trang bán hàng, cả khi khách chọn Lào, không chậm hơn ngày 24/12/2026. Bảng tổng quan cả trang từ 1,19 giây còn 0,49 giây, sau khi sửa ba chỗ do nhóm 2 gây ra (gọi lại hàm chọn nước, lọc theo nước bằng truy vấn con, hỏi lại phạm vi nước ở mọi ô). Riêng ô "hết hàng" chậm hơn 0,02 giây (0,04 lên 0,06). Số đo và lý do ở `docs/do-tai.md`, mục "Đo lại sau khi chia theo nước".

Còn chờ chủ:
- Mục 6.4: danh sách tỉnh, huyện Lào. Lúc đo chỉ dùng danh sách giả, trỏ qua cấu hình tạm.
- Duyệt phần làm xong của cả hồ sơ, rồi mới lưu trữ hồ sơ.
- Chấp nhận hay không việc ô "hết hàng" chậm hơn 0,02 giây.
