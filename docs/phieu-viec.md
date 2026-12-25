# Phiếu việc theo module

**Lập ngày:** 24/12/2026 · **Trạng thái:** đã đưa lên [bảng Trello](https://trello.com/b/8NucHDJC) ngày 24/12/2026
**Gồm:** 16 module, 51 thẻ cần làm. Thẻ đang chờ nghiệm thu chỉ nhắc tên ở module của nó.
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

Mỗi người giữ trọn vài module, làm từ máy chủ đến giao diện, không còn cảnh người này chờ người kia trên cùng một thẻ. Bảng này là **đề xuất**; bảng ở [phan-cong-the.md](phan-cong-the.md) còn hiệu lực đến khi chủ đồng ý đổi người.

| Người | Module giữ | Số thẻ | Điểm | Thứ tự |
|---|---|---|---|---|
| **Con 1** | ADMIN · Dashboard, ADMIN · Hàng hóa, ADMIN · Kho, ADMIN · Nhân viên và hệ thống, ADMIN · Doanh số và hoa hồng, CHUNG · Nền móng mã nguồn | 13 | 42 | NM-09 → BC-05 → BC-06 → BC-04 → KHO-14 → QUAY-14 → BC-01 → BC-02 → BC-07 → BC-08 → BC-09 → BC-10; VH-11 khi duyệt thiết kế |
| **Con 2** | ADMIN · Bán tại quầy, ADMIN · Đơn hàng, CHUNG · Thanh toán QR | 15 | 50 | NM-08 → QUAY-03 → 04 → 06 → 07 → 08 → 09 → 15 → 16 → 05 → 10 → 12 → 13; WEB-06 và BC-03 khi tới lượt |
| **Con 3** | ADMIN · Khách hàng và điểm, ADMIN · Bài viết và bình luận, WEB · Mua hàng, WEB · Tài khoản khách, WEB · Tin tức và chính sách | 12 | 36 | ND-06 → ND-07 → WEB-08 → WEB-07 → KH-02 → KH-04 → KH-03 → KH-05 → WEB-03; ND-04, WEB-02, ND-08 khi hết vướng |
| **Người thứ tư, chưa cần ngay** | CHUNG · Hóa đơn điện tử, CHUNG · Máy chủ và vận hành | 11 | 35 | HD-01 → 02 → 03; VH-01 → 02, 03, 04 → 05, 07 → 08 → 09 |

- **Bắt đầu:** NM-09 làm trước, một mình, vì chạm hơn 30 tệp. Xong thì ba người chạy cùng lúc: NM-08, ND-06, BC-05.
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
| QĐ-19 | Dành một số điện thoại công ty nhận tin xác minh | Số điện thoại và người trực số đó | 21/03/2027 | WEB-07 |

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

**Người giữ (đề xuất):** Con 1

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

**Ai dùng:** thu ngân; quản lý duyệt tại máy bằng mã PIN.

**Các phần trong module**

1. **Ca làm** (`/admin/ca-lam`) · Đã có mở và đóng ca. Chưa mở ca thì không bán được. Thẻ: QUAY-01
2. **Màn hình bán** (`/admin/ban-hang`) · Đã có, chờ thử máy quét thật. Quét mã, tìm theo tên, sửa số lượng, thấy tổng tiền. Thẻ: QUAY-02
3. **Thu tiền** · Cần làm. Nhập tiền khách đưa, tính tiền thối, lưu đơn, trừ tồn, ghi bảo hành; bấm hai lần chỉ ra một đơn. Trả được nhiều cách trên một đơn. Thẻ: QUAY-03, QUAY-09
4. **Quyền bán hàng** · Cần làm. Quyền riêng cho bán tại quầy, tách khỏi quyền xử lý đơn trên trang web. Thẻ: QUAY-04
5. **Duyệt bằng mã PIN** · Đã có phần máy chủ và chỗ đặt PIN; còn hộp nhập PIN. Thẻ: QUAY-06
6. **Giảm giá** · Cần làm. Tới 10% thu ngân tự giảm, hơn thì quản lý nhập PIN. Thẻ: QUAY-07
7. **Hủy đơn** · Cần làm. Chỉ khi ca còn mở, cần PIN và lý do; hàng về kho, tiền ra khỏi két. Thẻ: QUAY-08
8. **Đổi và trả hàng** · Cần làm. Trong 7 ngày, tại cửa hàng đã bán, không trả quá số đã mua. Thẻ: QUAY-10
9. **In hóa đơn, mở két** · Cần làm. Tự dựng mẫu 80 mm và in thẳng từ trình duyệt. Thẻ: QUAY-05
10. **Chốt két** · Cần làm. Đếm tiền, so với số dự kiến, quản lý xác nhận ca; nhận tiền thu hộ của người giao. Thẻ: QUAY-12, QUAY-13
11. **Tra cứu hóa đơn và bảo hành** (`/admin/tra-cuu-hoa-don`) · Đã có. Thẻ: QUAY-11

**Không thuộc module này:** sinh mã QR (CHUNG · Thanh toán QR), tính điểm (ADMIN · Khách hàng và điểm), hóa đơn gửi cơ quan thuế (CHUNG · Hóa đơn điện tử).

**Ranh giới mã:** `CaLamViec`, `HangTaiQuay`, `BanTaiQuay` (mới), màn hình `BanHang`. Muốn trừ tồn thì gọi phần dùng chung của module ADMIN · Đơn hàng, không tự sửa kho.

**Người giữ (đề xuất):** Con 2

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

### QUAY-06 · Làm hộp nhập mã PIN dùng chung (3, còn mục 2)

**Nhiệm vụ:** quản lý nhập PIN ngay trên máy của thu ngân để duyệt một việc.
**Phân hệ:** QUAY, dùng `MaPin` của NEN · **Chờ:** không có. Mục 1, 3, 4 đã xong
**Làm:** một thành phần dùng lại gồm ô chọn người duyệt (`MaPin::nguoiDuyet`) và ô PIN 6 số. Thành phần chỉ **thu** hai giá trị rồi gửi kèm hành động; kiểm PIN nằm trong hành động ở máy chủ (`MaPin::kiem`).
**Được sửa:** thành phần mới trong `app/Filament/Pages/Concerns` · **Chỉ gọi:** `MaPin`
**Không làm:** nút giảm giá, nút hủy đơn. Không gửi kết quả "PIN đúng" về trình duyệt rồi tin nó.
**Xong khi:** sai PIN thì báo ngay trong hộp, xóa ô PIN, giữ giỏ; sai 5 lần thì hiện số phút còn khóa. Thẻ đóng cùng QUAY-07, là nơi đầu tiên dùng hộp này.

### QUAY-07 · Thêm giảm giá trên đơn (2)

**Nhiệm vụ:** thu ngân giảm theo % hoặc số tiền; vượt ngưỡng thì phải có quản lý nhập PIN.
**Phân hệ:** QUAY · **Chờ:** QUAY-03, QUAY-06
**Làm:**
1. Máy chủ: `BanTaiQuay::hoanThanh` nhận thêm giảm giá và người duyệt, PIN. Ngưỡng đọc từ `BusinessSettings::discount_approval_percent`. Ghi `tien_giam_gia`, `nguoi_duyet_giam_gia_id`.
2. Giao diện: ô giảm giá trong hộp thu tiền, hiện tổng sau giảm; vượt ngưỡng thì mở hộp PIN.

**Được sửa:** `BanTaiQuay`, trait thu tiền · **Chỉ gọi:** `MaPin`, `BusinessSettings`
**Không làm:** giảm giá từng dòng, mã khuyến mãi.
**Xong khi:** giảm đúng 10% không cần PIN; hơn 10% một đồng thì cần; giảm quá tổng đơn bị từ chối; thu ngân tự nhập PIN của mình bị từ chối.

### QUAY-08 · Cho hủy đơn đã thu tiền trong ca (3)

**Nhiệm vụ:** quản lý nhập PIN để hủy một đơn vừa bán sai khi ca còn mở; hàng về kho, tiền ra khỏi két.
**Phân hệ:** QUAY, DON · **Chờ:** QUAY-03, QUAY-06, NM-08† · **Đã chốt:** PIN tại máy, chỉ khi ca còn mở; ca đã đóng thì dùng trả hàng (QĐ-11)
**Làm:**
1. Máy chủ: `App\Actions\HuyDonTaiQuay::huy(User $thuNgan, int $don, string $lyDo, int $nguoiDuyet, string $pin): void`. Khóa đơn và ca, cộng lại tồn theo giá vốn đã xuất, ghi `thanh_toan` âm vào ca, đổi `trang_thai` = `da_huy`, lưu `nguoi_huy_id`, `nguoi_duyet_huy_id`, `ly_do_huy`.
2. Giao diện: danh sách đơn của ca đang mở, nút "Hủy đơn" mở hộp lý do và PIN.

**Được sửa:** `HuyDonTaiQuay` (mới), trang danh sách đơn trong ca (mới) · **Chỉ gọi:** `MaPin`, `CaLamViec`, phần cộng lại tồn của NM-08
**Không làm:** hủy đơn của ca đã đóng, hủy một phần đơn.
**Xong khi:** hủy xong tồn và tiền trong ca trở về như trước khi bán; hủy lần hai bị từ chối; đơn ở ca đã đóng bị từ chối và câu báo chỉ sang trả hàng.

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
5. **Thư báo đơn cho khách và cửa hàng** · Cần làm. Thư khi đã đặt, đang giao, đã giao, đã hủy; nhắc cửa hàng khi đơn chờ lâu. Thẻ: WEB-06
6. **Đổi người bán của đơn** · Cần làm. Chỉ quản lý đổi được, có ghi lại ai đổi. Thẻ: BC-03

**Không thuộc module này:** bước khách đặt hàng (WEB · Mua hàng), bán tại quầy (ADMIN · Bán tại quầy).

**Ranh giới mã:** bảng `don_hang`, `chi_tiet_don_hang`, `thanh_toan`; lớp `XuLyDonHang`, `TraCuuHoaDon`; màn hình `DonHang`. Khi đơn xong hoặc bị hủy thì phát sự kiện, module điểm, hoa hồng, hóa đơn tự nghe.

**Người giữ (đề xuất):** Con 2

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

**Người giữ (đề xuất):** Con 1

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

**Người giữ (đề xuất):** Con 1

## ADMIN · Khách hàng và điểm

**Dùng để:** nhận ra khách quen bằng số điện thoại, tích điểm và xếp hạng.

**Ai dùng:** thu ngân, quản lý.

**Các phần trong module**

1. **Danh sách và hồ sơ khách** (`/admin/khach-hang`) · Đã có. Lịch sử mua, bảo hành. Thẻ: KH-01
2. **Tích điểm** · Cần làm. Đơn hoàn thành thì tự cộng, 10.000đ được 1 điểm, mỗi đơn chỉ cộng một lần. Thẻ: KH-02
3. **Đổi điểm** · Cần làm. Trừ tiền ngay lúc trả tại quầy, 1 điểm bằng 100đ, không đổi quá số điểm có. Thẻ: KH-03
4. **Hạng Bạc, Vàng, Kim cương** · Cần làm. Tính từ số tiền mua trong 12 tháng gần nhất: 5, 20, 50 triệu. Thẻ: KH-04
5. **Thu hồi điểm** · Cần làm. Khi khách trả hàng hoặc đơn bị hủy. Thẻ: KH-05

**Không thuộc module này:** trang tài khoản khách tự xem (WEB · Tài khoản khách).

**Ranh giới mã:** bảng `khach_hang`, `lich_su_diem`; mô hình `KhachHang`, lớp `TichDiem`, `DoiDiem` (mới). Tự nghe sự kiện "đơn đã xong", màn hình bán hàng không phải tính điểm.

**Người giữ (đề xuất):** Con 3

### KH-02 · Tích điểm khi đơn hoàn thành (3)

**Nhiệm vụ:** đơn quầy hoặc đơn trực tuyến hoàn thành thì khách tự được cộng điểm.
**Phân hệ:** KH, nghe DON · **Chờ:** QUAY-03
**Làm:**
1. Tạo sự kiện `App\Events\DonHoanThanh` (mang mã đơn), phát trong giao dịch ở `BanTaiQuay::hoanThanh` và `XuLyDonHang::hoanThanh`. Hoa hồng (BC-08) và hóa đơn (HD-02) dùng lại sự kiện này.
2. `App\Actions\TichDiem` nghe sự kiện, ghi một dòng `lich_su_diem` lý do `tich_diem`. Mức đọc từ `BusinessSettings::loyalty_amount_per_point`, phần lẻ bỏ. Đơn không có khách thì bỏ qua.
3. Thêm ràng buộc không trùng (`don_hang_id`, `ly_do`) cho `lich_su_diem`. Sửa tệp tạo bảng nên phải báo chủ trước khi dựng lại cơ sở dữ liệu chung.
4. Lệnh cộng bù cho đơn đã hoàn thành trước đây, chạy lại không cộng thêm.

**Được sửa:** `TichDiem`, `DonHoanThanh` (mới), một dòng phát sự kiện ở hai lớp trên (báo người giữ ADMIN · Bán tại quầy trước khi sửa `BanTaiQuay`) · **Chỉ gọi:** `KhachHang::diem`
**Không làm:** đổi điểm, hạng, trừ điểm.
**Xong khi:** đơn 105.000đ được 10 điểm; hoàn thành hai lần chỉ cộng một lần; chạy lệnh bù hai lần ra cùng số điểm.

### KH-03 · Đổi điểm thành tiền tại quầy (3)

**Nhiệm vụ:** khách dùng điểm để trừ tiền ngay lúc trả.
**Phân hệ:** KH cấp hàm, QUAY gắn vào màn hình · **Chờ:** KH-02
**Làm:**
1. `App\Actions\DoiDiem::tru(int $khach, int $soDiem, int $don): int`, gọi trong giao dịch bán: khóa dòng khách, kiểm đủ điểm, ghi dòng âm lý do `doi_diem`, trả số tiền trừ theo `loyalty_point_value`. Ghi hợp đồng.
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

**Ranh giới mã:** `OrgUnit`, `StaffAssignment`, `Role`, `QuyTacDuyet`, `MaPin`, `BusinessSettings`; tệp `RoleSeeder` và `config/filament-shield.php`. Người giữ module này giữ hai tệp đó, người khác chỉ thêm dòng của mình.

**Người giữ (đề xuất):** Con 1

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
5. **Soạn bài kiểu WordPress** · Cần làm, thiết kế chưa duyệt. Kéo thả khối, hộp SEO, xem trước bản nháp. Thẻ: ND-08

**Không thuộc module này:** trang tin khách đọc (WEB · Tin tức và chính sách).

**Ranh giới mã:** bảng `bai_viet`, `chuyen_muc`, `danh_gia`, `binh_luan`; lớp `KiemDuyetNoiDung`, `GuiDanhGia`, `ChanGuiRac`; màn hình `BaiViet`, `ChuyenMuc`, `DanhGia` (mới).

**Người giữ (đề xuất):** Con 3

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
**Phân hệ:** ND · **Chờ:** **đang có một phiên khác viết mã phần này (từ 24/12/2026), đừng nhận trùng.** Thiết kế ở hồ sơ `bai-viet-kieu-wordpress-chuan-seo`. Điểm công tạm tính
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

**Người giữ (đề xuất):** Con 1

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

**Người giữ (đề xuất):** Con 3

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
3. **Xác minh số điện thoại** · Cần làm lại theo cách tự viết, không mua dịch vụ tin nhắn. Khách nhắn mã từ chính số của mình tới số công ty, nhân viên so và bấm xác nhận. Thẻ: WEB-07
4. **Điểm và hạng thành viên** · Cần làm, nằm trong thẻ hạng của module Khách hàng. Thẻ: KH-04

**Không thuộc module này:** hồ sơ khách ở trang quản trị (ADMIN · Khách hàng và điểm).

**Ranh giới mã:** `XacMinhSoDienThoai`, `DonCuaKhach`, `LichSuMua`; trang `tai-khoan`, `don-hang`, `chi-tiet-don`.

**Người giữ (đề xuất):** Con 3

### WEB-07 · Tự viết xác minh số điện thoại, không mua dịch vụ tin nhắn (3)

**Nhiệm vụ:** khách chứng minh số điện thoại là của mình để xem lịch sử mua, công ty không tốn tiền tin nhắn.
**Phân hệ:** KH, WEB · **Chờ:** số điện thoại công ty dùng để nhận tin (QĐ-19); viết mã trước được
**Cách làm (đề xuất, chủ duyệt ở bước thiết kế):** đảo chiều tin nhắn. Trang web hiện mã 6 số, khách nhắn mã đó **từ chính số cần xác minh** tới số của công ty. Nhân viên thấy tin trên điện thoại công ty, so số gửi và mã, bấm xác nhận.
**Làm:**
1. Máy chủ: `XacMinhSoDienThoai` tạo yêu cầu chờ (số, mã, hết hạn sau 24 giờ) thay cho gửi tin; thêm hàm xác nhận dành cho nhân viên có quyền. Giữ `lienKet` và giới hạn 1 lần mỗi phút, 5 lần mỗi ngày.
2. Trang tài khoản: hiện số công ty, mã, nút mở sẵn tin nhắn trên điện thoại, trạng thái "đang chờ xác nhận".
3. Quản trị: danh sách số đang chờ ở mục Khách hàng, nút Xác nhận và Từ chối, có nhật ký người bấm.
4. Bỏ lớp `TinNhan`.

**Được sửa:** `XacMinhSoDienThoai`, `pages/tai-khoan`, `KhachHangResource` (báo người giữ ADMIN · Khách hàng và điểm), xóa `TinNhan` · **Chỉ gọi:** `SoDienThoai`
**Không làm:** xác minh bằng mã đơn đã mua, vì số điện thoại trên đơn do người mua tự khai, không chứng minh được số đó là của họ.
**Xong khi:** chưa được xác nhận thì không thấy lịch sử mua của số đó; mã quá 24 giờ bị từ chối; nhân viên không có quyền thì không xác nhận được.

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

**Người giữ (đề xuất):** Con 3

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

**Người giữ (đề xuất):** Con 2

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

**Người giữ (đề xuất):** Người thứ tư, chưa cần ngay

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
4. **Tách hàm dùng chung, chặn lẫn module** · Cần làm trước tiên. Hàm in số tiền đang nằm trong trang đơn của khách mà 27 tệp gọi tới. Thẻ: NM-09

**Ba luật cho mọi module**

- Muốn ghi dữ liệu của module khác thì gọi vào cửa của module đó, không sửa thẳng bảng.
- Lớp nghiệp vụ không gọi ngược màn hình.
- Hàm nhiều module dùng thì để ở chỗ chung, không để trong một module.

**Ranh giới mã:** bảng đầy đủ ở `docs/phan-he.md`.

**Người giữ (đề xuất):** Con 1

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

**Người giữ (đề xuất):** Người thứ tư, chưa cần ngay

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
