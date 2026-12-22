# Tổng hợp nghiệp vụ: hệ thống quản lý chuỗi bán lẻ

**Cập nhật:** 22/12/2026
**Trạng thái:** giai đoạn 1 (tổ chức và phân quyền) đã xong và đã sửa các lỗi chính từ bản rà soát chất lượng. Cơ sở dữ liệu cho giai đoạn 2–5 đã tạo, chưa có màn hình. Phần chỉ tiêu và hoa hồng đang chờ chốt.

Tài liệu này gom mọi quyết định nghiệp vụ đã thống nhất, phần đã làm và phần còn lại. Mục nào ghi **(chờ chốt)** là đề xuất, chưa phải quyết định.

## Mục lục

1. [Tổng quan](#1-tổng-quan)
2. [Cơ cấu tổ chức](#2-cơ-cấu-tổ-chức)
3. [Nhân viên, vai trò và phân quyền](#3-nhân-viên-vai-trò-và-phân-quyền)
4. [Sản phẩm](#4-sản-phẩm)
5. [Kho](#5-kho)
6. [Bán tại quầy](#6-bán-tại-quầy)
7. [Bán trực tuyến](#7-bán-trực-tuyến)
8. [Khách hàng thân thiết](#8-khách-hàng-thân-thiết)
9. [Duyệt và cài đặt](#9-duyệt-và-cài-đặt)
10. [Báo cáo](#10-báo-cáo)
11. [Chỉ tiêu (KPI) và hoa hồng nhân viên (chờ chốt)](#11-chỉ-tiêu-kpi-và-hoa-hồng-nhân-viên-chờ-chốt)
12. [Hóa đơn điện tử](#12-hóa-đơn-điện-tử)
13. [Lộ trình và trạng thái](#13-lộ-trình-và-trạng-thái)
14. [Những thứ cố ý không làm](#14-những-thứ-cố-ý-không-làm)
15. [Câu hỏi còn mở](#15-câu-hỏi-còn-mở)
16. [Phụ lục: dữ liệu mẫu và ghi chú kỹ thuật](#16-phụ-lục-dữ-liệu-mẫu-và-ghi-chú-kỹ-thuật)

---

## 1. Tổng quan

| | |
|---|---|
| **Mô hình** | Một doanh nghiệp (không bán phần mềm cho doanh nghiệp khác) |
| **Ngành** | Bán lẻ hàng hóa |
| **Quy mô** | 10–50 cửa hàng trong 1–2 năm tới |
| **Kênh bán** | Tại quầy (máy tính bảng) và trang web |
| **Dữ liệu cũ** | Không có dữ liệu cũ cần chuyển sang |
| **Hạn chót / cửa hàng thử** | Không có hạn chót, không có cửa hàng chạy thử trước |

**Nguyên tắc để giữ hệ thống đơn giản:**

- **Một cây tổ chức duy nhất.** Doanh nghiệp, chuỗi, vùng, cửa hàng và kho đều là "đơn vị" trong cùng một cây, không tách bảng theo cấp.
- **Quyền làm gì và thấy dữ liệu ở đâu là hai chuyện riêng.** Vai trò quyết định *làm được việc gì*; nơi làm quyết định *thấy dữ liệu của đơn vị nào* (nơi đó và mọi đơn vị con).
- **Tồn kho chỉ thay đổi qua phiếu** (nhập, chuyển, kiểm kê, bán, trả), không sửa tay con số tồn.
- **Đơn và phiếu nào cũng gắn với một đơn vị**, nên báo cáo của một cấp chỉ là cộng dồn các đơn vị con.
- **Chỉ duyệt khi có rủi ro về tiền** (5 việc ở mục 9). Không xây công cụ thiết kế quy trình duyệt.

---

## 2. Cơ cấu tổ chức

```
Doanh nghiệp
├── Chuỗi A ── Kho chuỗi A
│   ├── Vùng Bắc ── Cửa hàng A01, A02...
│   └── Vùng Nam ── Cửa hàng A11...
└── Chuỗi B ── Kho chuỗi B
    └── Vùng ... ── Cửa hàng B01...
```

**Loại đơn vị và nơi được đặt:**

| Loại | Được đặt dưới |
|---|---|
| Doanh nghiệp | Không có cha. Chỉ có **một** doanh nghiệp gốc. |
| Chuỗi | Doanh nghiệp |
| Vùng / Chi nhánh | Doanh nghiệp, chuỗi hoặc vùng |
| Cửa hàng | Doanh nghiệp, chuỗi hoặc vùng |
| Kho | Doanh nghiệp, chuỗi hoặc vùng |

**Quy tắc:**

- Mỗi đơn vị có **tên, mã ngắn không trùng** (ví dụ `A01`, dùng trên hóa đơn và phiếu kho), điện thoại, địa chỉ.
- **Cửa hàng và kho có tọa độ** (vĩ độ, kinh độ), dán thẳng từ Google Maps. Tọa độ dùng để tìm cửa hàng gần khách nhất.
- **Không đổi loại đơn vị** sau khi tạo.
- **Đơn vị ngừng hoạt động thì tắt, không xóa**, để giữ lịch sử. Chỉ xóa được đơn vị tạo nhầm: không phải gốc, không có đơn vị con, không có nhân viên.
- Quản lý không tự chuyển đơn vị mình đang làm sang chỗ khác trong cây.

---

## 3. Nhân viên, vai trò và phân quyền

### 3.1 Phân công

- **Một người có thể có nhiều phân công.** Mỗi phân công gồm *nơi làm* và *vai trò ở nơi đó*. Ví dụ: Lan là Quản lý ở A01 và là Thu ngân ở A02.
- **Bộ chọn "Đang làm ở"** nằm trên thanh trên cùng của trang quản trị. Lúc nào cũng chỉ có **một** phân công đang dùng; quyền và dữ liệu nhìn thấy đổi theo phân công đó.
- Khi đăng nhập, hệ thống chọn sẵn phân công ở cấp cao nhất của người đó. Chỉ chọn được nơi mình có phân công.

### 3.2 Vai trò

- **Chủ doanh nghiệp** (vai trò `super_admin`) làm được mọi việc và chỉ được đặt ở đơn vị gốc.
- **Chủ tự tạo thêm vai trò** và tick quyền cho từng vai trò trong trang **Vai trò**. Chỉ chủ mới quản lý vai trò, kể cả khi người khác được tick quyền quản lý vai trò.
- **Không xóa được vai trò đang có người giữ**, và không xóa được vai trò chủ doanh nghiệp.

**5 vai trò mẫu ban đầu:**

| Vai trò | Quyền ở giai đoạn 1 |
|---|---|
| Chủ doanh nghiệp | Mọi quyền |
| Quản lý | Xem, tạo, sửa, xóa đơn vị và nhân viên trong phạm vi của mình |
| Kế toán | Xem đơn vị và nhân viên |
| Thủ kho | Chưa có quyền (sẽ thêm ở giai đoạn kho) |
| Thu ngân | Chưa có quyền (sẽ thêm ở giai đoạn bán hàng) |

### 3.3 Phạm vi dữ liệu

- Mỗi người chỉ thấy **đơn vị đang làm và mọi đơn vị con**. Quản lý cửa hàng A01 chỉ thấy A01; quản lý chuỗi A thấy cả chuỗi A nhưng không thấy chuỗi B. Chủ thấy tất cả.
- Danh sách nhân viên chỉ hiện người có phân công trong phạm vi đó.
- **Ngoại lệ có chủ đích (giai đoạn 3):** ai cũng tra được **tồn kho ở mọi cửa hàng**, nhưng chỉ thấy số lượng, không thấy doanh thu.
- **Ngoại lệ có chủ đích (giai đoạn 4):** người có quyền **"Tra cứu hóa đơn"** (mặc định bật cho các vai trò bán hàng, chủ tắt được theo vai trò) tra được đơn của **mọi cửa hàng** theo số điện thoại, mã hóa đơn hoặc số sê-ri, để bảo hành ở bất kỳ cửa hàng nào. Kết quả không hiện giá vốn; phải gõ đúng số cần tra, không có danh sách xem tự do. Danh sách đơn thông thường vẫn lọc theo phạm vi.

### 3.4 Chống tự nâng quyền

Khi gán vai trò cho người khác:

1. Chỉ gán trong phạm vi mình đang làm.
2. Chỉ gán vai trò có **quyền nằm trong quyền của mình**. Áp dụng cả với vai trò chủ tự tạo.
3. Vai trò **ngang mình** (cùng bộ quyền) chỉ gán ở **đơn vị con**. Quản lý chuỗi bổ nhiệm được quản lý cửa hàng; quản lý cửa hàng không tạo thêm quản lý ngang hàng.
4. Chỉ chủ mới bổ nhiệm chủ.
5. **Không ai tự sửa phân công của chính mình.**
6. Người làm ở nhiều nơi chỉ được sửa bởi người quản lý được **mọi** phân công của họ (cấp trên chung, hoặc chủ).

Hệ thống kiểm tra lại các quy tắc này lúc lưu, không chỉ dựa vào biểu mẫu.

### 3.5 Tài khoản

- **Nhân viên nghỉ việc thì tắt "Đang làm việc"**, không xóa. Tài khoản đã tắt không đăng nhập được bằng bất kỳ cách nào (mật khẩu, khóa truy cập, ghi nhớ đăng nhập), và phiên đang mở bị đăng xuất.
- **Nhân viên không tự xóa được tài khoản.** Xóa tài khoản trong trang quản trị chỉ dùng cho tài khoản tạo nhầm.
- **Mật khẩu nhân viên** theo cùng luật với khách: khi chạy thật cần 12 ký tự, có chữ hoa, số và ký hiệu.
- Tài khoản do quản lý tạo được coi là đã xác nhận email.
- Mọi lần đổi phân công được **ghi lại** (ai đổi, đổi từ gì sang gì).

---

## 4. Sản phẩm

*(Giai đoạn 2)*

- **Văn phòng (chủ) tạo và quản lý sản phẩm** trong danh mục chung cho mọi chuỗi.
- Sản phẩm có **biến thể** (tối đa hai thuộc tính, ví dụ màu và kích cỡ), mỗi biến thể có **mã hàng** và **mã vạch**. Không quy đổi đơn vị tính.
- **Một giá chung** cho mọi chuỗi và mọi cửa hàng. Giá bán **đã gồm thuế GTGT**.
- **Thời hạn bảo hành** (tính bằng tháng) đặt **theo từng sản phẩm**, áp dụng cho mọi biến thể; 0 là không bảo hành và là mặc định.
- **Thuế suất GTGT** đặt theo từng sản phẩm: `0`, `5`, `8`, `10`, `KCT` (không chịu thuế) hoặc `KKKNT` (không kê khai, tính nộp thuế); mặc định `10`. Kế toán xác nhận thuế suất từng nhóm mặt hàng khi nhập sản phẩm.
- **Ngừng bán thì tắt, không xóa.** Biến thể đã có tồn kho, phiếu hoặc đơn không xóa được.
- **Quản lý cửa hàng chọn sản phẩm** từ danh mục chung đưa vào cửa hàng mình. Cửa hàng **không tự tạo sản phẩm**. Hàng thật về cửa hàng qua phiếu nhập.
- **Tra cứu "còn hàng ở đâu":** khi khách hỏi món cửa hàng không có, nhân viên quét mã hoặc gõ tên. Màn hình hiện các cửa hàng (mọi chuỗi) còn hàng, sắp theo khoảng cách gần nhất, kèm địa chỉ và điện thoại, để tư vấn khách đến cửa hàng gần nhất.

---

## 5. Kho

*(Giai đoạn 3)*

- **Nguồn hàng:** cửa hàng tự nhập từ nhà cung cấp, **và** kho chuỗi nhập rồi chia về cửa hàng.
- **Nhà cung cấp và công nợ:** theo dõi số tiền còn nợ từng nhà cung cấp.
- **Giá vốn tính theo bình quân.**
- **Phiếu:** nhập hàng, chuyển kho, kiểm kê. Tồn kho chỉ đổi qua phiếu.
- **Chuyển kho cần duyệt. Nhập hàng vượt hạn mức cần duyệt** (hạn mức trong Cài đặt, mặc định 20 triệu).
- **Kiểm kê vào giữa tháng và cuối tháng.** Chênh lệch kiểm kê phải được duyệt.
- **Cảnh báo sắp hết hàng** theo mức tồn tối thiểu của từng cửa hàng.

---

## 6. Bán tại quầy

*(Giai đoạn 4)*

### 6.1 Thiết bị

- Máy tính bảng (**cả Android và iPad**), máy quét mã vạch, máy in hóa đơn, két tiền.
- Trình duyệt trên iPad không kết nối trực tiếp với máy in qua USB hay Bluetooth. Vì vậy nên dùng **máy in nhiệt nối mạng LAN, loại hỗ trợ in từ trình duyệt** (dòng Epson có ePOS, hoặc Star có WebPRNT). Loại này in và mở két (két cắm vào máy in) được trên cả hai loại máy.
- Sẽ **thử với một máy trước** khi mua hàng loạt.
- Cửa hàng **luôn có mạng**; không làm chế độ bán khi mất mạng.

### 6.2 Thanh toán

- Tiền mặt, chuyển khoản hoặc QR, thẻ, ví điện tử. Một đơn trả được bằng nhiều cách (ví dụ một phần tiền mặt, một phần QR).
- **QR tự xác nhận:** khách quét là màn hình thu ngân tự báo "Đã nhận tiền". Nhà cung cấp dịch vụ QR (PayOS, VietQR…) chọn khi làm giai đoạn này.
- **Quy tắc bắt buộc:** mã QR luôn do hệ thống sinh ra theo từng đơn (đúng số tiền, mã đơn trong nội dung) và chuyển vào **tài khoản của doanh nghiệp**. Không bao giờ cho nhân viên đưa mã QR tài khoản cá nhân.

### 6.3 Giảm giá, hủy, đổi trả

- Chỉ giảm giá **trên từng đơn**, không có chương trình khuyến mãi.
- Thu ngân giảm trong ngưỡng (mặc định 10%). **Vượt ngưỡng thì quản lý nhập mã PIN ngay trên máy** để duyệt.
- **Hủy đơn đã thu tiền** cần quản lý duyệt.
- Có đổi trả hàng.

### 6.4 Ca làm và chốt két

- Mở ca với tiền đầu ca.
- Cuối ca thu ngân đếm két; hệ thống so với doanh thu tiền mặt, ghi chênh lệch, quản lý xác nhận.
- **Tiền thu hộ** người giao mang về được tính vào ca của người giao.
- Hệ thống **không tính lương**.

### 6.5 Bảo hành và tra cứu hóa đơn

- **Số sê-ri hoặc IMEI ghi lúc bán**, quét từ mã vạch trên hộp. Mỗi máy một dòng: bán hai máy thì đơn có hai dòng. Không theo dõi số sê-ri trong kho trước lúc bán.
- **Đơn có hàng bảo hành bắt buộc nhập số điện thoại khách** trước khi hoàn thành, để khách mất hóa đơn vẫn tra được. Đơn chỉ có hàng không bảo hành thì không bắt buộc.
- **Hạn bảo hành** = ngày hoàn thành đơn (đơn trực tuyến là ngày giao xong) + thời hạn bảo hành của sản phẩm, ghi vào từng dòng đơn lúc bán. Đổi thời hạn của sản phẩm sau này không đổi hạn của hàng đã bán.
- **Hóa đơn giấy in mã vạch của mã đơn** (ví dụ `DH000456`) để quét bằng máy quét có sẵn thay vì gõ.
- **Tra cứu** theo số điện thoại khách, mã hóa đơn hoặc số sê-ri, ở mọi cửa hàng (xem ngoại lệ ở mục 3.3). Kết quả cho thấy ngày mua, cửa hàng, từng món, số đã trả lại và "Còn bảo hành đến …" hoặc "Hết hạn".
- Chưa có phiếu tiếp nhận bảo hành (nhận máy, gửi hãng, trả khách); thêm sau được mà không sửa dữ liệu đã có.

---

## 7. Bán trực tuyến

*(Giai đoạn 5)*

- Trang web hiện sản phẩm và dòng "Còn hàng tại: …".
- Khách đặt hàng, thanh toán bằng **QR tự xác nhận** hoặc **thu hộ** (trả tiền khi nhận hàng).
- **Hệ thống tự gán đơn cho cửa hàng gần khách nhất mà còn hàng.** Cửa hàng đó xác nhận và giao; kho của cửa hàng đó bị trừ.
- **Nhân viên cửa hàng tự giao**, không qua hãng vận chuyển, không có nhận tại cửa hàng.
- Trạng thái đơn: *Chờ xác nhận → Đang giao → Đã giao / Giao không thành* (hoặc Hủy). Đơn ghi rõ người giao.

---

## 8. Khách hàng thân thiết

- Nhận diện khách bằng **số điện thoại**; lưu thông tin và lịch sử mua.
- **Tích điểm:** 10.000đ = 1 điểm; **đổi điểm:** 1 điểm = 100đ. Điểm dùng chung mọi chuỗi.
- **Hạng thành viên:** Bạc, Vàng, Kim cương, xét theo **tổng chi tiêu 12 tháng gần nhất**.
- Mọi con số trên **chỉnh được trong Cài đặt**.

---

## 9. Duyệt và cài đặt

### 9.1 Năm việc cần duyệt

| Việc | Ai duyệt |
|---|---|
| Hủy đơn đã thu tiền | Người có quyền duyệt và có phạm vi bao trùm cửa hàng đó (thường là quản lý cấp ngay trên) |
| Giảm giá vượt ngưỡng | như trên (duyệt bằng PIN tại máy) |
| Chênh lệch kiểm kê | như trên |
| Chuyển kho | như trên |
| Nhập hàng vượt hạn mức | như trên |

### 9.2 Trang Cài đặt (đã có)

| Mục | Giá trị hiện tại |
|---|---|
| Thu ngân giảm giá vượt (%) thì cần duyệt | 10 |
| Phiếu nhập có tổng tiền vượt thì cần duyệt | 20.000.000đ |
| Mua bao nhiêu tiền được 1 điểm | 10.000đ |
| 1 điểm đổi được | 100đ |
| Hạng Bạc từ | 5.000.000đ *(tạm, cần chủ chốt)* |
| Hạng Vàng từ | 20.000.000đ *(tạm)* |
| Hạng Kim cương từ | 50.000.000đ *(tạm)* |

Mặc định chỉ chủ vào được trang Cài đặt. Các giai đoạn sau sẽ đọc các con số này.

---

## 10. Báo cáo

*(Giai đoạn 6)*

**Bảng tổng quan của chủ doanh nghiệp:**

- Doanh thu theo chuỗi và theo cửa hàng
- Lãi gộp
- Tồn kho
- Hàng bán chạy
- Hàng sắp hết

Lọc được theo thời gian và theo đơn vị. Mỗi cấp quản lý xem cùng màn hình, trong phạm vi của mình.

---

## 11. Chỉ tiêu (KPI) và hoa hồng nhân viên (chờ chốt)

### 11.1 Mã QR trên điện thoại nhân viên (ví dụ Thế Giới Di Động)

Chưa kiểm chứng được chính sách nội bộ của họ. Cách giải thích hợp lý nhất: nhân viên tạo đơn trên ứng dụng bán hàng, ứng dụng sinh **mã QR thanh toán cho đúng đơn đó**, tiền vào tài khoản công ty. Doanh số được tính cho nhân viên vì **đơn mang tên người bán**, không phải vì mã QR. Trả bằng cách nào thì doanh số vẫn tính như nhau.

### 11.2 Ba khái niệm

| | Là gì | Ví dụ |
|---|---|---|
| **Ghi nhận người bán** | Mỗi đơn lưu ai là người tư vấn bán. Hai thứ dưới đều dựa vào cái này. | Đơn #123: Lan bán |
| **Chỉ tiêu** | Mục tiêu theo tháng, đo bằng % đạt | A01 tháng 1: 800 triệu; Lan: 150 triệu |
| **Hoa hồng** | Tiền thưởng tính trên từng đơn | Phụ kiện 5%, điện thoại 1%, mẫu cần đẩy hàng +50.000đ/cái |

"Chiết khấu" thường là giảm giá cho khách; tiền cho nhân viên gọi là **hoa hồng**.

### 11.3 Đề xuất

- Mỗi đơn lưu **người bán (tư vấn)** và **người thu tiền**. Mặc định là người tạo đơn; chọn người bán khác được, nhưng chỉ trong số nhân viên có phân công ở cửa hàng đó.
- **Mỗi đơn một người bán**, không chia doanh số.
- Tính trên **tiền thực thu sau giảm giá**.
- Ghi nhận khi đơn **hoàn thành**; đơn thu hộ khi giao thành công.
- **Khách trả hàng:** trừ doanh số và hoa hồng của người bán vào tháng khách trả.
- **Hoa hồng theo danh mục**, sản phẩm cần đẩy đặt riêng (% hoặc số tiền).
- **Chỉ tiêu tháng:** cấp trên đặt cho cửa hàng, quản lý cửa hàng chia cho nhân viên.
- **Nhân viên tự xem** doanh số, % chỉ tiêu, hoa hồng tạm tính của chính mình.
- Hệ thống **không tính lương**; cuối tháng xuất bảng hoa hồng ra tệp Excel cho kế toán.
- Người làm nhiều nơi: doanh số cá nhân cộng dồn; mỗi đơn vẫn tính vào chỉ tiêu cửa hàng nơi bán.
- **Chống gian lận:** sau khi đơn hoàn thành, chỉ quản lý đổi được người bán, có ghi lại.

**Vị trí trong lộ trình:** ghi nhận người bán ở giai đoạn 4–5 (gần như không tốn thêm công); chỉ tiêu và hoa hồng ở giai đoạn 6.

### 11.4 Câu hỏi cần chốt (kèm gợi ý)

1. Cần đến mức nào? a) chỉ xem doanh số từng nhân viên · b) thêm chỉ tiêu tháng · c) thêm hoa hồng. **Gợi ý: c, làm dần a → b → c.**
2. Người tư vấn và người thu tiền có thể khác nhau? a) không · b) có. **Gợi ý: b.**
3. Hoa hồng tính theo? a) một % chung · b) % theo danh mục, sản phẩm cần đẩy đặt riêng · c) số tiền cố định từng sản phẩm. **Gợi ý: b.**
4. Tính trên? a) tiền thực thu sau giảm giá · b) lãi gộp. **Gợi ý: a.**
5. Khách trả hàng tháng sau? a) trừ vào tháng trả · b) không trừ. **Gợi ý: a.**
6. Ai đặt chỉ tiêu? a) cấp trên đặt cho cửa hàng, quản lý cửa hàng chia cho nhân viên · b) chỉ đặt cho cửa hàng. **Gợi ý: a.**
7. Chỉ tiêu đo bằng? a) doanh thu · b) doanh thu + nhóm hàng trọng điểm. **Gợi ý: a trước.**
8. Đơn trực tuyến tính cho ai? a) chỉ cửa hàng xử lý · b) mã nhân viên giới thiệu khi đặt · c) người giao. **Gợi ý: a + b.**
9. Quản lý cửa hàng? a) hoa hồng trên đơn mình bán · b) chỉ thưởng theo % đạt chỉ tiêu cửa hàng · c) cả hai. **Gợi ý: c.**
10. Hệ thống tính lương luôn? a) không, chỉ xuất bảng hoa hồng · b) có. **Gợi ý: a.**
11. Nhân viên được xem? a) chỉ số liệu của mình · b) thêm bảng xếp hạng cửa hàng. **Gợi ý: a.**

---

## 12. Hóa đơn điện tử

- **Chỉ xuất khi khách yêu cầu.** Thông tin người mua (tên, mã số thuế, địa chỉ, email) nhập lúc xuất.
- **Công ty kê khai thuế theo phương pháp khấu trừ**, nên hóa đơn ghi thuế suất từng món. Mỗi dòng đơn lưu lại thuế suất lúc bán, nên hóa đơn xuất sau vẫn đúng thuế suất của ngày bán.
- Nhà cung cấp (VNPT, Viettel, MISA…) chọn khi làm giai đoạn 6.
- **Cần kế toán xác nhận:** doanh nghiệp có bắt buộc xuất hóa đơn điện tử cho mọi lần bán không. Nếu có, phần này chuyển lên giai đoạn 4; dữ liệu đã thiết kế không phải sửa.

---

## 13. Lộ trình và trạng thái

| Giai đoạn | Nội dung | Trạng thái |
|---|---|---|
| **1. Tổ chức** | Cây đơn vị có tọa độ, phân công nhiều nơi, chọn "đang làm ở", vai trò do chủ tự tạo, chống tự nâng quyền, trang Cài đặt | **Xong** |
| **2. Sản phẩm** | Danh mục, biến thể, mã vạch, giá, bảo hành, thuế suất, cửa hàng chọn sản phẩm | Đã có cơ sở dữ liệu, chưa có màn hình |
| **3. Kho** | Nhà cung cấp và công nợ, phiếu nhập, chuyển kho, kiểm kê, giá vốn, cảnh báo, tra cứu "còn hàng ở đâu" | Đã có cơ sở dữ liệu, chưa có màn hình |
| **4. Bán tại quầy** | Màn hình bán, thanh toán, in hóa đơn, ca và chốt két, duyệt bằng PIN, đổi trả, khách thân thiết, ghi nhận người bán, bảo hành và tra cứu hóa đơn | Đã có cơ sở dữ liệu, chưa có màn hình |
| **5. Trang web** | Trang sản phẩm, còn hàng ở đâu, đặt hàng, gán cửa hàng gần nhất, giao hàng, thanh toán trực tuyến | Đã có cơ sở dữ liệu, chưa có màn hình |
| **6. Báo cáo, chỉ tiêu, hóa đơn điện tử** | Bảng tổng quan, chỉ tiêu và hoa hồng, kết nối nhà cung cấp hóa đơn | Chưa làm |

### 13.1 Giai đoạn 1: đã có gì

- Trang **Cơ cấu tổ chức**: cây đơn vị thụt lề theo cấp, lọc theo phạm vi, tạo/sửa/xóa theo quy tắc ở mục 2.
- Trang **Nhân viên**: danh sách lọc theo nơi làm, vai trò, đang làm việc; biểu mẫu tài khoản + danh sách phân công.
- **Bộ chọn "Đang làm ở"** trên thanh trên cùng.
- Trang **Vai trò** (chỉ chủ) và trang **Cài đặt**.
- Dữ liệu mẫu và 62 kiểm thử tự động (phạm vi dữ liệu, quy tắc gán vai trò, đổi nơi làm, khóa tài khoản, xóa vai trò, trang Cài đặt…).

### 13.2 Rà soát chất lượng ngày 22/12/2026

**Đã sửa:**

1. Nhân viên (kể cả chủ) tự xóa được tài khoản ở trang hồ sơ → đã chặn.
2. Xóa vai trò làm mất phân công của mọi người giữ vai trò đó → đã chặn.
3. Tài khoản đã tắt vẫn đăng nhập được ở phía trang web → đã chặn ở mọi kiểu đăng nhập.
4. Mật khẩu nhân viên chỉ cần 8 ký tự → dùng luật mật khẩu chung.
5. Ai được tick quyền sửa vai trò thì tự nâng quyền được → chỉ chủ quản lý vai trò.

**Còn lại (việc tồn đọng):**

6. Lệnh kiểm tra `composer test` luôn báo lỗi: bộ kiểm tra tự động trên máy chủ mã nguồn dùng PHP 8.3 trong khi thư viện cần ≥ 8.4.1; 4 tệp sai định dạng; 2 lỗi kiểu dữ liệu trong `config/media-library.php` và `config/settings.php`.
7. Bản sao lưu chỉ nằm trên ổ của chính máy chủ; cần thêm nơi lưu bên ngoài và email nhận cảnh báo trước khi chạy thật.
8. Quy tắc đặt đơn vị trong cây chưa có kiểm thử.
9. Cờ "Đang hoạt động" của đơn vị chưa có tác dụng (cửa hàng đã đóng vẫn gán được nhân viên).
10. Hai hàm không dùng trong `OrgUnitType` (`canHaveChildren`, `allowedChildren`).
11. Tám thư viện đã cài nhưng chưa dùng (scout + meilisearch, barcode, sitemap, sluggable, schema-org, laravel-seo, medialibrary). Giữ những thứ giai đoạn 2 sẽ dùng.

### 13.3 Cơ sở dữ liệu cho giai đoạn 2–5 (22/12/2026)

- **19 bảng mới** cho sản phẩm, kho, nhà cung cấp, khách hàng, đơn hàng, thanh toán, ca làm và điểm, cùng cột mã PIN duyệt cho người dùng. Chưa có màn hình hay nghiệp vụ dùng các bảng này; các giai đoạn sau làm.
- **Tên bảng và cột bằng tiếng Việt không dấu**, ví dụ `phieu_nhap_hang`, `chi_tiet_don_hang`.
- Cơ sở dữ liệu tự chặn mã hàng, mã vạch, số điện thoại khách, mã giao dịch thanh toán bị trùng, và chặn xóa dữ liệu đã có chứng từ; 15 kiểm thử tự động kiểm tra các ràng buộc này.
- Sơ đồ quan hệ, quy ước đặt tên và cách thêm bảng mới: [docs/co-so-du-lieu.md](co-so-du-lieu.md).

---

## 14. Những thứ cố ý không làm

Ít nhất là lúc đầu:

- Tách bảng theo từng cấp tổ chức, hoặc vai trò cố định cho từng cấp.
- Công cụ thiết kế quy trình hoặc luồng duyệt nhiều bước.
- Cửa hàng tự tạo sản phẩm riêng.
- Quản lý lô hàng, hạn dùng, theo dõi số sê-ri trong kho (số sê-ri chỉ ghi lúc bán).
- Phiếu tiếp nhận bảo hành (nhận máy, gửi hãng, trả khách).
- Chương trình khuyến mãi (mua X tặng Y, combo, voucher).
- Giá riêng theo chuỗi hoặc cửa hàng.
- Bán khi mất mạng.
- Hãng vận chuyển, nhận hàng tại cửa hàng.
- Tính lương.
- Bán phần mềm cho nhiều doanh nghiệp.

---

## 15. Câu hỏi còn mở

| Chủ đề | Cần chốt | Khi nào cần |
|---|---|---|
| Chỉ tiêu và hoa hồng | 11 câu ở mục 11.4 | Trước giai đoạn 4 (để thêm người bán vào đơn) |
| Hạng thành viên | Mốc chi tiêu thật cho Bạc, Vàng, Kim cương | Trước giai đoạn 4 |
| Nhà cung cấp QR | PayOS, VietQR hay dịch vụ khác | Giai đoạn 4 |
| Máy in hóa đơn | Mẫu máy cụ thể (Epson ePOS / Star WebPRNT) để thử | Giai đoạn 4 |
| Hóa đơn điện tử | Nhà cung cấp | Giai đoạn 6 |
| Tồn kho tối thiểu | Ai đặt mức tồn tối thiểu cho từng cửa hàng | Giai đoạn 3 |
| Thuế suất | Kế toán xác nhận thuế suất của từng nhóm mặt hàng (mặc định `10`, hàng giảm thuế `8`) | Giai đoạn 2, khi nhập sản phẩm |
| Hóa đơn điện tử bắt buộc | Kế toán xác nhận có phải xuất cho mọi lần bán không | Trước giai đoạn 4 |
| Tồn kho âm | Có cho bán khi tồn kho về âm không | Giai đoạn 4 |
| Hủy đơn đã thu tiền | Quản lý duyệt bằng mã PIN ngay tại máy (mặc định) hay duyệt sau | Giai đoạn 4 |
| Số điện thoại khách | Chuẩn hóa trước khi lưu (chỉ giữ chữ số, đầu 0) | Giai đoạn 4 |
| Tọa độ khách | Cách lấy tọa độ từ địa chỉ khách nhập trên trang web | Giai đoạn 5 |

---

## 16. Phụ lục: dữ liệu mẫu và ghi chú kỹ thuật

### 16.1 Dữ liệu mẫu (chỉ chạy trên máy phát triển)

Tạo bằng `php artisan db:seed` (lớp dữ liệu mẫu `DemoOrgSeeder` chỉ chạy khi môi trường là `local`). Mật khẩu mọi tài khoản mẫu: `password`.

```
Công ty Demo (DN)
├── Chuỗi A (A)
│   ├── Miền Bắc (A-MB)
│   │   ├── Cửa hàng A01 - Hoàn Kiếm (A01)
│   │   └── Cửa hàng A02 - Cầu Giấy (A02)
│   ├── Miền Nam (A-MN)
│   │   └── Cửa hàng A11 - Quận 1 (A11)
│   └── Kho Chuỗi A (A-KHO)
└── Chuỗi B (B)
    └── Miền Trung (B-MT)
        └── Cửa hàng B01 - Đà Nẵng (B01)
```

| Email | Phân công |
|---|---|
| chu@example.com | Chủ doanh nghiệp tại DN |
| ketoan@example.com | Kế toán tại DN |
| ql.chuoia@example.com | Quản lý tại Chuỗi A |
| ql.mienbac@example.com | Quản lý tại Miền Bắc |
| ql.a01@example.com (Lan) | Quản lý tại A01, Thu ngân tại A02 |
| thungan.a01@example.com | Thu ngân tại A01 |
| thukho.a01@example.com | Thủ kho tại A01 |
| ql.chuoib@example.com | Quản lý tại Chuỗi B |

### 16.2 Lệnh hữu ích

```powershell
# Gán chủ doanh nghiệp cho một tài khoản (ở đơn vị gốc, thường id = 1)
php artisan shield:super-admin --user=<id người dùng> --tenant=<id đơn vị gốc>

# Chạy kiểm thử phần phân quyền theo đơn vị
php artisan test --filter=OrgScopeTest

# Chạy kiểm thử ràng buộc của cơ sở dữ liệu
php artisan test --filter=DatabaseSchemaTest
```

Khi sinh lại quy tắc phân quyền bằng Shield, luôn thêm `--ignore-existing-policies` để không ghi đè `OrgUnitPolicy`, `UserPolicy`, `RolePolicy` viết tay.

### 16.3 Ghi chú kỹ thuật ngắn

- **Phân công dùng tính năng nhóm (`teams`) của `spatie/laravel-permission`**, mỗi đơn vị là một nhóm. Mỗi dòng `model_has_roles` là một phân công (người + vai trò + đơn vị). Vai trò dùng chung toàn hệ thống (`roles.org_unit_id` luôn trống).
- **Cây tổ chức lưu bằng hai cột trái, phải** (`kalnoy/nestedset`): con cháu của X là các đơn vị có `_lft` nằm giữa `X._lft` và `X._rgt`.
- **Đơn vị đang làm** lưu trong phiên đăng nhập (`active_org_unit_id`), đặt bởi lớp kiểm tra yêu cầu `SetActiveOrgUnit` ở mọi yêu cầu vào `/admin`, kể cả yêu cầu của Livewire.
- **Phạm vi dữ liệu** nằm trong `getEloquentQuery()` của từng trang và trong quy tắc phân quyền viết tay, không dùng phạm vi toàn cục (`global scope`).
- **Cơ sở dữ liệu:** sơ đồ quan hệ, quy ước đặt tên tiếng Việt và cách thêm bảng mới ở [docs/co-so-du-lieu.md](co-so-du-lieu.md).
- Quy trình làm việc cho mọi thay đổi: xem `AGENTS.md` và `openspec/specs/architecture-first/spec.md`.
