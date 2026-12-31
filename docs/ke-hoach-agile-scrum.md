# Kế hoạch Agile + Scrum

**Lập ngày:** 23/12/2026 · **Phạm vi:** từ hiện trạng đến khi đủ 6 giai đoạn trong [tổng hợp nghiệp vụ](nghiep-vu.md)
**Trạng thái:** bản đề xuất, chờ chủ doanh nghiệp duyệt
**Theo dõi hằng ngày:** tệp Excel [ke-hoach-agile-scrum.xlsx](ke-hoach-agile-scrum.xlsx). Tệp này giải thích kế hoạch; trạng thái việc, câu trả lời và tiến độ chỉ cập nhật trong tệp Excel.

Tài liệu này trả lời ba câu: đang ở đâu, làm gì tiếp theo, và đang chờ ai quyết định gì. Quy tắc nghiệp vụ vẫn nằm ở [nghiep-vu.md](nghiep-vu.md), cấu trúc dữ liệu ở [co-so-du-lieu.md](co-so-du-lieu.md), quy trình viết mã ở [đặc tả Thiết kế trước khi viết mã](../openspec/specs/architecture-first/spec.md). Từ lạ thì xem [bảng thuật ngữ](#11-bảng-thuật-ngữ).

## Mục lục

1. [Toàn cảnh trong một trang](#1-toàn-cảnh-trong-một-trang)
2. [Hiện trạng](#2-hiện-trạng)
3. [Cách làm việc](#3-cách-làm-việc)
4. [Danh mục việc theo nhóm](#4-danh-mục-việc-theo-nhóm)
5. [Quyết định cần chốt](#5-quyết-định-cần-chốt)
6. [Kế hoạch từng đợt](#6-kế-hoạch-từng-đợt)
7. [Chưa xếp lịch và không làm](#7-chưa-xếp-lịch-và-không-làm)
8. [Rủi ro](#8-rủi-ro)
9. [Theo dõi tiến độ](#9-theo-dõi-tiến-độ)
10. [Đối chiếu nghiệp vụ với việc](#10-đối-chiếu-nghiệp-vụ-với-việc)
11. [Bảng thuật ngữ](#11-bảng-thuật-ngữ)
12. [Nguồn tham khảo](#12-nguồn-tham-khảo)

---

## 1. Toàn cảnh trong một trang

**Đang ở đâu.** Khách đã đặt được hàng thu hộ trên trang web, cửa hàng đã xử lý được đơn, chủ đã xem được doanh thu. Ba mảng lớn chưa có màn hình nào: **kho**, **bán tại quầy**, **bài viết và tin tức**. Thiếu hai mảng đầu thì chưa cửa hàng nào chạy thật được; thiếu mảng thứ ba thì trang web chưa có trang chính sách để mở bán.

**Đi đâu.** 14 đợt, mỗi đợt một tuần, tổng 238 điểm công, năm mốc:

```
                    12/26 01/2027             02/2027          03/2027             04/2027
Đợt                 0     1    2    3    4    (Tết)  5    6    7    8    9    10   11   12   13
Nền móng            █████ ████
Kho                       ██████████████
Bán tại quầy                             ████        ██████████████
Hóa đơn điện tử                                                ████
Vận hành                                                            █████████           ████
Khách thân thiết                                                         ████
Bài viết, tin tức                                                             ████
Bán trực tuyến                                                      ████      █████████
Báo cáo, hoa hồng                                                                       █████████
Đánh giá, bình luận                                                                          ████
Mốc                                 A                          B    C              D         E
```

| Mốc | Dự kiến | Người dùng làm được gì | Điều kiện để coi là đạt |
|---|---|---|---|
| **A. Kho chạy được** | 24/01/2027 | Thủ kho nhập, chuyển, kiểm kê; cửa hàng tra hàng ở nơi khác | Tồn kho luôn bằng tổng sổ kho sau một tuần nhập thử |
| **B. Quầy chạy được** | 07/03/2027 | Thu ngân mở ca, bán, in hóa đơn, nhận QR, đổi trả, chốt két | Một ngày bán giả lập trên máy tính bảng thật, két khớp |
| **C. Một cửa hàng chạy thật** | 14/03/2027 | Một cửa hàng bán hằng ngày trên máy chủ thật | Đã khôi phục thử bản sao lưu; hóa đơn điện tử phát hành được |
| **D. Mở bán trực tuyến** | 04/04/2027 | Khách thật đặt hàng và trả bằng QR hoặc thu hộ | Trang web đã được xác nhận thông báo; thư và tin nhắn gửi được |
| **E. Đủ 6 giai đoạn** | 18/04/2027 | Chỉ tiêu, hoa hồng, bảng xuất cho kế toán | Bảng hoa hồng tháng khớp với số kế toán tính tay |

Dự án không có hạn chót, nên các ngày trên là dự kiến để dễ sắp việc. Đợt là thứ tự ưu tiên, không phải hàng rào: thẻ của đợt sau đủ điều kiện thì làm trước được.

BC-11 và WEB-11 (10 điểm công) thêm sau ngày lập kế hoạch, nên tổng trong tệp Excel là 248. Các bảng ở tài liệu này giữ số 238 ban đầu để so về sau.

**Điều quyết định tốc độ là thời gian duyệt và thử, không phải thời gian viết mã.** Ngày 22–23/12, mỗi thay đổi mất từ khoảng 10 phút đến 2 giờ từ lúc lập hồ sơ đến lúc xong (theo giờ tạo và giờ sửa cuối của tệp hồ sơ). Theo mức đó, phần trợ lý viết mã cho cả 238 điểm công khoảng 45 giờ. Lịch kéo dài tới tháng 4 vì cần người duyệt thiết kế, thử trên máy thật, đăng ký dịch vụ và chạy thử ở cửa hàng. Duyệt nhanh hơn thì nối đợt sớm hơn.

### Việc cần bạn làm trước 04/01/2027

1. **Hỏi kế toán ba câu:** có phải lập hóa đơn điện tử cho mọi lần bán không (QĐ-01), thuế suất từ 01/01/2027 (QĐ-02), giá nhập đã gồm thuế chưa (QĐ-03).
2. **Chốt hai quy tắc kho:** người lập phiếu có được tự duyệt không (QĐ-04), có lấy tiền két trả nhà cung cấp không (QĐ-05).
3. **Cho phép lưu phiên bản** phần mã đã làm (NM-01). Hiện gần như toàn bộ phần sản phẩm, trang web và đơn hàng mới chỉ nằm trên một máy.

> **Hai điểm có thể trái với quyết định cũ, cần xem ngay**
>
> - **Hóa đơn điện tử.** Nghiệp vụ đang ghi "chỉ xuất khi khách yêu cầu". Theo các nguồn đã đọc, từ 01/06/2025 bán lẻ không còn được gộp hóa đơn cuối ngày, và hóa đơn phải lập khi hoàn thành lần bán dù khách có lấy hay không. Kế hoạch này tạm coi là **bắt buộc** và đặt trước Mốc C. Kế toán xác nhận không bắt buộc thì chuyển nhóm HD về cuối.
> - **Thuế suất 8%.** Chính sách giảm thuế hết hiệu lực ngày 31/12/2026; tới giữa tháng 12 các nguồn chưa thấy văn bản gia hạn. Nếu không gia hạn thì mặt hàng đang ghi `8` phải về `10` từ 01/01/2027.
>
> Đây là tóm tắt từ bài viết tư vấn ([mục 12](#12-nguồn-tham-khảo)), chưa phải văn bản gốc.

---

## 2. Hiện trạng

Đối chiếu tài liệu với mã ngày 23/12/2026. Đã chạy lại: **205 kiểm thử đạt**; **17/17 hồ sơ OpenSpec hợp lệ**.

| Giai đoạn | Đã dùng được | Còn thiếu | Đợt xử lý |
|---|---|---|---|
| **1. Tổ chức** | Cây đơn vị, tỉnh xuyên chuỗi, phân công nhiều nơi, vai trò, chống tự nâng quyền, hồ sơ nhân viên, Cài đặt | Vài việc tồn đọng | 0 |
| **2. Sản phẩm** | Nhóm hàng, sản phẩm, biến thể, kho ảnh, đăng web và hẹn giờ, tồn đầu kỳ | Cửa hàng chọn sản phẩm, nhập từ Excel, in tem mã vạch | 2–3 |
| **3. Kho** | Chỉ có bảng dữ liệu | Mọi màn hình: nhà cung cấp, nhập, chuyển, kiểm kê, công nợ, tra cứu | 1–3 |
| **4. Bán tại quầy** | Chỉ có bảng dữ liệu | Ca, bán, in, giảm giá, hủy, đổi trả, QR, tra cứu bảo hành, khách thân thiết | 4–7, 9 |
| **5a. Bán trên trang web** | Trang chủ, danh mục, chi tiết sản phẩm, giỏ, đặt thu hộ, tài khoản, đơn đã mua, cửa hàng xử lý đơn | QR, chuyển đơn, báo khách, tin nhắn thật, vị trí khách | 11 |
| **5b. Bài viết, tin tức** | Chỉ có bảng dữ liệu | Màn hình soạn bài, chuyên mục, trang tin tức, trang chính sách, bình luận, gửi đánh giá | 10, 13 |
| **6. Báo cáo** | Bảng tổng quan, xếp hạng cửa hàng | Chỉ tiêu, hoa hồng, biểu đồ, hóa đơn điện tử | 7, 12–13 |
| **Đưa lên máy chủ thật** | Lịch sao lưu hằng ngày (chỉ lưu trên chính máy đó) | Máy chủ, sao lưu ra ngoài, dữ liệu công ty, hàng đợi, theo dõi lỗi | 8 |

### Phát hiện khi đối chiếu

Những điểm này chưa có trong tài liệu hoặc tài liệu ghi khác mã. Mỗi điểm đã gắn vào một việc hoặc một quyết định.

| Phát hiện | Hệ quả | Xử lý |
|---|---|---|
| 128 mục thay đổi chưa lưu phiên bản, gồm 171 tệp mới | Hỏng ổ đĩa là mất hai ngày làm việc | NM-01 |
| 10 thay đổi đã xong nhưng chưa lưu trữ hồ sơ | Đặc tả chính thiếu trang web, đơn trực tuyến, quản lý tỉnh | NM-02 |
| Kiểm tra tự động trên máy chủ mã nguồn từng dùng PHP 8.3, thư viện đòi từ 8.4.1 | Đã sửa ngày 23/12/2026; chờ lần đẩy mã kế tiếp để xem có màu xanh | NM-03 |
| Mục 13.2 của nghiệp vụ còn ghi lỗi định dạng và kiểu dữ liệu đã sửa; dòng trạng thái đầu tệp ghi giai đoạn 2–5 "chưa có màn hình" | Người đọc hiểu sai tiến độ | NM-04 |
| Phần trừ tồn và ghi sổ kho nằm riêng trong `XuLyDonHang`, và viết lại lần nữa trong `NhapTonDauKy` | Thêm nhập, chuyển, kiểm kê, bán quầy mà không gom lại thì có sáu nơi tính giá vốn | NM-06 |
| `NhapTonDauKy` từ chối khi đã có dòng tồn, kể cả số lượng 0 | Cửa hàng chọn sản phẩm trước thì không nhập được tồn đầu kỳ nữa | KHO-09 |
| Phiếu chuyển kho không có cột "số thực nhận" | Chưa có cách ghi hàng thiếu trên đường | QĐ-06 |
| Phiếu chi nhà cung cấp không gắn ca làm | Lấy tiền két trả nhà cung cấp thì chốt két luôn lệch | QĐ-05 |
| Tiền thu hộ hiện ghi mà không có ca, vì chưa có màn hình ca | Phải gắn vào ca khi làm phần quầy | QUAY-13 |
| Kho ảnh chặn xóa ảnh đang gắn với sản phẩm hay bài viết, nhưng không biết ảnh chèn trong nội dung bài | Xóa nhầm là bài viết hỏng ảnh | ND-01 |
| Chưa có công tắc tắt đặt hàng trực tuyến | Lên máy chủ thật là khách đặt được ngay, trước khi trang web được xác nhận | WEB-01 |

---

## 3. Cách làm việc

### 3.1 Ai làm gì

| Vai trong Scrum | Là ai | Trách nhiệm |
|---|---|---|
| **Chủ sản phẩm** | Chủ doanh nghiệp | Xếp thứ tự việc, trả lời quyết định ở mục 5, duyệt thiết kế, nghiệm thu |
| **Người giữ nhịp** | Chủ doanh nghiệp, trợ lý Claude Code chuẩn bị sẵn nội dung | Giữ lịch họp, gỡ chỗ vướng, cập nhật tệp này |
| **Nhóm phát triển** | Người phát triển cùng trợ lý Claude Code | Khảo sát, thiết kế, viết mã, kiểm thử, tài liệu |
| **Người góp ý** | Kế toán, một quản lý cửa hàng, một thu ngân, một thủ kho | Thử màn hình của mình ở buổi xem kết quả |

Bảng trên giả định nhóm chỉ có một người phát triển. Có thêm người thì sửa bảng này và mức điểm công mỗi đợt.

### 3.2 Nhịp làm việc

| Khi nào | Buổi | Thời lượng | Kết quả |
|---|---|---|---|
| Thứ Sáu | **Buổi chung mỗi tuần** | 45 phút | Thử và nhận phần đã xong; trả lời quyết định sắp đến hạn; xếp lại thứ tự việc; ghi một điều sẽ đổi |
| Khi vướng | **Nhắn ngay** | Vài dòng, viết | Kéo thẻ sang Đang vướng, ghi lý do và cần ai gỡ |

Chủ thử **cả đợt một lần** theo dòng "Trình diễn", đạt thì nhận cả đợt, không cần nhận từng thẻ. Trang Nhật ký của tệp Excel không bắt buộc, vì bình luận trên thẻ Trello đã ghi lại việc hằng ngày.

### 3.3 Ghép chín bước của dự án vào một đợt

```mermaid
flowchart LR
    subgraph T["Tuần trước: làm rõ việc"]
        B1["1. Yêu cầu nghiệp vụ"] --> B2["2. Khảo sát mã"] --> B3["3. Kiến trúc"] --> B4["4. Thiết kế"] --> B5["5. Kế hoạch"]
    end
    subgraph D["Trong đợt"]
        B6{"6. Chủ duyệt?"} -->|Duyệt| B7["7. Viết mã"] --> B8["8. Rà soát, kiểm thử"] --> B9["9. Tài liệu, lưu trữ"]
    end
    B5 --> B6
    B6 -->|Sửa lại| B4
    B9 --> K["Xem kết quả thứ Sáu"]
```

Chưa có câu duyệt ở bước 6 thì không viết mã, kể cả khi công cụ báo hồ sơ đã đủ. Việc 1 điểm công được dùng ghi chú ngắn thay cho hồ sơ đầy đủ.

### 3.4 Khi nào một việc sẵn sàng để làm

- Biết rõ ai dùng, làm được gì và ai bị từ chối.
- Các quyết định (QĐ) mà việc đó cần đã có câu trả lời.
- Mã của việc cần làm trước đã vào `main`; không phải đợi chủ nhận.
- Không quá 5 điểm công. Lớn hơn thì tách.

### 3.5 Khi nào một việc được coi là xong

**Mọi việc:**

- [ ] Chạy đúng tiêu chí nghiệm thu, thử qua điểm vào thật với đúng vai trò.
- [ ] `composer ci:check` đạt, đổi giao diện thì thêm `npm run build`; mã đã vào `main`.
- [ ] Tài liệu bị ảnh hưởng đã sửa, hồ sơ OpenSpec của việc đã lưu trữ.

**Thêm cho việc chạm tiền, tồn kho, quyền hoặc dữ liệu cá nhân:**

- [ ] Quyền và phạm vi đơn vị kiểm ở máy chủ, có kiểm thử cho trường hợp mở thẳng đường dẫn.
- [ ] Ghi nhiều bảng thì nằm trong một giao dịch cơ sở dữ liệu; hai người bấm cùng lúc chỉ một người có hiệu lực.
- [ ] Kiểm thử chạm tới kho thì khẳng định tồn kho bằng tổng sổ kho.

Đủ các điều trên thì thẻ sang "Chờ nghiệm thu". Chủ nhận cả đợt ở buổi thứ Sáu thì các thẻ của đợt sang "Xong". Máy quét, máy in, máy tính bảng thật thử gộp một buổi trước Mốc B.

**Từ Mốc C trở đi thêm một điều:** không sửa thẳng tệp tạo bảng nữa. Mọi thay đổi bảng là một tệp mới, và sao lưu trước khi chạy.

### 3.6 Điểm công

Điểm công đo độ khó, để biết một tuần nhận bao nhiêu là vừa.

| Điểm công | Cỡ việc | Ví dụ đã làm | Trợ lý làm khoảng |
|---|---|---|---|
| 1 | Sửa cục bộ | Đổi tên trang web | 10 phút |
| 2 | Một màn hình hoặc quy tắc nhỏ | Hồ sơ nhân viên | 20 phút |
| 3 | Một luồng có quyền và kiểm thử | Xếp hạng cửa hàng | 35 phút |
| 5 | Nhiều bảng, nhiều trạng thái, có tranh chấp | Xử lý đơn trực tuyến | 60 phút |

**Mức nhận mỗi đợt: 15–21 điểm công.** Đây là giả định đầu kỳ. Sau đợt 3, lấy trung bình ba đợt thật để thay.

### 3.7 Luật giữ cho gọn

- **Tối đa ba thẻ viết mã cùng lúc,** mỗi phiên một thẻ, và không cùng chạm một tệp. Cách làm: mục "Quy trình một thẻ" trong [CLAUDE.md](../CLAUDE.md).
- **Việc mới xếp vào hàng đợi lúc nào cũng được.** Chỉ lỗi làm sai tiền hoặc sai tồn mới chen lên đầu.
- **Việc chưa xong thì để sang đợt sau,** không tính nửa điểm.
- **Chỉ giữ chặt tiền, tồn kho, quyền, hóa đơn và sao lưu.** Phần khác chọn cách đơn giản nhất chạy được, vướng thật mới thêm quy tắc. Mở thêm cửa hàng phải làm được bằng nhập liệu, không sửa mã.

### 3.8 Dùng cùng Trello

**Bảng đang dùng:** [Khởi Nghiệp · Agile + Scrum](https://trello.com/b/8NucHDJC), chế độ riêng tư, nhập ngày 23/12/2026. Bảng có 108 thẻ: 80 hạng mục, 20 quyết định chưa chốt, 5 mốc và 3 thẻ hướng dẫn. Mỗi hạng mục có danh sách "Việc con" và "Nghiệm thu".

**Từ 24/12/2026 bảng xếp theo module:** cột "MODULE" có 16 thẻ, mỗi thẻ mô tả một module và các phần của nó; tên thẻ việc có dạng `[Module] MÃ · Việc phải làm (điểm) · Đợt`, nhãn màu là module; cột "Quyết định cần chốt" đổi tên thành "Việc của chủ". Bản gốc nội dung thẻ là [phieu-viec.md](phieu-viec.md), ranh giới trong mã ở [phan-he.md](phan-he.md).

Trello và tệp Excel không tự nối với nhau. Xem hằng ngày thì chỉ cần Trello; phiên điều phối cập nhật trạng thái vào trang Product Backlog của tệp Excel mỗi khi gộp xong một thẻ.

**Khi cần dựng lại bảng từ đầu,** dùng tệp [trello-agile-scrum.xlsx](trello-agile-scrum.xlsx) và làm theo các bước dưới đây. Không nhập lại vào bảng đang dùng, vì sẽ sinh thẻ trùng.

Trello không tự đọc được tệp Excel có đủ hạn, nhãn và việc con, nên cần tiện ích [Import to Trello by Blue Cat](https://trello.com/power-ups/61fa6cd2cc14647c2c9ee821/trello-import-by-blue-cat) của bên thứ ba (10 lần nhập đầu miễn phí). Tiện ích này đọc được nội dung bảng, nên đừng ghi mật khẩu hay số CCCD vào thẻ.

1. Tạo một bảng mới trong Trello, để ở chế độ riêng tư.
2. Tạo đúng tám danh sách, theo thứ tự: `Thông tin chung`, `Quyết định cần chốt`, `Product Backlog`, `Sprint Backlog`, `Đang làm`, `Đang vướng`, `Chờ nghiệm thu`, `Increment`. Thiếu danh sách nào thì thẻ của danh sách đó rơi vào danh sách đầu tiên.
3. Tạo đúng mười nhãn:

| Nhãn | Màu | Nhãn | Màu |
|---|---|---|---|
| Nền móng | đen | Khách thân thiết | hồng |
| Kho và nhà cung cấp | xanh dương | Bài viết và tin tức | tím |
| Bán tại quầy | xanh lá | Bán trực tuyến | xanh da trời |
| Hóa đơn điện tử | cam | Báo cáo và hoa hồng | xanh chanh |
| Vận hành | đỏ | Quyết định | vàng |

4. Thêm tiện ích vào bảng, mở nó từ nút trên bảng, chọn tệp rồi bấm nhập. Tên cột đã đặt theo mẫu của tiện ích. Màn hình xem trước phải ghi 559 dòng; ghi 465 là đang chọn nhầm tệp kế hoạch.
5. Kiểm tra hai thẻ: `NM-01` nằm ở Sprint Backlog, hạn 03/01/2027, có 5 việc con; `KHO-02` ở Product Backlog, hạn 10/01/2027, có 6 việc con. Sai thì lưu trữ các thẻ vừa nhập, sửa rồi nhập lại.
6. Thẻ nhập vào bị ngược thứ tự: ở menu của từng danh sách, chọn Sort by, rồi Date created (oldest first).
7. Gỡ tiện ích khỏi bảng và thu quyền tại phần Applications trong cài đặt tài khoản Trello. Quyền này áp dụng cho mọi bảng và không tự hết hạn trong thực tế.

---

## 4. Danh mục việc theo nhóm

| Mã | Nhóm chức năng | Kết quả cho doanh nghiệp | Số việc | Điểm công | Đợt | Ưu tiên |
|---|---|---|---|---|---|---|
| **NM** | Nền móng | Mã an toàn, dễ thêm chức năng | 7 | 14 | 0–1 | Phải có |
| **KHO** | Kho và nhà cung cấp | Biết còn gì, ở đâu, nợ ai | 15 | 45 | 1–3 | Phải có |
| **QUAY** | Bán tại quầy | Thu ngân bán và chốt két | 16 | 55 | 4–7 | Phải có |
| **HD** | Hóa đơn điện tử | Đúng quy định thuế | 3 | 10 | 7 | Phải có, chờ QĐ-01 |
| **VH** | Vận hành | Chạy thật, không mất dữ liệu | 9 | 28 | 8–9, 12 | Phải có |
| **KH** | Khách thân thiết | Khách quay lại | 5 | 13 | 9 | Nên có |
| **ND** | Bài viết, tin tức, đánh giá | Văn phòng tự đăng tin; trang web đủ trang chính sách | 7 | 22 | 10, 13 | Bài viết và trang chính sách phải có, còn lại nên có |
| **WEB** | Bán trực tuyến | Khách thật đặt và trả tiền | 8 | 21 | 8, 10–11 | Phải có trước Mốc D |
| **BC** | Báo cáo, chỉ tiêu, hoa hồng | Thúc đẩy nhân viên, khớp với kế toán | 10 | 30 | 12–13 | Nên có |
| | **Tổng đã xếp lịch** | | **80** | **238** | | |

**Vì sao theo thứ tự này:**

1. **Kho trước quầy.** Bán tại quầy trừ tồn; không có phiếu nhập thì hết tồn đầu kỳ là không bán được nữa.
2. **Quầy trước phần còn lại của trang web.** Trang web đã nhận và xử lý được đơn; quầy thì chưa có gì, trong khi báo cáo, tích điểm, hoa hồng đều cần đơn tại quầy.
3. **Hóa đơn điện tử trước khi chạy thật,** vì chạy thật là bắt đầu có nghĩa vụ thuế.
4. **Chạy thử một cửa hàng trước khi nhân rộng.** Nghiệp vụ hiện ghi "không có cửa hàng chạy thử trước"; kế hoạch đề nghị đổi điểm này (QĐ-15).
5. **Hoa hồng sau cùng,** vì cần vài tuần đơn thật để kiểm số. Người bán được ghi vào đơn từ đợt 4, nên không mất dữ liệu.

**Bài viết, tin tức kéo lên sớm được.** ND-01 đến ND-04 (12 điểm công) không cần kho hay quầy. Kế hoạch đặt ở đợt 10 để kho và quầy xong trước; muốn có tin tức sớm thì đổi chỗ với một đợt trước đó, và các mốc A, B, C lùi khoảng một tuần.

```mermaid
flowchart LR
    NM["NM Nền móng"] --> KHO["KHO Kho"]
    KHO --> QUAY["QUAY Bán tại quầy"]
    QUAY --> HD["HD Hóa đơn điện tử"]
    HD --> C(["Mốc C: một cửa hàng chạy thật"])
    VH["VH Vận hành"] --> C
    C --> KH["KH Khách thân thiết"]
    C --> D(["Mốc D: mở bán trực tuyến"])
    ND["ND Bài viết, tin tức, trang chính sách"] --> D
    WEB["WEB Bán trực tuyến"] --> D
    QUAY --> BC["BC Chỉ tiêu, hoa hồng"]
```

---

## 5. Quyết định cần chốt

Cột "Gợi ý" là đề xuất của kế hoạch, chưa phải quyết định. Chưa có câu trả lời thì việc ở cột cuối chưa được viết mã. Đã chốt: QĐ-03 (kế toán chưa xác nhận), QĐ-04 đến QĐ-09, QĐ-11, QĐ-12, QĐ-18, QĐ-20, QĐ-21, QĐ-22; câu trả lời ở trang Quyết định của tệp Excel.

| Mã | Câu hỏi | Ai trả lời | Hạn | Gợi ý | Chặn việc |
|---|---|---|---|---|---|
| **QĐ-01** | Có phải lập hóa đơn điện tử cho mọi lần bán không? | Kế toán | Trước đợt 4 | Coi là có cho đến khi kế toán xác nhận khác | HD-02, thứ tự đợt 7 |
| **QĐ-02** | Thuế suất từng nhóm hàng từ 01/01/2027? | Kế toán | Trước khi nhập hàng thật | `10`, trừ khi có văn bản gia hạn mức `8` | KHO-14, HD-02 |
| **QĐ-03** | Giá nhập ghi vào phiếu đã gồm thuế GTGT chưa? | Kế toán | Trước đợt 1 | Ghi giá chưa thuế, vì công ty khấu trừ thuế đầu vào | KHO-02, BC-06 |
| **QĐ-04** | Người lập phiếu có được tự duyệt phiếu đó không? | Chủ | Trước đợt 1 | Không, trừ chủ | NM-07 |
| **QĐ-05** | Cửa hàng có lấy tiền trong két trả nhà cung cấp không? | Chủ | Trước đợt 1 | Không. Nếu có thì thêm cột gắn phiếu chi với ca | KHO-04, QUAY-12 |
| **QĐ-06** | Chuyển kho mà nhận thiếu thì ghi thế nào? | Chủ | Trước đợt 2 | Nhận theo phiếu, rồi kiểm kê phần thiếu ở nơi nhận | KHO-06 |
| **QĐ-07** | Ai đặt mức tồn tối thiểu? | Chủ | Trước đợt 2 | Quản lý đặt cho cửa hàng của mình | KHO-10 |
| **QĐ-08** | Người tư vấn bán và người thu tiền có thể khác nhau? | Chủ | Trước đợt 4 | Có; mặc định là người lập đơn | QUAY-03 |
| **QĐ-09** | Có cho bán tại quầy khi tồn về âm không? | Chủ | Trước đợt 4 | Không, giống đơn trực tuyến | QUAY-03 |
| **QĐ-10** | Mua thử mẫu máy in nào? | Chủ | Trước đợt 4, để có máy sau Tết | Một máy in mạng LAN, dòng Epson ePOS hoặc Star WebPRNT | QUAY-05 |
| **QĐ-11** | Hủy đơn đã thu tiền: duyệt tại máy hay duyệt sau, được hủy tới khi nào? | Chủ | Trước đợt 5 | Chủ đổi 25/12/2026: không dùng PIN, thu ngân tự hủy kèm lý do, quản lý được báo; chỉ khi ca còn mở, sau đó dùng trả hàng | QUAY-08 |
| **QĐ-12** | Trả hàng trong bao nhiêu ngày, ở cửa hàng nào, hoàn bằng gì? | Chủ | Trước đợt 6 | Tại cửa hàng đã bán, hoàn từ ca đang mở; số ngày do chủ đặt | QUAY-10 |
| **QĐ-13** | Tiền QR vào tài khoản công ty nào, ngân hàng báo tiền vào bằng cách nào? | Chủ | Trong đợt 5 | Mã QR tự viết, không thuê dịch vụ (chủ chốt 24/12/2026). Cần tài khoản để chạy thật; viết mã trước được | QUAY-15 (chạy thật), QUAY-16 (mức tự động) |
| **QĐ-14** | Được nối thẳng cơ quan thuế không, hay phải ký với bên truyền? | Chủ, kế toán | Trong đợt 5 | Tự viết phần lập, lưu, gửi lại; đường gửi theo khoản 3 Điều 16 Nghị định 254/2026/NĐ-CP | HD-01 (phần nối thật) |
| **QĐ-15** | Cửa hàng nào chạy thử đầu tiên? | Chủ | Trước đợt 8 | Cửa hàng ít đơn, quản lý nhiệt tình | VH-07 |
| **QĐ-16** | Thông tin công ty và danh sách chuỗi, vùng, cửa hàng, kho? | Chủ | Trước đợt 8 | Gửi một bảng: mã, tên, loại, thuộc đơn vị, điện thoại, địa chỉ, tọa độ | VH-03 |
| **QĐ-17** | Máy chủ, tên miền, nơi sao lưu bên ngoài? | Chủ | Trước đợt 8 | Máy chủ và nơi sao lưu ở hai nhà cung cấp khác nhau | VH-01, VH-02 |
| **QĐ-18** | Mốc chi tiêu cho hạng Bạc, Vàng, Kim cương? | Chủ | Trước đợt 9 | Tạm giữ 5, 20, 50 triệu; xem lại sau ba tháng | KH-04 |
| **QĐ-19** | Số điện thoại nào của công ty nhận tin xác minh của khách? | Chủ | Trong đợt 9 | Không cần nữa: mã gửi qua email (chủ chốt 25/12/2026) | Không |
| **QĐ-20** | Lấy vị trí khách bằng cách nào? | Chủ | Trước đợt 11 | Cho khách chọn tỉnh, phường và bấm "dùng vị trí của tôi" | WEB-08 |
| **QĐ-21** | Đơn QR trực tuyến chưa trả thì giữ bao lâu? Đã trả mà hủy thì hoàn thế nào? | Chủ | Trước đợt 11 | Hết hạn sau 15 phút, không giữ hàng; hoàn tay, có người duyệt | WEB-03 |
| **QĐ-22** | Mười câu còn lại về chỉ tiêu và hoa hồng ([mục 11.4](nghiep-vu.md#114-câu-hỏi-cần-chốt-kèm-gợi-ý)) | Chủ | Trước đợt 12 | Theo gợi ý trong mục đó | BC-01, BC-02, BC-03, BC-07 đến BC-10 |

---

## 6. Kế hoạch từng đợt

Dưới mỗi việc là tiêu chí nghiệm thu. "Cần" là việc phải xong trước. Một việc chỉ được chuyển sang "Xong" trong tệp Excel khi đạt [tiêu chí hoàn thành](#35-khi-nào-một-việc-được-coi-là-xong).

### Đợt 0 · Chốt phần đã làm (28/12/2026 – 03/01/2027) · 8 điểm công

**Mục tiêu:** phần đã làm được lưu an toàn, và mọi câu hỏi của đợt 1 có trả lời. Đợt ngắn vì có Tết Dương lịch.

- [ ] **NM-01 · Lưu phiên bản phần đã làm** (2 điểm công)
  - Chủ đồng ý trước khi lưu và đẩy lên máy chủ mã nguồn.
  - Tách theo từng thay đổi OpenSpec ở chỗ tách được; không đưa `.env` hay mật khẩu vào.
  - `git status` sạch.
- [ ] **NM-02 · Lưu trữ 10 hồ sơ đã xong** (2 điểm công; cần NM-01)
  - `openspec list` chỉ còn `du-lieu-cong-ty-cua-hang`.
  - Lưu trữ theo thứ tự đã làm; `openspec validate --all --strict` đạt.
- [ ] **NM-03 · Kiểm tra tự động chạy được** (1 điểm công; cần NM-01)
  - Đổi PHP trong `.github/workflows/tests.yml` từ 8.3 lên 8.4 và tạo bảng trên SQLite ở bước cài đặt (đã sửa 23/12/2026, chờ xác nhận trên máy chủ mã nguồn).
  - Đặt giới hạn bộ nhớ cho PHPStan để `composer ci:check` chạy hết trên máy phát triển, không dừng ở 128 MB.
- [ ] **NM-04 · Sửa tài liệu lệch với mã** (1 điểm công)
  - Dòng trạng thái đầu `nghiep-vu.md`, mục 13.2, số mục 13.9 bị thiếu.
- [ ] **NM-05 · Dọn việc tồn đọng của giai đoạn 1** (2 điểm công)
  - Không gán được nhân viên vào đơn vị đã ngừng hoạt động; phân công cũ giữ nguyên.
  - Có kiểm thử cho quy tắc đặt đơn vị trong cây.
  - Bỏ hai hàm không dùng `canHaveChildren`, `allowedChildren`.

**Trình diễn:** mở máy chủ mã nguồn, thấy đủ mã và lần kiểm tra tự động màu xanh.

### Đợt 1 · Nhập hàng (04/01 – 10/01/2027) · 19 điểm công

**Mục tiêu:** thủ kho nhập được hàng từ nhà cung cấp, tồn và giá vốn tự đúng.
**Cần chốt trước:** QĐ-03, QĐ-04, QĐ-05. **Hồ sơ dự kiến:** `nhap-hang-nha-cung-cap`.

- [ ] **NM-06 · Một chỗ ghi kho dùng chung** (3 điểm công)
  - Gom phần khóa dòng tồn, ghi sổ kho, tính giá vốn bình quân từ `XuLyDonHang` và `NhapTonDauKy`.
  - Kiểm thử cũ của hai phần đó đạt mà không sửa.
- [ ] **NM-07 · Quy tắc duyệt dùng chung** (3 điểm công)
  - Người duyệt có quyền duyệt và phạm vi bao trùm đơn vị của phiếu.
  - Dùng cho cả ba việc kho cần duyệt; không có công cụ thiết kế luồng duyệt.
- [ ] **KHO-01 · Nhà cung cấp** (2 điểm công)
  - Thêm, sửa, tìm, tắt. Đã có chứng từ thì không xóa được và báo lý do.
- [ ] **KHO-02 · Phiếu nhập hàng** (5 điểm công; cần NM-06, KHO-01)
  - Nháp → hoàn thành: tăng tồn, ghi sổ kho, tính lại giá vốn bình quân trong một giao dịch.
  - Nhập 10 cái giá 100.000đ rồi 10 cái giá 120.000đ thì giá vốn là 110.000đ.
  - Phiếu hoàn thành không sửa được; thủ kho A01 không mở được phiếu của B01.
- [ ] **KHO-03 · Duyệt phiếu vượt hạn mức** (2 điểm công; cần NM-07, KHO-02)
  - Hạn mức đọc từ Cài đặt. Bằng hạn mức thì không cần duyệt, vượt 1đ thì cần.
  - Chưa duyệt thì tồn không đổi.
- [ ] **KHO-04 · Công nợ và phiếu chi** (3 điểm công; cần KHO-02)
  - Công nợ tính từ chứng từ: hai phiếu 30 và 20 triệu, đã trả 35 triệu, còn nợ 15 triệu.
- [ ] **KHO-05 · Quyền kho cho vai trò mẫu** (1 điểm công; cần KHO-02)
  - Thủ kho lập phiếu, Quản lý duyệt, Kế toán xem và ghi phiếu chi.
  - Vai trò Quản lý có đủ mọi quyền của Thủ kho và Kế toán; thiếu một quyền là quản lý không bổ nhiệm được họ.

**Trình diễn:** thủ kho nhập một phiếu 25 triệu, quản lý chuỗi duyệt, trang cửa hàng báo còn hàng.

### Đợt 2 · Chuyển kho và hàng của cửa hàng (11/01 – 17/01/2027) · 16 điểm công

**Mục tiêu:** kho chuỗi chia hàng về cửa hàng; người duyệt thấy mọi phiếu chờ ở một chỗ.
**Cần chốt trước:** QĐ-06, QĐ-07. **Hồ sơ dự kiến:** `chuyen-kho`, `hang-cua-cua-hang`.

- [ ] **KHO-06 · Phiếu chuyển kho** (5 điểm công; cần NM-06, NM-07)
  - Nháp → chờ duyệt → đang chuyển (trừ nơi gửi) → đã nhận (cộng nơi nhận theo giá vốn lúc xuất).
  - Thiếu tồn thì không xuất được. Hàng đang trên đường không tính là còn ở đâu cả.
- [ ] **KHO-07 · Danh sách chờ duyệt** (3 điểm công; cần KHO-03, KHO-06)
  - Một danh sách cho mọi loại phiếu trong phạm vi, có chuông báo như đơn trực tuyến.
- [ ] **KHO-08 · Xem sổ kho và đối soát** (3 điểm công; cần NM-06)
  - Mỗi dòng mở được chứng từ gốc. Tồn khác tổng sổ kho thì hiện cảnh báo.
- [ ] **KHO-09 · Cửa hàng chọn sản phẩm** (3 điểm công)
  - Quản lý chọn từ danh mục chung, mỗi biến thể có một dòng tồn bằng 0; không tạo được sản phẩm mới.
  - Chọn xong vẫn nhập được tồn đầu kỳ, miễn là chưa có dòng sổ kho.
- [ ] **KHO-10 · Mức tồn tối thiểu** (2 điểm công; cần KHO-09)
  - Đặt theo từng cửa hàng, sửa được nhiều dòng một lần. Bảng tổng quan báo "Sắp hết" đúng mức.

**Trình diễn:** Kho Chuỗi A chuyển 20 cái về A01; xem sổ kho ở cả hai nơi.

### Đợt 3 · Kiểm kê và tra cứu (18/01 – 24/01/2027) · 16 điểm công · Mốc A

**Mục tiêu:** số trên máy khớp với hàng trên kệ, và nhập được hàng loạt sản phẩm.
**Cần chốt trước:** QĐ-02. **Hồ sơ dự kiến:** `kiem-ke`, `tra-cuu-con-hang`, `nhap-san-pham-tu-tep`.

- [ ] **KHO-11 · Phiếu kiểm kê** (5 điểm công; cần NM-06, NM-07)
  - Đếm bằng máy quét hoặc gõ số; chênh lệch phải duyệt mới vào tồn.
  - Bán 1 cái trong lúc chờ duyệt thì vẫn đúng: khi duyệt cộng phần chênh lệch, không ghi đè bằng số đếm.
- [ ] **KHO-12 · Nhắc kiểm kê** (1 điểm công; cần KHO-11)
  - Nhắc giữa tháng và cuối tháng; cửa hàng nào chưa làm thì cấp trên thấy.
- [ ] **KHO-13 · Tra cứu "còn hàng ở đâu"** (3 điểm công)
  - Quét mã hoặc gõ tên, hiện cửa hàng của mọi chuỗi, gần nhất trước, kèm địa chỉ và điện thoại.
  - Mọi nhân viên dùng được; không hiện giá vốn hay doanh thu.
- [ ] **KHO-14 · Nhập sản phẩm và tồn từ tệp** (5 điểm công)
  - Xem trước, báo lỗi theo từng dòng, có lỗi thì không ghi dòng nào.
  - Khảo sát chức năng nhập tệp có sẵn của Filament trước khi nghĩ tới thư viện mới.
- [ ] **KHO-15 · In tem mã vạch** (2 điểm công)
  - Dùng thư viện mã vạch đã cài. Tem in ra quét lại đúng biến thể.

**Trình diễn:** nhập 100 sản phẩm từ tệp, kiểm kê lệch 2 cái, quản lý duyệt, tồn khớp sổ.

### Đợt 4 · Bán tiền mặt tại quầy (25/01 – 31/01/2027) · 15 điểm công

**Mục tiêu:** thu ngân mở ca, quét hàng, nhận tiền mặt trên máy tính bảng.
**Cần chốt trước:** QĐ-01, QĐ-08, QĐ-09, QĐ-10. **Hồ sơ dự kiến:** `ca-lam`, `ban-tai-quay`.

- [ ] **QUAY-01 · Mở ca và đóng ca** (3 điểm công)
  - Mỗi người một ca đang mở tại một cửa hàng. Chưa mở ca thì không bán được.
- [ ] **QUAY-02 · Màn hình bán** (5 điểm công)
  - Quét liên tục không cần bấm vào ô; tìm theo tên; mã lạ thì báo rõ và không mất giỏ.
  - Dùng được trên iPad và máy tính bảng Android; giá luôn đọc từ máy chủ.
- [ ] **QUAY-03 · Hoàn thành đơn tiền mặt** (5 điểm công; cần NM-06, QUAY-01, QUAY-02)
  - Một giao dịch: đơn, dòng đơn, trừ tồn, sổ kho, thanh toán gắn ca, hạn bảo hành, tiền thối.
  - Hàng bảo hành mỗi máy một dòng có sê-ri và bắt buộc số điện thoại; số được chuẩn hóa trước khi lưu.
  - Lưu người bán và người thu. Bấm hai lần không ra hai đơn.
- [ ] **QUAY-04 · Quyền bán tại quầy** (2 điểm công; cần QUAY-03)
  - Quyền riêng cho Thu ngân; Quản lý có đủ quyền đó. Chỉ bán tại cửa hàng đang làm.

**Trình diễn:** bán 5 đơn liên tiếp trên máy tính bảng, xem doanh thu và tồn đổi theo.

### Nghỉ Tết (01/02 – 14/02/2027)

Mùng 1 là 06/02/2027. Không xếp việc. Việc nên khởi động trước khi nghỉ, vì phải chờ bên ngoài: mua máy in, đăng ký dịch vụ QR, đăng ký hóa đơn điện tử.

### Đợt 5 · In hóa đơn, giảm giá, hủy đơn (15/02 – 21/02/2027) · 16 điểm công

**Mục tiêu:** quầy làm được các tình huống hằng ngày, việc rủi ro về tiền có lý do và báo quản lý.
**Cần chốt trước:** QĐ-11. **Chốt trong đợt:** QĐ-13, QĐ-14. **Hồ sơ dự kiến:** `in-hoa-don`, `duyet-tai-quay`.

- [ ] **QUAY-05 · In hóa đơn và mở két** (5 điểm công; cần QUAY-03)
  - In được từ cả iPad và Android; hóa đơn có mã vạch mã đơn, quét lại ra đúng đơn.
  - Máy in lỗi thì đơn vẫn lưu và in lại được.
- **QUAY-06 · Mã PIN duyệt tại máy** (3 điểm công): **bỏ**, chủ chốt 25/12/2026.
- [ ] **QUAY-07 · Giảm giá trên đơn** (2 điểm công; cần QUAY-03)
  - Đến 10% thì thu ngân tự giảm; vượt thì phải ghi lý do và quản lý được báo. Ngưỡng đọc từ Cài đặt.
- [ ] **QUAY-08 · Hủy đơn đã thu tiền** (3 điểm công; cần QUAY-03)
  - Cần lý do, quản lý được báo; cộng lại tồn, ghi hoàn tiền âm vào ca.
- [ ] **QUAY-09 · Trả bằng nhiều cách** (3 điểm công; cần QUAY-03)
  - Tiền mặt, thẻ, ví, chuyển khoản trên cùng một đơn; tổng phải khớp. Chỉ tiền mặt vào két.

**Trình diễn:** giảm 15% có lý do và chuông báo quản lý, trả nửa tiền mặt nửa thẻ, in hóa đơn, rồi hủy đơn đó.

### Đợt 6 · Đổi trả, chốt két, tra cứu (22/02 – 28/02/2027) · 16 điểm công

**Mục tiêu:** cuối ngày két khớp, và khách mất hóa đơn vẫn tra được bảo hành.
**Cần chốt trước:** QĐ-12. **Hồ sơ dự kiến:** `tra-hang`, `chot-ca`, `tra-cuu-hoa-don`.

- [ ] **QUAY-10 · Đổi trả hàng** (5 điểm công; cần QUAY-03)
  - Trả hàng là đơn âm trỏ về đơn gốc; không trả quá số đã mua, kể cả trả nhiều lần.
  - Đơn có giảm giá thì tiền hoàn chia theo tỷ lệ; tổng hoàn không vượt số đã thu.
  - Đổi hàng là một đơn trả cộng một đơn mới.
- [ ] **QUAY-11 · Tra cứu hóa đơn và bảo hành** (3 điểm công)
  - Theo số điện thoại, mã hóa đơn hoặc sê-ri, ở mọi cửa hàng; phải gõ đúng, không có danh sách xem tự do.
  - Không hiện giá vốn. Không có quyền "Tra cứu hóa đơn" thì bị từ chối.
- [ ] **QUAY-12 · Đếm két và xác nhận ca** (3 điểm công; cần QUAY-01)
  - Đầu ca 1 triệu, thu 3 triệu, đếm được 3,95 triệu: hiện lệch 50.000đ và chờ quản lý xác nhận.
- [ ] **QUAY-13 · Tiền thu hộ vào ca** (3 điểm công; cần QUAY-12)
  - Tiền thu hộ vào ca đang mở của người giao. Các khoản cũ chưa có ca được liệt kê để nhận vào ca.
- [ ] **QUAY-14 · Số liệu quầy trong báo cáo** (2 điểm công; cần QUAY-10)
  - Bảng tổng quan và xếp hạng gồm cả hai kênh, đã trừ hàng trả, hai nơi cùng một số.

**Trình diễn:** một ngày bán giả lập từ mở ca đến chốt két, có một đơn trả.

### Đợt 7 · QR và hóa đơn điện tử (01/03 – 07/03/2027) · 18 điểm công · Mốc B

**Mục tiêu:** khách quét QR là máy tự báo đã nhận tiền; mỗi lần bán có hóa đơn hợp lệ.
**Cần chốt trước:** QĐ-01, QĐ-13, QĐ-14. **Hồ sơ dự kiến:** `thanh-toan-qr`, `hoa-don-dien-tu`.

- [ ] **QUAY-15 · Mã QR theo đơn** (3 điểm công; cần QUAY-09)
  - Máy chủ sinh mã đúng số tiền, có mã đơn, về tài khoản doanh nghiệp. Không có chỗ nhập tài khoản khác.
- [ ] **QUAY-16 · Nhận báo tiền tự động** (5 điểm công; cần QUAY-15)
  - Kiểm chữ ký của nhà cung cấp; báo lặp lại không ghi tiền hai lần; sai số tiền thì không hoàn thành đơn.
  - Màn hình thu ngân tự đổi sang "Đã nhận tiền". Báo chậm thì tra lại được bằng tay.
- [ ] **HD-01 · Kết nối nhà cung cấp hóa đơn** (2 điểm công)
  - Phát hành được một hóa đơn ở môi trường thử. Khóa kết nối nằm trong `.env`, không nằm trong mã.
- [ ] **HD-02 · Phát hành khi hoàn thành đơn** (5 điểm công; cần HD-01, QUAY-03)
  - Bảng mới `hoa_don_dien_tu`, mỗi đơn một hóa đơn; thuế suất lấy từ dòng đơn lúc bán.
  - Nhà cung cấp lỗi thì đơn vẫn xong, hóa đơn vào hàng chờ gửi lại, kế toán thấy danh sách chưa gửi.
  - Khách cho mã số thuế thì điền được thông tin người mua.
- [ ] **HD-03 · Điều chỉnh khi trả hàng hoặc hủy** (3 điểm công; cần HD-02, QUAY-10)
  - Đơn trả và đơn hủy tạo hóa đơn điều chỉnh theo cách kế toán xác nhận.

**Trình diễn:** khách quét QR thật với số tiền nhỏ, máy tự báo, hóa đơn điện tử tra cứu được.

### Đợt 8 · Lên máy chủ thật (08/03 – 14/03/2027) · 21 điểm công · Mốc C

**Mục tiêu:** một cửa hàng bán thật, mất máy chủ vẫn khôi phục được.
**Cần chốt trước:** QĐ-15, QĐ-16, QĐ-17. **Hồ sơ:** `du-lieu-cong-ty-cua-hang` (đã có), `len-may-chu-that`.

- [ ] **VH-01 · Dựng máy chủ thật** (5 điểm công)
  - PHP từ 8.4.1, MariaDB, Redis, HTTPS, tiến trình hàng đợi, lịch chạy tự động; `APP_DEBUG` tắt.
  - Ghi từng bước vào `khoi-chay-du-an.md`, gồm cách quay lui.
- [ ] **VH-02 · Sao lưu ra ngoài và thử khôi phục** (3 điểm công; cần VH-01)
  - Bản sao lưu nằm ở nhà cung cấp khác, có cả ảnh; `APP_KEY` cất riêng.
  - Đã khôi phục thật lên một máy khác và đọc lại được CCCD.
- [ ] **VH-03 · Nạp dữ liệu công ty** (2 điểm công; cần VH-01)
  - Theo 4 tiêu chí trong hồ sơ `du-lieu-cong-ty-cua-hang`: đúng cây đơn vị, chạy lại không đổi, không tạo tài khoản, chỉ ở máy chủ thật.
- [ ] **VH-04 · Báo lỗi và theo dõi** (2 điểm công; cần VH-01)
  - Lỗi máy chủ, sao lưu hỏng, hàng đợi dừng đều gửi thư cho người trực.
- [ ] **VH-05 · Rà soát bảo mật** (3 điểm công)
  - Rà quyền mọi màn hình mới, đường dẫn nhận báo tiền, dữ liệu cá nhân.
  - Có người thứ hai rà soát, không chỉ người viết.
- [ ] **VH-06 · Thử với dữ liệu lớn** (3 điểm công)
  - 1.000 sản phẩm, 50 cửa hàng, 100.000 đơn. Trang cửa hàng, ô chọn ảnh và bảng tổng quan mở dưới 2 giây.
- [ ] **VH-07 · Hướng dẫn và tập huấn** (2 điểm công; cần VH-03)
  - Mỗi vai trò một trang. Thu ngân mới bán được đơn đầu mà không cần hỏi.
- [ ] **WEB-01 · Công tắc đặt hàng trực tuyến** (1 điểm công)
  - Nằm trong Cài đặt, mặc định tắt trên máy chủ thật. Khi tắt vẫn xem hàng được và máy chủ từ chối đơn.

**Trình diễn:** cửa hàng chạy thử bán đơn thật đầu tiên.

### Đợt 9 · Khách thân thiết và sửa theo cửa hàng (15/03 – 21/03/2027) · 18 điểm công

**Mục tiêu:** khách được tích điểm; lỗi từ tuần chạy thật được sửa ngay.
**Cần chốt trước:** QĐ-18. **Hồ sơ dự kiến:** `khach-hang-than-thiet`.

- [ ] **KH-01 · Màn hình khách hàng** (3 điểm công)
  - Tìm theo số điện thoại, xem lịch sử mua và điểm. Khách đã có đơn thì không xóa được.
- [ ] **KH-02 · Tích điểm** (3 điểm công; cần QUAY-03)
  - Cả đơn quầy và đơn trực tuyến, khi hoàn thành. Cộng bù một lần cho đơn cũ, chạy lại không cộng thêm.
- [ ] **KH-03 · Đổi điểm tại quầy** (3 điểm công; cần KH-02)
  - Không đổi quá số điểm có, kể cả khi hai máy cùng đổi một lúc.
- [ ] **KH-04 · Hạng thành viên** (2 điểm công; cần KH-02)
  - Tính từ đơn 12 tháng gần nhất, không lưu cột riêng. Hiện ở quầy và trang tài khoản khách.
- [ ] **KH-05 · Trừ điểm khi trả hàng** (2 điểm công; cần KH-02, QUAY-10)
  - Tích 50, dùng 20, trả hàng trừ 10, còn 20 điểm.
- [ ] **VH-08 · Sửa lỗi từ cửa hàng chạy thật** (5 điểm công; cần VH-07)
  - Phần dành sẵn. Không dùng hết thì kéo việc của đợt sau lên.

**Trình diễn:** khách mua ở quầy, tự thấy điểm và hạng trong tài khoản trên trang web.

### Đợt 10 · Bài viết, tin tức, trang chính sách (22/03 – 28/03/2027) · 16 điểm công

**Mục tiêu:** văn phòng tự soạn và đăng tin; trang web đủ thông tin bắt buộc để mở bán.
**Đã có sẵn:** các bảng `bai_viet`, `chuyen_muc`, `binh_luan`, `danh_gia`, kho ảnh, và cách đăng có hẹn giờ của sản phẩm để làm theo.
**Hồ sơ dự kiến:** `bai-viet-tin-tuc`, `trang-chinh-sach`. Hỏi người tư vấn về chính sách dữ liệu cá nhân trong đợt này.

- [ ] **ND-01 · Soạn bài viết và trang tĩnh** (5 điểm công)
  - Một màn hình trong quản trị cho cả hai loại: tiêu đề, đường dẫn tự tạo và sửa được, nội dung có định dạng và chèn ảnh, ảnh đại diện chọn từ kho ảnh.
  - Bản nháp → chờ duyệt → đã đăng; đặt giờ tương lai thì đến giờ tự hiện, giống sản phẩm.
  - Xóa thì vào thùng rác, khôi phục được. Đường dẫn không trùng, kể cả với bài trong thùng rác.
  - Xóa ảnh đang chèn trong nội dung một bài thì bị chặn, như ảnh đại diện.
  - Nội dung được lọc trước khi hiện, không chạy được mã lạ chèn vào bài. Người không có quyền thì không mở được màn hình.
- [ ] **ND-02 · Chuyên mục tin tức** (2 điểm công; cần ND-01)
  - Chuyên mục cha – con; một bài thuộc nhiều chuyên mục. Chuyên mục còn bài hoặc còn chuyên mục con thì không xóa được và báo lý do.
- [ ] **ND-03 · Tin tức trên trang web** (3 điểm công; cần ND-02)
  - Trang danh sách mới nhất trước, có phân trang; trang theo chuyên mục; trang chi tiết bài.
  - Có liên kết "Tin tức" ở đầu trang và khối tin mới ở trang chủ.
  - Bản nháp, bài chờ duyệt, bài chưa đến giờ và bài trong thùng rác đều báo không tìm thấy, kể cả khi mở thẳng đường dẫn.
- [ ] **ND-04 · Trang chính sách trên trang web** (2 điểm công; cần ND-01)
  - Giới thiệu, liên hệ, đổi trả, giao hàng, thanh toán, bảo vệ dữ liệu cá nhân; có liên kết ở chân trang.
- [ ] **ND-05 · Tìm thấy trên công cụ tìm kiếm** (3 điểm công; cần ND-03)
  - Tiêu đề, mô tả, ảnh chia sẻ cho sản phẩm và bài viết; sơ đồ trang; dữ liệu có cấu trúc của sản phẩm; dùng thư viện đã cài.
- [ ] **WEB-02 · Thông báo trang web với cơ quan quản lý** (1 điểm công; cần ND-04)
  - Chủ nộp hồ sơ; trang web gắn biểu tượng xác nhận khi được cấp. Làm ND-04 đầu đợt để nộp sớm, kịp Mốc D.

**Trình diễn:** văn phòng soạn một tin, hẹn giờ 5 phút sau, cả nhóm xem tin tự hiện trên trang chủ.

### Đợt 11 · Mở bán trực tuyến (29/03 – 04/04/2027) · 19 điểm công · Mốc D

**Mục tiêu:** khách thật đặt, trả tiền và được báo ở mỗi bước.
**Cần chốt trước:** QĐ-20, QĐ-21. **Hồ sơ dự kiến:** `qr-truc-tuyen`, `chuyen-don`, `bao-khach-hang`.

- [ ] **WEB-03 · Trả bằng QR trên trang web** (5 điểm công; cần QUAY-16)
  - Trả xong đơn mới tới cửa hàng. Quá hạn thì hết hiệu lực; tiền về muộn thì báo văn phòng.
  - Hủy đơn đã trả thì cần duyệt và ghi hoàn tiền.
- [ ] **WEB-04 · Chuyển đơn sang cửa hàng khác** (3 điểm công)
  - Chỉ khi đơn còn chờ xác nhận; chọn từ cửa hàng còn đủ hàng; cửa hàng mới được báo.
- [ ] **WEB-05 · Khách tự hủy đơn** (2 điểm công)
  - Chỉ khi cửa hàng chưa xác nhận. Hai bên bấm cùng lúc thì một bên được.
- [ ] **WEB-06 · Báo qua thư** (3 điểm công; cần VH-01)
  - Khách: đã đặt, đang giao, đã giao, đã hủy. Cửa hàng: có đơn mới, và nhắc lại khi đơn chờ quá lâu.
- [ ] **WEB-07 · Xác minh số điện thoại qua email** (3 điểm công)
  - Mã tự sinh gửi qua email; số đã có hồ sơ thì thêm mã hóa đơn tại quầy; giữ giới hạn 1 lần mỗi phút, 5 lần mỗi ngày.
- [ ] **WEB-08 · Vị trí giao hàng thật** (3 điểm công)
  - Thay bốn khu vực cố định. Cửa hàng gán cho đơn theo vị trí khách, vẫn trong bán kính 100 km.

**Trình diễn:** bật công tắc WEB-01, đặt một đơn thật từ điện thoại ngoài cửa hàng.

### Đợt 12 · Chỉ tiêu và báo cáo (05/04 – 11/04/2027) · 19 điểm công

**Mục tiêu:** mỗi người biết mình đạt bao nhiêu; bắt đầu thêm cửa hàng.
**Cần chốt trước:** QĐ-22. **Hồ sơ dự kiến:** `chi-tieu-thang`.

- [ ] **BC-01 · Doanh số theo người bán** (3 điểm công; cần QUAY-14)
  - Nhân viên chỉ thấy số của mình; quản lý thấy trong phạm vi.
- [ ] **BC-02 · Chỉ tiêu tháng** (5 điểm công; cần BC-01)
  - Cấp trên đặt cho cửa hàng, quản lý chia cho nhân viên, hiện % đạt.
- [ ] **BC-03 · Đổi người bán sau khi hoàn thành** (2 điểm công; cần BC-01)
  - Chỉ quản lý đổi được; ghi lại ai đổi, từ ai sang ai.
- [ ] **BC-04 · Biểu đồ theo ngày và so kỳ trước** (3 điểm công)
  - Cùng cách tính với bảng tổng quan, theo giờ Việt Nam.
- [ ] **BC-05 · Ô "chờ duyệt" trên bảng tổng quan** (1 điểm công; cần KHO-07)
  - Bấm vào mở danh sách chờ duyệt.
- [ ] **BC-06 · Lãi gộp đã tách thuế** (2 điểm công)
  - Theo cách kế toán chốt ở QĐ-03. Bỏ dòng ghi chú "chưa tách thuế".
- [ ] **VH-09 · Nhân rộng cửa hàng** (3 điểm công; cần VH-07)
  - Danh sách kiểm cho mỗi cửa hàng mới: thiết bị, tài khoản, tồn đầu kỳ, tập huấn, tuần đầu theo dõi.

**Trình diễn:** đặt chỉ tiêu tháng cho cửa hàng chạy thật; thêm cửa hàng thứ hai.

### Đợt 13 · Hoa hồng, đánh giá, bình luận (12/04 – 18/04/2027) · 21 điểm công · Mốc E

**Mục tiêu:** kế toán nhận bảng hoa hồng đúng mà không tính tay; khách góp ý được trên trang web.
**Cần chốt trước:** QĐ-22. **Hồ sơ dự kiến:** `hoa-hong`, `danh-gia-binh-luan`.

- [ ] **BC-07 · Quy tắc hoa hồng** (5 điểm công; cần BC-01)
  - Theo nhóm hàng; sản phẩm cần đẩy đặt riêng theo % hoặc số tiền. Đổi quy tắc không đổi hoa hồng đã tính.
- [ ] **BC-08 · Tính hoa hồng** (5 điểm công; cần BC-07, QUAY-10)
  - Trên tiền thực thu sau giảm giá, khi đơn hoàn thành; khách trả hàng thì trừ vào tháng trả.
- [ ] **BC-09 · Xuất bảng cho kế toán** (2 điểm công; cần BC-08)
  - Tệp Excel theo tháng; tổng bằng đúng số trên màn hình.
- [ ] **BC-10 · Nhân viên xem hoa hồng tạm tính** (2 điểm công; cần BC-08)
  - Chỉ thấy của mình; ghi rõ là tạm tính.
- [ ] **ND-06 · Gửi và duyệt đánh giá sản phẩm** (5 điểm công)
  - 1–5 sao, duyệt mới hiện, cửa hàng trả lời một lần. Email không lộ; có chặn máy gửi rác.
- [ ] **ND-07 · Bình luận dưới tin tức** (2 điểm công; cần ND-03, ND-06)
  - Dùng chung cách gửi, duyệt, trả lời với đánh giá. Trang tĩnh không nhận bình luận.

**Trình diễn:** kế toán mở tệp hoa hồng tháng 3 và đối chiếu với ba nhân viên tính tay.

---

## 7. Chưa xếp lịch và không làm

**Chờ quyết định rồi mới xếp:**

| Mã | Việc | Điểm công | Chờ gì |
|---|---|---|---|
| WEB-09 | Bảng thông số kỹ thuật và lọc theo thông số | 5 | Cần thêm bảng; có đáng làm với ngành hàng thật không |
| WEB-10 | Khách tự tra cứu bảo hành trên trang web | 3 | Cách xác minh khách, để không lộ lịch sử mua của người khác |

**Chưa có trong nghiệp vụ, nên hỏi khi tới đợt kho:** trả hàng lại cho nhà cung cấp. Hiện chưa có loại phiếu nào cho việc này.

**Ngoại lệ đã duyệt 31/12/2026:** ba món quà năm mới giảm 50% ở trang Recap ([nghiệp vụ mục 7.2](nghiep-vu.md#72-trang-recap-2026-dịp-năm-mới-openspec-tong-ket-nam-2026-chủ-duyệt-31122026)).

**Cố ý không làm:** danh sách đầy đủ ở [mục 14 của nghiệp vụ](nghiep-vu.md#14-những-thứ-cố-ý-không-làm), gồm khuyến mãi, bán khi mất mạng, hãng vận chuyển, tính lương, giá riêng theo cửa hàng, theo dõi lô và hạn dùng. Có yêu cầu rơi vào danh sách này thì sửa nghiệp vụ trước, rồi mới thêm vào kế hoạch.

---

## 8. Rủi ro

| Rủi ro | Khả năng | Thiệt hại | Cách giảm | Theo dõi ở |
|---|---|---|---|---|
| Mất mã vì chưa lưu phiên bản | Trung bình | Rất lớn | Lưu và đẩy lên ngay đợt 0, sau đó mỗi đợt | NM-01 |
| Bán thật mà thiếu hóa đơn hợp lệ | Cao nếu giữ quyết định cũ | Bị phạt thuế | Kế toán xác nhận sớm; HD xong trước Mốc C | QĐ-01 |
| Tồn hoặc giá vốn sai vì nhiều nơi ghi kho | Cao nếu không gom | Sai lãi, mất lòng tin | Một chỗ ghi kho; đối soát tự động | NM-06, KHO-08 |
| Máy in không in được từ iPad | Trung bình | Chậm Mốc B | Mua thử một máy trước Tết | QĐ-10 |
| Dịch vụ QR, tin nhắn, hóa đơn duyệt hồ sơ lâu | Trung bình | Chậm Mốc B, D | Nộp hồ sơ ngay khi chọn xong. QR chậm thì tạm nhận tiền mặt và chuyển khoản, xác nhận tay; hóa đơn điện tử thì không bỏ qua được | QĐ-13, QĐ-14, QĐ-19 |
| Quyết định trả lời muộn | Cao | Trượt cả đợt | Gộp các câu dễ đổi về sau để chủ chốt một lần theo cột Gợi ý; việc không bị chặn thì làm trước | Bảng quyết định |
| Người viết mã cũng là người rà soát | Cao | Lọt lỗi quyền hoặc tiền | Người thứ hai rà phần tiền, kho và quyền | VH-05 |
| Mất máy chủ, sao lưu nằm cùng chỗ | Thấp | Rất lớn | Sao lưu ra ngoài, thử khôi phục thật | VH-02 |
| Lộ số điện thoại, CCCD | Thấp | Lớn, có chế tài theo luật dữ liệu cá nhân | Mã hóa, giới hạn người xem, rà soát trước khi chạy thật | VH-05, ND-04 |
| Nhân viên không quen, quay lại sổ giấy | Trung bình | Số liệu thiếu | Người dùng thật thử từ đợt 1; tập huấn một cửa hàng trước | VH-07 |
| Trang web chậm khi nhiều hàng (đang lọc trong PHP) | Trung bình | Mất khách | Thử dữ liệu lớn trước khi mở | VH-06 |
| Thẻ dồn ở Chờ nghiệm thu, chưa nhận thẻ nào | Cao | Lỗi lộ ra muộn, khó biết phần nào chắc | Nhận cả đợt bằng một lần thử, không nhận từng thẻ | Trang Increment |
| Quy trình quá chặt, mở thêm cửa hàng bị nặng | Trung bình | Chậm nhân rộng, nhân viên né phần mềm | Chỉ giữ chặt tiền, tồn kho, quyền, hóa đơn, sao lưu; mở cửa hàng mới bằng nhập liệu, không sửa mã | VH-09 |
| Chưa thử trên máy quét, máy in, máy tính bảng thật | Cao | Lỗi lộ ra lúc đang bán | Mượn hoặc mua một bộ, thử gộp một buổi trước Mốc B | KHO-11, KHO-15, QUAY-02, QUAY-05, QUAY-11 |

Xem lại bảng này ở buổi thứ Sáu. Trạng thái từng rủi ro ghi ở trang Rủi ro của tệp Excel.

---

## 9. Theo dõi tiến độ

Số thật nằm ở trang Tổng quan và Các đợt của tệp Excel, tự tính khi đổi trạng thái việc. Bảng dưới là số theo kế hoạch ngày 23/12/2026, để so về sau. Điểm công còn lại đi ngang hai đợt liền thì phải cắt phạm vi hoặc gỡ chỗ vướng.

| Đợt | Kết thúc | Nhận | Còn lại theo kế hoạch |
|---|---|---|---|
| 0 | 03/01/2027 | 8 | 230 |
| 1 | 10/01/2027 | 19 | 211 |
| 2 | 17/01/2027 | 16 | 195 |
| 3 · Mốc A | 24/01/2027 | 16 | 179 |
| 4 | 31/01/2027 | 15 | 164 |
| 5 | 21/02/2027 | 16 | 148 |
| 6 | 28/02/2027 | 16 | 132 |
| 7 · Mốc B | 07/03/2027 | 18 | 114 |
| 8 · Mốc C | 14/03/2027 | 21 | 93 |
| 9 | 21/03/2027 | 18 | 75 |
| 10 | 28/03/2027 | 16 | 59 |
| 11 · Mốc D | 04/04/2027 | 19 | 40 |
| 12 | 11/04/2027 | 19 | 21 |
| 13 · Mốc E | 18/04/2027 | 21 | 0 |

**Bốn số nên nhìn mỗi tuần:**

| Số | Mức tốt | Xấu thì làm gì |
|---|---|---|
| Điểm công xong so với nhận | Từ 80% | Hai đợt liền dưới mức thì giảm mức nhận |
| Quyết định quá hạn ở mục 5 | 0 | Đổi thứ tự, làm việc không bị chặn trước |
| Dòng tồn lệch với sổ kho | 0 | Dừng việc mới, tìm nguyên nhân |
| Lỗi do cửa hàng báo còn mở (từ Mốc C) | Dưới 5, không có lỗi tiền | Dành thêm điểm công cho việc sửa lỗi |

---

## 10. Đối chiếu nghiệp vụ với việc

Dùng để kiểm tra không sót yêu cầu nào.

| Mục trong nghiệp vụ | Việc | Tình trạng |
|---|---|---|
| 2. Cơ cấu tổ chức | NM-05, VH-03 | Đã có, còn việc tồn đọng |
| 3. Nhân viên, phân quyền | KHO-05, QUAY-04 | Đã có, thêm quyền theo từng phần mới |
| 3.3 Ngoại lệ tra tồn và tra hóa đơn | KHO-13, QUAY-11 | Chưa có |
| 4. Sản phẩm | KHO-09, KHO-14, KHO-15 | Có phần chính |
| 5. Kho | KHO-01 đến KHO-13 | Chưa có |
| 6.1 Thiết bị | QUAY-02, QUAY-05 | Chưa có |
| 6.2 Thanh toán | QUAY-03, QUAY-09, QUAY-15, QUAY-16 | Chưa có |
| 6.3 Giảm giá, hủy, đổi trả | QUAY-07, QUAY-08, QUAY-10 | Chưa có |
| 6.4 Ca làm và chốt két | QUAY-01, QUAY-12, QUAY-13 | Chưa có |
| 6.5 Bảo hành và tra cứu | QUAY-03, QUAY-11 | Đơn trực tuyến đã ghi hạn bảo hành |
| 7. Bán trực tuyến | WEB-01 đến WEB-08 | Đặt thu hộ và xử lý đơn đã có |
| 7.1 Bài viết, tin tức, trang tĩnh | ND-01 đến ND-04 | Chỉ có bảng dữ liệu |
| 7.1 Đánh giá, bình luận | ND-06, ND-07 | Chỉ có bảng dữ liệu |
| 7.1 Kho ảnh, đăng sản phẩm | Không còn việc | Đã có |
| 8. Khách hàng thân thiết | KH-01 đến KH-05 | Chưa có |
| 9. Ba việc cần duyệt | NM-07, KHO-03, KHO-06, KHO-11 | Chưa có |
| 10. Báo cáo | QUAY-14, BC-04, BC-05, BC-06 | Tổng quan và xếp hạng đã có |
| 11. Chỉ tiêu và hoa hồng | QUAY-03 (ghi người bán), BC-01 đến BC-03, BC-07 đến BC-10 | Đã chốt cách tính, chưa làm |
| 12. Hóa đơn điện tử | HD-01 đến HD-03 | Chờ QĐ-01 |
| 13.2 Việc tồn đọng | NM-03, NM-04, NM-05, VH-02, KHO-15, ND-05 | Một phần đã sửa |

---

## 11. Bảng thuật ngữ

| Từ gốc | Dùng ở đây | Nghĩa |
|---|---|---|
| Agile | Agile | Làm từng phần nhỏ dùng được, nhận góp ý rồi điều chỉnh |
| Scrum | Scrum | Một cách làm Agile, theo đợt ngắn có nhịp cố định |
| sprint | đợt | Khoảng thời gian cố định, ở đây là một tuần |
| product backlog | danh mục việc | Mọi việc cần làm, xếp theo đợt và ưu tiên. Trang "Product Backlog" trong tệp Excel |
| sprint backlog | việc của đợt | Phần nhận làm trong một đợt. Trang "Sprint Backlog" trong tệp Excel |
| increment | phần dùng được | Phần đã xong, đạt tiêu chí hoàn thành, cộng dồn qua từng đợt. Trang "Increment" trong tệp Excel |
| epic | nhóm chức năng | Tập hợp việc cùng phục vụ một mục đích |
| user story | việc | Một thứ người dùng làm được, có tiêu chí nghiệm thu |
| story point | điểm công | Thước đo độ khó tương đối |
| velocity | tốc độ | Số điểm công xong trung bình mỗi đợt |
| product owner | chủ sản phẩm | Người quyết định làm gì trước |
| scrum master | người giữ nhịp | Người giữ quy trình và gỡ vướng |
| definition of ready / done | tiêu chí sẵn sàng / hoàn thành | Điều kiện để bắt đầu / để coi là xong |
| sprint review | xem kết quả | Người dùng thử phần vừa làm |
| retrospective | rút kinh nghiệm | Nhóm chọn một điều cần cải thiện |
| milestone | mốc | Thời điểm có một khả năng mới dùng được |

---

## 12. Nguồn tham khảo

**Trong dự án:** `AGENTS.md`, `docs/`, `openspec/specs/`, 11 thay đổi đang mở và 2 thay đổi đã lưu trữ trong `openspec/changes/`, `tham-khao/README.md`, mã nguồn ngày 23/12/2026.

**Quy định, tra ngày 23/12/2026.** Đều là bài viết tóm tắt; kế toán hoặc người tư vấn cần đối chiếu văn bản gốc trước khi áp dụng.

- Hóa đơn điện tử, Nghị định 70/2025/NĐ-CP: [PwC Việt Nam](https://www.pwc.com/vn/vn/publications/2025/250416-changes-to-invoicing-regulations.pdf), [MISA meInvoice](https://www.meinvoice.vn/tin-tuc/31439/nghi-dinh-70-2025-nd-cp-sua-doi-nghi-dinh-123/?lang=vi), [Sapo](https://www.sapo.vn/blog/giai-dap-chi-tiet-nd70-2025-nd-cp-phan-2)
- Giảm thuế GTGT đến 31/12/2026, Nghị quyết 204/2025/QH15: [Thư viện Pháp luật](https://thuvienphapluat.vn/phap-luat/thue-gtgt-nam-2027-quay-lai-muc-10-dung-khong-hang-hoa-dich-vu-dang-duoc-giam-con-8-co-duoc-giam-ti-310166.html), [EInvoice](https://einvoice.vn/tin-tuc/chinh-sach-giam-thue-gtgt-het-hieu-luc-31-12-2026)
- Thông báo trang web có đặt hàng, Luật Thương mại điện tử 122/2025/QH15 và Nghị định 248/2026/NĐ-CP: [LTV Law](https://ltvlaw.com/tin-tuc/thong-bao-website-bo-cong-thuong), [Việt Thái](https://vietthai.group/thong-bao-website-voi-bo-cong-thuong/). Hai nguồn ghi khác nhau về nơi nộp hồ sơ, nên hỏi lại trước khi nộp.
- Bảo vệ dữ liệu cá nhân, Luật 91/2025/QH15: [Thư viện Pháp luật](https://thuvienphapluat.vn/van-ban/Bo-may-hanh-chinh/Luat-Bao-ve-du-lieu-ca-nhan-2025-so-91-2025-QH15-625628.aspx?tab=1), [VCCI](https://www.vcci.com.vn/en/news/luat-bao-ve-du-lieu-ca-nhan-luu-y-ve-hanh-lang-phap-ly-moi-cho-doanh-nghiep)
- Lịch Tết Đinh Mùi 2027: [Báo Quốc tế](https://baoquocte.vn/chot-lich-nghi-tet-nguyen-dan-dinh-mui-7-ngay-451229.html)
