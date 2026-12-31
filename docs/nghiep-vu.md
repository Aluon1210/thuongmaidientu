# Tổng hợp nghiệp vụ: hệ thống quản lý chuỗi bán lẻ

**Cập nhật:** 23/12/2026
**Trạng thái:** giai đoạn 1 (tổ chức và phân quyền) đã xong. Đã có màn hình quản trị sản phẩm, nhà cung cấp, phiếu nhập và công nợ, trang web đặt hàng thu hộ, xử lý đơn trực tuyến, bảng tổng quan và xếp hạng cửa hàng. Chưa có: bán tại quầy, hóa đơn điện tử; chỉ tiêu và hoa hồng (đã chốt cách tính ở mục 11).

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
11. [Chỉ tiêu (KPI) và hoa hồng nhân viên](#11-chỉ-tiêu-kpi-và-hoa-hồng-nhân-viên)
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
├── Việt Nam
│   ├── Chuỗi A ── Kho chuỗi A
│   │   ├── Vùng Bắc ── Cửa hàng A01, A02...
│   │   └── Vùng Nam ── Cửa hàng A11...
│   └── Chuỗi B ── Kho chuỗi B
│       └── Vùng ... ── Cửa hàng B01...
└── Lào
    └── Chuỗi Lào ── Kho, Cửa hàng L01...
```

**Loại đơn vị và nơi được đặt:**

| Loại | Được đặt dưới |
|---|---|
| Doanh nghiệp | Không có cha. Chỉ có **một** doanh nghiệp gốc. |
| Quốc gia | Doanh nghiệp. Mỗi nước một đơn vị, mã `VN` hoặc `LA`; chỉ chủ tạo, sửa, xóa. |
| Chuỗi | Quốc gia |
| Vùng / Chi nhánh | Quốc gia, chuỗi hoặc vùng |
| Tỉnh / Thành phố | Quốc gia (không chứa đơn vị con trong cây) |
| Cửa hàng | Quốc gia, chuỗi hoặc vùng |
| Kho | Quốc gia, chuỗi hoặc vùng |

**Quy tắc:**

- **Mỗi đơn vị (trừ doanh nghiệp) thuộc đúng một nước và không bao giờ chuyển sang nước khác**, kể cả chủ làm. Muốn mở cửa hàng ở nước khác thì đóng cửa hàng cũ và tạo cửa hàng mới. Mã nước của đơn vị quốc gia cũng không đổi.
- **Giám đốc nước** là người được phân công tại đơn vị quốc gia: thấy mọi đơn vị, nhân viên, tồn, đơn và báo cáo của nước mình, không thấy nước khác.
- Tiền tệ, đầu số điện thoại và mô-đun bật theo nước ghi trong `config/quoc-gia.php`.
- **Tiền theo nước, không quy đổi tỷ giá:** Việt Nam dùng đồng (₫), Lào dùng kíp (₭). Chứng từ lấy tiền tệ từ nước của đơn vị; mọi số tiền hiện kèm ký hiệu (`1.250.000 ₭`), cả trên hóa đơn, thư và tệp xuất. Không tổng nào cộng đồng với kíp: bảng tổng quan, xếp hạng, doanh số, hoa hồng, giá trị tồn và công nợ luôn tính trong một nước. Người có phạm vi từ hai nước thấy ô "Nước" trên trang để chuyển (mặc định nước đầu tiên, nhớ trong phiên đăng nhập); người chỉ thấy một nước không thấy ô này.
- **Mô-đun chỉ chạy ở nước được bật** (hiện chỉ Việt Nam): hóa đơn điện tử, chuyển khoản đối soát SePay (mã QR, ghi tiền đã về), tích và đổi điểm. Ở Lào màn hình không hiện các lựa chọn này và máy chủ từ chối nếu bị gọi thẳng; quầy thu tiền mặt, thẻ hoặc ví. Đơn mua ở Lào không cộng điểm, không tính vào hạng thành viên, số điểm đang có giữ nguyên. Thư cảm ơn vẫn gửi, không kèm điểm.
- **Quản lý theo tỉnh, xuyên chuỗi:** mỗi cửa hàng (vẫn nằm trong chuỗi của nó) được **chủ** gắn vào một tỉnh cùng nước. Người làm tại đơn vị tỉnh thấy mọi cửa hàng gắn với tỉnh đó, của mọi chuỗi, và coi chúng là đơn vị cấp dưới khi phân công (bổ nhiệm được quản lý cửa hàng). Họ sửa được thông tin cửa hàng nhưng không tạo, chuyển hay xóa đơn vị. Tỉnh còn cửa hàng thì không xóa được.
- Mỗi đơn vị có **tên, mã ngắn không trùng** (ví dụ `A01`, dùng trên hóa đơn và phiếu kho), điện thoại, địa chỉ.
- **Cửa hàng và kho có tọa độ** (vĩ độ, kinh độ), dán thẳng từ Google Maps. Tọa độ dùng để tìm cửa hàng gần khách nhất.
- **Không đổi loại đơn vị** sau khi tạo.
- **Đơn vị ngừng hoạt động thì tắt, không xóa**, để giữ lịch sử. Chỉ xóa được đơn vị tạo nhầm: không phải gốc, không có đơn vị con, không có nhân viên.
- **Đơn vị đã tắt không phân công thêm được** (kể cả đổi vai trò tại đó). Phân công đã có giữ nguyên cho tới khi người quản lý gỡ. Chỉ xét trạng thái của chính đơn vị, không xét đơn vị cha.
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

| Vai trò | Quyền mặc định |
|---|---|
| Chủ doanh nghiệp | Mọi quyền |
| Quản lý | Xem, tạo, sửa, xóa đơn vị và nhân viên trong phạm vi của mình; xem bảng tổng quan (gồm lãi gộp) và xếp hạng cửa hàng; xem và xử lý đơn trực tuyến; duyệt chứng từ; xem, duyệt, từ chối, trả lời đánh giá (chỉ khi đang làm ở cấp công ty); mọi quyền của Thủ kho và Kế toán |
| Kế toán | Xem đơn vị, nhân viên, bảng tổng quan (gồm lãi gộp), xếp hạng cửa hàng, đơn trực tuyến, phiếu nhập và sổ kho; thêm, sửa nhà cung cấp, xem công nợ và ghi phiếu chi (những việc này chỉ khi đang làm ở cấp công ty); xem giá vốn |
| Thủ kho | Xem nhà cung cấp, sản phẩm, sổ kho; tạo sản phẩm mới; lập, sửa, hoàn thành phiếu nhập trong phạm vi; không xem giá vốn, chỉ thấy giá trên phiếu nhập do mình lập |
| Thu ngân | Xem và xử lý đơn trực tuyến; bán tại quầy thêm ở giai đoạn 4 |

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

- **Đăng nhập chung một trang `/login`** cho khách, nhân viên và chủ. Ai bật xác thực hai lớp thì phải nhập mã mới vào được, kể cả trang quản trị. Đường dẫn cũ `/admin/login` vẫn dùng được, tự chuyển về trang chung.
- **Đổi email phải nhập mật khẩu hiện tại.** Chủ cũng đổi email, mật khẩu của mình ở trang tài khoản; trong trang quản trị hai ô này bị khóa khi chủ mở tài khoản của chính mình. Đổi mật khẩu thì mọi máy khác đang đăng nhập bị đăng xuất, máy đang dùng thì không.
- **Nhân viên nghỉ việc thì tắt "Đang làm việc"**, không xóa. Tài khoản đã tắt không đăng nhập được bằng bất kỳ cách nào (mật khẩu, khóa truy cập, ghi nhớ đăng nhập), và phiên đang mở bị đăng xuất.
- **Nhân viên không tự xóa được tài khoản.** Xóa tài khoản trong trang quản trị chỉ dùng cho tài khoản tạo nhầm; người đã có đơn hàng hoặc chứng từ thì hệ thống không cho xóa và nhắc tắt "Đang làm việc".
- **Khách tự xóa được tài khoản** kể cả khi đã đặt hàng. Đơn vẫn còn đủ người nhận, số điện thoại, địa chỉ để cửa hàng giao tiếp, chỉ mất liên kết với tài khoản.
- **Mật khẩu nhân viên** theo cùng luật với khách: khi chạy thật cần 12 ký tự, có chữ hoa, số và ký hiệu.
- Tài khoản do quản lý tạo được coi là đã xác nhận email.
- **Hồ sơ nhân viên:** mã nhân viên (bắt buộc, không trùng, điền sẵn `NV` + số thứ tự, sửa được) và số CCCD, ngày cấp, nơi cấp (không bắt buộc). Số CCCD được mã hóa khi lưu.
- **Ai thấy CCCD:** chỉ người sửa được nhân viên đó (quản lý trong phạm vi, chủ). Kế toán chỉ xem danh sách, không thấy CCCD. Danh sách nhân viên có cột mã nhân viên, không có CCCD; nhật ký thay đổi không ghi CCCD.
- **Nhân viên tự xem** mã và CCCD của mình ở trang hồ sơ cá nhân, không tự sửa. Không ai tự sửa hồ sơ của chính mình, kể cả chủ.
- Mọi lần đổi phân công được **ghi lại** (ai đổi, đổi từ gì sang gì).

### 3.6 Chấm công (chủ chốt 25/12/2026)

- **Mọi nhân viên có phân công** đều bấm "Vào làm", "Tan làm" ở trang tài khoản, kể cả kho và văn phòng. Giờ lấy theo máy chủ, ghi kèm địa chỉ mạng để đối chiếu. Mỗi người một lượt chưa tan.
- **Tách khỏi ca làm của thu ngân:** mở ca không chấm công, chấm công không mở ca.
- **Quên tan làm** thì quản lý sửa giờ, bắt buộc ghi lý do; hệ thống giữ giờ cũ, giờ mới và người sửa. Không ai tự sửa giờ của mình, kể cả chủ.
- **Bảng công tháng:** nhân viên xem của mình; quản lý xem người có phân công trong phạm vi; chủ xem tất cả, kể cả người đã nghỉ. Lượt qua nửa đêm tính vào ngày của giờ vào. Lượt chưa tan không tính vào tổng.
- **Chưa làm:** xếp ca, tính đi muộn, quy đổi công và lương.

---

## 4. Sản phẩm

*(Giai đoạn 2)*

- **Tạo sản phẩm** trong danh mục chung cho mọi chuỗi: chủ, thủ kho, và quản lý đang làm ở cấp chuỗi, vùng hoặc tỉnh (quản lý một cửa hàng hay một kho thì không). Đặt **giá Việt Nam** lúc tạo, đăng ngay được, không qua duyệt. **Đặt giá nước khác, sửa giá, thuế suất và xóa sản phẩm đã có chỉ chủ làm.**
- Sản phẩm có **biến thể** (tối đa hai thuộc tính, ví dụ màu và kích cỡ), mỗi biến thể có **mã hàng** và **mã vạch**. Không quy đổi đơn vị tính.
- **Giá bán theo nước:** mỗi biến thể có tối đa một giá ở mỗi nước (đồng ở Việt Nam, kíp ở Lào), **một giá chung trong mỗi nước** cho mọi chuỗi và cửa hàng, không quy đổi tỷ giá. Giá bán **đã gồm thuế GTGT**. Giá Việt Nam bắt buộc có. Biến thể chưa có giá ở một nước thì **chưa bán được** ở nước đó: quầy quét vào báo "chưa có giá ở Lào" và không thêm vào đơn.
- **Thời hạn bảo hành** (tính bằng tháng) đặt **theo từng sản phẩm**, áp dụng cho mọi biến thể; 0 là không bảo hành và là mặc định.
- **Thuế suất GTGT** đặt theo từng sản phẩm: `0`, `5`, `8`, `10`, `KCT` (không chịu thuế) hoặc `KKKNT` (không kê khai, tính nộp thuế); mặc định `10`. Kế toán xác nhận thuế suất từng nhóm mặt hàng khi nhập sản phẩm.
- **Ngừng bán thì tắt, không xóa.** Biến thể đã có tồn kho, phiếu hoặc đơn không xóa được.
- **Ảnh** chọn từ kho ảnh dùng chung: mỗi sản phẩm có ảnh đại diện và bộ ảnh có thứ tự, mỗi biến thể có một ảnh riêng (mục 7.1).
- **Quản lý cửa hàng chọn sản phẩm** từ danh mục chung đưa vào cửa hàng mình. Cửa hàng **không có sản phẩm riêng**: sản phẩm thủ kho tạo cũng vào danh mục chung. Hàng thật về cửa hàng qua phiếu nhập.
- **Tra cứu "còn hàng ở đâu":** khi khách hỏi món cửa hàng không có, nhân viên quét mã hoặc gõ tên. Màn hình hiện các cửa hàng (mọi chuỗi trong cùng nước với đơn vị đang làm; người làm ở doanh nghiệp thấy cả hai nước) còn hàng, sắp theo khoảng cách gần nhất, kèm địa chỉ và điện thoại, để tư vấn khách đến cửa hàng gần nhất. Chỉ hiện cửa hàng đang hoạt động (không tính kho); mọi nhân viên đang làm việc tra được, không thấy giá vốn hay doanh thu.

---

## 5. Kho

*(Giai đoạn 3)*

- **Nguồn hàng:** cửa hàng tự nhập từ nhà cung cấp, **và** kho chuỗi nhập rồi chia về cửa hàng.
- **Nhà cung cấp và công nợ:** theo dõi số tiền còn nợ từng nhà cung cấp. Nợ tính riêng từng nước từ phiếu nhập đã hoàn thành (gồm thuế) trừ phiếu chi của nước đó (phiếu chi ghi ở đơn vị quốc gia đang xem); xem và ghi phiếu chi cần quyền và đang làm ở cấp công ty; không chi quá số nợ; không lấy tiền từ két. Phiếu chi không sửa, chỉ chủ xóa được khi ghi nhầm. Danh sách nhà cung cấp có cột còn nợ; trang công nợ của từng nhà cung cấp hiện đã nhập, đã trả, còn nợ, hai bảng lịch sử và nút ghi phiếu chi.
- **Danh sách nhà cung cấp dùng chung toàn công ty:** xem theo quyền; thêm, sửa, xóa cần quyền và đang làm ở cấp công ty. Ngừng hợp tác thì tắt. Đã có phiếu nhập hoặc phiếu chi thì không xóa được.
- **Phiếu chờ duyệt** (KHO-07): phiếu nhập, chuyển kho, kiểm kê đang chờ gom ở trang "Chờ duyệt" (`/admin/cho-duyet`), có số đếm trên trình đơn; người duyệt được báo chuông khi có phiếu mới.
- **Màn hình phiếu nhập:** lập bản nháp bằng cách quét mã hoặc tìm tên, gõ giá chưa thuế, xem trước tiền thuế và tổng, rồi hoàn thành để hàng vào kho. Phiếu vượt hạn mức thì chờ duyệt: người được duyệt bấm Duyệt hoặc Từ chối kèm lý do, người lập thấy lý do trên phiếu bị trả về. Phiếu đã hoàn thành chỉ xem.
- **Giá vốn tính theo bình quân.**
- **Xem giá vốn là quyền riêng** (`Xem:GiaVon`, chốt 28/12/2026): Chủ, Quản lý, Kế toán có. Người không có quyền không thấy giá vốn ở Sổ kho, lãi gộp và giá trị tồn theo giá vốn ở bảng tổng quan, và giá trên phiếu nhập do người khác lập; sửa bản nháp của người khác thì phải gõ lại giá (khác 0) theo hóa đơn.
- **Giá nhập trên phiếu là giá chưa thuế GTGT, thuế ghi riêng** (chủ chốt 23/12/2026, kế toán chưa xác nhận). Tổng tiền phiếu gồm thuế. Giá vốn, kể cả tồn đầu kỳ, là giá chưa thuế. Phiếu đã hoàn thành không sửa, không xóa.
- **Phiếu:** nhập hàng, chuyển kho, kiểm kê. Tồn kho chỉ đổi qua phiếu.
- **Cách chuyển kho** (KHO-06): nơi gửi lập phiếu, người duyệt được nơi gửi duyệt thì hàng rời kho; nơi nhận xác nhận mới vào tồn, theo giá vốn lúc xuất. Hàng đang trên đường không tính ở đâu. Đang chuyển không hủy được. Nhận thiếu thì vẫn nhận theo phiếu rồi kiểm kê phần thiếu ở nơi nhận (QĐ-06). Chuyển sang chuỗi khác phải do người quản lý cả hai nơi lập. **Không chuyển kho giữa hai nước**, kể cả chủ lập; ô nơi nhận chỉ có đơn vị cùng nước với nơi gửi.
- **Màn hình chuyển kho** (`/admin/phieu-chuyen-kho`, nhóm "Kho"): lập và sửa nháp; trên trang một phiếu có Gửi duyệt, Duyệt, Từ chối, Nhận hàng, Hủy phiếu theo quyền. Không hiện giá vốn. Dòng chuyển kho ở Sổ kho mở được phiếu.
- **Chuyển kho cần duyệt. Nhập hàng vượt hạn mức cần duyệt** (hạn mức trong Cài đặt, mặc định 20 triệu).
- **Kiểm kê vào giữa tháng và cuối tháng.** Chênh lệch kiểm kê phải được duyệt.
- **Màn hình tra cứu còn hàng** (`/admin/tra-cuu-con-hang`, nhóm "Kho", mọi nhân viên): quét mã hoặc gõ tên, chọn mặt hàng, hiện cửa hàng cùng nước của mọi chuỗi còn hàng, gần nơi đang làm nhất trước, kèm địa chỉ, điện thoại, số còn. Không tính kho, không hiện giá vốn hay doanh thu.
- **Nhắc kiểm kê:** mỗi nửa tháng (ngày 1–15, ngày 16 đến cuối tháng, giờ Việt Nam). Cửa hàng đã làm khi có phiếu kiểm kê lập trong kỳ và đã gửi duyệt hoặc hoàn thành; không tính kho và phiếu tồn đầu kỳ. 8 giờ sáng ngày 15 và ngày cuối tháng, người được lập phiếu tại cửa hàng chưa làm nhận chuông. Người xem được phiếu kiểm kê thấy khối "Cửa hàng chưa kiểm kê" (kèm kỳ trước) trên trang Tổng quan. Chuông chỉ chạy trên máy đã bật lịch của Laravel (`schedule:run` mỗi phút).
- **Màn hình kiểm kê** (`/admin/phieu-kiem-ke`, nhóm "Kho"): quét mã vạch hoặc gõ mã hàng rồi Enter thì cộng 1; gõ số bằng "Nhập số" ở từng dòng; "Bỏ đếm" đưa dòng về chưa đếm. Trước khi gửi, duyệt, từ chối đều hiện danh sách lệch (hệ thống, đếm được, chênh), không kèm giá vốn. Kế toán chỉ xem. Dòng kiểm kê ở sổ kho bấm được để mở phiếu.
- **Cách kiểm kê** (KHO-11): phiếu chép số hệ thống lúc bắt đầu; mặt hàng chưa đếm không bị đổi tồn, đếm 0 là thiếu hết. Chênh lệch tính tại lúc đếm từng mặt hàng nên vẫn bán được trong lúc đếm và chờ duyệt. Phiếu không lệch hoàn thành ngay; phiếu lệch chờ duyệt, người lập và người ghi số đếm cuối không tự duyệt (trừ chủ). Mỗi nơi một phiếu đang mở. Hàng thừa lấy giá vốn bình quân, chưa từng có giá vốn ở đâu thì phải nhập bằng phiếu nhập hoặc tồn đầu kỳ.
- **Cảnh báo sắp hết hàng** theo mức tồn tối thiểu của từng cửa hàng; quản lý đặt mức cho cửa hàng của mình (QĐ-07).

---

## 6. Bán tại quầy

*(Giai đoạn 4)*

### 6.1 Thiết bị

- Máy tính bảng (**cả Android và iPad**), máy quét mã vạch, máy in hóa đơn, két tiền.
- Trình duyệt trên iPad không kết nối trực tiếp với máy in qua USB hay Bluetooth. Vì vậy nên dùng **máy in nhiệt nối mạng LAN, loại hỗ trợ in từ trình duyệt** (dòng Epson có ePOS, hoặc Star có WebPRNT). Loại này in và mở két (két cắm vào máy in) được trên cả hai loại máy.
- Sẽ **thử với một máy trước** khi mua hàng loạt.
- Cửa hàng **luôn có mạng**; không làm chế độ bán khi mất mạng.
- **Quét hộ bằng điện thoại** (chủ duyệt 28/12/2026): ở màn Bán hàng, người đứng quầy bấm "Quét bằng điện thoại" để hiện mã QR. Nhân viên cùng cửa hàng, có quyền bán, quét mã đó bằng điện thoại đã đăng nhập (camera iPhone đọc được mã QR này), rồi quét mã vạch sản phẩm bằng camera trên trang "Quét hộ". Hàng vào ngay giỏ của quầy, dòng ghi tên người quét. Điện thoại chỉ thêm hàng, không thu tiền; người bán trên đơn vẫn là người đứng quầy. Mã hết hiệu lực khi bấm "Ngừng", khi quầy đóng ca hoặc sau 8 giờ. Camera chỉ mở được khi trang chạy HTTPS.

### 6.2 Thanh toán

- Tiền mặt, chuyển khoản hoặc QR, thẻ, ví điện tử. Một đơn trả được bằng nhiều cách (ví dụ một phần tiền mặt, một phần QR). Ở nước chưa bật SePay (Lào) không có chuyển khoản.
- **QR tự viết** (chủ chốt 24/12/2026): phần mềm tự sinh mã QR chuyển khoản, không thuê dịch vụ. Xác nhận tiền đã về có hai mức: người thu nhập mã giao dịch rồi bấm "Đã nhận tiền", dùng được với mọi ngân hàng; và mức tự động, màn hình tự báo khi ngân hàng của công ty gửi thông báo tới phần mềm (thẻ QUAY-15, QUAY-16).
- **Quy tắc bắt buộc:** mã QR luôn do hệ thống sinh ra theo từng đơn (đúng số tiền, mã đơn trong nội dung) và chuyển vào **tài khoản của doanh nghiệp**. Không bao giờ cho nhân viên đưa mã QR tài khoản cá nhân.

### 6.3 Giảm giá, hủy, đổi trả

- Chỉ giảm giá **trên từng đơn**, không có chương trình khuyến mãi. Ngoại lệ duy nhất là ba món quà năm mới ở trang Recap ([mục 7.2](#72-trang-recap-2026-dịp-năm-mới-openspec-tong-ket-nam-2026-chủ-duyệt-31122026), chủ duyệt 31/12/2026).
- Thu ngân giảm trong ngưỡng (mặc định không quá 20% tiền hàng **và** không quá 500.000đ). **Vượt một trong hai thì phải được quản lý duyệt trước khi thu tiền** (chủ chốt 28/12/2026); quản lý duyệt trên máy của mình, không tự duyệt, trừ chủ.
- **Phiếu nộp tiền về công ty** vượt 10.000.000đ phải chờ duyệt (chủ chốt 28/12/2026).
- **Hủy đơn đã thu tiền:** thu ngân tự hủy, phải ghi lý do, chỉ khi ca còn mở; quản lý nhận chuông để xem lại. Ca đã đóng thì dùng trả hàng.
- **Không dùng mã PIN duyệt tại máy** (chủ chốt 25/12/2026), Hủy đơn sai chỉ phát hiện được sau, qua chuông và lý do.
- **Trả hàng:** trong 7 ngày, tại cửa hàng đã bán, hoàn tiền từ ca đang mở.

### 6.4 Ca làm và chốt két

- Mở ca với tiền đầu ca. Mỗi người chỉ có một ca đang mở; chưa mở ca thì không bán được. Mở và đóng ở trang "Ca làm" (`/admin/ca-lam`).
- Cuối ca thu ngân đếm két; hệ thống so với doanh thu tiền mặt, ghi chênh lệch, quản lý xác nhận.
- **Tiền thu hộ** người giao mang về được tính vào ca của người giao.
- Hệ thống **không tính lương**.

### 6.5 Bảo hành và tra cứu hóa đơn

- **Số sê-ri hoặc IMEI ghi lúc bán**, quét từ mã vạch trên hộp. Mỗi máy một dòng: bán hai máy thì đơn có hai dòng. Không theo dõi số sê-ri trong kho trước lúc bán.
- **Đơn có hàng bảo hành bắt buộc nhập số điện thoại khách** trước khi hoàn thành, để khách mất hóa đơn vẫn tra được. Đơn chỉ có hàng không bảo hành thì không bắt buộc.
- **Hạn bảo hành** = ngày hoàn thành đơn (đơn trực tuyến là ngày giao xong) + thời hạn bảo hành của sản phẩm, ghi vào từng dòng đơn lúc bán. Đổi thời hạn của sản phẩm sau này không đổi hạn của hàng đã bán.
- **Hóa đơn giấy in mã vạch của mã đơn** (ví dụ `DH000456`) để quét bằng máy quét có sẵn thay vì gõ.
- **Tra cứu** theo số điện thoại khách, mã hóa đơn hoặc số sê-ri, ở mọi cửa hàng (xem ngoại lệ ở mục 3.3). Kết quả cho thấy ngày mua, cửa hàng, từng món, số đã trả lại và "Còn bảo hành đến …" hoặc "Hết hạn".
- **Phiếu bảo hành** (`/admin/bao-hanh`): *Tiếp nhận → Đang xử lý → Chờ trả → Đã trả*. Chỉ nhận máy còn hạn, chưa trả hàng, đơn có hồ sơ khách; nhận được ở cửa hàng khác nơi bán. Thu ngân nhận và trả máy, quản lý phân công, kỹ thuật viên chỉ thấy phiếu của mình. Máy đang giữ thì không hoàn tiền trả hàng được, món khác trong đơn vẫn trả được. Khách xem tình trạng ở trang chi tiết đơn. Chưa có: sửa tính phí, đổi máy, gửi hãng.

---

## 7. Bán trực tuyến

*(Giai đoạn 5)*

- Trang web hiện sản phẩm và dòng "Còn hàng tại: …".
- Khách đặt hàng, thanh toán bằng **QR tự xác nhận** hoặc **thu hộ** (trả tiền khi nhận hàng).
- **Đơn QR chưa trả** hết hạn sau 15 phút, trong lúc chờ không giữ hàng. Đơn đã trả mà hủy thì hoàn tiền bằng tay, có người duyệt.
- **Hệ thống tự gán đơn cho cửa hàng gần khách nhất mà còn hàng.** Cửa hàng đó xác nhận và giao; kho của cửa hàng đó bị trừ.
- **Vị trí của khách:** khách chọn tỉnh, phường và bấm "dùng vị trí của tôi" (chưa làm, thẻ WEB-08).
- **Nhân viên cửa hàng tự giao**, không qua hãng vận chuyển, không có nhận tại cửa hàng.
- Trạng thái đơn: *Chờ xác nhận → Đang giao → Đã giao / Giao không thành* (hoặc Hủy). Đơn ghi rõ người giao.
- **Khách tự hủy** được đơn của mình khi cửa hàng chưa xác nhận; lý do không bắt buộc, cửa hàng được báo.

### 7.0 Trang bán hàng theo nước (OpenSpec `da-quoc-gia`, thẻ 6)

- **Khách chọn nước mua hàng** ở nút "Nước mua hàng" cạnh bộ chọn ngôn ngữ, đầu mọi trang. Lần đầu là Việt Nam; lựa chọn nhớ một năm trên cùng trình duyệt (cookie `quoc_gia`). Nút chỉ hiện khi có từ hai nước mở. Một nước **mở trên trang web** khi có ít nhất một cửa hàng đang nhận đơn trực tuyến **và** đã có danh sách nơi giao của nước đó. Mã nước lạ hoặc nước chưa mở thì về Việt Nam.
- **Mọi thứ theo nước đang chọn:** giá (kèm ký hiệu ₫ hoặc ₭), danh mục, bộ lọc, hàng còn, khoảng cách và danh sách cửa hàng chỉ tính cửa hàng của nước đó. Sản phẩm chưa có giá ở nước đó không hiện; mở thẳng đường dẫn thì về trang cửa hàng kèm câu "Sản phẩm này chưa bán ở Lào.". Cửa hàng nước khác còn hàng không làm món đó thành "còn hàng".
- **Nơi giao theo danh sách của nước:** Việt Nam chọn tỉnh, phường; Lào chọn tỉnh, huyện. Mỗi nước nhớ nơi giao riêng, đổi nước không mang nơi giao sang. Danh sách tỉnh, huyện Lào **chưa có** (đang chờ chủ cung cấp hoặc duyệt nguồn, mục 15), nên Lào chưa mở trên trang web.
- **Giỏ hàng khi đổi nước:** giữ nguyên các món, tính lại giá theo nước mới. Món chưa bán ở nước mới ghi "Chưa bán ở Lào", không tính vào tổng, và nút đặt hàng bị khóa kèm lý do cho tới khi khách bỏ món đó.
- **Đơn thuộc nước đang chọn:** máy chủ chỉ chọn cửa hàng giao ở nước đó, lấy giá của nước đó và từ chối nơi giao ngoài danh sách của nước đó. Tiền của đơn là tiền của nước cửa hàng giao. Ở Lào không có chuyển khoản QR (mục 2). Số điện thoại người nhận theo dạng của nước đang chọn (mục 8).
- **Chuyển đơn chỉ trong một nước:** khi cửa hàng từ chối hoặc chuyển đơn, chỉ cửa hàng cùng nước với đơn được nhận.
- **Tiếng Lào** có trong bộ chọn ngôn ngữ (khi bật tính năng dịch). Chữ giao diện lấy từ bảng dịch tay `lang/giao-dien/lo.json`, hiện gồm chữ của trang bán hàng; chữ chưa có bản dịch hiện tiếng Việt. Không bao giờ gửi yêu cầu dịch máy cho tiếng Lào (bộ dịch đang dùng không có tiếng Lào); tên, mô tả sản phẩm và bài viết hiện bản gốc. Bản dịch tiếng Lào do trợ lý soạn, cần người đọc tiếng Lào rà lại trước khi mở cho khách.

### 7.1 Nội dung trang web (quản lý theo kiểu WordPress)

- **Biên tập trực quan:** bài viết hỗ trợ kéo thả đổi thứ tự khối, định dạng chữ, màu/tô nền, liên kết, ảnh từ kho có thay kích thước và hoàn tác/làm lại; lưu rồi mở lại giữ thứ tự và định dạng. Có xem trước được bảo vệ, SEO riêng và chuyển hướng địa chỉ cũ. Hướng dẫn thao tác và giới hạn tại [Soạn bài viết và SEO](bai-viet.md).

- **Một trang web chung** cho cả doanh nghiệp; văn phòng quản lý toàn bộ nội dung.
- **Sản phẩm đăng lên trang web** có trạng thái *Bản nháp → Chờ duyệt → Đã đăng* và thời điểm đăng; đặt giờ ở tương lai là hẹn giờ, đến giờ tự hiện. Sản phẩm mới mặc định là bản nháp: bán được ở quầy nhưng chưa lên trang web. Tắt "đang bán" thì sản phẩm biến mất khỏi cả quầy và trang web.
- **Trang thêm sản phẩm** (`/admin/san-pham/create`) xếp hai cột: tên, mô tả chi tiết, giá và biến thể, SEO ở bên trái; hộp Đăng, nhóm hàng, ảnh sản phẩm, album ở bên phải. Mô tả dùng cùng trình soạn bài viết, hỗ trợ định dạng chữ, màu, kéo thả khối và ảnh từ kho có thể thay kích thước; nội dung hiện bên dưới thông tin sản phẩm. Nhập giá trị màu, cỡ rồi bấm "Tạo biến thể" là có đủ tổ hợp kèm mã hàng gợi ý. Để trống SEO thì trang web lấy tên và mô tả sản phẩm.
- **Bài viết** gồm tin tức và trang tĩnh (Giới thiệu, Liên hệ, Chính sách đổi trả…), cùng trạng thái và hẹn giờ như sản phẩm. Tin tức thuộc một hoặc nhiều chuyên mục phân cấp (khai ở `/admin/chuyen-muc`); chuyên mục còn bài hoặc còn chuyên mục con thì không xóa được. Xóa bài thì vào thùng rác, khôi phục được. Màn hình soạn ở `/admin/bai-viet` (nhóm "Nội dung"); ảnh trong bài chỉ chèn từ kho ảnh. Trên trang web, khách xem tin ở `/tin-tuc` (mới nhất trước, có phân trang), theo chuyên mục và từng bài; có liên kết "Tin tức" ở đầu trang và khối "Tin mới" ở trang chủ. Bài chưa được hiện báo không tìm thấy. Máy tìm kiếm chỉ lập chỉ mục trang chủ, cửa hàng, sản phẩm và tin; thẻ mô tả, sơ đồ trang và dữ liệu sản phẩm lấy tự động từ dữ liệu đang có. Ai dùng được: chủ, hoặc vai trò được cấp quyền bài viết ở đơn vị gốc.
- **Kho ảnh dùng chung** như Media Library của WordPress: ảnh tải lên vào kho, khi cần thì chọn ảnh có sẵn hoặc tải ảnh mới. Ảnh xếp vào album để dễ tìm (mỗi ảnh một album, khách không thấy album). Sản phẩm có ảnh đại diện và bộ ảnh có thứ tự, mỗi biến thể có ảnh riêng, bài viết có ảnh đại diện. Ảnh đang dùng không xóa được.
- **Bình luận dưới tin tức và đánh giá sản phẩm (1–5 sao)** phải duyệt trước khi hiện; cửa hàng trả lời được. Khách có tài khoản hoặc khách vãng lai (họ tên, email) đều gửi được; email không hiện trên trang web.

### 7.2 Trang "Recap 2026" dịp năm mới (OpenSpec `tong-ket-nam-2026`, chủ duyệt 31/12/2026)

- **Chỉ mở theo mùa:** từ 0 giờ 31/12/2026 đến hết 05/02/2027 (giờ Việt Nam), đặt ở `config/tong-ket-nam.php`. Trong mùa, đầu mọi trang bán hàng có mục "Recap 2026"; ngoài mùa mục này ẩn và đường dẫn `/tong-ket-nam` báo không tìm thấy.
- **Các cảnh:** cửa cung mở ra sân chầu có mười hai linh thú đứng hai bên, bên nam bên nữ; trên sân khấu Ngọ 2026 trao đèn cho Mùi 2027; khách kéo dây mở rèm, xem những món đã mua hiện theo nhịp trống; tới phần tổng kết và lời cảm ơn viết tay. Khách bỏ qua hoặc tắt tiếng được. Thiết bị bật giảm chuyển động thì xem bản tĩnh.
- **Phần tổng kết** (chọn từng năm hoặc tất cả): các món đã mua, năm món đắt nhất, tiền từng tháng vẽ thành cánh diều, món mua nhiều nhất, nhóm hàng chi nhiều nhất, đơn lớn nhất, điểm thành viên.
- **Cách tính:** lấy đúng các đơn khách thấy ở trang "Đơn hàng đã mua" (đơn tự đặt, cộng đơn mua tại cửa hàng của số điện thoại đã xác minh), đã hoàn thành trước 01/01/2027 và thuộc nước đang chọn. Tiền là số khách thực trả sau giảm giá và đổi điểm. Hàng trả được trừ vào tháng đã mua. "Đắt nhất" xếp theo đơn giá, mỗi sản phẩm một lần.
- **Chưa đăng nhập hoặc chưa mua gì** vẫn xem được các cảnh và lời chúc. Sau rèm có nút đăng nhập (đăng nhập xong quay lại đúng chỗ) hoặc lời mời xem hàng.
- **Ba món quà giảm 50%** (chỉ Việt Nam, trang web đang nhận đơn): khách đã đăng nhập và có đơn hoàn thành trước 01/01/2027 mở ba hộp, mỗi hộp bốc ngẫu nhiên một sản phẩm khác nhau, đang còn hàng gần nơi giao, giá gốc trong khoảng đặt ở Cài đặt (mặc định 50.000 ₫ đến 500.000 ₫). Một chiếc của món đó tính nửa giá hiện tại (lẻ thì làm tròn lên), dùng cho một đơn, đến hết 05/02/2027. Đơn hủy, giao không thành hoặc hết hạn trả tiền thì quà dùng lại được; trả hàng thì hoàn đúng số đã trả, quà không dùng lại. Giá quà ghi vào đơn giá của một dòng riêng.
- **Chủ kiểm soát:** công tắc "Quà năm mới giảm 50%" ở Cài đặt, mặc định tắt, chỉ chủ đổi; trang đó hiện số hộp đã mở, quà đã dùng, tổng tiền đã giảm. Tắt thì không mở thêm hộp, quà đã mở vẫn dùng được. **Kế toán phải xác nhận thủ tục khuyến mại trước khi bật trên trang thật.**

---

## 8. Khách hàng thân thiết

- Nhận diện khách bằng **số điện thoại**; lưu thông tin và lịch sử mua.
- **Số điện thoại theo nước** (khách, tài khoản, người giao máy bảo hành), mẫu số ở `config/quoc-gia.php`:
  - Việt Nam: 10 chữ số bắt đầu bằng 0. Lào: `020` và 8 chữ số (tạm lấy, chưa có nguồn xác nhận; chưa nhận số bàn).
  - Gõ số trong nước của nơi nhập (nước của đơn vị đang làm; trên trang bán hàng là nước khách đang chọn) hoặc số có đầu số `+84`, `+856`. Khoảng trắng, dấu chấm, gạch nối, ngoặc được bỏ qua.
  - Lưu: số Việt Nam dạng `0912345678`, số nước khác kèm đầu số (`+8562055551234`), nên hai nước không trùng nhau.
  - Hiện: số cùng nước người xem theo dạng trong nước (`020 5555 1234`), số khác nước kèm đầu số (`+856 20 5555 1234`).
  - Tìm theo một phần số ra cả số Lào, kể cả khi gõ dạng `020 …`.
  - Điện thoại của đơn vị và nhà cung cấp là chữ tự do, không kiểm tra theo mẫu.
- **Tích điểm:** 10.000đ = 1 điểm; **đổi điểm:** 1 điểm = 100đ. Điểm dùng chung mọi chuỗi ở nước bật điểm thành viên (hiện chỉ Việt Nam).
- **Hạng thành viên:** Bạc, Vàng, Kim cương, xét theo **tổng chi tiêu 12 tháng gần nhất**. Tạm giữ mốc 5, 20, 50 triệu, xem lại sau ba tháng.
- Mọi con số trên **chỉnh được trong Cài đặt**.

---

## 9. Duyệt và cài đặt

### 9.1 Ba việc cần duyệt

| Việc | Ai duyệt |
|---|---|
| Chênh lệch kiểm kê | Người có quyền duyệt và có phạm vi bao trùm đơn vị đó (thường là quản lý cấp ngay trên) |
| Chuyển kho | như trên |
| Nhập hàng vượt hạn mức | như trên |

"Quyền duyệt" là một quyền chung cho cả ba việc, vai trò Quản lý có sẵn; quyền và phạm vi phải đến từ cùng một phân công. Người lập phiếu kho (nhập hàng, chuyển kho, kiểm kê) không tự duyệt phiếu của mình, trừ chủ. Phiếu nhập: người sửa cuối cũng không tự duyệt; so hạn mức với tổng tiền gồm thuế, bằng hạn mức thì không cần duyệt; từ chối phải có lý do và phiếu về bản nháp.

Giảm giá vượt ngưỡng phải duyệt trước; hủy đơn đã thu tiền thì không, quản lý được báo để xem lại (mục 6.3).

Người duyệt xem mọi phiếu kho đang chờ ở một danh sách, theo đơn vị đang làm việc; chỉ gồm phiếu mình duyệt được.

### 9.2 Trang Cài đặt (đã có)

| Mục | Giá trị hiện tại |
|---|---|
| Nhận đơn trên trang web (tắt thì khách vẫn xem hàng, không đặt được) | Tắt |
| Giảm giá ở quầy vượt (% tiền hàng) thì cần duyệt | 20 |
| Hoặc giảm giá ở quầy vượt | 500.000đ |
| Phiếu nộp tiền về công ty vượt thì cần duyệt | 10.000.000đ |
| Phiếu nhập có tổng tiền vượt thì cần duyệt | 20.000.000đ |
| Nhắc cửa hàng khi đơn chờ xác nhận quá | 60 phút |
| Mua bao nhiêu tiền được 1 điểm | 10.000đ |
| 1 điểm đổi được | 100đ |
| Hạng Bạc từ | 5.000.000đ *(tạm giữ, xem lại sau ba tháng)* |
| Hạng Vàng từ | 20.000.000đ *(như trên)* |
| Hạng Kim cương từ | 50.000.000đ *(như trên)* |

Mặc định chỉ chủ vào được trang Cài đặt. Các giai đoạn sau sẽ đọc các con số này.

---

### 9.3 Giám sát truy cập (chủ duyệt 27/12/2026)

Hệ thống › Giám sát truy cập, chỉ chủ doanh nghiệp. Xem lượt truy cập, lỗi, đường dẫn chậm, địa chỉ IP trong 1 giờ, 24 giờ hoặc 7 ngày. Chặn một IP trong 15 phút, 1 giờ hoặc 24 giờ, bắt buộc ghi lý do, gỡ sớm được. Không tự động chặn, không gửi cảnh báo.

**Khi triển khai:** chặn tắt mặc định. Chỉ đặt `GIAM_SAT_BAT_CHAN=true` sau khi đã khai báo máy chủ trung gian tin cậy (nếu có) và thấy trang ghi đúng IP của khách; sai thì chặn một IP là chặn tất cả. Lỡ tự khóa mình thì đặt lại `false`. `GIAM_SAT_IP_BAO_VE` nhận danh sách IP hoặc dải không bao giờ bị chặn. Lịch chạy tự động phải bật để dữ liệu cũ được dọn.

## 10. Báo cáo

*(Giai đoạn 6)*

**Đã có: Xếp hạng cửa hàng** (`/admin`, nhóm "Báo cáo"): các cửa hàng trong phạm vi người xem, xếp theo doanh thu đơn hoàn thành trong kỳ (giờ Việt Nam), đã trừ hàng trả, kèm số đơn, chuỗi và tỉnh. Kỳ: tháng này, tháng trước hoặc khoảng ngày. Hiện chỉ đơn trực tuyến hoàn thành được (mục 13.9); bán tại quầy chưa có.

**Đã có: Bảng tổng quan** (trang đầu `/admin`). Mỗi vai trò thấy bảng của mình (thẻ BC-11), trong phạm vi đơn vị đang làm. Bảng được chọn theo quyền của phân công đang dùng, không theo tên vai trò:

| Người xem | Điều kiện quyền | Thấy gì |
|---|---|---|
| Chủ | chủ doanh nghiệp | đủ: doanh thu, lãi gộp, số đơn bán, đơn trực tuyến chờ xác nhận và đang giao, phiếu chờ duyệt, giá trị tồn kho, doanh thu theo chuỗi, 10 hàng bán chạy, hàng hết và sắp hết |
| Quản lý | "Xem bảng tổng quan" và "Xử lý đơn trực tuyến" | như chủ, trừ doanh thu theo chuỗi |
| Kế toán | "Xem bảng tổng quan", không xử lý đơn | như chủ, trừ ô phiếu chờ duyệt |
| Thu ngân | không xem tổng quan, được xem đơn hàng | đơn chờ xác nhận và đang giao |
| Thủ kho | không xem tổng quan, được xem sổ kho | hàng hết và sắp hết, chỉ có số lượng; cửa hàng chưa kiểm kê |

Người có quyền xem tổng quan lọc được theo kỳ và theo đơn vị; thấy từ hai nước thì chọn thêm nước, mọi số tiền chỉ của nước đó. Số theo kỳ: doanh thu (cùng cách tính với xếp hạng cửa hàng), lãi gộp, số đơn bán, doanh thu theo chuỗi, hàng bán chạy. Số hiện tại: đơn chờ, giá trị tồn kho theo giá vốn bình quân, hàng hết và sắp hết.

- **Lãi gộp** = doanh thu đã tách thuế GTGT theo thuế suất từng dòng hàng lúc bán (mã `KCT`, `KKKNT` tính 0%; giảm giá và tiền trừ điểm của đơn chia theo tỷ lệ từng dòng), trừ giá vốn. Cùng cơ sở chưa thuế với giá vốn nên phản ánh đúng lãi thật (thẻ BC-06). Ô "Doanh thu" vẫn gồm thuế, trùng cách tính của xếp hạng cửa hàng.
- **Sắp hết** là còn không quá mức tồn tối thiểu. Đặt mức ở trang "Mức tồn tối thiểu"; mức 0 thì chỉ báo khi đã hết.
- **Chờ duyệt** (thẻ BC-05): số phiếu nhập, chuyển kho, kiểm kê đang chờ người xem duyệt, chỉ hiện với người có quyền duyệt chứng từ; bấm vào mở trang "Chờ duyệt". Theo nơi đang làm, không theo bộ lọc đơn vị và kỳ, để luôn bằng số dòng ở trang đó.
- **Doanh thu theo ngày** (thẻ BC-04): biểu đồ đường, một cột mỗi ngày trong kỳ theo giờ Việt Nam, ngày chưa bán hiện 0; kèm đường kỳ liền trước cùng độ dài để so sánh theo số ngày kể từ đầu kỳ, không theo ngày lịch. Chỉ hiện với người thấy được ô "Doanh thu". Ô "Doanh thu" ghi thêm % so với kỳ liền trước cùng độ dài; kỳ trước bằng 0 thì không hiện %.

---

## 11. Chỉ tiêu (KPI) và hoa hồng nhân viên

### 11.1 Mã QR trên điện thoại nhân viên (ví dụ Thế Giới Di Động)

Chưa kiểm chứng được chính sách nội bộ của họ. Cách giải thích hợp lý nhất: nhân viên tạo đơn trên ứng dụng bán hàng, ứng dụng sinh **mã QR thanh toán cho đúng đơn đó**, tiền vào tài khoản công ty. Doanh số được tính cho nhân viên vì **đơn mang tên người bán**, không phải vì mã QR. Trả bằng cách nào thì doanh số vẫn tính như nhau.

### 11.2 Ba khái niệm

| | Là gì | Ví dụ |
|---|---|---|
| **Ghi nhận người bán** | Mỗi đơn lưu ai là người tư vấn bán. Hai thứ dưới đều dựa vào cái này. | Đơn #123: Lan bán |
| **Chỉ tiêu** | Mục tiêu theo tháng, đo bằng % đạt | A01 tháng 1: 800 triệu; Lan: 150 triệu |
| **Hoa hồng** | Tiền thưởng tính trên từng đơn | Phụ kiện 5%, điện thoại 1%, mẫu cần đẩy hàng +50.000đ/cái |

"Chiết khấu" thường là giảm giá cho khách; tiền cho nhân viên gọi là **hoa hồng**.

### 11.3 Cách làm (chủ chốt 24/12/2026)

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

**Chủ chốt 24/12/2026 (QĐ-22; câu 2 là QĐ-08): theo gợi ý của mọi câu dưới đây.**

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

- **Chỉ dùng cho đơn vị ở Việt Nam.** Đơn ở Lào không lập, không gửi hóa đơn điện tử.
- **Chỉ xuất khi khách yêu cầu.** Thông tin người mua (tên, mã số thuế, địa chỉ, email) nhập lúc xuất.
- **Công ty kê khai thuế theo phương pháp khấu trừ**, nên hóa đơn ghi thuế suất từng món. Mỗi dòng đơn lưu lại thuế suất lúc bán, nên hóa đơn xuất sau vẫn đúng thuế suất của ngày bán.
- **Tự viết** phần lập, lưu, gửi lại, tra cứu, thay thế hóa đơn (chủ chốt 24/12/2026). Đường gửi lên cơ quan thuế chỉ được nối thẳng khi có bình quân từ 1 triệu hóa đơn mỗi tháng, hoặc theo mô hình công ty mẹ – con có dữ liệu hóa đơn tập trung; còn lại phải qua tổ chức cung cấp dịch vụ hóa đơn (khoản 3 Điều 16 [Nghị định 254/2026/NĐ-CP](https://vbpl.vn/van-ban/chi-tiet/37c68630-8037-11f1-b45e-3127ba599b1c)). Chờ trả lời ở thẻ QĐ-14.
- **Mâu thuẫn cần kế toán xác nhận (QĐ-01):** dòng "chỉ xuất khi khách yêu cầu" ở trên có thể sai luật. Nghị định 254/2026 (điểm c khoản 1 Điều 6) xếp bán lẻ trực tiếp cho người tiêu dùng vào diện dùng hóa đơn điện tử từ máy tính tiền; đã đăng ký loại có mã hoặc không mã thì không bắt buộc đăng ký thêm. Phiếu HD-02 làm theo hướng mọi lần bán đều có hóa đơn. Nếu có, phần này chuyển lên giai đoạn 4; dữ liệu đã thiết kế không phải sửa.

---

## 13. Lộ trình và trạng thái

| Giai đoạn | Nội dung | Trạng thái |
|---|---|---|
| **1. Tổ chức** | Cây đơn vị có tọa độ, phân công nhiều nơi, chọn "đang làm ở", vai trò do chủ tự tạo, chống tự nâng quyền, trang Cài đặt | **Xong** |
| **2. Sản phẩm** | Danh mục, biến thể, mã vạch, giá, bảo hành, thuế suất, cửa hàng chọn sản phẩm | Có màn hình quản trị, kho ảnh và tồn đầu kỳ (mục 13.7). Cửa hàng chọn sản phẩm ở trang "Chọn hàng cho cửa hàng" |
| **3. Kho** | Nhà cung cấp và công nợ, phiếu nhập, chuyển kho, kiểm kê, giá vốn, cảnh báo, tra cứu "còn hàng ở đâu" | Đã có cơ sở dữ liệu, màn hình nhà cung cấp, công nợ, phiếu nhập, sổ kho (kèm cảnh báo tồn lệch), kiểm kê, chuyển kho và tra cứu còn hàng |
| **4. Bán tại quầy** | Màn hình bán, thanh toán, in hóa đơn, ca và chốt két, đổi trả, khách thân thiết, ghi nhận người bán, bảo hành và tra cứu hóa đơn | Đã có cơ sở dữ liệu, chưa có màn hình |
| **5. Trang web** | Trang sản phẩm, còn hàng ở đâu, đặt hàng, gán cửa hàng gần nhất, giao hàng, thanh toán trực tuyến | Khách đặt thu hộ và xem đơn được (mục 13.8); cửa hàng được báo và xử lý đơn (mục 13.9). Chưa có: QR, chuyển đơn sang cửa hàng khác |
| **6. Báo cáo, chỉ tiêu, hóa đơn điện tử** | Bảng tổng quan, chỉ tiêu và hoa hồng, kết nối nhà cung cấp hóa đơn | Đã có bảng tổng quan và xếp hạng cửa hàng (mục 10). Chưa có: chỉ tiêu, hoa hồng, hóa đơn điện tử |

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

**Sửa ngày 23/12/2026, sau rà soát toàn kho mã:** trang `/admin/login` riêng của Filament bỏ qua xác thực hai lớp; đổi email không hỏi mật khẩu nên người ngồi vào máy đang mở lấy được tài khoản; đổi mật khẩu không đăng xuất máy khác ở trang khách. Quy tắc mới ở mục 3.

**Đã xử lý tiếp (NM-03, NM-05):** kiểm tra tự động trên máy chủ mã nguồn đã đạt; quy tắc đặt đơn vị trong cây đã có kiểm thử; đơn vị đã tắt không gán mới được nhân viên; hai hàm không dùng trong `OrgUnitType` đã bỏ.

**Còn lại (việc tồn đọng):**

6. Bản sao lưu chỉ nằm trên ổ của chính máy chủ; cần thêm nơi lưu bên ngoài và email nhận cảnh báo trước khi chạy thật.
7. Bảy thư viện đã cài nhưng chưa dùng (scout + meilisearch, barcode, sitemap, sluggable, schema-org, laravel-seo). Giữ những thứ giai đoạn 2 sẽ dùng.

### 13.3 Cơ sở dữ liệu cho giai đoạn 2–5 (22/12/2026)

- **19 bảng mới** cho sản phẩm, kho, nhà cung cấp, khách hàng, đơn hàng, thanh toán, ca làm và điểm, cùng cột mã PIN duyệt cho người dùng. Chưa có màn hình hay nghiệp vụ dùng các bảng này; các giai đoạn sau làm.
- **Tên bảng và cột bằng tiếng Việt không dấu**, ví dụ `phieu_nhap_hang`, `chi_tiet_don_hang`.
- Cơ sở dữ liệu tự chặn mã hàng, mã vạch, số điện thoại khách, mã giao dịch thanh toán bị trùng, và chặn xóa dữ liệu đã có chứng từ; 15 kiểm thử tự động kiểm tra các ràng buộc này.
- Sơ đồ quan hệ, quy ước đặt tên và cách thêm bảng mới: [docs/co-so-du-lieu.md](co-so-du-lieu.md).

### 13.4 Cơ sở dữ liệu nội dung trang web (22/12/2026)

- **8 bảng mới** (kho ảnh, album, bộ ảnh sản phẩm, bài viết, chuyên mục, bài viết – chuyên mục, bình luận, đánh giá) và **5 cột mới** (trạng thái đăng, thời điểm đăng, ảnh đại diện của sản phẩm; đường dẫn nhóm hàng; ảnh biến thể). Quy tắc ở mục 7.1. Kho ảnh, album, đăng sản phẩm, bài viết và đánh giá đã có màn hình; bình luận thì chưa.
- Cơ sở dữ liệu tự chặn đường dẫn trùng, chặn xóa ảnh đang dùng, chuyên mục còn bài, người viết bài; 11 kiểm thử tự động mới kiểm tra các ràng buộc này. Hồ sơ OpenSpec: `noi-dung-trang-web`.

### 13.5 Hồ sơ nhân viên (23/12/2026)

- **4 cột mới trên `users`:** mã nhân viên, số CCCD (mã hóa khi lưu), ngày cấp, nơi cấp. Nhân viên đang có được cấp mã `NV` + số thứ tự tài khoản.
- Màn hình Nhân viên có thêm phần "Hồ sơ" và cột mã nhân viên; trang hồ sơ cá nhân hiện mã và CCCD ở dạng chỉ đọc. Quy tắc ở mục 3.5. Hồ sơ OpenSpec: `ho-so-nhan-vien`.

### 13.6 Giao diện trang cửa hàng (23/12/2026)

- **Trang `/cua-hang`** (ai cũng xem được, không cần đăng nhập): cây danh mục hai cấp, hàng chip hãng hoặc loại, bộ lọc theo hãng, mức giá (có ô tự nhập khoảng giá), thuộc tính biến thể (dung lượng, màu, kích cỡ…), bảo hành, số sao, còn hàng quanh khu vực giao; sắp xếp theo cửa hàng gần nhất, bán chạy, mới nhất, giá, đánh giá; mỗi lần 12 sản phẩm, cuộn tới cuối thì tự tải thêm đến 48, sau đó bấm "Xem thêm". Bộ lọc nằm trên đường dẫn nên gửi liên kết vẫn ra đúng kết quả. Trên điện thoại, bộ lọc mở thành bảng toàn màn hình.
- **Đọc dữ liệu thật** qua `app/Support/DanhMucWeb.php`: chỉ hiện sản phẩm đã đăng và còn kinh doanh, tồn kho tại cửa hàng, đánh giá đã duyệt. Máy phát triển có sẵn sản phẩm mẫu (`DemoSanPhamSeeder`); máy chủ thật trống cho đến khi chủ nhập hàng trong `/admin` (mục 13.7). Sản phẩm có ảnh đại diện thì hiện ảnh, chưa có thì dùng hình vẽ theo nhóm. Giỏ hàng và đặt hàng ở mục 13.8. Thành phần giao diện: `resources/views/pages/⚡cua-hang.blade.php`; kiểm thử: `tests/Feature/StorefrontTest.php`.
- **Danh mục lớn** (thẻ WEB-11): lọc, sắp xếp, phân trang và đếm chạy trong truy vấn (`app/Support/LocSanPham.php`). Bộ nhớ đệm chỉ giữ mã sản phẩm, số đếm và chỉ mục tìm; giá và còn hàng trên thẻ luôn đọc trực tiếp. Đệm tự xóa khi sản phẩm, biến thể, nhóm hàng, cửa hàng hoặc tồn kho đổi, hết hạn đúng giờ đăng đã hẹn, lâu nhất 10 phút. Kiểm thử: `tests/Feature/DanhMucDemTest.php`; dữ liệu đo: `DuLieuLonSeeder` (không chạy trên cơ sở dữ liệu thật).
- **Hãng là nhóm hàng con** (ví dụ Điện thoại › iPhone) vì bảng `san_pham` không có cột hãng. Lọc theo thông số kỹ thuật (RAM, màn hình, chip…) cần bảng thông số mới, chưa làm.
- **Việc còn lại** (cần hồ sơ OpenSpec riêng): vị trí thật của khách để tính khoảng cách (cách lấy ở mục 7).

### 13.7 Màn hình sản phẩm (23/12/2026)

- **Nhập giá:** ở thẻ "Giá và biến thể", mỗi biến thể có một ô giá cho mỗi nước ("Giá bán Việt Nam (₫)", "Giá bán Lào (₭)"). Ô Lào để trống là chưa bán ở Lào. Ô "Giá Việt Nam chung cho biến thể mới" chỉ điền giá Việt Nam. Nhập từ tệp: cột "Giá bán" là giá Việt Nam; giá nước khác đặt trên trang sửa sản phẩm. Trang bán hàng đọc giá của nước khách đang chọn (mục 7.0). Tem mã vạch và cột "Giá từ" lấy giá nước của nơi đang làm (chủ ở cấp công ty thấy giá Việt Nam).
- **Mục "Hàng hóa" trong `/admin`:** Sản phẩm (kèm biến thể, giá, đăng web và hẹn giờ theo giờ Việt Nam), Nhóm hàng (hai cấp), Kho ảnh, Album ảnh.
- **Ai làm được gì:** xem thì cần quyền xem; sửa, xóa thì cần quyền tương ứng **và** phải đang làm ở đơn vị gốc; tạo thì theo mục 4. Nhập tồn đầu kỳ là quyền riêng, chủ cấp ở trang Vai trò, thẻ "Custom Permissions". Vai trò mẫu Thủ kho và Quản lý được xem và tạo sản phẩm; Quản lý thêm quyền chọn hàng vào cửa hàng.
- **Không xóa được:** biến thể đã lưu (chỉ tắt "Đang bán"), sản phẩm đã có tồn kho hoặc chứng từ, nhóm còn sản phẩm hoặc nhóm con, ảnh đang dùng.
- **Ảnh:** JPG, PNG, WebP; tối đa 5 MB (hoặc mức PHP của máy chủ cho phép, nếu thấp hơn) và 4096 điểm ảnh mỗi cạnh. Ảnh thu nhỏ 400 điểm ảnh tạo ngay khi tải lên.
- **Tồn đầu kỳ:** nút trên trang sửa sản phẩm; mỗi biến thể ở mỗi cửa hàng hoặc kho nhập được một lần, khi chưa có dòng sổ kho; ghi thành phiếu kiểm kê hoàn thành và sổ kho. Có số lượng thì phải nhập giá vốn; hàng tặng gõ 0. Nhập sai thì sửa bằng phiếu kiểm kê (chờ màn hình).
- **In tem mã vạch:** từ danh sách sản phẩm, người có quyền xem sản phẩm in tem cuộn 50×30 mm (tên, thuộc tính, giá, mã Code 128) theo số lượng từng biến thể. Tem mang mã vạch, chưa có thì mang mã hàng; ô quét bán hàng phải tìm được cả hai.
- **Cửa hàng chọn sản phẩm** (KHO-09): người có quyền "Chọn sản phẩm cho cửa hàng" đưa biến thể đang bán từ danh mục chung vào cửa hàng trong phạm vi của mình, thành dòng tồn số lượng 0; không tạo được sản phẩm mới, chưa bỏ chọn được. Chọn xong vẫn nhập được tồn đầu kỳ. Màn hình: **Hàng hóa › Chọn hàng cho cửa hàng** (`/admin/chon-hang`): chọn cửa hàng, tìm theo tên hoặc mã hàng, đánh dấu, xác nhận; mỗi lần tối đa 500.
- **Mức tồn tối thiểu** (KHO-10): người có quyền "Chọn sản phẩm cho cửa hàng" đặt mức cho hàng đã chọn của cửa hàng trong phạm vi của mình; mức 0 là không đặt ngưỡng. Màn hình: **Hàng hóa › Mức tồn tối thiểu** (`/admin/muc-ton`): chọn cửa hàng, gõ mức ở nhiều dòng rồi bấm "Lưu" một lần, chỉ gửi các dòng đã sửa; một dòng sai thì không dòng nào được ghi.
- Bộ ảnh, ảnh biến thể, mô tả và đánh giá đã duyệt hiện ở trang chi tiết sản phẩm.
- Hồ sơ OpenSpec: `man-hinh-san-pham`; kiểm thử: `tests/Feature/ProductAdminTest.php`.

### 13.8 Giỏ hàng, đặt hàng và tài khoản khách (23/12/2026)

- **Trang chủ `/`** (thay đổi `trang-chu`): phần mở đầu có sản phẩm còn ở cửa hàng nào, ô danh mục, tối đa 8 sản phẩm giao được đến phường đã chọn (cửa hàng gần trước), một giá, các bước đặt hàng, danh sách cửa hàng có liên kết chỉ đường. Địa chỉ, điện thoại cửa hàng nhập ở `/admin`. Tên trang web là "Cherry" (`APP_NAME`; máy chủ thật cũng phải đặt). **Giỏ hàng** `/gio-hang` lưu trong phiên đăng nhập, mỗi món tối đa 10, giỏ tối đa 20 dòng; sản phẩm nhiều biến thể thì chọn biến thể khi thêm.
- **Trang sản phẩm `/san-pham/{đường dẫn}`:** mở từ ảnh hoặc tên trên thẻ; chọn phiên bản theo từng thuộc tính, xem từng cửa hàng còn hay hết, "Mua ngay" (vào giỏ rồi mở giỏ hàng) hoặc thêm vào giỏ, thanh mua dính đáy, bảo hành, mô tả, điểm và 20 đánh giá đã duyệt mới nhất, viết đánh giá (chờ duyệt mới hiện), tối đa 5 sản phẩm cùng nhóm. Chưa có: bảng thông số kỹ thuật.
- **Đặt hàng** cần đăng nhập và email đã xác nhận, chỉ thu hộ. Một cửa hàng giao cả đơn: cửa hàng gần phường khách chọn nhất có đủ mọi món, **trong bán kính giao chỉnh ở Cài đặt (mặc định 100 km)**, chỉ cửa hàng đã bật "Nhận đơn trực tuyến"; không tách đơn, chưa trừ tồn kho. Đơn ở trạng thái *Chờ xác nhận*.
- **Tài khoản** `/tai-khoan`: sửa họ tên, email; xác minh số điện thoại bằng mã 6 số (hạn 5 phút, sai 5 lần thì hủy, gửi tối đa 1 lần mỗi phút và 5 lần mỗi ngày); số nhận hàng và địa chỉ sửa được bất cứ lúc nào và điền sẵn vào giỏ hàng.
- **Đơn hàng đã mua** `/tai-khoan/don-hang`: đơn tự đặt trên trang web, và khi đã xác minh số thì mọi đơn của số đó, kể cả tại quầy. Lọc theo tab trạng thái và khoảng ngày (mặc định 12 tháng); "Đã hủy" gồm cả giao không thành. Điểm tích lũy chỉ hiện khi đã có ghi nhận điểm.
- **Đăng nhập, đăng ký** bằng tiếng Việt, xong thì về `/`. Đăng ký **bắt buộc số điện thoại và địa chỉ**; đây là thông tin tự khai, muốn xem đơn tại quầy vẫn phải xác minh số.
- **Chưa dùng cho khách thật được:** cửa hàng chỉ được báo trong `/admin` (mục 13.9); máy chủ thật cần đặt `APP_LOCALE=vi`, cấu hình gửi thư, chạy tiến trình hàng đợi (`queue:work`) và lịch (`schedule:run`) thì khách mới nhận được thư báo tình trạng đơn.
- Hồ sơ OpenSpec: `mua-hang-va-tai-khoan-khach`; kiểm thử: `tests/Feature/DatHangTest.php`, `tests/Feature/TaiKhoanKhachTest.php`.

### 13.9 Cửa hàng xử lý đơn trực tuyến (23/12/2026)

- **Bán hàng › Đơn trực tuyến** trong `/admin`: thẻ lọc Chờ xác nhận, Đang giao, Đã kết thúc, Tất cả; mỗi người chỉ thấy đơn trong phạm vi đơn vị đang làm (quản lý tỉnh thấy mọi cửa hàng trong tỉnh).
- **Báo đơn mới:** chuông trên thanh trên cùng cho nhân viên có quyền xử lý đơn tại cửa hàng được gán (không ai thì báo chủ) và số đơn chờ cạnh tên mục. Không ai mở `/admin` thì không ai biết.
- **Xác nhận và giao:** chọn người giao (nhân viên tại cửa hàng), ghi sê-ri (không bắt buộc), **trừ tồn** và ghi sổ kho. Không đủ tồn thì không xác nhận được.
- **Đã giao, đã thu tiền:** đơn hoàn thành, thu hộ thành đã thanh toán (người thu là người giao), ghi hạn bảo hành; doanh thu hiện ở xếp hạng cửa hàng.
- **Giao không thành** (bấm khi hàng đã về cửa hàng): cộng lại tồn. **Hủy:** chỉ khi chưa giao, cần lý do. Đã kết thúc thì chưa sửa lại được.
- **Khách tự hủy** (trang chi tiết đơn): chỉ khi còn chờ xác nhận, chỉ tài khoản đã đặt đơn; lý do ghi "Khách tự hủy…", nhân viên xử lý đơn nhận thông báo. Công tắc nhận đơn tắt vẫn hủy được đơn cũ. Hồ sơ `web-05-khach-tu-huy-don`; kiểm thử `KhachHuyDonTest.php`.
- Hồ sơ OpenSpec: `man-hinh-don-truc-tuyen`; kiểm thử: `tests/Feature/XuLyDonHangTest.php`, `DonHangAdminTest.php`, `BaoDonMoiTest.php`.

---

## 14. Những thứ cố ý không làm

Ít nhất là lúc đầu:

- Tách bảng theo từng cấp tổ chức, hoặc vai trò cố định cho từng cấp.
- Công cụ thiết kế quy trình hoặc luồng duyệt nhiều bước.
- Cửa hàng tự tạo sản phẩm riêng.
- Quản lý lô hàng, hạn dùng, theo dõi số sê-ri trong kho (số sê-ri chỉ ghi lúc bán).
- Chương trình khuyến mãi (mua X tặng Y, combo, voucher). Ngoại lệ duy nhất là ba món quà năm mới ở trang Recap ([mục 7.2](#72-trang-recap-2026-dịp-năm-mới-openspec-tong-ket-nam-2026-chủ-duyệt-31122026), chủ duyệt 31/12/2026).
- Giá riêng theo chuỗi hoặc cửa hàng.
- Bán khi mất mạng.
- Hãng vận chuyển, nhận hàng tại cửa hàng.
- Tính lương.
- Bán phần mềm cho nhiều doanh nghiệp.
- Trên trang web: thẻ (tag), sản phẩm nổi bật và ghim bài, bình luận trả lời lồng nhau, trang cha – trang con, album ảnh hiện cho khách, mỗi chuỗi một trang web riêng.
- Hồ sơ nhân viên: số điện thoại, địa chỉ, ngày sinh, ngày vào làm và nghỉ việc, ảnh, ảnh chụp CCCD, tài khoản ngân hàng, liên hệ khẩn cấp, tìm theo số CCCD.

---

## 15. Câu hỏi còn mở

| Chủ đề | Cần chốt | Khi nào cần |
|---|---|---|
| Tài khoản nhận tiền QR | Tài khoản công ty nào; ngân hàng báo tiền vào bằng cách nào (QĐ-13) | Giai đoạn 4 |
| Máy in hóa đơn | Mẫu máy cụ thể (Epson ePOS / Star WebPRNT) để thử | Giai đoạn 4 |
| Hóa đơn điện tử | Nối thẳng cơ quan thuế được không, hay ký với bên truyền (QĐ-14) | Giai đoạn 6 |
| Thuế suất | Kế toán xác nhận thuế suất của từng nhóm mặt hàng (mặc định `10`, hàng giảm thuế `8`) | Giai đoạn 2, khi nhập sản phẩm |
| Hóa đơn điện tử bắt buộc | Kế toán xác nhận có phải xuất cho mọi lần bán không | Trước giai đoạn 4 |
| Số điện thoại Lào | Dạng cần nhận (tạm lấy `020` và 8 chữ số) và có nhận số bàn không; cách lưu và hiện đã chốt ở mục 8 | Trước khi mở cửa hàng ở Lào |
| Tỉnh, huyện Lào | Danh sách tỉnh, huyện kèm tọa độ trung tâm để khách chọn nơi giao: chủ cung cấp hoặc duyệt một nguồn công khai. Nạp vào `resources/du-lieu/tinh-huyen-lao.php` (dạng ghi ở đầu tệp) là Lào mở trên trang web | Trước khi mở trang web ở Lào |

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
    ├── Miền Trung (B-MT)
    │   └── Cửa hàng B01 - Đà Nẵng (B01)
    └── Cửa hàng B02 - Hà Đông (B02)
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
| ql.hanoi@example.com | Quản lý tại tỉnh Hà Nội (A01, A02, B02) |

**Bộ dữ liệu vận hành** (200 sản phẩm, 100 khách, nhập kho, chuyển kho, 300 đơn, trả hàng, bảo hành) là lớp riêng `DuLieuMauBanHangSeeder`, chạy sau dữ liệu trên. Cách chạy, tài khoản và cách gỡ: [khoi-chay-du-an.md](khoi-chay-du-an.md).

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
