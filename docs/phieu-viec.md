# Phiếu việc theo module

**Lập ngày:** 24/12/2026 · **Trạng thái:** đã đưa lên [bảng Trello](https://trello.com/b/8NucHDJC) ngày 24/12/2026
**Bổ sung 27/12/2026:** 8 thẻ việc của quản lý cửa hàng ở mục 6.
**Gồm:** 16 module, 50 thẻ cần làm, và ND-08 đã có mã đang chờ nghiệm thu. Các thẻ chờ nghiệm thu khác chỉ nhắc tên ở module của nó.
**Dùng cùng:** [bản đồ phân hệ trong mã](phan-he.md) · [phân công](phan-cong-the.md) · [hợp đồng](api-contract.md)

## 1. Cách dùng

- Bảng Trello có cột **MODULE**: mỗi thẻ là một module, ghi rõ module gồm những phần nào, phần nào đã có, phần nào cần làm và thẻ việc tương ứng.
- Mỗi thẻ việc có tên dạng `[Module] MÃ · Động từ + kết quả (điểm) · Đợt`, và nhãn màu của module.
- Tên bắt đầu bằng **ADMIN** là phần trong trang quản trị, **WEB** là trang của khách, **CHUNG** là phần nhiều nơi cùng gọi vào.
- Sửa nội dung thì sửa ở tệp này trước rồi mới sửa trên Trello.

**Phần nào tự viết** (chủ chốt 24/12/2026: tự viết được thì không thuê dịch vụ):

| Việc | Tự viết | Phần phải lấy từ bên ngoài |
|---|---|---|
| Mã QR chuyển khoản | Toàn bộ | Số tài khoản công ty |
| Biết tiền đã về | Đối chiếu, chống dùng trùng, danh sách chưa khớp, bấm xác nhận | Thông báo có tiền của ngân hàng, chỉ cần cho mức tự động |
| Xác minh số điện thoại | Toàn bộ, khách nhắn mã tới số công ty | Một số điện thoại |
| In hóa đơn giấy | Toàn bộ, in từ trình duyệt | Máy in |
| Hóa đơn điện tử | Lập, lưu, gửi lại, tra cứu, thay thế | Đường gửi lên cơ quan thuế, vì luật giới hạn ai được nối thẳng ([Nghị định 254/2026](https://vbpl.vn/van-ban/chi-tiet/37c68630-8037-11f1-b45e-3127ba599b1c), khoản 3 Điều 16) |
| Máy chủ, tên miền | Cài đặt và vận hành | Thuê máy và tên miền |

## 2. Mẫu phiếu

```markdown
### MÃ · Động từ + kết quả (điểm công)
**Nhiệm vụ:** ai làm được gì sau khi xong, một câu.
**Phân hệ:** … · **Chờ:** thẻ phải xong trước · **Đã chốt:** câu trả lời của quyết định
**Làm:**
1. Máy chủ: lớp, hàm, nhận gì, trả gì, từ chối khi nào.
2. Giao diện: màn hình nào, thao tác nào.
**Được sửa:** … · **Chỉ gọi:** …
**Không làm:** …
**Xong khi:** điều kiểm được bằng kiểm thử hoặc bằng tay.
```

**Phiếu đủ để viết mã khi:** không còn dấu hỏi nào, có tên module, có "Không làm", và mỗi dòng "Xong khi" kiểm được đúng hay sai. Thiếu một điều thì chưa giao.

Tên lớp và hàm mới trong phiếu là đề xuất; bước thiết kế được đổi, nhưng phải sửa phiếu theo. Mọi phiếu đều áp dụng [tiêu chí hoàn thành chung](ke-hoach-agile-scrum.md#35-khi-nào-một-việc-được-coi-là-xong) nên không nhắc lại. Dấu † là phụ thuộc chưa có trên thẻ cũ. "Trait thu tiền" là phần thu tiền tách riêng khỏi `BanHang` ở thẻ QUAY-03.

## 3. Chia việc cho nhiều người

Chủ đồng ý ngày 25/12/2026: mỗi người giữ trọn vài module, làm từ máy chủ đến giao diện, không còn cảnh người này chờ người kia trên cùng một thẻ. Ai giữ module nào, thứ tự thẻ và phần của từng người ở thẻ chung xem [phan-cong-the.md](phan-cong-the.md).

- **Thêm người thì chia theo module:** người thứ tư nhận Hóa đơn điện tử và Máy chủ; người thứ năm nhận Khách hàng và điểm.
- **Thẻ chạm tiền, tồn, điểm, quyền** phải có người khác rà trước khi gộp.
- **Việc bắc qua hai module** thì phiếu ghi rõ phần của ai. Người cung cấp ghi hợp đồng trước, người dùng làm sau.

## 4. Việc của chủ

Không phải thẻ viết mã, để riêng ở cột "Việc của chủ". Mỗi thẻ nêu thứ phải nộp; có rồi thì ghi vào bình luận.

| Mã | Tên thẻ | Chủ nộp gì | Hạn | Mở khóa |
|---|---|---|---|---|
| QĐ-02 | Kế toán gửi bảng thuế suất từng nhóm hàng năm 2027 | Bảng gồm nhóm hàng và thuế suất, kế toán xác nhận | 17/01/2027 | KHO-14, HD-02 |
| QĐ-01 | Kế toán xác nhận loại hóa đơn công ty đang đăng ký | Một trong hai câu: "hóa đơn từ máy tính tiền", hoặc "đã đăng ký hóa đơn có mã hay không có mã" | 24/01/2027 | HD-02 |
| QĐ-10 | Mua một máy in hóa đơn 80 mm và két để thử | Máy in nhiệt 80 mm có cổng mạng, một két cắm vào máy in | 24/01/2027 | QUAY-05 bước 4, 5 |
| QĐ-13 | Chọn tài khoản công ty nhận tiền QR | Báo đã chọn tài khoản nào (chủ tự nhập số vào trang Cài đặt, không cần ghi lên thẻ). Hỏi thêm ngân hàng: có báo tiền vào bằng thư hoặc bằng kết nối phần mềm cho tài khoản công ty không | 21/02/2027 | QUAY-15 (chạy thật), QUAY-16 bước 5 |
| QĐ-14 | Hỏi kế toán đường gửi hóa đơn lên cơ quan thuế | Câu trả lời: công ty có theo mô hình công ty mẹ – con không. Có thì hỏi thủ tục xin nối thẳng; không thì ký hợp đồng với một bên truyền | 21/02/2027 | HD-01 bước 2, 3 |
| QĐ-15 | Chỉ định cửa hàng chạy thử đầu tiên | Tên cửa hàng và người quản lý phụ trách | 07/03/2027 | VH-07 |
| QĐ-17 | Thuê máy chủ, tên miền và nơi sao lưu | Ba thứ đã thuê; máy chủ và nơi sao lưu ở hai nơi khác nhau | 07/03/2027 | VH-01, VH-02 |
| QĐ-16 | Gửi danh sách công ty, chuỗi, cửa hàng, kho | Bảng: mã, tên, loại, thuộc đơn vị nào, điện thoại, địa chỉ, tọa độ | 07/03/2027 | VH-03 |

QĐ-03 (giá nhập ghi chưa thuế) đã chốt, còn chờ kế toán xác nhận.

## 5. Phiếu theo module

## ADMIN · Dashboard

**Dùng để:** mở `/admin` là biết đang bán được bao nhiêu và việc gì đang chờ mình.

**Ai dùng:** chủ, kế toán, quản lý. Thu ngân và thủ kho thấy bảng rút gọn, không có số tiền.

**Các phần trong module**

1. **Ô số liệu** · Đã có. Doanh thu, lãi gộp, số đơn bán, đơn trực tuyến đang chờ, giá trị tồn kho; lọc theo kỳ và theo đơn vị. Thẻ: BC-11
2. **Bảng chi tiết** · Đã có. Doanh thu theo chuỗi, 10 hàng bán chạy, hàng hết và sắp hết, cửa hàng chưa kiểm kê. Thẻ: BC-11, KHO-12
3. **Ô "Chờ duyệt"** · Cần làm. Hiện số phiếu đang chờ người đang xem duyệt; bấm vào mở đúng danh sách đó. Thẻ: BC-05
4. **Lãi gộp thật** · Cần làm. Tách thuế ra khỏi giá bán trước khi trừ giá vốn; hiện nay số lãi đang cao hơn thật. Thẻ: BC-06
5. **Biểu đồ doanh thu theo ngày** · Cần làm. Mỗi ngày một cột, kèm phần trăm tăng giảm so với kỳ trước. Thẻ: BC-04
6. **Số liệu quầy** · Cần làm sau khi có đổi trả. Doanh thu gồm cả đơn quầy và đơn trên trang web, đã trừ hàng trả. Thẻ: QUAY-14

**Không thuộc module này:** doanh số từng nhân viên, chỉ tiêu, hoa hồng (module ADMIN · Doanh số và hoa hồng).

**Ranh giới mã:** `BangTongQuan` quyết định ai thấy khối nào, `BaoCaoBanHang` là nơi duy nhất tính doanh thu, khối hiển thị ở `app/Filament/Widgets`. Module này chỉ đọc đơn hàng và kho, không ghi.

**Người giữ:** Con 1

### BC-05 · Thêm ô "Chờ duyệt" vào bảng tổng quan (1)

**Nhiệm vụ:** người duyệt thấy số phiếu đang chờ và bấm vào là tới danh sách.
**Phân hệ:** BC · **Chờ:** không có
**Làm:** thêm khối `cho_duyet` vào `BangTongQuan::khoi` cho người có `QuyTacDuyet::QUYEN`; ô số liệu lấy `ChoDuyet::dem`, liên kết `PhieuChoDuyet::getUrl()`.
**Được sửa:** `BangTongQuan`, `SoLieuTongQuan`, `TongQuanTest` · **Chỉ gọi:** `ChoDuyet`
**Không làm:** duyệt ngay trên bảng tổng quan.
**Xong khi:** số trên ô bằng số dòng ở trang Chờ duyệt; thu ngân không thấy ô này.

### BC-06 · Tách thuế khỏi lãi gộp (2)

**Nhiệm vụ:** lãi gộp là số thật, cùng cơ sở chưa thuế với giá vốn.
**Phân hệ:** BC · **Chờ:** không có · **Đã chốt:** giá nhập chưa thuế (QĐ-03, kế toán chưa xác nhận)
**Làm:** một hàm trong `BaoCaoBanHang` tính doanh thu chưa thuế từng dòng theo `thue_suat` lưu ở `chi_tiet_don_hang`; mã `KCT`, `KKKNT` là 0%; giảm giá và tiền trừ điểm của đơn chia theo tỷ lệ dòng. Bỏ chữ "chưa tách thuế GTGT" ở `SoLieuTongQuan` và mục 10 của `nghiep-vu.md`.
**Được sửa:** `BaoCaoBanHang`, `SoLieuTongQuan`, `nghiep-vu.md` · **Chỉ gọi:** không có
**Không làm:** đổi ô "Doanh thu" (vẫn gồm thuế, trùng với xếp hạng), báo cáo thuế.
**Xong khi:** bán 1.100.000đ thuế 10%, giá vốn 700.000đ thì lãi gộp 300.000đ; đơn trả làm giảm đúng phần của nó. Kế toán đối chiếu một tuần số liệu là việc nghiệm thu của chủ.

### BC-04 · Vẽ doanh thu theo ngày và so với kỳ trước (3)

**Nhiệm vụ:** chủ và quản lý thấy doanh thu lên xuống từng ngày và so với kỳ liền trước.
**Phân hệ:** BC · **Chờ:** BC-06† (hai thẻ sửa cùng tệp)
**Làm:** `BaoCaoBanHang::theoNgay` trả doanh thu từng ngày theo giờ Việt Nam, đủ cả ngày bằng 0; hàm lấy kỳ liền trước cùng độ dài. Khối biểu đồ của Filament, chỉ hiện cho người thấy `doanh_thu`; ô doanh thu ghi thêm % so kỳ trước.
**Được sửa:** `BaoCaoBanHang`, `SoLieuTongQuan`, `BangTongQuan`, khối biểu đồ (mới) · **Chỉ gọi:** không có
**Không làm:** thư viện biểu đồ mới, biểu đồ theo giờ.
**Xong khi:** đơn lúc 23:59 và 00:01 giờ Việt Nam nằm ở hai ngày khác nhau; tổng các cột bằng ô doanh thu; kỳ trước bằng 0 thì không chia cho 0. Đạt trên cả SQLite và MariaDB.

### QUAY-14 · Kiểm số liệu quầy trong báo cáo (2)

**Nhiệm vụ:** bảng tổng quan và xếp hạng gồm cả đơn quầy, đã trừ hàng trả, hai nơi cùng một số.
**Phân hệ:** BC · **Chờ:** QUAY-10
**Có sẵn:** `BaoCaoBanHang::donHoanThanh` không lọc theo kênh nên đơn quầy tự vào. Việc chính là chứng minh số đúng và sửa chỗ lệch.
**Làm:** một kiểm thử dựng trọn một ngày: 2 đơn quầy, 1 đơn trực tuyến, 1 đơn trả, 1 đơn hủy; so doanh thu, lãi gộp, số đơn, hàng bán chạy ở cả hai màn hình.
**Được sửa:** kiểm thử; `BaoCaoBanHang` và các khối số liệu nếu lệch · **Chỉ gọi:** không có
**Không làm:** thêm biểu đồ, thêm bộ lọc theo kênh.
**Xong khi:** hai màn hình ra cùng một doanh thu và bằng số tính tay ghi trong kiểm thử.

## ADMIN · Bán tại quầy

**Dùng để:** thu ngân bán hàng trên máy tính bảng, từ mở ca tới chốt két.

**Ai dùng:** thu ngân; quản lý xem lại giảm giá, hủy đơn qua chuông báo.

**Các phần trong module**

1. **Ca làm** (`/admin/ca-lam`) · Đã có mở và đóng ca. Chưa mở ca thì không bán được. Thẻ: QUAY-01
2. **Màn hình bán** (`/admin/ban-hang`) · Đã có, chờ thử máy quét thật. Quét mã, tìm theo tên, sửa số lượng, thấy tổng tiền. Thẻ: QUAY-02
3. **Thu tiền** · Cần làm. Nhập tiền khách đưa, tính tiền thối, lưu đơn, trừ tồn, ghi bảo hành; bấm hai lần chỉ ra một đơn. Trả được nhiều cách trên một đơn. Thẻ: QUAY-03, QUAY-09
4. **Quyền bán hàng** · Cần làm. Quyền riêng cho bán tại quầy, tách khỏi quyền xử lý đơn trên trang web. Thẻ: QUAY-04
5. **Duyệt bằng mã PIN** · Đã bỏ (chủ chốt 25/12/2026). Thẻ: QUAY-06
6. **Giảm giá** · Cần làm. Tới 10% thu ngân tự giảm, hơn thì phải ghi lý do và quản lý được báo. Thẻ: QUAY-07
7. **Hủy đơn** · Cần làm. Chỉ khi ca còn mở, cần lý do và quản lý được báo; hàng về kho, tiền ra khỏi két. Thẻ: QUAY-08
8. **Đổi và trả hàng** · Cần làm. Trong 7 ngày, tại cửa hàng đã bán, không trả quá số đã mua. Thẻ: QUAY-10
9. **In hóa đơn, mở két** · Cần làm. Tự dựng mẫu 80 mm và in thẳng từ trình duyệt. Thẻ: QUAY-05
10. **Chốt két** · Cần làm. Đếm tiền, so với số dự kiến, quản lý xác nhận ca; nhận tiền thu hộ của người giao. Thẻ: QUAY-12, QUAY-13
11. **Tra cứu hóa đơn và bảo hành** (`/admin/tra-cuu-hoa-don`) · Đã có. Thẻ: QUAY-11

**Không thuộc module này:** sinh mã QR (CHUNG · Thanh toán QR), tính điểm (ADMIN · Khách hàng và điểm), hóa đơn gửi cơ quan thuế (CHUNG · Hóa đơn điện tử).

**Ranh giới mã:** `CaLamViec`, `HangTaiQuay`, `BanTaiQuay` (mới), màn hình `BanHang`. Muốn trừ tồn thì gọi phần dùng chung của module ADMIN · Đơn hàng, không tự sửa kho.

**Người giữ:** Con 2

### QUAY-03 · Thu tiền mặt và lưu đơn tại quầy (5)

**Nhiệm vụ:** thu ngân bấm "Thu tiền" trên giỏ đang có, nhập tiền khách đưa, và đơn hoàn thành ngay.
**Phân hệ:** QUAY, ghi đơn qua DON · **Chờ:** NM-08† · **Đã chốt:** người bán có thể khác người thu, mặc định là người lập đơn (QĐ-08); không bán khi thiếu tồn (QĐ-09)
**Làm:**
1. Máy chủ: `App\Actions\BanTaiQuay::hoanThanh(User $thuNgan, array $duLieu): DonHang`, tất cả trong một giao dịch cơ sở dữ liệu.
   - Nhận: giỏ `[bien_the_id => so_luong]`, tổng tiền thu ngân đang thấy, tiền khách đưa, người bán, số điện thoại và tên khách, sê-ri từng máy.
   - Thứ tự: `CaLamViec::caDeBan` → đọc lại giá bằng `HangTaiQuay::gio` → ghi `don_hang` (`kenh` = `tai_quay`, `trang_thai` = `hoan_thanh`) → ghi dòng đơn → trừ tồn → ghi `thanh_toan` gắn ca → ghi hạn bảo hành.
   - Hàng có bảo hành: mỗi máy một dòng, bắt buộc sê-ri và số điện thoại.
   - Từ chối khi: chưa mở ca, thiếu tồn, giá đã đổi so với tổng đang thấy, tiền đưa ít hơn tổng, người bán không có phân công ở cửa hàng.
2. Giao diện: hộp "Thu tiền" dưới tổng tiền ở `BanHang`: ô sê-ri, số điện thoại, người bán, tiền khách đưa, tiền thối. Xong thì xóa giỏ, hiện mã đơn. Đặt trong trait và tệp giao diện riêng, vì QUAY-07, 09, 15 và KH-03 sẽ gắn thêm vào đây.

**Được sửa:** `BanTaiQuay` (mới), `BanHang`, `ban-hang.blade.php`, `api-contract.md` · **Chỉ gọi:** `CaLamViec`, `HangTaiQuay`, phần dùng chung của NM-08
**Không làm:** giảm giá, trả nhiều cách, in hóa đơn, tích điểm.
**Xong khi:**
- Bán 2 áo và 1 máy có bảo hành: đơn có 2 dòng, tồn giảm đúng, tồn bằng tổng sổ kho, tiền nằm trong ca đang mở.
- Bấm "Thu tiền" hai lần chỉ ra một đơn. Hai máy cùng bán cái cuối cùng thì một máy bị từ chối, giỏ còn nguyên.
- Bán 5 đơn liên tiếp ở bề rộng 768 điểm ảnh không phải tải lại trang.

### QUAY-04 · Tách quyền bán tại quầy khỏi quyền xử lý đơn trực tuyến (2)

**Nhiệm vụ:** chủ cấp hoặc gỡ quyền bán tại quầy mà không ảnh hưởng quyền xử lý đơn trực tuyến.
**Phân hệ:** QUAY · **Chờ:** QUAY-03
**Làm:**
1. Thêm quyền `BanTaiQuay:DonHang` vào `custom_permissions` của `config/filament-shield.php` và vào `RoleSeeder` cho Thu ngân, Quản lý.
2. Đổi hằng `CaLamViec::QUYEN` sang quyền mới. Mọi màn hình quầy đã dùng hằng này nên không sửa từng trang.

**Được sửa:** `CaLamViec` (một hằng), `RoleSeeder`, `config/filament-shield.php`, kiểm thử quầy · **Chỉ gọi:** không có
**Không làm:** quyền giảm giá, quyền hủy (dùng quyền duyệt chung).
**Xong khi:** người chỉ có quyền đơn trực tuyến mở thẳng `/admin/ban-hang` thì bị chặn; thu ngân mẫu vẫn bán được; quản lý vẫn bổ nhiệm được thu ngân. Báo cáo nhắc chạy lại `RoleSeeder` trên cơ sở dữ liệu chung.

### QUAY-06 · Mã PIN duyệt tại máy (3, đã bỏ)

Chủ bỏ mã PIN ngày 25/12/2026 vì làm chậm việc bán hàng. Mục 1, 3, 4 đã gỡ khỏi mã, mục 2 không làm. Cách thay: thu ngân làm luôn kèm lý do, quản lý được báo (QUAY-07, QUAY-08).

### QUAY-07 · Thêm giảm giá trên đơn (2)

**Nhiệm vụ:** thu ngân giảm theo % hoặc số tiền; vượt ngưỡng thì phải ghi lý do và quản lý được báo.
**Phân hệ:** QUAY · **Chờ:** QUAY-03 · **Đã chốt:** không duyệt trước, không mã PIN (chủ, 25/12/2026)
**Làm:**
1. Máy chủ: `BanTaiQuay::hoanThanh` nhận thêm giảm giá và lý do. Ngưỡng đọc từ `BusinessSettings::discount_approval_percent`. Ghi `tien_giam_gia` và lý do; `don_hang` chưa có cột lý do giảm giá nên phải thêm. Vượt ngưỡng thì gửi chuông cho người có quyền duyệt ở cửa hàng đó, trừ người bán, không có ai thì báo chủ, như chuông phiếu kho.
2. Giao diện: ô giảm giá trong hộp thu tiền, hiện tổng sau giảm; vượt ngưỡng thì hiện ô lý do bắt buộc.

**Được sửa:** `BanTaiQuay`, trait thu tiền, thêm cột lý do cho `don_hang` · **Chỉ gọi:** `QuyTacDuyet`, `BusinessSettings`
**Không làm:** giảm giá từng dòng, mã khuyến mãi.
**Xong khi:** giảm đúng 10% không cần lý do; hơn 10% một đồng thì cần, và quản lý nhận một chuông; giảm quá tổng đơn bị từ chối; gửi chuông lỗi thì đơn vẫn lưu.

### QUAY-08 · Cho hủy đơn đã thu tiền trong ca (3)

**Nhiệm vụ:** thu ngân tự hủy một đơn vừa bán sai khi ca còn mở, có ghi lý do; hàng về kho, tiền ra khỏi két, quản lý được báo.
**Phân hệ:** QUAY, DON · **Chờ:** QUAY-03, NM-08† · **Đã chốt:** không duyệt trước, không mã PIN (chủ, 25/12/2026); chỉ khi ca còn mở, ca đã đóng thì dùng trả hàng (QĐ-11)
**Làm:**
1. Máy chủ: `App\Actions\HuyDonTaiQuay::huy(User $thuNgan, int $don, string $lyDo): void`. Khóa đơn và ca, cộng lại tồn theo giá vốn đã xuất, ghi `thanh_toan` âm vào ca, đổi `trang_thai` = `da_huy`, lưu `nguoi_huy_id`, `ly_do_huy`, `huy_luc`. Hủy xong thì gửi chuông như QUAY-07.
2. Giao diện: danh sách đơn của ca đang mở, nút "Hủy đơn" mở hộp lý do.

**Được sửa:** `HuyDonTaiQuay` (mới), trang danh sách đơn trong ca (mới) · **Chỉ gọi:** `QuyTacDuyet`, `CaLamViec`, phần cộng lại tồn của NM-08
**Không làm:** hủy đơn của ca đã đóng, hủy một phần đơn.
**Xong khi:** hủy xong tồn và tiền trong ca trở về như trước khi bán; thiếu lý do hoặc hủy lần hai bị từ chối; quản lý nhận một chuông có lý do; đơn ở ca đã đóng bị từ chối và câu báo chỉ sang trả hàng.

### QUAY-09 · Cho trả một đơn bằng nhiều cách (3)

**Nhiệm vụ:** khách trả một phần tiền mặt, phần còn lại bằng thẻ, ví hoặc chuyển khoản.
**Phân hệ:** QUAY · **Chờ:** QUAY-03
**Làm:**
1. Máy chủ: `BanTaiQuay::hoanThanh` nhận danh sách `[hinh_thuc, so_tien]` thay cho một khoản tiền mặt. Mỗi khoản là một dòng `thanh_toan` gắn ca. Tổng phải bằng số phải trả; chỉ tiền mặt được đưa dư và có tiền thối.
2. Giao diện: thêm, bớt dòng thanh toán; luôn hiện "còn thiếu".

**Được sửa:** `BanTaiQuay`, trait thu tiền · **Chỉ gọi:** không có
**Không làm:** mã QR và tự báo nhận tiền (QUAY-15, 16). Chuyển khoản và thẻ do thu ngân tự xác nhận.
**Xong khi:** đơn 500.000đ trả 200.000đ tiền mặt và 300.000đ thẻ thì két chỉ tăng 200.000đ; tổng lệch 1đ bị từ chối.

### QUAY-05 · In hóa đơn từ trình duyệt và mở két (5)

**Nhiệm vụ:** bán xong thì in được hóa đơn khổ 80 mm ngay từ trình duyệt; trả tiền mặt thì két mở.
**Phân hệ:** QUAY · **Chờ:** QUAY-03. Bước 1, 2, 3 viết được ngay, không cần máy in; bước 4, 5 cần máy in thật (QĐ-10)
**Làm:**
1. Tự dựng mẫu hóa đơn 80 mm bằng HTML: cửa hàng, dòng hàng, thuế, giảm giá, tổng, cách trả, tiền thối, mã vạch mã đơn (`picqer/php-barcode-generator`, đã cài và đang dùng cho in tem).
2. In bằng lệnh in của trình duyệt trong khung ẩn, theo cách trang `InTem` đang làm.
3. Nút "In lại" ở đơn vừa bán và ở trang tra cứu hóa đơn.
4. In thử từ iPad và Android tới máy in mẫu, chỉnh lề và cỡ chữ.
5. Mở két: gửi lệnh qua mạng nội bộ tới máy in có cắm két. Trang chạy HTTPS có thể bị trình duyệt chặn gọi thiết bị trong mạng, nên thử việc này trước tiên khi có máy; không được thì báo chủ.

**Được sửa:** phần in (mới), trait thu tiền, `TraCuuBaoHanh` · **Chỉ gọi:** `TraCuuHoaDon`
**Không làm:** hóa đơn điện tử, in qua USB hay Bluetooth, cài phần mềm in của hãng.
**Xong khi:**
- In ra tệp PDF đúng khổ 80 mm, đơn 1 dòng và đơn 30 dòng đều không mất chữ.
- In được từ cả iPad và Android; quét mã trên giấy ra đúng đơn.
- Rút dây máy in thì đơn vẫn lưu và in lại được.

### QUAY-10 · Làm đổi và trả hàng (5)

**Nhiệm vụ:** thu ngân tìm đơn cũ, chọn món trả, hệ thống tính tiền hoàn, cộng lại tồn.
**Phân hệ:** QUAY, DON · **Chờ:** QUAY-03, QUAY-07, NM-08† · **Đã chốt:** trong 7 ngày, tại cửa hàng đã bán, hoàn từ ca đang mở (QĐ-12)
**Làm:**
1. Máy chủ: `App\Actions\TraHang::tra(User $thuNgan, int $donGoc, array $dong, string $lyDo): DonHang`.
   - Đơn trả là đơn có `don_goc_id`, `tong_tien` âm; dòng trả có `so_luong` âm và `dong_goc_id`. `TraCuuHoaDon` và báo cáo đang đọc đúng quy ước này, không đổi.
   - Số được trả = đã mua trừ đã trả. Đơn có giảm giá thì chia giảm giá theo tỷ lệ; lần trả cuối nhận phần lẻ để tổng hoàn bằng đúng số đã thu.
2. Giao diện: tìm đơn bằng mã hoặc số điện thoại, chọn dòng và số lượng, xem tiền hoàn, xác nhận. Đổi hàng: xong đơn trả thì mở giỏ mới.

**Được sửa:** `TraHang` (mới), trang trả hàng (mới) · **Chỉ gọi:** `TraCuuHoaDon`, `CaLamViec`, phần cộng lại tồn của NM-08
**Không làm:** trả hàng cho đơn trực tuyến, trừ điểm (KH-05), hóa đơn điều chỉnh (HD-03).
**Xong khi:** mua 3 trả 2 rồi trả thêm 2 thì lần sau bị từ chối; đơn giảm 10% trả hết thì hoàn đúng số đã thu; ngày thứ 8 bị từ chối; cửa hàng khác bị từ chối.

### QUAY-12 · Đếm két khi đóng ca và quản lý xác nhận (3)

**Nhiệm vụ:** thu ngân đếm tiền, hệ thống tính chênh lệch, quản lý xác nhận ca.
**Phân hệ:** QUAY · **Chờ:** QUAY-08, QUAY-10 · **Đã chốt:** không lấy tiền két trả nhà cung cấp (QĐ-05) · **Đề xuất, chủ duyệt ở bước thiết kế:** ca quên đóng thì quản lý đóng hộ và ghi lý do
**Làm:**
1. Máy chủ: `CaLamViec::dong` nhận thêm số tiền đếm được và ghi chú; tính `tien_mat_du_kien` = đầu ca + mọi khoản tiền mặt và thu hộ đã gắn ca (khoản hoàn là số âm). Thêm `CaLamViec::xacNhan(User $quanLy, int $ca)`; người của ca không tự xác nhận.
2. Giao diện: bước đếm két ở `CaLamCuaToi`; trang danh sách ca chờ xác nhận cho quản lý.

**Được sửa:** `CaLamViec`, `CaLamCuaToi`, trang danh sách ca (mới) · **Chỉ gọi:** `QuyTacDuyet`
**Không làm:** sửa số sau khi đã xác nhận, tính lương.
**Xong khi:** đầu ca 1 triệu, thu 3 triệu, đếm 3,95 triệu thì hiện thiếu 50.000đ và chờ xác nhận; ca có một đơn hủy và một đơn trả vẫn ra đúng số dự kiến.

### QUAY-13 · Nhận tiền thu hộ chưa có ca vào ca (3)

**Nhiệm vụ:** tiền người giao mang về luôn nằm trong một ca, kể cả khi lúc giao họ chưa mở ca.
**Phân hệ:** QUAY · **Chờ:** QUAY-12
**Có sẵn:** `XuLyDonHang::hoanThanh` đã gắn tiền thu hộ vào ca đang mở của người giao; chưa mở ca thì `ca_lam_id` để trống.
**Làm:**
1. Máy chủ: liệt kê khoản `thu_ho` đã thu mà `ca_lam_id` trống tại cửa hàng; hàm nhận một khoản vào ca đang mở, chỉ một lần.
2. Giao diện: khối "Tiền thu hộ chưa vào ca" ở trang ca làm, nút "Nhận vào ca".

**Được sửa:** `CaLamViec`, `CaLamCuaToi` · **Chỉ gọi:** không có
**Không làm:** đổi luồng giao hàng.
**Xong khi:** hai người cùng nhận một khoản thì một người được; người giao có ca đang mở thì khoản đó không hiện trong danh sách.

## ADMIN · Đơn hàng

**Dùng để:** cửa hàng nhận, giao, chuyển, hủy đơn khách đặt trên trang web; giữ phần lõi của mọi đơn hàng.

**Ai dùng:** thu ngân, quản lý cửa hàng.

**Các phần trong module**

1. **Danh sách đơn trực tuyến** (`/admin/don-hang`) · Đã có. Lọc theo Chờ xác nhận, Đang giao, Đã kết thúc; chuông báo khi có đơn mới.
2. **Xử lý một đơn** · Đã có. Xác nhận, chọn người giao, trừ tồn, đã giao và đã thu tiền, giao không thành, hủy.
3. **Chuyển đơn sang cửa hàng khác** · Đã có. Thẻ: WEB-04
4. **Lõi đơn hàng dùng chung** · Cần làm trước phần thu tiền ở quầy. Trừ tồn, cộng lại tồn, ghi bảo hành, tạo khách nằm ở một chỗ cho cả quầy và trang web. Thẻ: NM-08
5. **Thư báo đơn cho khách và cửa hàng** · Đã có. Thư khi đã đặt, đang giao, đã giao, đã hủy; nhắc cửa hàng khi đơn chờ lâu. Thẻ: WEB-06
6. **Đổi người bán của đơn** · Cần làm. Chỉ quản lý đổi được, có ghi lại ai đổi. Thẻ: BC-03

**Không thuộc module này:** bước khách đặt hàng (WEB · Mua hàng), bán tại quầy (ADMIN · Bán tại quầy).

**Ranh giới mã:** bảng `don_hang`, `chi_tiet_don_hang`, `thanh_toan`; lớp `XuLyDonHang`, `TraCuuHoaDon`; màn hình `DonHang`. Khi đơn xong hoặc bị hủy thì phát sự kiện, module điểm, hoa hồng, hóa đơn tự nghe.

**Người giữ:** Con 2

### NM-08 · Tách phần đơn hàng dùng chung khỏi xử lý đơn trực tuyến (3)

**Nhiệm vụ:** quầy và trang web dùng chung một cách trừ tồn, cộng lại tồn, ghi bảo hành và tạo khách.
**Phân hệ:** DON, KH · **Chờ:** không có · **Các thẻ đang chờ thẻ này:** QUAY-03, 08, 10
**Làm:**
1. Chuyển `truTon`, `nhapLai`, `ghiBaoHanh` từ hàm riêng của `XuLyDonHang` sang một lớp của DON; `XuLyDonHang` gọi lại.
2. Thêm hàm tìm hoặc tạo khách theo số điện thoại ở KH; `DatHang` dùng. `XacMinhSoDienThoai` giữ phần liên kết tài khoản, chỉ dùng chung phần tạo.

**Được sửa:** `XuLyDonHang`, `DatHang`, `XacMinhSoDienThoai`, hai lớp mới, `phan-he.md` · **Chỉ gọi:** `GhiKho`
**Không làm:** đổi hành vi. Không thêm chức năng bán tại quầy.
**Xong khi:** `XuLyDonHangTest`, `DatHangTest`, `TaiKhoanKhachTest`, `GhiKhoCungLucTest` đạt mà **không sửa kiểm thử nào**.

### WEB-06 · Gửi thư báo tình trạng đơn (3)

**Nhiệm vụ:** khách nhận thư khi đơn đã đặt, đang giao, đã giao, đã hủy; cửa hàng được nhắc khi đơn chờ lâu.
**Phân hệ:** WEB · **Chờ:** không có để viết mã và xem thư thử trên máy phát triển; gửi thật cần máy chủ (VH-01)
**Làm:** bốn mẫu thư, gửi qua hàng đợi sau khi giao dịch xong; lệnh theo lịch nhắc cửa hàng khi đơn chờ quá mức đặt ở Cài đặt.
**Được sửa:** thư báo (mới), `XuLyDonHang`, `DatHang`, `routes/console.php`, trang Cài đặt · **Chỉ gọi:** không có
**Không làm:** thư quảng cáo.
**Xong khi:** máy chủ thư hỏng thì đơn vẫn xử lý bình thường; mỗi lần đổi trạng thái gửi đúng một thư.

### BC-03 · Cho quản lý đổi người bán của đơn đã xong (2)

**Nhiệm vụ:** sửa được đơn ghi nhầm người bán, có dấu vết.
**Phân hệ:** DON ghi, BC dùng · **Chờ:** BC-01
**Làm:** một hàm đổi `nguoi_ban_id`: người mới phải có phân công ở cửa hàng của đơn; ghi nhật ký ai đổi, từ ai sang ai. Nút ở trang chi tiết đơn, chỉ quản lý thấy.
**Được sửa:** hàm (mới), trang chi tiết đơn (báo người giữ ADMIN · Đơn hàng) · **Chỉ gọi:** `QuyTacDuyet`
**Không làm:** chia doanh số cho nhiều người.
**Xong khi:** thu ngân gọi thẳng bị từ chối; doanh số hai người đổi ngay; nhật ký đủ bốn thông tin.

## ADMIN · Hàng hóa

**Dùng để:** văn phòng tạo và quản lý sản phẩm; cửa hàng chọn hàng để bán.

**Ai dùng:** chủ, nhân viên văn phòng; quản lý cửa hàng chọn hàng và đặt mức tồn.

**Các phần trong module**

1. **Sản phẩm** (`/admin/san-pham`) · Đã có. Thêm, sửa, biến thể tạo từ thuộc tính, giá, thuế suất, bảo hành, mô tả có định dạng, SEO, đăng và hẹn giờ đăng.
2. **Nhóm hàng, Kho ảnh, Album ảnh** · Đã có.
3. **In tem mã vạch** · Đã có, chờ in ra giấy và quét thử. Thẻ: KHO-15
4. **Cửa hàng chọn hàng** (`/admin/chon-hang`) · Đã có. Thẻ: KHO-09
5. **Mức tồn tối thiểu** (`/admin/muc-ton`) · Đã có. Thẻ: KHO-10
6. **Nhập sản phẩm từ tệp Excel** · Cần làm. Tải mẫu, tải tệp lên, xem trước, báo lỗi từng dòng; sai một dòng thì không ghi dòng nào. Thẻ: KHO-14

**Không thuộc module này:** phiếu nhập hàng, số lượng tồn (ADMIN · Kho).

**Ranh giới mã:** bảng `san_pham`, `bien_the`, `nhom_hang`, `anh`, `album_anh`; màn hình `SanPham`, `NhomHang`, `Anh`, `AlbumAnh`, `ChonHang`, `MucTonToiThieu`.

**Người giữ:** Con 1

### KHO-14 · Nhập sản phẩm và tồn đầu kỳ từ tệp (5)

**Nhiệm vụ:** văn phòng tải lên một tệp, xem trước, và có đủ sản phẩm kèm tồn.
**Phân hệ:** SP ghi sản phẩm, KHO ghi tồn · **Chờ:** QĐ-02
**Làm:**
1. Đọc tài liệu nhập tệp của Filament, ghi kết luận dùng hay không vào thiết kế. Điều kiện để dùng: sai một dòng thì **không ghi dòng nào**. Không đạt thì đọc tệp bằng `openspout` đã có trong `vendor`.
2. Máy chủ: `App\Actions\NhapTuTep::doc` trả dòng hợp lệ và lỗi từng dòng, không ghi gì; `::ghi` ghi tất cả trong một giao dịch. Tồn đi qua `NhapTonDauKy`.
3. Mẫu tệp: nhóm hàng, tên, giá trị thuộc tính, mã hàng, mã vạch, giá bán, thuế suất, số tháng bảo hành, số lượng tồn, giá vốn chưa thuế.
4. Giao diện: tải mẫu, tải tệp lên, bảng xem trước có lỗi theo dòng, nút "Nhập" chỉ bật khi không còn lỗi.

**Được sửa:** `NhapTuTep` (mới), trang nhập (mới) · **Chỉ gọi:** `NhapTonDauKy`, quy tắc kiểm của `SanPhamForm`
**Không làm:** cập nhật sản phẩm đã có, nhập ảnh.
**Xong khi:** tệp 100 sản phẩm nhập đủ và tồn bằng tổng sổ kho; tệp có một dòng sai thì không thêm sản phẩm nào và chỉ đúng số dòng sai; nhập lại cùng tệp bị từ chối vì trùng mã hàng.

## ADMIN · Kho

**Dùng để:** biết chính xác từng cửa hàng, từng kho còn bao nhiêu hàng và vì sao số thay đổi.

**Ai dùng:** thủ kho lập phiếu, quản lý duyệt, kế toán theo dõi công nợ.

**Các phần trong module** (đã viết xong cả module, đang chờ chủ thử)

1. **Nhà cung cấp, công nợ, phiếu chi** · Đã có. Thẻ: KHO-01, KHO-04
2. **Phiếu nhập hàng** · Đã có. Nhập xong thì tăng tồn và tính lại giá vốn; vượt 20 triệu thì cần duyệt. Thẻ: KHO-02, KHO-03
3. **Chuyển kho** · Đã có. Thẻ: KHO-06
4. **Kiểm kê** · Đã có. Đếm, ghi chênh lệch, duyệt; nhắc cửa hàng lâu chưa kiểm kê. Thẻ: KHO-11, KHO-12
5. **Danh sách chờ duyệt** (`/admin/cho-duyet`) · Đã có. Thẻ: KHO-07
6. **Sổ kho và đối soát** · Đã có. Thẻ: KHO-08
7. **Còn hàng ở đâu** · Đã có. Thẻ: KHO-13
8. **Quyền kho theo vai trò** · Đã có. Thẻ: KHO-05

**Không thuộc module này:** tạo sản phẩm (ADMIN · Hàng hóa).

**Ranh giới mã:** `GhiKho` là nơi duy nhất được đổi số lượng và giá vốn. Module khác muốn trừ hoặc cộng tồn thì gọi `GhiKho`, không sửa thẳng bảng `ton_kho`.

**Người giữ:** Con 1

## ADMIN · Khách hàng và điểm

**Dùng để:** nhận ra khách quen bằng số điện thoại, tích điểm và xếp hạng.

**Ai dùng:** thu ngân, quản lý.

**Các phần trong module**

1. **Danh sách và hồ sơ khách** (`/admin/khach-hang`) · Đã có. Lịch sử mua, bảo hành. Thẻ: KH-01
2. **Tích điểm** · Đã có. Đơn hoàn thành thì tự cộng, 10.000đ được 1 điểm, mỗi đơn chỉ cộng một lần. Thẻ: KH-02
3. **Đổi điểm** · Cần làm. Trừ tiền ngay lúc trả tại quầy, 1 điểm bằng 100đ, không đổi quá số điểm có. Thẻ: KH-03
4. **Hạng Bạc, Vàng, Kim cương** · Cần làm. Tính từ số tiền mua trong 12 tháng gần nhất: 5, 20, 50 triệu. Thẻ: KH-04
5. **Thu hồi điểm** · Cần làm. Khi khách trả hàng hoặc đơn bị hủy. Thẻ: KH-05

**Không thuộc module này:** trang tài khoản khách tự xem (WEB · Tài khoản khách).

**Ranh giới mã:** bảng `khach_hang`, `lich_su_diem`; mô hình `KhachHang`, lớp `TichDiem`, `DoiDiem` (mới). Tự nghe sự kiện "đơn đã xong", màn hình bán hàng không phải tính điểm.

**Người giữ:** Con 3

### KH-02 · Tích điểm khi đơn hoàn thành (3)

**Nhiệm vụ:** đơn quầy hoặc đơn trực tuyến hoàn thành thì khách tự được cộng điểm.
**Phân hệ:** KH, nghe DON · **Chờ:** QUAY-03
**Làm:**
1. Tạo sự kiện `App\Modules\DonTrucTuyen\Events\DonHoanThanh` (mang mã đơn), phát trong giao dịch ở `BanTaiQuay::hoanThanh` và `XuLyDonHang::hoanThanh`. Hoa hồng (BC-08) và hóa đơn (HD-02) dùng lại sự kiện này.
2. `App\Modules\KhachHang\Actions\TichDiem` nghe sự kiện, ghi một dòng `lich_su_diem` lý do `tich_diem`. Mức đọc từ `BusinessSettings::loyalty_amount_per_point`, phần lẻ bỏ. Đơn không có khách thì bỏ qua.
3. Thêm ràng buộc không trùng (`don_hang_id`, `ly_do`) cho `lich_su_diem`. Sửa tệp tạo bảng nên phải báo chủ trước khi dựng lại cơ sở dữ liệu chung.
4. Lệnh cộng bù cho đơn đã hoàn thành trước đây, chạy lại không cộng thêm.

**Được sửa:** `TichDiem`, `DonHoanThanh` (mới), một dòng phát sự kiện ở hai lớp trên (báo người giữ ADMIN · Bán tại quầy trước khi sửa `BanTaiQuay`) · **Chỉ gọi:** `KhachHang::diem`
**Không làm:** đổi điểm, hạng, trừ điểm.
**Xong khi:** đơn 105.000đ được 10 điểm; hoàn thành hai lần chỉ cộng một lần; chạy lệnh bù hai lần ra cùng số điểm.

### KH-03 · Đổi điểm thành tiền tại quầy (3)

**Nhiệm vụ:** khách dùng điểm để trừ tiền ngay lúc trả.
**Phân hệ:** KH cấp hàm, QUAY gắn vào màn hình · **Chờ:** KH-02
**Làm:**
1. `App\Modules\KhachHang\Actions\DoiDiem::tru(int $khach, int $soDiem, int $don): int`, gọi trong giao dịch bán: khóa dòng khách, kiểm đủ điểm, ghi dòng âm lý do `doi_diem`, trả số tiền trừ theo `loyalty_point_value`. Ghi hợp đồng.
2. (Người giữ ADMIN · Bán tại quầy) Ô "dùng điểm" ở hộp thu tiền, lưu `tien_tru_diem`.

**Được sửa:** `DoiDiem` (mới); `BanTaiQuay`, trait thu tiền (người giữ ADMIN · Bán tại quầy) · **Chỉ gọi:** `BusinessSettings`
**Không làm:** đổi điểm trên trang web.
**Xong khi:** hai máy cùng đổi 50 điểm của khách có 60 điểm thì một máy bị từ chối; tiền trừ không vượt số phải trả.

### KH-04 · Hiện hạng thành viên (2)

**Nhiệm vụ:** khách và thu ngân thấy hạng Bạc, Vàng, Kim cương.
**Phân hệ:** KH · **Chờ:** KH-02 · **Đã chốt:** mốc 5, 20, 50 triệu, chỉnh ở Cài đặt (QĐ-18)
**Làm:**
1. `KhachHang::hang()`: tính từ đơn hoàn thành 12 tháng gần nhất, đã trừ hàng trả; không thêm cột.
2. Trang tài khoản: hạng, điểm, còn bao nhiêu tới hạng kế. Dùng hồ sơ `diem-thanh-vien-trang-tai-khoan` đang mở, không lập hồ sơ mới.
3. (Người giữ ADMIN · Bán tại quầy) Hiện hạng khi nhập số điện thoại ở hộp thu tiền.

**Được sửa:** `KhachHang`, `pages/tai-khoan`; trait thu tiền (người giữ ADMIN · Bán tại quầy) · **Chỉ gọi:** `BusinessSettings`
**Không làm:** ưu đãi theo hạng.
**Xong khi:** chi đúng 5.000.000đ là Bạc, thiếu 1đ thì chưa; đơn quá 12 tháng không còn tính.

### KH-05 · Thu hồi điểm khi trả hàng hoặc hủy đơn (2)

**Nhiệm vụ:** trả hàng thì điểm đã tích bị trừ, điểm đã đổi được trả lại theo phần hàng trả.
**Phân hệ:** KH, nghe DON · **Chờ:** KH-02, KH-03†, QUAY-08†, QUAY-10
**Làm:** `TichDiem` xử lý thêm đơn trả (đơn có `don_goc_id`), ghi dòng lý do `tra_hang`. Đơn đã thu tiền mà bị hủy (QUAY-08) cũng thu hồi†: thẻ cũ chưa nói tới trường hợp này. Cần thêm sự kiện `DonDaHuy`.
**Được sửa:** `TichDiem`, sự kiện (mới), một dòng phát ở `HuyDonTaiQuay` · **Chỉ gọi:** không có
**Không làm:** sửa điểm bằng tay.
**Xong khi:** tích 50, dùng 20, trả hàng trừ 10 thì còn 20; hủy đơn thì điểm về đúng như trước khi mua; điểm âm được phép và hiện rõ.

## ADMIN · Nhân viên và hệ thống

**Dùng để:** chủ dựng cây công ty, tạo tài khoản, phân quyền và đặt các con số vận hành.

**Ai dùng:** chủ; quản lý trong phạm vi của mình.

**Các phần trong module**

1. **Cơ cấu tổ chức** (`/admin/org-units`) · Đã có. Công ty, chuỗi, vùng, tỉnh, cửa hàng, kho.
2. **Nhân viên và phân công** (`/admin/staff`) · Đã có. Một người làm được nhiều nơi, mỗi nơi một vai trò. Thẻ: NM-05
3. **Vai trò và quyền** · Đã có, chỉ chủ sửa được.
4. **Quy tắc duyệt dùng chung** · Đã có. Thẻ: NM-07
5. **Cài đặt vận hành** · Đã có. Ngưỡng giảm giá, hạn mức nhập hàng, mức điểm, mốc hạng, công tắc đặt hàng.
6. **Giám sát truy cập** · Cần làm, thiết kế chưa duyệt. Xem lượt truy cập, trang lỗi, trang chậm; chặn một địa chỉ IP có thời hạn. Thẻ: VH-11

**Không thuộc module này:** quyền riêng của từng module do module đó thêm vào, ví dụ quyền bán tại quầy.

**Ranh giới mã:** `OrgUnit`, `StaffAssignment`, `Role`, `QuyTacDuyet`, `BusinessSettings`; tệp `RoleSeeder` và `config/filament-shield.php`. Người giữ module này giữ hai tệp đó, người khác chỉ thêm dòng của mình.

**Người giữ:** Con 1

### VH-11 · Làm trang giám sát truy cập (5)

**Nhiệm vụ:** chủ thấy lúc nào nhiều lượt truy cập, trang nào lỗi hoặc chậm, và chặn được một địa chỉ IP trong một thời gian.
**Phân hệ:** VH, màn hình ở mục Hệ thống · **Chờ:** chủ duyệt thiết kế ở hồ sơ `giam-sat-truy-cap`. Điểm công tạm tính
**Làm:**
1. Ghi lại lượt truy cập, thời gian phản hồi, lỗi; tự dọn dữ liệu cũ theo lịch.
2. Trang Hệ thống › Giám sát truy cập: biểu đồ, danh sách trang lỗi, trang chậm, địa chỉ IP.
3. Chặn một IP có thời hạn, gỡ sớm, xem lịch sử chặn.

**Được sửa:** lớp kiểm tra yêu cầu, bảng và trang (đều mới) · **Chỉ gọi:** không có
**Không làm:** tự động chặn, gửi cảnh báo ra ngoài, theo dõi tệp ảnh và kiểu dáng do máy chủ web trả thẳng.
**Xong khi:** chủ tìm được trang lỗi, chặn đúng một IP, thấy lượt bị từ chối, gỡ được; nhân viên mở thẳng đường dẫn thì bị chặn.

## ADMIN · Bài viết và bình luận

**Dùng để:** văn phòng viết tin, viết trang tĩnh và duyệt ý kiến của khách trước khi hiện lên trang web.

**Ai dùng:** chủ, nhân viên nội dung.

**Các phần trong module**

1. **Soạn bài viết, trang tĩnh** (`/admin/bai-viet`) · Đã có. Nháp, hẹn giờ, thùng rác, ảnh từ kho ảnh. Thẻ: ND-01
2. **Chuyên mục** · Đã có. Thẻ: ND-02
3. **Duyệt đánh giá sản phẩm** · Đã có phần máy chủ. Còn màn hình duyệt và biểu mẫu khách gửi. Thẻ: ND-06
4. **Duyệt bình luận dưới tin** · Cần làm. Dùng lại cách gửi và duyệt của đánh giá. Thẻ: ND-07
5. **Soạn bài kiểu WordPress** · Đã có, chờ chủ nghiệm thu. Kéo thả khối, hộp SEO, xem trước bản nháp. Thẻ: ND-08

**Không thuộc module này:** trang tin khách đọc (WEB · Tin tức và chính sách).

**Ranh giới mã:** bảng `bai_viet`, `chuyen_muc`, `danh_gia`, `binh_luan`; lớp `KiemDuyetNoiDung`, `GuiDanhGia`, `ChanGuiRac`; màn hình `BaiViet`, `ChuyenMuc`, `DanhGia` (mới).

**Người giữ:** Con 3

### ND-06 · Làm biểu mẫu gửi và màn hình duyệt đánh giá (5, còn mục 1 giao diện và mục 2)

**Nhiệm vụ:** khách gửi 1–5 sao ở trang sản phẩm; văn phòng duyệt và trả lời.
**Phân hệ:** ND · **Chờ:** không có. Phần máy chủ đã xong, hợp đồng ở `api-contract.md` mục ND-06
**Làm:**
1. Trang sản phẩm: biểu mẫu sao, nội dung, họ tên và email cho khách vãng lai, ô bẫy ẩn. Ghi rõ "Tên của bạn sẽ hiện trên trang web, email thì không."
2. Quản trị: `DanhGiaResource`: danh sách, lọc theo trạng thái, nút Duyệt, Từ chối, Trả lời. Chuyển bốn quyền `DanhGia` từ `custom_permissions` sang `resources.manage`.

**Được sửa:** `pages/san-pham`, `DanhGiaResource` (mới), `config/filament-shield.php` · **Chỉ gọi:** `GuiDanhGia`, `KiemDuyetNoiDung`
**Không làm:** ảnh trong đánh giá, sửa đánh giá đã gửi, đổi quy tắc ở máy chủ.
**Xong khi:** gửi xong chưa hiện, duyệt xong mới hiện và điểm trung bình đổi; tìm email trong mã nguồn trang không thấy; dùng được ở 375 điểm ảnh.

### ND-07 · Cho bình luận dưới tin tức (2)

**Nhiệm vụ:** khách bình luận dưới tin; văn phòng duyệt ở cùng chỗ với đánh giá.
**Phân hệ:** ND · **Chờ:** ND-06
**Làm:**
1. Máy chủ: mô hình `BinhLuan` cho bảng `binh_luan` đã có, hàm gửi bình luận, quyền; duyệt bằng `KiemDuyetNoiDung`, chặn gửi rác bằng `ChanGuiRac`.
2. Giao diện: biểu mẫu và danh sách dưới bài; thêm bình luận vào màn hình duyệt của ND-06.

**Được sửa:** `BinhLuan` (mới), `tin-tuc/bai.blade.php`, màn hình duyệt · **Chỉ gọi:** `TinTuc`, `KiemDuyetNoiDung`, `ChanGuiRac`
**Không làm:** trả lời nhiều tầng, thích bình luận.
**Xong khi:** trang tĩnh không có biểu mẫu và máy chủ từ chối gửi vào trang tĩnh; bình luận chưa duyệt không hiện.

### ND-08 · Nâng màn hình soạn bài theo kiểu WordPress (5)

**Nhiệm vụ:** người viết kéo thả khối, định dạng chữ, chèn ảnh mượt, xem trước bản nháp và chỉnh SEO ngay trong màn hình soạn.
**Phân hệ:** ND · **Chờ:** không có. **Mã đã vào `main` ngày 25/12/2026 (`6ec43fa`), chờ chủ nghiệm thu, không cần viết lại.** Cách dùng: `docs/bai-viet.md`. Điểm công tạm tính
**Làm:**
1. Kéo thả đổi thứ tự khối: đoạn văn, tiêu đề, ảnh, danh sách; hoàn tác và làm lại.
2. Thanh định dạng: đậm, nghiêng, gạch chân, tiêu đề, danh sách, trích dẫn, liên kết, căn lề, màu chữ.
3. Bố cục hai cột; nút Lưu nháp, Chờ duyệt, Đăng, Hẹn giờ, Cập nhật.
4. Hộp SEO: tiêu đề, mô tả, bản xem trước kết quả tìm kiếm.
5. Xem trước bản nháp, cần đăng nhập; đổi đường dẫn thì địa chỉ cũ tự chuyển sang địa chỉ mới.

**Được sửa:** `BaiVietResource` và các trang của nó, `TinTuc`, `TheSeo`, `TinTucController` · **Chỉ gọi:** kho ảnh `Anh`, `KhungSoan`
**Không làm:** bình luận, thẻ gắn bài, lưu từng phiên bản nội dung.
**Xong khi:** gõ tiếng Việt không nhảy con trỏ; kéo thả rồi lưu, mở lại vẫn đúng thứ tự; người không có quyền không xem được bản nháp.

## ADMIN · Doanh số và hoa hồng

**Dùng để:** đo từng người, từng cửa hàng bán được bao nhiêu và tính hoa hồng tự động.

**Ai dùng:** nhân viên xem của mình; quản lý xem trong phạm vi; kế toán tải bảng.

**Các phần trong module**

1. **Xếp hạng cửa hàng** (`/admin/xep-hang-cua-hang`) · Đã có.
2. **Doanh số theo người bán** · Cần làm. Trang "Doanh số của tôi" và bảng theo nhân viên cho quản lý. Thẻ: BC-01
3. **Chỉ tiêu tháng** · Cần làm. Cấp trên đặt cho cửa hàng, quản lý chia cho nhân viên, hiện phần trăm đạt. Thẻ: BC-02
4. **Quy tắc hoa hồng** · Cần làm. Phần trăm theo nhóm hàng; sản phẩm cần đẩy đặt mức riêng. Thẻ: BC-07
5. **Tính hoa hồng** · Cần làm. Tự tính khi đơn xong, trừ lại khi khách trả hàng. Thẻ: BC-08
6. **Xuất Excel cho kế toán** · Cần làm. Thẻ: BC-09
7. **Hoa hồng tạm tính của tôi** · Cần làm. Thẻ: BC-10

**Không thuộc module này:** tính lương; số liệu tổng (ADMIN · Dashboard).

**Ranh giới mã:** đọc doanh thu qua `BaoCaoBanHang`; ba bảng mới `chi_tieu_thang`, `quy_tac_hoa_hong`, `hoa_hong`. Không sửa mã bán hàng, chỉ nghe sự kiện "đơn đã xong" và "đơn đã hủy".

**Người giữ:** Con 1

### BC-01 · Xem doanh số theo người bán (3)

**Nhiệm vụ:** nhân viên thấy doanh số của mình; quản lý thấy của mọi người trong phạm vi.
**Phân hệ:** BC · **Chờ:** QUAY-14 · **Đã chốt:** theo gợi ý ở mục 11.4 của `nghiep-vu.md` (QĐ-22)
**Làm:**
1. Máy chủ: `BaoCaoBanHang::theoNguoiBan` cộng tiền thực thu theo `nguoi_ban_id`; đơn trả trừ người bán của đơn gốc, vào tháng khách trả.
2. Giao diện: trang "Doanh số của tôi" và bảng theo nhân viên cho quản lý.

**Được sửa:** `BaoCaoBanHang`, hai trang (mới) · **Chỉ gọi:** `OrgUnit::queryVisibleTo`
**Không làm:** chỉ tiêu, hoa hồng, xếp hạng giữa nhân viên.
**Xong khi:** nhân viên đổi mã người trên đường dẫn vẫn chỉ thấy số của mình; tổng theo người bán bằng doanh thu đơn quầy của cửa hàng. Đơn trực tuyến chỉ tính cho cửa hàng.

### BC-02 · Đặt chỉ tiêu tháng và hiện phần trăm đạt (5)

**Nhiệm vụ:** cấp trên đặt cho cửa hàng, quản lý chia cho nhân viên, mỗi người thấy % đạt.
**Phân hệ:** BC · **Chờ:** BC-01 · **Đã chốt:** đo bằng doanh thu; đơn tính cho cửa hàng nơi bán
**Làm:**
1. Dữ liệu: bảng `chi_tieu_thang` (tháng, đơn vị, nhân viên hoặc trống, số tiền), không trùng theo ba cột đầu.
2. Máy chủ: đặt, chia, đọc % đạt từ `BaoCaoBanHang`.
3. Giao diện: màn hình đặt cho cửa hàng, màn hình chia cho nhân viên, % ở trang "Doanh số của tôi".

**Được sửa:** bảng và lớp mới, trang của BC-01, `co-so-du-lieu.md` · **Chỉ gọi:** `BaoCaoBanHang`
**Không làm:** chỉ tiêu theo nhóm hàng, thưởng tự động.
**Xong khi:** chia vượt chỉ tiêu cửa hàng thì cảnh báo nhưng vẫn lưu; nhân viên đổi cửa hàng giữa tháng thì doanh số cá nhân cộng dồn, mỗi cửa hàng giữ phần của mình.

### BC-07 · Đặt quy tắc hoa hồng (5)

**Nhiệm vụ:** chủ đặt % theo nhóm hàng và mức riêng cho sản phẩm cần đẩy.
**Phân hệ:** BC · **Chờ:** BC-01 · **Đã chốt:** % theo nhóm hàng, sản phẩm đặt riêng theo % hoặc số tiền
**Làm:**
1. Dữ liệu: bảng `quy_tac_hoa_hong` (nhóm hàng hoặc sản phẩm, kiểu, mức, áp dụng từ ngày).
2. Máy chủ: `QuyTacHoaHong::mucCho(sản phẩm, ngày)`: quy tắc của sản phẩm trước, rồi nhóm gần nhất, rồi nhóm cha; không có thì 0.
3. Giao diện: màn hình đặt quy tắc, xem được mức đang áp dụng.

**Được sửa:** bảng và lớp mới, màn hình (mới) · **Chỉ gọi:** `SanPham`, `NhomHang`
**Không làm:** tính hoa hồng cho đơn (BC-08), hoa hồng theo bậc doanh số.
**Xong khi:** đổi quy tắc từ ngày mai thì hôm nay vẫn mức cũ; sản phẩm đặt riêng thắng nhóm.

### BC-08 · Tính hoa hồng khi đơn hoàn thành (5)

**Nhiệm vụ:** mỗi đơn xong thì ghi sẵn hoa hồng của người bán.
**Phân hệ:** BC, nghe DON · **Chờ:** BC-07, QUAY-10, KH-02† (tạo sự kiện) · **Đã chốt:** tính trên tiền thực thu sau giảm giá; trả hàng thì trừ vào tháng trả
**Làm:**
1. Dữ liệu: bảng `hoa_hong` theo dòng đơn, chép lại mức và người bán lúc tính.
2. Máy chủ: nghe `DonHoanThanh` và `DonDaHuy`. Đơn trả ghi dòng âm theo mức đã chép ở dòng gốc. BC-03 đổi người bán thì chuyển hoa hồng theo.
3. Lệnh tính bù cho đơn cũ, chạy lại không cộng thêm.

**Được sửa:** bảng và lớp mới · **Chỉ gọi:** `QuyTacHoaHong`
**Không làm:** sửa mã bán hàng, tính lương.
**Xong khi:** đơn 1.000.000đ giảm 10%, mức 5% ra 45.000đ; đổi quy tắc không đổi số cũ; trả một nửa thì trừ một nửa vào tháng trả.

### BC-09 · Xuất bảng hoa hồng cho kế toán (2)

**Nhiệm vụ:** kế toán tải một tệp Excel hoa hồng của tháng.
**Phân hệ:** BC · **Chờ:** BC-08
**Làm:** nút xuất theo tháng: nhân viên, cửa hàng, doanh số, hoa hồng, dòng tổng. Dùng chức năng xuất tệp của Filament.
**Được sửa:** trang hoa hồng (mới) · **Chỉ gọi:** lớp của BC-08
**Không làm:** gửi thư tự động, bảng lương.
**Xong khi:** tổng trong tệp bằng số trên màn hình; quản lý chỉ xuất được phạm vi của mình; tên bắt đầu bằng dấu `=` không thành công thức.

### BC-10 · Cho nhân viên xem hoa hồng tạm tính (2)

**Nhiệm vụ:** nhân viên thấy hoa hồng tháng này của chính mình.
**Phân hệ:** BC · **Chờ:** BC-08
**Làm:** thêm vào trang "Doanh số của tôi" số tạm tính và câu "Có thể giảm khi khách trả hàng".
**Được sửa:** trang của BC-01 · **Chỉ gọi:** lớp của BC-08
**Không làm:** xem của người khác, xem quy tắc hoa hồng.
**Xong khi:** số trên trang bằng dòng của người đó trong tệp BC-09; không xem được của người khác qua đường dẫn.

## WEB · Mua hàng

**Dùng để:** khách tìm hàng, xem còn ở đâu và đặt mua trên trang web.

**Ai dùng:** khách mua hàng.

**Các phần trong module**

1. **Trang chủ, danh mục, bộ lọc** (`/`, `/cua-hang`) · Đã có. Tải dần, chịu được danh mục lớn. Thẻ: WEB-11
2. **Trang sản phẩm** (`/san-pham/…`) · Đã có. Chọn phiên bản, còn hàng ở đâu, đánh giá đã duyệt.
3. **Giỏ hàng và đặt hàng** (`/gio-hang`) · Đã có, trả tiền khi nhận hàng. Chủ bật hoặc tắt nhận đơn ở Cài đặt. Thẻ: WEB-01
4. **Vị trí giao hàng thật** · Cần làm. Khách chọn tỉnh, phường hoặc bấm "dùng vị trí của tôi", thay bốn khu vực cố định. Thẻ: WEB-08
5. **Trả trước bằng QR** · Cần làm. Tiền về thì cửa hàng mới nhận đơn, quá 15 phút thì hết hạn. Thẻ: WEB-03

**Không thuộc module này:** cửa hàng xử lý đơn (ADMIN · Đơn hàng), sinh mã QR (CHUNG · Thanh toán QR).

**Ranh giới mã:** `DanhMucWeb`, `LocSanPham`, `GioHang`, `DatHang`; trang trong `resources/views/pages`.

**Người giữ:** Con 3

### WEB-08 · Lấy vị trí giao hàng thật thay bốn khu vực cố định (3)

**Nhiệm vụ:** khách chọn tỉnh, phường hoặc bấm "dùng vị trí của tôi"; đơn về cửa hàng gần nhất còn hàng.
**Phân hệ:** WEB · **Chờ:** không có · **Đã chốt:** chọn tỉnh, phường và nút dùng vị trí (QĐ-20)
**Làm:**
1. Chọn nguồn danh sách tỉnh, phường **có tọa độ** và ghi giấy phép của nguồn vào thiết kế. Dự án chưa có dữ liệu này; không tìm được nguồn thì dừng và báo chủ.
2. Máy chủ: thay tham số mã khu vực bằng tọa độ ở `DatHang`, `LocSanPham`, `DanhMucWeb::khoangCach`; bỏ `DanhMucWeb::KHU_VUC`. Vẫn giữ bán kính 100 km.
3. Giao diện: thay `partials/chon-khu-vuc` và ô khu vực ở giỏ hàng.

**Được sửa:** các tệp trên, `TrangMuaHang`, bốn trang đang dùng `KHU_VUC` · **Chỉ gọi:** không có
**Không làm:** bản đồ, tính đường đi, phí giao hàng.
**Xong khi:** khách từ chối cho biết vị trí vẫn đặt được bằng cách chọn phường; ngoài 100 km thì báo không giao được; đơn cũ vẫn mở được.

### WEB-03 · Cho trả bằng QR khi đặt hàng trên trang web (5)

**Nhiệm vụ:** khách quét QR trả trước; cửa hàng chỉ nhận đơn sau khi tiền về.
**Phân hệ:** WEB, dùng phần nhận tiền của QUAY-16 · **Chờ:** QUAY-16 · **Đã chốt:** hết hạn sau 15 phút, không giữ hàng; đã trả mà hủy thì hoàn tay, có người duyệt (QĐ-21)
**Làm:**
1. Máy chủ: đơn QR ở trạng thái chờ trả tiền, chưa báo cửa hàng; tiền về thì chuyển sang chờ xác nhận; quá 15 phút thì hết hiệu lực; tiền về muộn hoặc hết hàng thì báo văn phòng.
2. Giao diện khách: chọn cách trả, màn hình QR có đếm giờ.
3. Quản trị: danh sách khoản cần hoàn, người duyệt đánh dấu đã hoàn.

**Được sửa:** `DatHang`, `XuLyDonHang`, `pages/gio-hang`, `pages/chi-tiet-don`, trang hoàn tiền (mới) · **Chỉ gọi:** `MaQrChuyenKhoan`, `DoiChieuTienVe`
**Không làm:** hoàn tiền tự động, thẻ quốc tế.
**Xong khi:** đơn chưa trả không hiện ở cửa hàng; tiền về đúng giây hết hạn chỉ ra một kết quả; hủy đơn đã trả tạo một khoản cần hoàn.

## WEB · Tài khoản khách

**Dùng để:** khách đăng ký, xem đơn đã mua, bảo hành và điểm của mình.

**Ai dùng:** khách có tài khoản.

**Các phần trong module**

1. **Đăng ký, đăng nhập, sửa thông tin** (`/tai-khoan`) · Đã có.
2. **Đơn đã mua** (`/tai-khoan/don-hang`) · Đã có. Khách tự hủy khi đơn còn chờ xác nhận. Thẻ: WEB-05
3. **Xác minh số điện thoại** · Đã có. Mã tự sinh gửi qua email; số đã có hồ sơ thì thêm mã hóa đơn mua tại quầy. Thẻ: WEB-07
4. **Điểm và hạng thành viên** · Cần làm, nằm trong thẻ hạng của module Khách hàng. Thẻ: KH-04

**Không thuộc module này:** hồ sơ khách ở trang quản trị (ADMIN · Khách hàng và điểm).

**Ranh giới mã:** `XacMinhSoDienThoai`, `DonCuaKhach`, `LichSuMua`; trang `tai-khoan`, `don-hang`, `chi-tiet-don`.

**Người giữ:** Con 3

### WEB-07 · Tự viết xác minh số điện thoại, không mua dịch vụ tin nhắn (3)

**Nhiệm vụ:** khách gắn số điện thoại vào tài khoản để xem lịch sử mua, công ty không tốn tiền tin nhắn.
**Phân hệ:** KH, WEB · **Chờ:** không; quét mã dùng được khi có hóa đơn in mã vạch (QUAY-05)
**Cách làm (chủ chốt 25/12/2026):** hệ thống tự sinh mã 6 số gửi qua email, không ai phải duyệt. Khách gõ số; số đã có hồ sơ thì quét hoặc nhập thêm mã hóa đơn mua tại quầy.
**Làm:**
1. Máy chủ: `XacMinhSoDienThoai` gửi mã qua email, kiểm mã hóa đơn. Giữ `lienKet` và giới hạn 1 lần mỗi phút, 5 lần mỗi ngày.
2. Trang tài khoản: ô mã hóa đơn, nút quét bằng máy ảnh, ô mã 6 số.
3. Bỏ lớp `TinNhan`.

**Được sửa:** `XacMinhSoDienThoai`, `MaXacMinhSo` (mới), `pages/tai-khoan`, xóa `TinNhan` · **Chỉ gọi:** `SoDienThoai`, `DonCuaKhach`
**Không làm:** nhận mã đơn đặt trên trang web, vì ai cũng đặt được đơn bằng số của người khác.
**Xong khi:** chưa xác minh thì không thấy lịch sử mua của số đó; mã quá 5 phút bị từ chối; thiếu hóa đơn đúng số thì không gắn được số đã có hồ sơ.

## WEB · Tin tức và chính sách

**Dùng để:** khách đọc tin, đọc chính sách; công cụ tìm kiếm tìm thấy trang.

**Ai dùng:** khách, công cụ tìm kiếm.

**Các phần trong module**

1. **Trang tin tức** (`/tin-tuc`) · Đã có. Thẻ: ND-03
2. **SEO** · Đã có thẻ mô tả, sơ đồ trang, dữ liệu sản phẩm; còn chờ tên miền thật để thử. Thẻ: ND-05
3. **Sáu trang chính sách** · Cần làm. Giới thiệu, liên hệ, đổi trả, giao hàng, thanh toán, bảo vệ dữ liệu cá nhân; liên kết ở chân trang. Thẻ: ND-04
4. **Biểu tượng xác nhận của cơ quan quản lý** · Cần làm khi được cấp. Thẻ: WEB-02

**Không thuộc module này:** màn hình soạn bài (ADMIN · Bài viết và bình luận).

**Ranh giới mã:** `TinTuc`, `TinTucController`, `TheSeo`, `MayTimKiemController`; `resources/views/tin-tuc`.

**Người giữ:** Con 3

### ND-04 · Đăng các trang chính sách (2)

**Nhiệm vụ:** khách đọc được giới thiệu, liên hệ, đổi trả, giao hàng, thanh toán, bảo vệ dữ liệu cá nhân.
**Phân hệ:** ND · **Chờ:** chủ gửi nội dung sáu trang
**Làm:**
1. Đường dẫn công khai cho bài loại trang tĩnh. Hiện `TinTucController` chỉ phục vụ tin tức.
2. Đăng sáu trang bằng màn hình `BaiViet`; liên kết ở chân trang.

**Được sửa:** `routes/web.php`, bộ điều khiển trang tĩnh, `layouts/cua-hang.blade.php` · **Chỉ gọi:** điều kiện "bài đang hiện" của `BaiViet`
**Không làm:** tự viết nội dung pháp lý thay chủ.
**Xong khi:** sáu trang mở được từ chân trang; trang còn nháp báo không tìm thấy; trang tĩnh không lẫn vào danh sách tin.

### WEB-02 · Gắn biểu tượng xác nhận của cơ quan quản lý (1)

**Nhiệm vụ:** chân trang có biểu tượng đã thông báo, bấm vào ra trang xác nhận.
**Phân hệ:** WEB · **Chờ:** ND-04, chủ nộp hồ sơ và gửi mã nhúng
**Làm:** gắn biểu tượng và liên kết được cấp vào chân trang.
**Được sửa:** `layouts/cua-hang.blade.php` · **Chỉ gọi:** không có
**Không làm:** nộp hồ sơ thay chủ, gắn biểu tượng khi chưa được cấp.
**Xong khi:** bấm biểu tượng ra đúng trang xác nhận của công ty.

## CHUNG · Thanh toán QR

**Dùng để:** khách quét mã trả đúng số tiền vào tài khoản công ty, dùng chung cho quầy và trang web.

**Tự viết, không thuê dịch vụ.** Mã QR chuyển khoản là một chuỗi chữ theo chuẩn chung của các ngân hàng, phần mềm mình ghép được. Phần duy nhất không tự nghĩ ra được là **biết tiền đã về**, vì chỉ ngân hàng biết; dịch vụ ngoài cũng lấy tin từ ngân hàng. Vì vậy có hai mức: xác nhận bằng tay chạy được ngay, tự động bật sau khi ngân hàng của công ty gửi được thông báo.

**Các phần trong module**

1. **Sinh mã QR theo đơn** · Cần làm. Đúng số tiền, có mã đơn trong nội dung, chỉ vào tài khoản công ty. Thẻ: QUAY-15
2. **Xác nhận tiền đã về** · Cần làm. Đối chiếu mã đơn và số tiền, mỗi giao dịch chỉ dùng một lần. Bấm tay trước, tự động sau. Thẻ: QUAY-16
3. **Danh sách tiền về chưa khớp** · Cần làm. Tiền thiếu, thừa, sai nội dung để kế toán xử lý. Thẻ: QUAY-16

**Module nào dùng:** ADMIN · Bán tại quầy và WEB · Mua hàng (WEB-03).

**Ranh giới mã:** `MaQrChuyenKhoan`, `DoiChieuTienVe`, bảng `tien_ve` (đều mới). Quầy và trang web chỉ gọi vào, không tự ghép mã.

**Người giữ:** Con 2

### QUAY-15 · Tự sinh mã QR chuyển khoản theo đơn (3)

**Nhiệm vụ:** thu ngân chọn "Chuyển khoản QR", khách quét bằng ứng dụng ngân hàng bất kỳ và thấy sẵn đúng số tiền, đúng mã đơn, đúng tài khoản công ty.
**Phân hệ:** QUAY · **Chờ:** QUAY-09. Viết mã trước bằng số tài khoản thử; chạy thật cần số tài khoản công ty (QĐ-13) · **Đã chốt:** tự viết, không dùng dịch vụ sinh mã (chủ chốt 24/12/2026)
**Làm:**
1. Máy chủ: `App\Support\MaQrChuyenKhoan::noiDung(int $soTien, string $maDon): string` ghép chuỗi theo chuẩn VietQR: mã ngân hàng, số tài khoản, số tiền, nội dung chuyển khoản là mã đơn, mã kiểm CRC-16 ở cuối. Đọc tài liệu chuẩn và ghi nguồn vào thiết kế trước khi viết.
2. Vẽ mã bằng `chillerlan/php-qrcode` đang có sẵn trong `vendor` (khai báo vào `composer.json`). Không gọi mạng ra ngoài.
3. Tài khoản nhận tiền: chỉ chủ đặt ở trang Cài đặt, mỗi lần đổi có nhật ký. Không có ô nhập tài khoản ở màn hình bán.
4. Giao diện: hiện mã, số tiền, tên tài khoản trong hộp thu tiền. Ghi hàm vào `api-contract.md` để trang web dùng lại.

**Được sửa:** `MaQrChuyenKhoan` (mới), `BusinessSettings`, `ManageBusinessSettings`, trait thu tiền, `composer.json` · **Chỉ gọi:** `BanTaiQuay`
**Không làm:** đăng ký dịch vụ QR nào; tự kết luận khách đã trả tiền (thẻ QUAY-16).
**Xong khi:**
- Kiểm thử so chuỗi sinh ra với chuỗi mẫu đã biết đúng, gồm cả mã kiểm.
- Quét bằng ứng dụng của ba ngân hàng khác nhau đều ra đúng tên tài khoản, số tiền, nội dung.
- Sửa số tiền hoặc tài khoản từ trình duyệt không có tác dụng.

### QUAY-16 · Tự viết phần xác nhận tiền đã về (5)

**Nhiệm vụ:** tiền vào tài khoản thì đơn được xác nhận đúng một lần; tiền sai số hoặc sai nội dung thì kế toán thấy để xử lý.
**Phân hệ:** QUAY, DON · **Chờ:** QUAY-15. Bước 1 đến 4 không chờ ai; bước 5 cần biết ngân hàng của công ty gửi thông báo bằng cách nào (QĐ-13) · **Đã chốt:** tự viết phần đối chiếu
**Vì sao có hai mức:** chỉ ngân hàng biết tiền đã về. Dịch vụ ngoài cũng phải lấy tin từ ngân hàng. Nên làm mức bấm tay trước, chạy được với mọi ngân hàng; mức tự động cắm thêm sau mà không sửa phần còn lại.
**Làm:**
1. Dữ liệu: bảng `tien_ve` (số tiền, nội dung, mã giao dịch **không trùng**, lúc nhận, nguồn, đơn đã khớp).
2. Máy chủ: `App\Actions\DoiChieuTienVe::nhan(...)` tìm mã đơn trong nội dung, so số tiền, ghi `thanh_toan` với `ma_giao_dich`. Không khớp thì để ở danh sách chờ xử lý, không tự hoàn thành đơn.
3. Mức bấm tay: người thu xem ứng dụng ngân hàng, nhập mã giao dịch, bấm "Đã nhận tiền". Mã giao dịch đã dùng thì bị từ chối; đơn lưu người bấm.
4. Màn hình: hộp thu tiền tự đổi sang "Đã nhận tiền"; trang "Tiền về chưa khớp" cho kế toán.
5. Mức tự động: một đường dẫn công khai có kiểm chữ ký, nhận thông báo từ ngân hàng của công ty (kết nối của ngân hàng, hoặc chương trình nhỏ của mình đọc thư báo có tiền), rồi gọi đúng hàm ở bước 2.

**Được sửa:** bảng và lớp mới, trang mới, trait thu tiền · **Chỉ gọi:** `BanTaiQuay`, `MaQrChuyenKhoan`
**Không làm:** hoàn tiền tự động; không bao giờ lưu mật khẩu ngân hàng của công ty trong phần mềm.
**Xong khi:**
- Một mã giao dịch dùng hai lần thì lần sau bị từ chối; báo lặp ba lần chỉ ghi một khoản.
- Thiếu 1.000đ thì đơn không hoàn thành và khoản đó nằm ở danh sách chưa khớp.
- Báo giả, sai chữ ký thì bị từ chối.

## CHUNG · Hóa đơn điện tử

**Dùng để:** mỗi đơn bán có một hóa đơn hợp lệ, gửi được cho khách và cơ quan thuế.

**Tự viết gần hết.** Lập hóa đơn, hàng đợi gửi lại, tra cứu, in, điều chỉnh đều tự viết. Riêng **đường gửi lên cơ quan thuế** thì luật giới hạn: Nghị định 254/2026 chỉ cho gửi thẳng khi công ty có từ 1 triệu hóa đơn mỗi tháng, hoặc theo mô hình công ty mẹ – con có dữ liệu hóa đơn tập trung. Còn lại phải gửi qua một bên truyền có hợp đồng. Phần đó gói vào một lớp nhỏ, đổi bên truyền không phải sửa chỗ khác.

**Các phần trong module**

1. **Lớp gửi hóa đơn** · Cần làm. Viết trước với bản giả lập, nối đường thật khi có hợp đồng. Thẻ: HD-01
2. **Lập hóa đơn khi đơn xong** · Cần làm. Thu ngân không phải chờ; gửi lỗi thì kế toán thấy và bấm gửi lại. Thẻ: HD-02
3. **Hóa đơn khi trả hàng, hủy đơn** · Cần làm. Thẻ: HD-03

**Không thuộc module này:** hóa đơn giấy in tại quầy (ADMIN · Bán tại quầy, thẻ QUAY-05).

**Ranh giới mã:** bảng `hoa_don_dien_tu` (mới); chỉ nghe sự kiện "đơn đã xong" và "đơn đã hủy", không sửa mã bán hàng.

**Người giữ:** chưa có người

### HD-01 · Viết lớp gửi hóa đơn (2)

**Nhiệm vụ:** phần mềm có một cửa duy nhất để gửi, tra và thay thế hóa đơn; đổi bên truyền không phải sửa chỗ khác.
**Phân hệ:** HD · **Chờ:** bước 1 làm được ngay; bước 2, 3 cần đường gửi lên cơ quan thuế (QĐ-14)
**Vì sao không tự nối hết:** theo khoản 3 Điều 16 Nghị định 254/2026/NĐ-CP, chỉ được gửi thẳng khi công ty có bình quân từ 1 triệu hóa đơn mỗi tháng, hoặc theo mô hình công ty mẹ – con có dữ liệu hóa đơn tập trung. Còn lại phải gửi qua bên truyền có hợp đồng.
**Làm:**
1. Viết lớp `DuongTruyenHoaDon` có ba hàm gửi, tra, thay thế, và một bản giả lập để viết và kiểm thử HD-02 không cần chờ hợp đồng.
2. Có đường truyền thật thì viết bản thật; khóa kết nối ở `.env`.
3. Phát hành một hóa đơn thử, đưa kế toán xem.

**Được sửa:** lớp gửi (mới), `config/services.php`, `.env.example` · **Chỉ gọi:** không có
**Không làm:** gắn vào bán hàng (thẻ HD-02).
**Xong khi:** đổi từ bản giả lập sang bản thật chỉ bằng cấu hình; kế toán mở được hóa đơn thử.

### HD-02 · Tự lập hóa đơn khi đơn hoàn thành (5)

**Nhiệm vụ:** đơn xong thì hóa đơn tự lập và tự gửi; lỗi thì kế toán thấy và gửi lại được.
**Phân hệ:** HD, nghe DON · **Chờ:** HD-01 bước 1, QUAY-03, KH-02† (tạo sự kiện), QĐ-02. Làm theo hướng **mọi lần bán đều có hóa đơn**, vì bán lẻ trực tiếp cho người tiêu dùng thuộc diện dùng hóa đơn từ máy tính tiền (điểm c khoản 1 Điều 6 Nghị định 254/2026); kế toán xác nhận ở QĐ-01
**Làm:**
1. Dữ liệu: bảng `hoa_don_dien_tu`, mỗi đơn một hóa đơn; số, mã tra cứu, trạng thái, lỗi.
2. Máy chủ: nghe `DonHoanThanh`, gửi qua hàng đợi **sau khi** giao dịch bán xong. Thuế suất lấy từ dòng đơn. Cuối ngày gửi nốt các hóa đơn còn sót.
3. Giao diện: ô thông tin người mua (tên, mã số thuế, địa chỉ, email) ở hộp thu tiền; danh sách chưa gửi được và nút "Gửi lại" cho kế toán.
4. Mã tra cứu hoặc mã QR hóa đơn in trên hóa đơn giấy của QUAY-05 để khách tự tải.

**Được sửa:** bảng và lớp mới, danh sách (mới); trait thu tiền và mẫu in (báo người giữ ADMIN · Bán tại quầy) · **Chỉ gọi:** lớp của HD-01
**Không làm:** bắt thu ngân chờ cơ quan thuế trả lời rồi mới xong đơn.
**Xong khi:** đường truyền hỏng thì thu ngân vẫn bán bình thường; gửi lại ba lần chỉ ra một hóa đơn; đơn có hai mức thuế thì hóa đơn ghi đủ hai mức.

### HD-03 · Điều chỉnh hóa đơn khi trả hàng hoặc hủy (3)

**Nhiệm vụ:** đơn trả và đơn hủy có hóa đơn điều chỉnh nối với hóa đơn gốc.
**Phân hệ:** HD, nghe DON · **Chờ:** HD-02, QUAY-08, QUAY-10, cách điều chỉnh do kế toán viết ra
**Làm:** nghe đơn trả và `DonDaHuy`, phát hành hóa đơn điều chỉnh theo cách kế toán đã ghi.
**Được sửa:** lớp của HD-02 · **Chỉ gọi:** lớp của HD-01
**Không làm:** tự chọn cách điều chỉnh khi kế toán chưa trả lời.
**Xong khi:** trả hai lần trên một đơn ra hai hóa đơn điều chỉnh, cùng nối về hóa đơn gốc.

## CHUNG · Nền móng mã nguồn

**Dùng để:** giữ các module tách nhau, sửa module này không làm hỏng module kia.

**Ai dùng:** người viết mã.

**Các phần trong module**

1. **Một chỗ ghi kho dùng chung** · Đã có. Thẻ: NM-06
2. **Kiểm tra tự động mỗi lần đẩy mã** · Đã có. Thẻ: NM-03
3. **Dọn hồ sơ và tài liệu** · Đã có. Thẻ: NM-01, NM-02, NM-04
4. **Tách hàm dùng chung, chặn lẫn module** · Cần làm, chọn lúc cả ba nhánh vừa gộp xong. Hàm in số tiền đang nằm trong trang đơn của khách mà 27 tệp gọi tới. Thẻ: NM-09

**Ba luật cho mọi module**

- Muốn ghi dữ liệu của module khác thì gọi vào cửa của module đó, không sửa thẳng bảng.
- Lớp nghiệp vụ không gọi ngược màn hình.
- Hàm nhiều module dùng thì để ở chỗ chung, không để trong một module.

**Ranh giới mã:** bảng đầy đủ ở `docs/phan-he.md`.

**Người giữ:** Con 1

### NM-09 · Tách hàm dùng chung và chặn lẫn ranh giới (2)

**Nhiệm vụ:** sửa trang của khách không còn làm hỏng kho, quầy, báo cáo.
**Phân hệ:** NEN · **Chờ:** không có; làm khi không ai đang mở nhánh, vì chạm hơn 30 tệp
**Làm:**
1. Chuyển `DonCuaKhach::tien`, `ngay`, `ma` và `DanhMucWeb::tenBienThe`, `khongDau`, `kmGiua` sang lớp dùng chung; sửa mọi nơi gọi, xóa hàm cũ.
2. Kiểm thử `RanhGioiPhanHeTest`: chỉ `GhiKho` đổi số lượng và giá vốn ở `ton_kho`, `bien_dong_kho`; `ChonSanPham` chỉ được tạo dòng 0 và đặt mức tối thiểu; nghiệp vụ không gọi `App\Filament`, trừ ba lớp có sẵn.

**Được sửa:** nơi gọi các hàm trên, kiểm thử (mới), `phan-he.md` · **Chỉ gọi:** không có
**Không làm:** dời thư mục, đổi tên lớp khác, đổi cách hiện số tiền.
**Xong khi:** toàn bộ kiểm thử cũ đạt; thêm thử một dòng ghi `ton_kho` ở `BanHang` thì kiểm thử mới báo lỗi.

## CHUNG · Máy chủ và vận hành

**Dùng để:** đưa phần mềm lên chạy thật và giữ nó chạy.

**Ai dùng:** người trực kỹ thuật, chủ.

**Các phần trong module**

1. **Dựng máy chủ** · Chờ chủ thuê máy chủ. Thẻ: VH-01
2. **Sao lưu và khôi phục thử** · Chờ máy chủ. Thẻ: VH-02
3. **Nạp dữ liệu công ty** · Chờ danh sách đơn vị. Thẻ: VH-03
4. **Báo lỗi qua thư** · Chờ máy chủ. Thẻ: VH-04
5. **Thử với dữ liệu lớn** · Đã có. Thẻ: VH-06
6. **Rà soát bảo mật** · Trước khi chạy thật. Thẻ: VH-05
7. **Hướng dẫn và tập huấn** · Thẻ: VH-07
8. **Sửa lỗi từ cửa hàng, mở cửa hàng thứ hai** · Sau khi chạy thật. Thẻ: VH-08, VH-09

**Ranh giới mã:** `config/backup.php`, `routes/console.php`, `.github/workflows`, `docs/khoi-chay-du-an.md`. Không có nghiệp vụ bán hàng ở đây.

**Người giữ:** chưa có người

### VH-01 · Dựng máy chủ thật (5)

**Nhiệm vụ:** phần mềm chạy trên tên miền thật qua HTTPS.
**Phân hệ:** VH · **Chờ:** QĐ-17
**Làm:** PHP từ 8.4.1, MariaDB, Redis, HTTPS, tiến trình hàng đợi, `schedule:run` mỗi phút; tắt `APP_DEBUG`; quyền thư mục. Ghi từng bước và cách quay lui vào `khoi-chay-du-an.md`.
**Được sửa:** `khoi-chay-du-an.md`, tệp cấu hình máy chủ · **Chỉ gọi:** không có
**Không làm:** nạp dữ liệu công ty, bật đặt hàng trực tuyến.
**Xong khi:** người khác làm lại được theo tài liệu; mở lỗi 500 thử không lộ mã; khởi động lại máy thì hàng đợi và lịch tự chạy.

### VH-02 · Sao lưu ra ngoài và khôi phục thử (3)

**Nhiệm vụ:** mất máy chủ vẫn lấy lại được dữ liệu.
**Phân hệ:** VH · **Chờ:** VH-01, QĐ-17
**Làm:** thêm nơi sao lưu ở nhà cung cấp khác, gồm cả ảnh; địa chỉ thư nhận báo cáo; cất `APP_KEY` ngoài bản sao lưu; khôi phục thử lên máy khác.
**Được sửa:** `config/backup.php`, `config/filesystems.php`, `khoi-chay-du-an.md` · **Chỉ gọi:** `spatie/laravel-backup` đã cài
**Không làm:** máy chủ dự phòng chạy song song.
**Xong khi:** máy khôi phục đăng nhập được, đọc được CCCD, mở được ảnh; tài liệu ghi số phút khôi phục.

### VH-03 · Nạp dữ liệu công ty (2)

**Nhiệm vụ:** máy chủ thật có đúng cây công ty, chuỗi, cửa hàng, kho.
**Phân hệ:** VH, ghi qua NEN · **Chờ:** VH-01, QĐ-16
**Làm:** theo hồ sơ `du-lieu-cong-ty-cua-hang` đang mở: duyệt thiết kế, viết phần nạp chạy lại không đổi gì.
**Được sửa:** tệp dữ liệu mẫu (mới) · **Chỉ gọi:** quy tắc đặt đơn vị của `OrgUnit`
**Không làm:** tạo tài khoản, chạy trên máy phát triển.
**Xong khi:** chạy hai lần ra cùng một cây; chạy ở máy phát triển bị từ chối.

### VH-04 · Báo lỗi cho người trực (2)

**Nhiệm vụ:** máy chủ lỗi, sao lưu hỏng hay hàng đợi dừng thì có thư báo.
**Phân hệ:** VH · **Chờ:** VH-01
**Làm:** thư khi có lỗi máy chủ (gộp lỗi trùng), khi `backup:monitor` báo hỏng, khi hàng đợi dừng hoặc có việc hỏng.
**Được sửa:** `bootstrap/app.php`, `config/backup.php`, `routes/console.php` · **Chỉ gọi:** không có
**Không làm:** màn hình giám sát truy cập (VH-11 đề xuất).
**Xong khi:** tạo ba lỗi thử, nhận đủ ba thư; một lỗi lặp 100 lần không gửi 100 thư; thư không chứa mật khẩu, CCCD.

### VH-05 · Rà soát bảo mật trước khi chạy thật (3)

**Nhiệm vụ:** có bằng chứng không ai xem hoặc sửa được thứ ngoài quyền.
**Phân hệ:** VH, rà mọi phân hệ · **Chờ:** QUAY-16
**Làm:** lập bảng màn hình × vai trò, mở thẳng từng đường dẫn; rà đường dẫn nhận báo tiền, biểu mẫu công khai; rà ai thấy CCCD, số điện thoại, giá vốn. Người rà không phải người viết phần đó.
**Được sửa:** báo cáo rà soát (mới) và kiểm thử; lỗi tìm thấy giao về làn giữ phân hệ · **Chỉ gọi:** không có
**Không làm:** tự sửa lỗi của phân hệ khác.
**Xong khi:** mọi ô trong bảng có kết quả; không còn lỗi nặng chưa sửa.

### VH-07 · Viết hướng dẫn và tập huấn cửa hàng đầu (2)

**Nhiệm vụ:** thu ngân mới bán được đơn đầu mà không cần hỏi.
**Phân hệ:** VH · **Chờ:** VH-03, QĐ-15
**Làm:** mỗi vai trò một trang có hình; tập huấn tại cửa hàng chạy thử; ghi lại chỗ vướng và sửa hướng dẫn.
**Được sửa:** tài liệu hướng dẫn (mới) · **Chỉ gọi:** không có
**Không làm:** sửa màn hình trong thẻ này; chỗ vướng thành thẻ mới.
**Xong khi:** một thu ngân chưa dùng bao giờ tự bán một đơn chỉ với trang hướng dẫn.

### VH-08 · Sửa lỗi từ cửa hàng chạy thật (5)

**Nhiệm vụ:** lỗi cửa hàng báo được sửa trong tuần.
**Phân hệ:** theo từng lỗi · **Chờ:** VH-07
**Làm:** mỗi lỗi thành một thẻ con ghi: làm gì, thấy gì, đáng lẽ phải thấy gì, phân hệ. Sửa lỗi sai tiền và sai tồn trước; mỗi lỗi thêm một kiểm thử.
**Được sửa:** phân hệ có lỗi · **Chỉ gọi:** không có
**Không làm:** chức năng mới.
**Xong khi:** không còn lỗi tiền hay tồn đang mở; cửa hàng xác nhận từng lỗi đã hết.

### VH-09 · Mở cửa hàng thứ hai theo danh sách kiểm (3)

**Nhiệm vụ:** mở thêm cửa hàng chỉ bằng nhập liệu, không sửa mã.
**Phân hệ:** VH · **Chờ:** VH-07
**Làm:** danh sách kiểm: thiết bị, tài khoản, hàng bán, tồn đầu kỳ, tập huấn; mở cửa hàng thứ hai theo đó; theo dõi két, tồn, lỗi trong tuần đầu.
**Được sửa:** tài liệu danh sách kiểm (mới) · **Chỉ gọi:** không có
**Không làm:** sửa mã riêng cho một cửa hàng.
**Xong khi:** cửa hàng thứ hai bán được, két khớp cả tuần đầu; danh sách đã sửa theo chỗ vướng.

## 6. Việc của quản lý cửa hàng (chủ giao 27/12/2026)

**Dùng để:** quản lý một cửa hàng mở trang quản trị là nắm được hàng, tiền, người và đơn trực tuyến của cửa hàng mình.

**Đã có, không cần thẻ:** xem tồn và sổ kho (KHO-08, KHO-13), hàng sắp hết (KHO-10), ô "Giá trị tồn kho" theo giá vốn và 10 hàng bán chạy trên bảng tổng quan (BC-11), chọn hàng cho cửa hàng (KHO-09), nhân viên bấm "Vào làm", "Tan làm", quản lý sửa giờ và xem bảng công từng người (UC-113), giao đơn trực tuyến về cửa hàng gần nhất còn đủ hàng kèm chuông báo, chuyển đơn bằng tay (WEB-04), thư báo tình trạng đơn cho khách (WEB-06).

**Thẻ mới:** đợt 14, làm sau các thẻ đang dở. Mỗi thẻ thuộc module của người đang giữ module đó.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| NM-11 | CHUNG · Nền móng mã nguồn | Hàm gửi thư dùng chung | 2 | Con 1 |
| BC-12 | ADMIN · Dashboard | Hàng bán chạy trong tuần, giá trị tồn theo giá bán | 2 | Con 1 |
| KHO-16 | ADMIN · Kho | Dự trù số lượng cần nhập | 5 | Con 1 |
| KHO-17 | ADMIN · Hàng hóa | Ô chọn sản phẩm tải theo chữ gõ | 2 | Con 1 |
| KHO-18 | ADMIN · Hàng hóa | Thủ kho và quản lý vùng tạo sản phẩm | 3 | Con 1 |
| VH-12 | ADMIN · Nhân viên và hệ thống | Bảng công cả cửa hàng và xuất Excel | 3 | Con 1 |
| QUAY-17 | ADMIN · Bán tại quầy | Sổ quỹ tiền mặt của cửa hàng | 5 | Con 2 |
| WEB-12 | ADMIN · Đơn hàng | Từ chối đơn thì tự chuyển cửa hàng gần kế tiếp | 5 | Con 2 |

### NM-11 · Viết một hàm gửi thư dùng chung (2)

**Nhiệm vụ:** mọi module gửi thư bằng một hàm; thư lỗi không làm hỏng việc đang làm.
**Phân hệ:** Nen · **Chờ:** không có; gửi thật cần máy chủ (VH-01)
**Làm:**
1. Máy chủ: `App\Modules\Nen\Support\GuiThu::toi($nguoiNhan, Notification $thu)`. Nhận một `User`, một địa chỉ thư hoặc một danh sách hai loại đó. Bỏ qua người đã nghỉ, địa chỉ trống hoặc sai dạng. Gửi sau khi giao dịch cơ sở dữ liệu xong, qua hàng đợi; lỗi thì ghi nhật ký, không ném ra ngoài. Trả về số thư đã đưa vào hàng đợi.
2. `GuiThu::choCuaHang(int $donVi, string $quyen, Notification $thu)`: gửi cho nhân viên đang làm ở cửa hàng đó có quyền `$quyen`; không có ai thì gửi chủ, giống cách `XuLyDonHang::baoCuaHang` chọn người.
3. Chuyển `ThuTinhTrangDon::gui` và `GuiThuTriAn` sang gọi `GuiThu`, giữ nguyên nội dung thư.

**Được sửa:** `GuiThu` (mới), `ThuTinhTrangDon`, `GuiThuTriAn`, kiểm thử · **Chỉ gọi:** `Notification` của Laravel
**Không làm:** mẫu thư mới, thư quảng cáo. Không đổi `MaXacMinhSo`: khách đang chờ mã nên lỗi gửi phải báo ra màn hình.
**Xong khi:** máy chủ thư hỏng thì việc gọi vẫn xong và nhật ký có một dòng lỗi; giao dịch quay lui thì không có thư nào; địa chỉ sai dạng bị bỏ qua; `ThuTinhTrangDonTest` và `ThuTriAnTest` đạt mà không sửa kiểm thử.

### BC-12 · Xem hàng bán chạy trong tuần và giá trị tồn theo giá bán (2)

**Nhiệm vụ:** quản lý biết tuần này bán chạy mặt hàng nào và hàng trong cửa hàng đáng bao nhiêu tiền theo cả giá vốn lẫn giá bán.
**Phân hệ:** BC · **Chờ:** không có
**Làm:**
1. Thêm kỳ `tuan-nay` (thứ Hai tới hiện tại, giờ Việt Nam) và `tuan-truoc` vào `BaoCaoBanHang::KY`. Bảng 10 hàng bán chạy và các ô số liệu theo kỳ đã chọn như hiện nay.
2. Ô "Giá trị tồn kho" thêm dòng phụ theo giá bán: tổng `so_luong` nhân giá bán hiện tại của biến thể, cùng phạm vi đơn vị với số theo giá vốn.

**Được sửa:** `BaoCaoBanHang`, `SoLieuTongQuan`, khối hàng bán chạy, `TongQuanTest` · **Chỉ gọi:** không có
**Không làm:** biểu đồ theo tuần (BC-04 làm theo ngày), giá trị tồn theo nhóm hàng. Thu ngân, thủ kho vẫn không thấy số tiền.
**Xong khi:** đơn lúc 23:59 Chủ nhật và 00:01 thứ Hai giờ Việt Nam nằm ở hai tuần khác nhau; hàng trả trong tuần làm giảm số bán; cửa hàng còn 3 cái giá vốn 700.000đ, giá bán 1.000.000đ thì ô ghi 2.100.000đ và 3.000.000đ.

### KHO-16 · Dự trù số lượng cần nhập cho cửa hàng (5)

**Nhiệm vụ:** quản lý mở một trang là biết mặt hàng nào cần nhập thêm, bao nhiêu, rồi lập phiếu chuyển kho từ đó.
**Phân hệ:** KHO đọc, BC đọc số bán · **Chờ:** BC-12† (dùng chung cách tính số bán đã trừ hàng trả)
**Đã chốt (đề xuất, chủ đổi được ở Cài đặt):** tính theo bán bình quân 28 ngày gần nhất; đủ hàng bán 14 ngày.
**Làm:**
1. Máy chủ: `App\Modules\Kho\Support\DuTruNhap::cho(int $cuaHang)` trả từng biến thể: bán bình quân một ngày, tồn hiện tại, hàng đang về (phiếu chuyển kho đã gửi chưa nhận, phiếu nhập chưa hoàn thành của cửa hàng), số đề xuất. Số đề xuất = bán bình quân × số ngày đủ dùng − tồn − đang về, nâng lên ít nhất bằng mức tồn tối thiểu trừ tồn và đang về, làm tròn lên, nhỏ hơn 1 thì không hiện.
2. Hai số trong Cài đặt: số ngày tính bình quân, số ngày đủ dùng.
3. Giao diện: trang `/admin/du-tru-nhap` của cửa hàng đang chọn, sắp theo số đề xuất giảm dần, sửa được số trước khi lập phiếu. Nút "Lập phiếu chuyển kho" điền sẵn các dòng đã chọn vào phiếu nháp; người dùng chọn kho xuất rồi gửi như thường.

**Được sửa:** `DuTruNhap` (mới), trang dự trù (mới), `BusinessSettings`, trang tạo phiếu chuyển kho (chỉ phần nhận dòng điền sẵn) · **Chỉ gọi:** `BaoCaoBanHang` (đọc số bán)
**Không làm:** tự lập phiếu không cần người bấm, dự báo theo mùa, đặt hàng nhà cung cấp.
**Xong khi:** bán 28 cái trong 28 ngày, tồn 3, đang về 2 thì đề xuất 9; mức tồn tối thiểu 20 thì đề xuất 15; hàng không bán và đủ mức tối thiểu không hiện; quản lý cửa hàng khác mở thẳng đường dẫn bị chặn; dùng được ở 375 điểm ảnh.

### KHO-17 · Thêm ô chọn sản phẩm tải theo chữ gõ ở trang Chọn hàng (2)

**Nhiệm vụ:** quản lý gõ vài chữ là thấy ngay sản phẩm cửa hàng chưa bán, bấm một cái là thêm vào cửa hàng.
**Phân hệ:** SP · **Chờ:** không có
**Làm:** ô tìm ở đầu trang `/admin/chon-hang` dùng ô chọn có tìm kiếm của Filament: mỗi lần gõ hỏi máy chủ, tìm theo tên, mã hàng, mã vạch, tối đa 20 kết quả, chỉ sản phẩm đang bán mà cửa hàng chưa có. Chọn xong thì thêm vào cửa hàng bằng đúng hàm của nút thêm hàng loạt hiện có, ô trống lại, bảng cập nhật. Bảng tự tải lại mỗi 30 giây để thấy sản phẩm mới văn phòng, thủ kho, quản lý vùng vừa tạo.
**Được sửa:** `ChonHang`, kiểm thử của trang · **Chỉ gọi:** hàm thêm hàng hiện có của `ChonHang`
**Không làm:** tạo sản phẩm từ ô này, đẩy sản phẩm mới tới máy đang mở bằng kết nối thời gian thực.
**Xong khi:** sản phẩm vừa tạo hiện trong ô ở lần gõ kế tiếp, không cần tải lại trang; sản phẩm cửa hàng đã có, đã ẩn hay chưa đăng không hiện; chọn hai lần cùng một sản phẩm chỉ thêm một dòng; quản lý không có quyền `ChonHang:SanPham` bị chặn ở máy chủ.

### KHO-18 · Cho thủ kho và quản lý vùng tạo sản phẩm (3)

**Nhiệm vụ:** thủ kho và quản lý vùng tạo được sản phẩm mới khi hàng về, không phải chờ văn phòng.
**Phân hệ:** SP · **Chờ:** không có · **Đã chốt:** chủ giao 27/12/2026, thay câu "văn phòng tạo sản phẩm" ở `nghiep-vu.md` mục 4.
**Làm:**
1. Quyền `Create:SanPham` cho vai trò Thủ kho và Quản lý trong `RoleSeeder`.
2. `SanPhamPolicy::create`: Quản lý chỉ được khi phân công đang dùng ở cấp vùng, tỉnh hoặc chuỗi; quản lý một cửa hàng bị từ chối.
3. Người không phải chủ tạo được sản phẩm và biến thể, đặt giá lúc tạo; sửa giá, thuế suất, xóa sản phẩm đã có vẫn chỉ chủ. Lưu người tạo vào nhật ký.
4. Sửa câu ở `nghiep-vu.md` mục 4.

**Được sửa:** `RoleSeeder`, `SanPhamPolicy`, `SanPhamForm` (khóa ô giá khi sửa), `nghiep-vu.md`, kiểm thử · **Chỉ gọi:** không có
**Không làm:** duyệt sản phẩm mới trước khi đăng, giá riêng theo vùng.
**Xong khi:** thủ kho tạo được; quản lý cửa hàng gọi thẳng bị từ chối; quản lý vùng tạo được nhưng sửa giá sản phẩm đã có bị từ chối ở máy chủ; nhật ký ghi đúng người tạo; `OrgScopeTest` đạt.

### VH-12 · Xem bảng công cả cửa hàng theo tháng và xuất Excel (3)

**Nhiệm vụ:** quản lý thấy trong một bảng ai làm bao nhiêu ngày, bao nhiêu giờ trong tháng, rồi gửi kế toán.
**Phân hệ:** Nen · **Chờ:** không có
**Làm:**
1. Máy chủ: `BangCong::cuaHang(int $donVi, string $thang)` trả mỗi nhân viên có phân công ở cửa hàng: số ngày có công, tổng giờ, số lượt chưa tan, số lượt đã sửa. Cùng cách tính với `BangCong::thang` (lượt qua nửa đêm tính ngày giờ vào, lượt chưa tan không cộng).
2. Giao diện: trang Bảng công thêm chế độ "Cả cửa hàng" khi chưa chọn nhân viên; bấm một dòng thì sang bảng chi tiết người đó như hiện nay. Nút "Xuất Excel" cùng cách xuất của `BangHoaHong`.

**Được sửa:** `BangCong`, `BangCongNhanVien`, lớp xuất (mới), kiểm thử · **Chỉ gọi:** `ChamCong`
**Không làm:** xếp ca, tính đi muộn, quy đổi công và lương (chủ chốt 25/12/2026 chưa làm).
**Xong khi:** tổng giờ từng dòng bằng tổng ở bảng chi tiết của người đó; tệp Excel cùng số với màn hình; quản lý cửa hàng khác không thấy nhân viên của cửa hàng này; tháng không có công thì báo "Chưa có công".

### QUAY-17 · Lập sổ quỹ tiền mặt của cửa hàng (5)

**Nhiệm vụ:** quản lý biết mỗi ngày tiền mặt của cửa hàng vào bao nhiêu, ra bao nhiêu, còn bao nhiêu và vì sao.
**Phân hệ:** QUAY ghi phiếu thu chi, BC đọc · **Chờ:** QUAY-12, QUAY-13
**Đã chốt (đề xuất, chủ đổi được ở Cài đặt):** phiếu chi trên 1.000.000đ cần quản lý vùng duyệt qua `QuyTacDuyet`.
**Làm:**
1. Cơ sở dữ liệu: bảng `phieu_thu_chi` gồm `don_vi_id`, `loai` (`thu`, `chi`, `nop_ve_cong_ty`), `so_tien`, `ly_do`, `nguoi_lap_id`, `trang_thai` (`cho_duyet`, `da_duyet`, `tu_choi`), `ca_lam_id`. Sửa thẳng tệp tạo bảng bán hàng theo quy ước chưa chạy thật.
2. Máy chủ: `App\Modules\BanTaiQuay\Actions\PhieuThuChi::lap` và `::duyet`; tiền mặt trong két của ca đang mở cộng hoặc trừ theo phiếu đã duyệt. Từ chối khi chưa mở ca, số tiền không dương, chi quá tiền đang có trong két.
3. `SoQuy::ngay(int $donVi, string $ngay)` trả tồn đầu ngày, từng dòng thu (tiền mặt bán quầy, tiền thu hộ đơn trực tuyến, phiếu thu), từng dòng chi (tiền trả lại khi đổi trả, phiếu chi, nộp về công ty), tồn cuối ngày. Thêm một dòng tóm tắt tiền chuyển khoản, thẻ, QR của ngày để biết tổng dòng tiền, nhưng không cộng vào quỹ tiền mặt.
4. Giao diện: trang `/admin/so-quy` chọn ngày hoặc khoảng ngày, nút lập phiếu thu, phiếu chi, nộp tiền; xuất Excel.

**Được sửa:** tệp tạo bảng bán hàng, `PhieuThuChi` (mới), `SoQuy` (mới), trang sổ quỹ (mới), `CaLamViec` (phần tính tiền két), `BusinessSettings`, `RoleSeeder` (dòng quyền của mình) · **Chỉ gọi:** `QuyTacDuyet`, `ThanhToan`
**Không làm:** sổ tiền gửi ngân hàng, hạch toán kế toán, phiếu chi trả nhà cung cấp (đã có ở KHO-04).
**Xong khi:** một ngày có bán 2.000.000đ tiền mặt, thu hộ 500.000đ, chi 300.000đ, nộp 1.500.000đ thì tồn cuối bằng tồn đầu cộng 700.000đ và bằng tiền đếm khi đóng ca; phiếu chi chưa duyệt không trừ quỹ; bấm lập hai lần chỉ ra một phiếu; thu ngân không mở được sổ quỹ; quản lý cửa hàng khác bị chặn.

### WEB-12 · Từ chối đơn trực tuyến thì tự chuyển sang cửa hàng gần kế tiếp (5)

**Nhiệm vụ:** cửa hàng không nhận được đơn thì bấm "Từ chối"; đơn tự sang cửa hàng gần khách kế tiếp còn đủ hàng; cửa hàng đó và khách đều được báo.
**Phân hệ:** DON · **Chờ:** NM-11
**Làm:**
1. Máy chủ: `XuLyDonHang::tuChoiNhan(DonHang $don, User $nguoi, string $lyDo)`, chỉ cho đơn `cho_xac_nhan`. Trong cùng giao dịch: ghi nhật ký sự kiện `tu_choi_nhan` có cửa hàng và lý do; chọn cửa hàng gần nhất trong `cuaHangDuHang` chưa từ chối đơn này; có thì chuyển đơn như `chuyen` (khóa tồn hai cửa hàng theo thứ tự id); không còn cửa hàng nào thì hủy đơn với lý do "Không cửa hàng nào nhận được đơn".
2. Báo sau khi giao dịch xong: cửa hàng mới nhận chuông như hiện nay và một thư qua `GuiThu::choCuaHang`; khách nhận thư "Đơn đã chuyển sang cửa hàng …, cách … km" qua `GuiThu::toi`. Đơn bị hủy thì khách nhận thư "Đã hủy đơn" có sẵn của `ThuTinhTrangDon`. Đơn đã trả trước bằng QR mà bị hủy thì vào danh sách Cần hoàn tiền như đơn hủy khác.
3. Giao diện: nút "Từ chối" ở trang chi tiết đơn và danh sách đơn, bắt nhập lý do; trang chi tiết hiện các cửa hàng đã từ chối.

**Được sửa:** `XuLyDonHang`, `DonHangResource` và trang chi tiết, mẫu thư chuyển đơn (mới), kiểm thử · **Chỉ gọi:** `GuiThu`, `ThuTinhTrangDon`, `GhiKho`
**Không làm:** tự từ chối khi cửa hàng quá giờ không bấm (đã có nhắc đơn chờ lâu), tách đơn cho nhiều cửa hàng.
**Xong khi:** ba cửa hàng A gần nhất, B, C xa dần: A từ chối thì đơn sang B, B từ chối thì sang C, C từ chối thì đơn hủy và khách nhận đúng một thư hủy; cửa hàng đã từ chối không bao giờ nhận lại đơn đó; hai người cùng bấm từ chối thì chỉ một lần có tác dụng; máy chủ thư hỏng thì đơn vẫn chuyển; nhân viên cửa hàng khác gọi thẳng bị từ chối.

## 7. Sửa lỗi đã thấy (phiên điều phối lập 28/12/2026)

**Dùng để:** sửa các lỗi đã ghi ở mục "Lỗi nhỏ đã thấy" trong `dieu-phoi.md` khi mọi thẻ khác chỉ còn chờ chủ. Đợt 15.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| NM-12 | ADMIN · Nhân viên và hệ thống | Quản lý cửa hàng lưu được hồ sơ cửa hàng mình | 2 | Con 1 |
| ND-09 | WEB · Tin tức và chính sách | Trang giao hàng lấy bán kính giao từ Cài đặt | 1 | Con 3 |
| QUAY-18 | ADMIN · Bán tại quầy | Siết hai chỗ hoàn tiền mặt đơn trực tuyến | 2 | Con 2 |
| VH-13 | CHUNG · Máy chủ và vận hành | Lịch dọn nhật ký hoạt động quá hạn | 1 | – |
| VH-14 | CHUNG · Máy chủ và vận hành | Tự lưu phông chữ, bỏ tải từ dịch vụ ngoài | 1 | – |

### NM-12 · Cho quản lý cửa hàng lưu được hồ sơ cửa hàng mình (2)

**Nhiệm vụ:** quản lý cửa hàng mở màn Đơn vị, sửa cửa hàng mình rồi bấm Lưu thì lưu được.
**Lỗi:** ô "Thuộc đơn vị" (`parent_id` trong `OrgUnitForm`) báo không hợp lệ vì đơn vị cha nằm ngoài phạm vi của quản lý cửa hàng.
**Làm:** người không được đổi đơn vị cha thì giữ nguyên đơn vị cha hiện có (ô chỉ đọc, máy chủ không nhận giá trị gửi lên); người có quyền thì vẫn chỉ chọn được đơn vị trong phạm vi.
**Được sửa:** `OrgUnitForm`, trang sửa đơn vị, quy tắc phân quyền đơn vị nếu cần, kiểm thử · **Không làm:** đổi cây đơn vị, đổi quyền của vai trò.
**Xong khi:** quản lý cửa hàng lưu được cửa hàng mình; gửi thẳng `parent_id` khác lên máy chủ không đổi được đơn vị cha; không mở được cửa hàng khác; `OrgScopeTest` đạt.

### ND-09 · Trang giao hàng lấy bán kính giao từ Cài đặt (1)

**Nhiệm vụ:** trang chính sách giao hàng luôn ghi đúng bán kính giao đang đặt ở Cài đặt.
**Lỗi:** bài nháp trên cơ sở dữ liệu ghi cứng "100 km", đổi Cài đặt thì trang không đổi.
**Làm:** cho nội dung trang tĩnh dùng một chỗ thay thế (ví dụ `[ban_kinh_giao]`) được thay bằng giá trị Cài đặt lúc hiển thị; lệnh `noi-dung:tao-trang-chinh-sach` sinh nội dung dùng chỗ thay thế. Không tự sửa bài trên cơ sở dữ liệu chung; ghi cách chủ sửa bài.
**Được sửa:** `BanNhapChinhSach`, phần hiển thị trang tĩnh, kiểm thử · **Không làm:** đổi nội dung pháp lý khác.
**Xong khi:** đổi bán kính ở Cài đặt thì trang giao hàng hiện số mới; bài không có chỗ thay thế vẫn hiện như cũ; chỗ thay thế không lọt vào trình soạn bài thành mã lạ.

### QUAY-18 · Siết hai chỗ hoàn tiền mặt đơn trực tuyến (2)

**Nhiệm vụ:** không đưa tiền mặt ra khỏi két khi tiền đó chưa vào két, và mọi lần bỏ một khoản hoàn tiền đều có lý do.
**Lỗi 1:** trả hàng đơn web trả khi nhận: hoàn được tiền mặt từ két dù người giao chưa nộp tiền thu hộ của đơn đó vào ca.
**Lỗi 2:** "Hủy khoản" ở hoàn tiền mặt chờ duyệt không bắt nhập lý do, dù hàng đã vào kho mà khách không được hoàn.
**Làm:** chặn hoàn tiền mặt cho đơn trả khi nhận chưa nộp thu hộ, câu báo nói rõ phải nhận tiền thu hộ vào ca trước; "Hủy khoản" bắt nhập lý do, lưu vào nhật ký. Chạm tiền nên làm theo `/openspec-propose`.
**Được sửa:** `HoanTienMat`, `HoanTienMatQuay`, phần trả hàng đơn web, kiểm thử · **Chỉ gọi:** phần nhận tiền thu hộ (QUAY-13).
**Xong khi:** đơn thu hộ chưa nộp thì không hoàn tiền mặt được, nộp rồi thì hoàn được; "Hủy khoản" không có lý do bị từ chối ở máy chủ; bấm hai lần chỉ một lần có tác dụng.

### VH-13 · Lịch dọn nhật ký hoạt động quá hạn (1)

**Nhiệm vụ:** nhật ký hoạt động chỉ giữ đúng số ngày trong `config/activitylog.php` (365 ngày).
**Làm:** đặt lệnh dọn nhật ký của thư viện vào lịch chạy hằng ngày; ghi vào hướng dẫn vận hành.
**Được sửa:** `routes/console.php`, `docs/khoi-chay-du-an.md`, kiểm thử lịch · **Không làm:** đổi số ngày giữ.
**Xong khi:** `php artisan schedule:list` có lệnh dọn; kiểm thử cho thấy bản ghi quá 365 ngày bị xóa, bản ghi mới còn.

### VH-14 · Tự lưu phông chữ, bỏ tải từ dịch vụ ngoài (1)

**Nhiệm vụ:** trang web và trang đăng nhập không gửi địa chỉ mạng của khách cho dịch vụ phông chữ bên ngoài.
**Lỗi:** `layouts/cua-hang.blade.php`, `layouts/auth/simple.blade.php` và `vite.config.js` tải phông từ `fonts.bunny.net`.
**Làm:** đóng gói phông Be Vietnam Pro, Bricolage Grotesque (và phông trang quản trị nếu cũng tải ngoài) vào tài nguyên giao diện qua Vite; bỏ dòng nói về `fonts.bunny.net` trong bản nháp chính sách dữ liệu cá nhân.
**Được sửa:** hai bố cục trên, `vite.config.js`, `resources/css`, `BanNhapChinhSach` (chỉ dòng phông chữ) · **Không làm:** đổi phông, đổi giao diện.
**Xong khi:** mở trang chủ, trang sản phẩm, trang đăng nhập không có yêu cầu nào tới `fonts.bunny.net`; chữ tiếng Việt hiện đúng phông; `npm run build` đạt.

## 8. Sửa nốt lỗi nhỏ và đóng hồ sơ (phiên điều phối lập 28/12/2026)

**Dùng để:** sửa các lỗi còn lại ở mục "Lỗi nhỏ đã thấy" trong `dieu-phoi.md` và đóng các hồ sơ OpenSpec đã làm xong, khi mọi thẻ khác chỉ còn chờ chủ. Đợt 16.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| NM-13 | ADMIN · Nhân viên và hệ thống | Dòng gợi ý ô "Thuộc đơn vị" đúng khi ô đã khóa | 1 | Con 1 |
| VH-15 | CHUNG · Máy chủ và vận hành | Phông trang quản trị hiện đúng chữ tiếng Việt | 1 | – |
| NM-14 | CHUNG · Nền móng mã nguồn | Đi lại trên trình duyệt và lưu trữ hồ sơ đã xong | 2 | – |

### NM-13 · Dòng gợi ý ô "Thuộc đơn vị" đúng khi ô đã khóa (1)

**Nhiệm vụ:** người không được đổi đơn vị cha thấy dòng gợi ý nói đúng tình trạng của ô.
**Lỗi:** ô "Thuộc đơn vị" trong `OrgUnitForm` đã khóa (NM-12) nhưng dòng gợi ý vẫn ghi "Chỉ hiện các đơn vị trong phạm vi của bạn…", như thể chọn được.
**Làm:** ô khóa thì gợi ý nói ô giữ nguyên đơn vị cha hiện có và ai đổi được; ô mở thì giữ câu cũ.
**Được sửa:** `OrgUnitForm`, kiểm thử · **Không làm:** đổi quyền, đổi cách khóa ô.
**Xong khi:** quản lý cửa hàng mở cửa hàng mình thấy câu gợi ý mới; chủ thấy câu cũ; `OrgScopeTest` đạt.

### VH-15 · Phông trang quản trị hiện đúng chữ tiếng Việt (1)

**Nhiệm vụ:** chữ có dấu ở trang quản trị và bảng điều khiển hiện cùng một phông, không lẫn phông dự phòng.
**Lỗi:** `resources/css/app.css` và `vite.config.js` dùng Instrument Sans, phông này không có bộ chữ tiếng Việt.
**Làm:** dùng phông có bộ chữ tiếng Việt đã tự lưu ở VH-14 (Be Vietnam Pro) cho các trang đang dùng Instrument Sans, vẫn tự lưu qua Vite, không tải từ dịch vụ ngoài.
**Được sửa:** `resources/css/app.css`, `vite.config.js`, giao diện Filament nếu khai báo phông riêng · **Không làm:** đổi màu, cỡ chữ, bố cục.
**Xong khi:** trang đăng nhập quản trị, bảng tổng quan, màn Bán hàng hiện chữ có dấu đúng một phông ở 375px và 1280px; không có yêu cầu tới dịch vụ phông bên ngoài; `npm run build` đạt.

### NM-14 · Đi lại trên trình duyệt và lưu trữ hồ sơ đã xong (2)

**Nhiệm vụ:** hồ sơ OpenSpec đã làm xong được lưu trữ, để đặc tả chính khớp với mã.
**Làm:** đi lại trên trình duyệt với cơ sở dữ liệu tạm mục 2.3 của `tra-hang-don-truc-tuyen` (375px) và 3.2 của `quen-dong-ca` (768px, 1024px), sửa chỗ lệch nếu có; với mỗi hồ sơ đã tick đủ danh sách việc (`bc-08-tinh-hoa-hong`, `cua-hang-nhan-don-truc-tuyen`, `nguong-duyet-giam-gia-nop-quy`, `quay-17-so-quy`, `web-03-tra-bang-qr` và hai hồ sơ trên), đối chiếu mã trên `main` rồi `openspec archive`. Hồ sơ của thẻ còn chờ chủ thì để nguyên.
**Được sửa:** `openspec/`, mã chỉ khi đi lại thấy lỗi · **Không làm:** lưu trữ hồ sơ còn mục chưa tick, đụng cơ sở dữ liệu chung `khoinghiep`.
**Xong khi:** các hồ sơ trên nằm trong `openspec/changes/archive/`; `openspec validate --all --strict` đạt; báo cáo ghi kết quả đi lại trên trình duyệt.

## 9. Sửa lỗi thấy khi thử với dữ liệu lớn (phiên điều phối lập 28/12/2026)

**Dùng để:** sửa ba lỗi thấy khi thử 5 vai trò cùng lúc trên cơ sở dữ liệu đo riêng có 100.000 đơn, 300 khách giả và một đợt mô phỏng bán hàng qua lớp nghiệp vụ thật. Đợt 17.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| QUAY-19 | ADMIN · Bán tại quầy | Nút "Xác nhận" ca hiện đủ trên màn 1280px | 1 | – |
| WEB-13 | ADMIN · Đơn hàng | Thông báo đơn mới tự xong khi đơn đã được xử lý | 2 | – |
| KHO-19 | ADMIN · Kho | Giữ hàng cho đơn trực tuyến đang chờ xác nhận | 3 | – |

### QUAY-19 · Nút "Xác nhận" ca hiện đủ trên màn 1280px (1)

**Nhiệm vụ:** quản lý thấy và bấm được nút "Xác nhận" ở trang Ca chờ xác nhận mà không phải kéo ngang.
**Lỗi:** ở 1280px và 1366px nút nằm ngoài khung (x 1334–1416px); cột "Cửa hàng" xuống ba dòng, cột "Ghi chú" chiếm chỗ.
**Làm:** sắp lại cột của `CaChoXacNhan` để nút luôn trong khung ở 1280px: ví dụ gộp cửa hàng vào dòng phụ dưới tên thu ngân khi người xem chỉ có một cửa hàng, ghi chú cho ẩn/hiện. Ở điện thoại vẫn bấm được.
**Được sửa:** `app/Modules/BanTaiQuay/Filament/Pages/CaChoXacNhan.php`, kiểm thử của trang · **Không làm:** đổi quy tắc xác nhận ca, đổi trang Ca làm.
**Xong khi:** ảnh chụp 1280px, 1366px, 375px thấy nút "Xác nhận" không cần kéo ngang; kiểm thử trang ca chờ xác nhận đạt.

### WEB-13 · Thông báo đơn mới tự xong khi đơn đã được xử lý (2)

**Nhiệm vụ:** chuông thông báo của nhân viên cửa hàng chỉ còn đơn trực tuyến đang chờ người nhận.
**Lỗi:** `XuLyDonHang::baoCuaHang` gửi "Đơn mới DH…" cho mọi người có quyền ở cửa hàng; đơn đã xác nhận, hủy hoặc giao xong thông báo vẫn chưa đọc. Thử 111 đơn thì quản lý có 107 thông báo chưa đọc, phần lớn của đơn đã xong.
**Làm:** khi đơn rời trạng thái chờ xác nhận (ai xác nhận hoặc hủy, kể cả khách hủy, hệ thống tự hủy), đánh dấu đã đọc thông báo "Đơn mới" của đơn đó cho mọi người nhận. Thông báo nên mang mã đơn trong dữ liệu để tìm đúng, không dò theo chữ tiêu đề.
**Được sửa:** `XuLyDonHang` (phần thông báo và chỗ đổi trạng thái), nơi hủy đơn khác nếu có, kiểm thử · **Không làm:** đổi ai nhận thông báo, đổi thư gửi khách, đụng phần kiểm tra tồn của `DatHang`.
**Xong khi:** kiểm thử: đơn mới báo 3 người, một người xác nhận thì cả 3 không còn thông báo chưa đọc của đơn đó; đơn bị hủy cũng vậy; thông báo của đơn khác giữ nguyên.

### KHO-19 · Giữ hàng cho đơn trực tuyến đang chờ xác nhận (3)

**Nhiệm vụ:** đơn trực tuyến khách đã đặt được thì cửa hàng xác nhận được, không bị quầy bán mất hàng trong lúc chờ.
**Lỗi:** tồn chỉ trừ khi đơn sang `dang_giao`. Thử 111 đơn có 5 đơn khách đặt được nhưng quản lý bấm xác nhận thì báo "Không đủ hàng trong kho", vì quầy đã bán hết món đó.
**Quyết định (điều phối tự chốt 28/12):** không đổi sổ kho và cột `ton_kho.so_luong`. Tính "còn bán được" = tồn trừ số lượng của các đơn trực tuyến `cho_xac_nhan` đã xếp về cửa hàng đó. Quầy bán, đặt hàng trực tuyến (chọn cửa hàng) và các màn hiện "còn" dùng số này; xác nhận đơn vẫn trừ tồn như cũ. Đơn hủy hoặc hết hạn thì tự hết giữ vì số giữ tính từ trạng thái đơn.
**Làm:** theo `/openspec-propose` (đổi cách tính tồn), tự duyệt rồi `openspec-apply-change`: một chỗ tính số đang giữ dùng chung; quầy báo rõ "còn 1, 1 đang giữ cho đơn trực tuyến"; giữ chỉ mục phù hợp cho truy vấn đơn chờ theo cửa hàng.
**Được sửa:** `app/Actions/GhiKho.php` hoặc nơi tính tồn dùng chung, `HangTaiQuay`, `DatHang` (chọn cửa hàng), `openspec/`, kiểm thử · **Không làm:** đổi sổ kho, trừ tồn sớm, đổi phần thông báo của `XuLyDonHang`.
**Xong khi:** kiểm thử: còn 2, đơn web chờ giữ 2 thì quầy không bán được và báo lý do; hủy đơn thì quầy bán được; xác nhận đơn trừ tồn đúng một lần; `openspec validate --all --strict` đạt.

## 10. Sửa nút khuất trên trang quản trị và chặn lấy hàng đang giữ (phiên điều phối lập 29/12/2026)

**Dùng để:** sửa các lỗi thấy khi rà nút trên 58 trang quản trị và 10 trang khách ở 1280px và 375px, sáng và tối, với vai chủ, thu ngân và khách; và vá chỗ hở còn lại của KHO-19. Đợt 18.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| VH-16 | ADMIN · Nhân viên và hệ thống | Thanh trên cùng trang quản trị gọn trên điện thoại | 2 | – |
| VH-17 | CHUNG · Nền móng mã nguồn | Nút cuối dòng của bảng và thẻ chuyển trang không bị khuất | 3 | – |
| KHO-20 | ADMIN · Kho | Chuyển kho không lấy hàng đang giữ cho đơn trực tuyến | 2 | – |
| VH-18 | ADMIN · Nhân viên và hệ thống | Thanh trên cùng trên điện thoại chỉ giữ bốn thứ (chủ báo sau VH-16) | 3 | – |

### VH-16 · Thanh trên cùng trang quản trị gọn trên điện thoại (2)

**Nhiệm vụ:** ở màn 375px người dùng vẫn đọc được đơn vị đang làm việc, mở được tìm kiếm, đổi ngôn ngữ và mở menu tài khoản.
**Lỗi:** ở 375px thanh trên cùng chật: ô chọn đơn vị chỉ còn chữ "C", ô tìm kiếm bị ép, ảnh đại diện bị cắt mép phải.
**Làm:** sắp lại hai thành phần chèn vào thanh trên cùng (`AdminPanelProvider` móc `GLOBAL_SEARCH_BEFORE` chọn đơn vị và `USER_MENU_BEFORE` chọn ngôn ngữ): trên màn hẹp chọn đơn vị thu thành nút có tên rút gọn hoặc biểu tượng mở danh sách, chọn ngôn ngữ chuyển vào menu tài khoản hoặc thu nhỏ; màn rộng giữ như cũ. Dùng lớp sẵn có của Filament, không thêm giao diện riêng.
**Được sửa:** `app/Providers/Filament/AdminPanelProvider.php`, `resources/views/components/chon-ngon-ngu.blade.php`, khung chọn đơn vị, kiểm thử · **Không làm:** đổi luồng `active-unit.switch`, đổi quyền theo đơn vị.
**Xong khi:** ảnh 375px và 1280px, sáng và tối, thấy đủ tên đơn vị (hoặc mở ra thấy), tìm kiếm, ngôn ngữ, ảnh đại diện không bị cắt; đổi đơn vị trên 375px vẫn đúng; `OrgScopeTest` đạt.

### VH-17 · Nút cuối dòng của bảng và thẻ chuyển trang không bị khuất (3)

**Nhiệm vụ:** ở 1280px và 375px mọi nút thao tác của dòng trong bảng bấm được mà không phải đoán có nút bị khuất.
**Lỗi:** 1280px: danh sách Đơn hàng trực tuyến cắt mất nút "Xem / Xác nhận / Từ chối". 375px: nút cuối dòng nằm ngoài khung ở Đặt chỉ tiêu cửa hàng, Đặt quy tắc hoa hồng, Chia chỉ tiêu nhân viên, Kho ảnh, Nhóm hàng, Vai trò (`shield/roles`), Bảng hoa hồng. Thẻ chuyển trang "Thuế và bảo hành" (`SanPhamForm`) và "Lịch sử chặn" (`GiamSatTruyCap`) nằm ngoài khung ở 375px. Vài nút chỉ cao 16–20px.
**Làm:** với bảng nhiều nút, gom vào `ActionGroup` hoặc cho cột phụ `visibleFrom('md')` / `toggleable`; giữ nút chính của dòng hiện ngay. Thẻ chuyển trang cho cuộn ngang hoặc rút ngắn nhãn. Nút nhỏ đưa về cỡ bấm tối thiểu 24px theo lớp của Filament. Không đổi hành vi nút.
**Được sửa:** `DonHangResource`, ba trang `BaoCao` nêu trên, `AnhResource`, `NhomHangResource`, bảng hoa hồng, `SanPhamForm`, `GiamSatTruyCap`, kiểm thử trang · **Không làm:** đổi quyền, đổi nghiệp vụ của nút, viết lại bảng.
**Xong khi:** quét lại các trang trên ở 1280px và 375px không còn nút ngoài khung; ảnh chụp mỗi trang; kiểm thử trang liên quan và `composer ci:check` đạt.

### KHO-20 · Chuyển kho không lấy hàng đang giữ cho đơn trực tuyến (2)

**Nhiệm vụ:** hàng đã giữ cho đơn trực tuyến chờ xác nhận (KHO-19) không bị phiếu chuyển kho mang đi.
**Lỗi:** `ChuyenKho::xuat` chỉ so với `ton_kho.so_luong`, chưa trừ số đang giữ của `GiuHang::theo`; chuyển đi rồi thì đơn trực tuyến không xác nhận được.
**Quyết định (điều phối tự chốt 29/12):** chuyển kho chỉ xuất được phần "còn bán được" (tồn trừ đang giữ), báo rõ "còn X, Y đang giữ cho đơn trực tuyến". Kiểm kê ghi số đếm thật nên không chặn, chỉ cảnh báo khi tồn sau kiểm kê nhỏ hơn số đang giữ. Tìm thêm chỗ xuất kho khác (trả nhà cung cấp nếu có) và áp cùng quy tắc.
**Làm:** theo `/openspec-update-change` trên đặc tả `giu-hang-don-truc-tuyen` hoặc `/openspec-propose` mới, tự duyệt rồi làm; khóa tồn trước khi đọc số giữ như `DatHang`.
**Được sửa:** `app/Actions/ChuyenKho.php`, `app/Actions/KiemKe.php` (cảnh báo), `GiuHang` nếu cần, `openspec/`, kiểm thử · **Không làm:** đổi sổ kho, trừ tồn sớm, đổi cách tính giữ hàng.
**Xong khi:** kiểm thử: còn 3, giữ 2 thì chuyển 2 bị từ chối kèm lý do, chuyển 1 được; kiểm kê về 1 khi giữ 2 vẫn lưu và có cảnh báo; `openspec validate --all --strict` và `composer ci:check` đạt.

### VH-18 · Thanh trên cùng trên điện thoại chỉ giữ bốn thứ (3)

**Nhiệm vụ:** ở màn 320–639px thanh trên cùng gọn, không nút nào chồng hay tràn; vẫn đổi được đơn vị và ngôn ngữ.
**Lỗi (chủ báo 29/12 sau VH-16, điều phối đo lại):** thanh vẫn nhét 6 thứ (thanh bên, đơn vị, tìm kiếm, chuông, ngôn ngữ, ảnh đại diện) và không xuống dòng nên các nút bị bóp: số đếm của chuông đè nút ngôn ngữ 6px, chuông cách nút ngôn ngữ 2px; ảnh đại diện tràn qua lề phải 11px ở 375px, khung còn 15px ở 320px; ô tìm kiếm ở 320px chỉ hiện "Tìm kiế"; nút đơn vị chỉ còn biểu tượng, cách đều lệch (8px và 40px); nút ngôn ngữ khác kiểu (nền xám, viền, màu xanh); nút mở thanh bên rộng 27px; nhãn chuông cho trình đọc màn hình là tiếng Anh "Notifications, … unread notifications". Tiêu đề trang viết hoa không đều ("Sản Phẩm", "Đơn Trực Tuyến" so với "Khách hàng").
**Quyết định (điều phối tự chốt 29/12):** dưới 640px thanh chỉ giữ nút thanh bên, ô tìm kiếm (dãn hết phần còn lại), chuông, ảnh đại diện. Chọn đơn vị chuyển lên đầu thanh bên (móc `SIDEBAR_NAV_START`), hiện đủ tên đơn vị và vai trò, bấm mở danh sách như cũ. Chọn ngôn ngữ chuyển vào menu tài khoản (móc `USER_MENU_PROFILE_AFTER`, dùng lại kiểu `nn--tai-khoan` của trang khách). Từ 640px giữ như hiện nay.
**Làm:** sửa hai móc trong `AdminPanelProvider` theo cỡ màn; nút thanh bên vùng chạm 40px; thêm câu dịch tiếng Việt cho nhãn chuông (`lang/vendor/filament-panels/vi/layout.php`); tắt viết hoa mọi chữ đầu của nhãn Resource (`$hasTitleCaseModelLabel = false` hoặc cấu hình chung). Dùng lớp CSS sẵn có của Filament.
**Được sửa:** `app/Providers/Filament/AdminPanelProvider.php`, `resources/views/filament/active-unit-switcher.blade.php`, `resources/views/components/chon-ngon-ngu.blade.php`, `resources/css/ngon-ngu.css`, `lang/vendor/`, các Resource nếu cần, kiểm thử · **Không làm:** đổi luồng `active-unit.switch`, đổi quyền theo đơn vị, sửa bảng (bảng Sản phẩm kéo ngang để thẻ khác).
**Xong khi:** ảnh 320, 375, 390, 768 và 1280px, vai chủ và thu ngân: không nút nào chồng hay tràn, ô tìm kiếm đọc đủ chữ gợi ý; đổi đơn vị từ thanh bên và đổi ngôn ngữ từ menu tài khoản ở 375px đều đúng; tiêu đề viết hoa thống nhất; `OrgScopeTest` và `composer ci:check` đạt.

## 11. Sửa trang khách theo rà soát thiết kế (phiên điều phối lập 29/12/2026)

**Dùng để:** sửa 5 lỗi nặng thấy khi rà soát thiết kế trang khách (`/impeccable critique`, hai đánh giá độc lập, 23/40 điểm; bản lưu `.impeccable/critique/2026-12-29T04-47-38Z__127-0-0-1.md`). Đợt 19.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| WEB-14 | WEB · Mua hàng | Nơi giao nói thật và đi xuyên tới giỏ; khách chưa đăng nhập thấy đủ biểu mẫu | 3 | – |
| WEB-15 | WEB · Mua hàng | Hộp chọn phiên bản theo vùng giao; bỏ khoảng trống trang chi tiết; thông báo thêm giỏ tự tắt | 2 | – |

### WEB-14 · Nơi giao nói thật và đi xuyên tới giỏ; khách chưa đăng nhập thấy đủ biểu mẫu (3)

**Nhiệm vụ:** khách biết trang đang tính khoảng cách từ đâu, tới giỏ không phải chọn lại; khách chưa đăng nhập thấy trước mọi thứ phải điền.
**Lỗi:** chưa chọn nơi giao thì `NoiGiao` dùng phường mặc định (`MAC_DINH = 166`, Cầu Giấy): đầu trang ghi "Chọn nơi giao" nhưng trong trang ghi "Có sẵn quanh phường Cầu Giấy" và mọi khoảng cách tính từ đó; tới giỏ `daChon()` rỗng nên ô tỉnh, phường trống, bấm đặt báo thiếu địa chỉ. Khách chưa đăng nhập ở giỏ chỉ thấy ô địa chỉ, "Thanh toán khi nhận hàng" và nút "Đăng nhập để đặt hàng"; ô người nhận và lựa chọn QR chỉ hiện sau đăng nhập và xác nhận email.
**Quyết định (điều phối tự chốt 29/12):** không bật hộp hỏi chặn màn hình khi mới vào. Khi đang dùng mặc định, mọi chỗ ghi rõ "Đang xem quanh {phường} · Đổi" (đầu trang và dòng "Có sẵn quanh…"). Ở giỏ, điền sẵn phường đang xem kèm câu "Giao đến {phường}? Đổi". Khách chưa đăng nhập thấy đủ biểu mẫu (người nhận, địa chỉ, cả hai cách trả); dữ liệu đã gõ giữ trong phiên qua bước đăng nhập và xác nhận email; nút đổi thành "Tiếp tục: đăng nhập để xác nhận đơn" kèm một dòng lý do. Vẫn bắt buộc có tài khoản như hiện nay.
**Được sửa:** `NoiGiao.php`, `⚡noi-giao.blade.php`, `⚡gio-hang.blade.php`, `⚡trang-chu.blade.php` và `the-san-pham.blade.php` (chỉ câu "quanh…"), kiểm thử · **Không làm:** đổi cách tính khoảng cách, đổi `DatHang`, bỏ yêu cầu tài khoản, sửa hộp chọn phiên bản, `cua-hang.css` phần `.ct-kho`, thông báo thêm giỏ (thuộc WEB-15).
**Xong khi:** kiểm thử: chưa chọn nơi giao thì trang ghi "Đang xem quanh"; giỏ điền sẵn phường đó và đặt được; khách chưa đăng nhập thấy ô người nhận và hai cách trả; gõ xong, đăng nhập, quay lại giỏ còn nguyên dữ liệu. Ảnh 390px và 1280px. `composer ci:check` đạt.

### WEB-15 · Hộp chọn phiên bản theo vùng giao; bỏ khoảng trống trang chi tiết; thông báo thêm giỏ tự tắt (2)

**Nhiệm vụ:** khách không thêm được món không giao tới mình; trang chi tiết không cuộn vào khoảng trống; thông báo thêm giỏ không che hàng.
**Lỗi:** (1) `TrangMuaHang::bienTheDeChon()` bật phiên bản nếu bất kỳ cửa hàng nào có hàng (`GiuHang::conHang` trên mọi cửa hàng), kể cả ngoài vùng giao, tới bước đặt mới báo "Không cửa hàng nào giao được"; trang chi tiết đã đúng nhờ `DanhMucWeb::giaoDuoc(ganNhat(...))`. (2) Trang chi tiết 1280px cao 5.464px, chân trang hết ở 2.057px: chữ ẩn `.an-chu` (`position:absolute`) trong danh sách cửa hàng `.ct-kho` (`overflow:auto`, không `position`) thoát khung cuộn. (3) `thongBao` "Đã thêm … vào giỏ." không bao giờ xóa, che thẻ trên điện thoại, không có nút đóng hay "Xem giỏ".
**Làm:** (1) tính còn hàng từng phiên bản trong hộp chọn bằng cùng cách của trang chi tiết; dòng bị khóa ghi "Hết quanh bạn". (2) thêm `.ct-kho{position:relative}`, soát các khung `overflow:auto` khác chứa `.an-chu`. (3) thông báo tự tắt sau khoảng 4 giây, có nút đóng và liên kết "Xem giỏ hàng".
**Được sửa:** `TrangMuaHang.php`, `partials/hop-chon.blade.php`, `resources/css/cua-hang.css`, `components/dau-trang.blade.php`, kiểm thử · **Không làm:** đổi danh sách phiên bản thành nút chọn theo nhóm, đổi `NoiGiao` hay giỏ hàng (thuộc WEB-14).
**Xong khi:** kiểm thử: phiên bản chỉ còn ở cửa hàng ngoài vùng giao thì hộp chọn khóa dòng đó; trang chi tiết 1280px có `scrollHeight` sát chân trang; thông báo tự tắt và có nút đóng. Ảnh 390px và 1280px. `composer ci:check` đạt.

## 12. Trang khách: 15 lỗi "Nên sửa" của bản rà soát thiết kế (phiên điều phối lập 29/12/2026)

**Dùng để:** sửa 15 lỗi mức "Nên sửa" trong bản rà soát thiết kế trang khách (`.impeccable/critique/2026-12-29T04-47-38Z__127-0-0-1.md`). Đợt 20. Chia thẻ theo tệp để năm thẻ chạy song song; `resources/css/cua-hang.css` dùng chung, mỗi thẻ chỉ sửa khối luật của phần mình và thêm luật mới vào cuối khối đó.

| Mã | Module | Việc | Điểm | Người giữ |
|---|---|---|---|---|
| WEB-16 | WEB · Mua hàng | Giỏ hàng nói ai giao, tổng cộng, hoàn tác khi bỏ món, kiểm tra giao được ngay khi có nơi giao | 3 | – |
| WEB-17 | WEB · Mua hàng | Trang chi tiết: giá đúng hàng lựa chọn, giá và nút mua trong màn đầu điện thoại, không thành ngõ cụt khi hết quanh | 2 | – |
| WEB-18 | WEB · Mua hàng | Trang chủ và trang cửa hàng: bớt danh sách cửa hàng, bỏ danh mục lặp, bộ lọc gọn | 2 | – |
| WEB-19 | WEB · Mua hàng | Thêm nhanh chọn theo nhóm như trang chi tiết, tên phiên bản không lặp, lỗi thêm giỏ nói đúng một lý do | 3 | – |
| WEB-20 | WEB · Mua hàng | Đầu trang điện thoại gọn, ẩn khi cuộn xuống; chỗ hỏi trợ giúp | 2 | – |

### WEB-16 · Giỏ hàng nói ai giao, tổng cộng, hoàn tác khi bỏ món, kiểm tra giao được sớm (3)

**Lỗi:** "Tạm tính" không có tổng cuối; giỏ không nói cửa hàng nào giao, không nói cửa hàng sẽ gọi xác nhận; bấm "Xóa" là mất món, không hoàn tác; thiếu hàng hay ngoài vùng chỉ lộ ra khi bấm đặt (`⚡gio-hang.blade.php:145,152,165-175`, `DatHang::chonCuaHang`).
**Quyết định (điều phối tự chốt 29/12):** đổi "Tạm tính" thành "Tổng cộng" (chưa có phí giao nên không thêm dòng phí). Khi đã có nơi giao, chạy bản chỉ đọc của `DatHang::chonCuaHang` (không ghi gì, không giữ hàng) và hiện "Giao bởi {cửa hàng} ({km} km) · cửa hàng gọi xác nhận trước khi giao", hoặc báo thiếu cạnh đúng món. Bỏ món thì hiện "Đã bỏ {tên}. Hoàn tác" khoảng 5 giây. Thêm tiêu đề "Giao đến đâu?" cho khối địa chỉ.
**Được sửa:** `⚡gio-hang.blade.php`, `DatHang.php` (chỉ tách phần chọn cửa hàng thành hàm dùng chung, không đổi cách chọn hay cách tính tiền), khối CSS giỏ hàng, kiểm thử · **Không làm:** phí giao, đổi luật chọn cửa hàng, `NoiGiao`, các trang khác.
**Xong khi:** kiểm thử: giỏ có nơi giao hiện đúng cửa hàng sẽ giao (khớp cửa hàng mà đặt hàng chọn); thiếu hàng báo cạnh món; bỏ món rồi hoàn tác thì món trở lại đúng số lượng. Ảnh 390px và 1280px. `composer ci:check` đạt.

### WEB-17 · Trang chi tiết: giá đúng hàng, mua được ngay màn đầu, không ngõ cụt (2)

**Lỗi:** giá ghi ở nhóm màu (5 nút cùng một giá) thay vì nhóm dung lượng là nơi giá đổi (`⚡san-pham.blade.php:326`); trên 390px giá ở khoảng y 630, nút "Mua ngay" ở y 1.077, thanh mua dính chỉ hiện sau khi cuộn qua nút (`:238`); khi hết quanh khách thì hai nút khóa, không có gì làm tiếp (`:334-357`).
**Làm:** chỉ ghi giá (hoặc phần chênh "+X đ") ở nhóm lựa chọn có giá khác nhau. Thanh mua dính hiện bất cứ lúc nào khối nút mua không nằm trong màn hình (trên hoặc dưới), dùng `IntersectionObserver`. Khi không giao được: thêm nút "Đổi nơi giao" (mở hộp chọn nơi giao, sự kiện `mo-noi-giao`) và liên kết gọi cửa hàng gần nhất còn hàng (số điện thoại thật của cửa hàng trong dữ liệu).
**Được sửa:** `⚡san-pham.blade.php`, khối CSS `.ct-*`, kiểm thử · **Không làm:** gợi ý món tương tự, đổi cách tính giao được, hộp chọn ở thẻ sản phẩm (WEB-19).
**Xong khi:** kiểm thử: giá chỉ hiện ở nhóm có giá khác nhau; khi không giao được có "Đổi nơi giao" và số gọi cửa hàng. Ảnh 390px cho thấy thanh mua ngay khi mở trang. `composer ci:check` đạt.

### WEB-18 · Trang chủ và trang cửa hàng gọn hơn (2)

**Lỗi:** trang chủ liệt kê cả 50 cửa hàng, ở 390px chiếm gần nửa trang (`⚡trang-chu.blade.php:234-251`); danh mục lặp ở thanh danh mục, ô danh mục, cây bên trái và chip (`⚡trang-chu.blade.php:89-93,152-165`, `⚡cua-hang.blade.php:374-378,405-417,435-462`); bộ lọc mở sẵn cả 7 nhóm, khoảng 2.160px, nhóm màu 17 lựa chọn, "Còn hàng, giao được" nằm cuối (`⚡cua-hang.blade.php:465`, `nhomLoc()` 247-282).
**Quyết định (điều phối tự chốt 29/12):** trang chủ hiện 3 cửa hàng gần nhất, phần còn lại thu trong nút "Xem tất cả {n} cửa hàng" mở ngay tại chỗ (chưa làm trang tìm cửa hàng riêng). Trang chủ bỏ thanh danh mục trùng với ô danh mục (giữ ô). Trang cửa hàng trên máy tính: cây bên trái bỏ cấp đầu khi thanh danh mục đang hiện; chip chỉ cho danh mục con. Bộ lọc: "Còn hàng, giao được" lên đầu; chỉ mở hai nhóm đầu; nhóm nhiều hơn 6 lựa chọn hiện 6 và nút "Xem thêm".
**Được sửa:** `⚡trang-chu.blade.php`, `⚡cua-hang.blade.php` (trừ câu "Đang xem quanh" của WEB-14), khối CSS trang chủ, cửa hàng, bộ lọc, kiểm thử · **Không làm:** trang tìm cửa hàng, đổi cách lọc hay đếm, thẻ sản phẩm.
**Xong khi:** kiểm thử: trang chủ hiện 3 cửa hàng và nút xem tất cả; bộ lọc giao được đứng đầu; lọc theo màu ẩn sau "Xem thêm" vẫn hoạt động. Ảnh 390px và 1280px. `composer ci:check` đạt.

### WEB-19 · Thêm nhanh chọn theo nhóm, tên phiên bản không lặp, lỗi thêm giỏ rõ một lý do (3)

**Lỗi:** hộp thêm nhanh liệt kê phẳng 10 dòng kiểu "iPhone 17 256GB - 512GB / Tím", khác trang chi tiết chọn dung lượng rồi màu (`partials/hop-chon.blade.php:50-58`); tên phiên bản lặp hoặc mâu thuẫn "iPhone 17 256GB - 256GB" (`TienIch::tenBienThe`); thêm giỏ lỗi thì báo gộp ba lý do (`TrangMuaHang::themBienThe`, `GioHang::them` trả `bool`).
**Làm:** hộp thêm nhanh dùng nút chọn theo nhóm thuộc tính như `.ct-chon` của trang chi tiết, giữ cách tính "giao được" của WEB-15. `TienIch::tenBienThe` bỏ giá trị thuộc tính đã có trong tên sản phẩm. `GioHang::them` trả lý do (ví dụ một enum hoặc chuỗi mã) để báo đúng một câu: "Mỗi món tối đa {n} chiếc", "Giỏ tối đa {n} món", "Món này vừa ngừng bán". Cập nhật mọi nơi gọi.
**Được sửa:** `partials/hop-chon.blade.php`, `TrangMuaHang.php`, `GioHang.php`, `TienIch.php` (chỉ `tenBienThe`), khối CSS hộp chọn, kiểm thử · **Không làm:** đổi tên sản phẩm trong dữ liệu, trang chi tiết (WEB-17), giỏ hàng (WEB-16).
**Xong khi:** kiểm thử: hộp chọn có nhóm dung lượng và màu, phiên bản ngoài vùng giao vẫn khóa; `tenBienThe` không lặp giá trị đã có trong tên; ba lý do lỗi ra ba câu khác nhau. `composer ci:check` đạt.

### WEB-20 · Đầu trang điện thoại gọn, ẩn khi cuộn xuống; chỗ hỏi trợ giúp (2)

**Lỗi:** trên điện thoại phần dính (đầu trang khoảng 170px cộng thanh mua khoảng 70px) chiếm khoảng 240/844px; đầu trang dành 2 trong 4 chỗ cho ngôn ngữ và sáng tối (`components/dau-trang.blade.php:12-34`); không có chỗ hỏi trợ giúp nào ngoài số cửa hàng trong "Còn ở đâu" (`layouts/cua-hang.blade.php:47-80`).
**Quyết định (điều phối tự chốt 29/12):** dưới 640px, hàng nơi giao và tìm kiếm ẩn khi cuộn xuống, hiện lại khi cuộn lên; chọn ngôn ngữ và sáng tối chuyển xuống chân trang, đầu trang giữ giỏ và tài khoản. Thêm cài đặt "Số điện thoại hỗ trợ" (để trống mặc định, chủ tự điền ở trang cài đặt kinh doanh) — chỉ hiện ở chân trang khi đã điền; không bịa số. Chân trang liệt kê các trang tĩnh đang có (`trang/{duongDan}`) như hiện nay.
**Chủ đổi lại (29/12 tối):** nút ngôn ngữ và sáng tối nằm ở đầu trang trên mọi cỡ màn hình, không còn ở chân trang; các phần khác của quyết định trên giữ nguyên.
**Được sửa:** `components/dau-trang.blade.php`, `layouts/cua-hang.blade.php`, `BusinessSettings` và tệp thay đổi cài đặt cho trường mới, trang cài đặt kinh doanh (thêm một ô), khối CSS đầu trang và chân trang, kiểm thử · **Không làm:** viết nội dung chính sách giao hàng hay đổi trả, đổi giỏ hàng (WEB-16) hay trang chi tiết (WEB-17).
**Xong khi:** kiểm thử: điện thoại không còn nút ngôn ngữ và sáng tối trên đầu trang mà có ở chân trang; số hỗ trợ chỉ hiện khi đã điền. Ảnh 390px khi cuộn xuống và cuộn lên. `composer ci:check` đạt.
