# Phân công thẻ cho 3 phiên song song

**Lập ngày:** 23/12/2026 · **Trạng thái:** bản đầu đã lưu vào `main` (`4b9f05c`)
**Nguồn:** [bảng Trello](https://trello.com/b/8NucHDJC), đọc ngày 23/12/2026. Mô tả, danh sách việc và tiến độ của thẻ xem trên Trello; tệp này chỉ giữ thứ tự và người làm. Cách làm một thẻ: mục "Quy trình một thẻ" trong [CLAUDE.md](../CLAUDE.md).

> **Đề xuất 24/12/2026, chờ chủ duyệt:** mỗi người giữ trọn vài module, làm từ máy chủ đến giao diện. Xem [bảng chia người](phieu-viec.md#3-chia-việc-cho-nhiều-người). Trello đã xếp lại theo module; riêng **người phụ trách** thì bảng dưới đây còn hiệu lực cho đến khi chủ đồng ý.
>
> **Đã đổi 24/12/2026 (chủ chốt: tự viết được thì không thuê dịch vụ):** QUAY-15, QUAY-16, WEB-07, HD-01, HD-02 không còn chờ chọn nhà cung cấp; phần chờ mới ghi trong [phiếu việc](phieu-viec.md) và trên thẻ. Cột "Quyết định đang chặn" bên dưới của các thẻ này đã cũ.

| Con | Việc | Nhánh | Thư mục | Địa chỉ chạy thử |
|---|---|---|---|---|
| **Con 1** | Giao diện quản trị, gồm cả màn hình bán tại quầy | `admin-dashboards` | `C:\xampp\htdocs\khoinghiep-con1` | `http://khoinghiep-con1.test` |
| **Con 2** | Phần máy chủ, thuật toán, bảo mật, tải | `backend-security-scaling` | `C:\xampp\htdocs\khoinghiep-con2` | `http://khoinghiep-con2.test` |
| **Con 3** | Giao diện khách mua | `storefront-progressive-loading` | `C:\xampp\htdocs\khoinghiep-con3` | `http://khoinghiep-con3.test` |

**Ba con dùng chung cơ sở dữ liệu `khoinghiep`** (chủ chốt 23/12/2026), chung cả với thư mục gốc:

- Thêm bảng mới thì chạy `php artisan migrate` như thường.
- **Không tự chạy `migrate:fresh`, `migrate:refresh`, `migrate:rollback` hay `db:wipe`**, vì sẽ xóa dữ liệu của cả ba con. Khi phải sửa một tệp tạo bảng đã chạy, dừng và báo chủ để chọn lúc dựng lại.
- Kiểm thử tự động dùng SQLite trong bộ nhớ, không đụng cơ sở dữ liệu chung.
- Ảnh tải lên nằm trong thư mục của con đã tải, nên con khác thấy bản ghi mà không thấy ảnh.

**Thẻ 1–2 điểm** (chủ chốt 23/12/2026): con 1 hoặc con 3 làm trọn, gồm cả phần máy chủ và kiểm thử. Con 2 vẫn giữ thẻ ghi hoặc tính tiền, ghi tồn kho, và thẻ về duyệt hay quyền ở kho và quầy: KHO-03, KHO-05, KHO-10, QUAY-04, QUAY-07, QUAY-14, HD-01, KH-05, BC-06.

## 1. Cách đọc

- **Con 2 → Con 1:** con 2 làm phần máy chủ trước, con 1 làm tiếp và hoàn tất thẻ. Mục nào của ai xem ở [phần 3](#3-thẻ-cần-nhiều-con).
- **Thẻ không bị chặn** khi mọi thẻ ở cột "Phải xong trước" đã được gộp vào `main` và cột "Quyết định đang chặn" không còn mã nào. Người làm tiếp còn phải chờ phần của con trước được gộp vào `main`.
- **Gián tiếp:** thẻ này không cần quyết định đó, nhưng một thẻ phải xong trước nó thì cần.
- **†** là phụ thuộc chưa ghi trên Trello: suy ra từ nội dung thẻ, hoặc vì hai thẻ sửa cùng một tệp.
- **‡** là thẻ thêm sau kế hoạch ban đầu, đã có trên Trello, nội dung ở [phần 4](#4-thẻ-thêm-sau-kế-hoạch-ban-đầu).
- Có câu trả lời cho một quyết định thì xóa mã đó khỏi bảng.
- **Đã chốt sau ngày lập bảng:** QĐ-03 (chủ chốt 23/12/2026): giá nhập ghi trên phiếu là giá **chưa thuế** GTGT, thuế ghi riêng. Kế toán chưa xác nhận.
  - **QĐ-06** (chủ chốt 24/12/2026): chuyển kho mà nhận thiếu thì nhận theo phiếu, rồi kiểm kê phần thiếu ở nơi nhận.
  - **QĐ-07** (chủ chốt 24/12/2026): quản lý đặt mức tồn tối thiểu cho cửa hàng của mình.
  - **QĐ-08** (chủ chốt 24/12/2026): người tư vấn bán và người thu tiền có thể khác nhau; mặc định là người lập đơn.
  - **QĐ-09** (chủ chốt 24/12/2026): không cho bán tại quầy khi tồn về âm, giống đơn trực tuyến.
  - **QĐ-11** (chủ chốt 24/12/2026): hủy đơn đã thu tiền thì quản lý nhập PIN tại máy, chỉ khi ca còn mở; ca đã đóng thì dùng trả hàng.
  - **QĐ-12** (chủ chốt 24/12/2026): trả trong 7 ngày, tại cửa hàng đã bán, hoàn tiền từ ca đang mở.
  - **QĐ-18** (chủ chốt 24/12/2026): tạm giữ mốc hạng 5, 20, 50 triệu; xem lại sau ba tháng.
  - **QĐ-20** (chủ chốt 24/12/2026): khách chọn tỉnh, phường và bấm "dùng vị trí của tôi".
  - **QĐ-21** (chủ chốt 24/12/2026): đơn QR trực tuyến hết hạn sau 15 phút, không giữ hàng; đã trả mà hủy thì hoàn tay, có người duyệt.
  - **QĐ-22** (chủ chốt 24/12/2026): theo gợi ý của mọi câu ở mục 11.4 trong `nghiep-vu.md`.

## 2. Thứ tự thẻ

| Mã thẻ | Tên | Đợt | Con phụ trách | Thẻ phải xong trước | Quyết định đang chặn |
|---|---|---|---|---|---|
| NM-01 | Lưu phiên bản phần đã làm | 0 | Phiên điều phối (trên `main`) | – | – |
| NM-02 | Lưu trữ 10 hồ sơ đã xong | 0 | Con 3 | NM-01 | – |
| NM-03 | Kiểm tra tự động chạy được | 0 | Con 3 | NM-01 | – |
| NM-04 | Sửa tài liệu lệch với mã | 0 | Con 3 | NM-01† | – |
| NM-05 | Dọn việc tồn đọng của giai đoạn 1 | 0 | Con 1 | NM-01† | – |
| NM-06 | Một chỗ ghi kho dùng chung | 1 | Con 2 | – | – |
| NM-07 | Quy tắc duyệt dùng chung | 1 | Con 2 | – | – |
| KHO-01 | Nhà cung cấp | 1 | Con 1 | – | – |
| KHO-02 | Phiếu nhập hàng | 1 | Con 2 → Con 1 | NM-06, KHO-01 | – |
| KHO-03 | Duyệt phiếu vượt hạn mức | 1 | Con 2 → Con 1 | NM-07, KHO-02 | – |
| KHO-04 | Công nợ và phiếu chi | 1 | Con 2 → Con 1 | KHO-02 | – |
| KHO-05 | Quyền kho cho vai trò mẫu | 1 | Con 2 | KHO-02, KHO-03†, KHO-04† | – |
| KHO-06 | Phiếu chuyển kho | 2 | Con 2 → Con 1 | NM-06, NM-07 | – |
| KHO-07 | Danh sách chờ duyệt | 2 | Con 2 → Con 1 | KHO-03, KHO-06 | – |
| KHO-08 | Xem sổ kho và đối soát | 2 | Con 2 → Con 1 | NM-06 | – |
| KHO-09 | Cửa hàng chọn sản phẩm | 2 | Con 2 → Con 1 | NM-06† | – |
| KHO-10 | Mức tồn tối thiểu | 2 | Con 2 → Con 3 | KHO-09 | – |
| BC-11 | Bảng tổng quan cho 3 vai trò ‡ | 2 | Con 2 → Con 1 | – | – |
| KHO-11 | Phiếu kiểm kê | 3 | Con 2 → Con 1 | NM-06, NM-07 | – |
| KHO-12 | Nhắc kiểm kê | 3 | Con 1 | KHO-11 | – |
| KHO-13 | Tra cứu "còn hàng ở đâu" | 3 | Con 2 → Con 1 | – | – |
| KHO-14 | Nhập sản phẩm và tồn từ tệp | 3 | Con 2 → Con 1 | NM-06† | QĐ-02 |
| KHO-15 | In tem mã vạch | 3 | Con 1 | – | – |
| QUAY-01 | Mở ca và đóng ca | 4 | Con 2 → Con 1 | – | – |
| QUAY-02 | Màn hình bán | 4 | Con 2 | – | – |
| QUAY-03 | Hoàn thành đơn tiền mặt | 4 | Con 2 → Con 1 | NM-06, QUAY-01, QUAY-02 | – |
| QUAY-04 | Quyền bán tại quầy | 4 | Con 2 | QUAY-03 | – |
| QUAY-05 | In hóa đơn và mở két | 5 | Con 1 | QUAY-03 | QĐ-10 |
| QUAY-06 | Mã PIN duyệt tại máy | 5 | Con 2 → Con 1 | NM-07 | – |
| QUAY-07 | Giảm giá trên đơn | 5 | Con 2 → Con 1 | QUAY-06, QUAY-03† | – |
| QUAY-08 | Hủy đơn đã thu tiền | 5 | Con 2 → Con 1 | QUAY-06, QUAY-03† | – |
| QUAY-09 | Trả bằng nhiều cách | 5 | Con 2 → Con 1 | QUAY-03 | – |
| QUAY-10 | Đổi trả hàng | 6 | Con 2 → Con 1 | QUAY-03, QUAY-07† | – |
| QUAY-11 | Tra cứu hóa đơn và bảo hành | 6 | Con 2 → Con 3 | – | – |
| QUAY-12 | Đếm két và xác nhận ca | 6 | Con 2 → Con 1 | QUAY-01, QUAY-08†, QUAY-10† | – |
| QUAY-13 | Tiền thu hộ vào ca | 6 | Con 2 → Con 1 | QUAY-12 | – |
| QUAY-14 | Số liệu quầy trong báo cáo | 6 | Con 2 | QUAY-10 | – |
| QUAY-15 | Mã QR theo đơn | 7 | Con 2 → Con 1 | QUAY-09 | QĐ-13 |
| QUAY-16 | Nhận báo tiền tự động | 7 | Con 2 → Con 1 | QUAY-15 | gián tiếp: QĐ-13 |
| HD-01 | Kết nối nhà cung cấp hóa đơn | 7 | Con 2 | – | QĐ-14 |
| HD-02 | Phát hành khi hoàn thành đơn | 7 | Con 2 → Con 1 | HD-01, QUAY-03 | QĐ-01, QĐ-02; gián tiếp: QĐ-14 |
| HD-03 | Điều chỉnh khi trả hàng hoặc hủy | 7 | Con 2 | HD-02, QUAY-10, QUAY-08† | gián tiếp: QĐ-01, QĐ-02, QĐ-14 |
| VH-01 | Dựng máy chủ thật | 8 | Con 2 | – | QĐ-17 |
| VH-02 | Sao lưu ra ngoài và thử khôi phục | 8 | Con 2 | VH-01 | QĐ-17 |
| VH-03 | Nạp dữ liệu công ty | 8 | Con 1 | VH-01 | QĐ-16; gián tiếp: QĐ-17 |
| VH-04 | Báo lỗi và theo dõi | 8 | Con 3 | VH-01 | gián tiếp: QĐ-17 |
| VH-05 | Rà soát bảo mật | 8 | Con 2 | QUAY-16† | gián tiếp: QĐ-13 |
| WEB-11 | Tải dần và bộ nhớ đệm trang khách ‡ | 8 | Con 3 | – | – |
| VH-06 | Thử với dữ liệu lớn | 8 | Con 2 | WEB-11† | – |
| VH-07 | Hướng dẫn và tập huấn | 8 | Con 1 | VH-03 | QĐ-15; gián tiếp: QĐ-16, QĐ-17 |
| WEB-01 | Công tắc đặt hàng trực tuyến | 8 | Con 3 | – | – |
| KH-01 | Màn hình khách hàng | 9 | Con 2 → Con 3 | – | – |
| KH-02 | Tích điểm | 9 | Con 2 | QUAY-03 | – |
| KH-03 | Đổi điểm tại quầy | 9 | Con 2 → Con 1 | KH-02 | – |
| KH-04 | Hạng thành viên | 9 | Con 1 → Con 3 | KH-02 | – |
| KH-05 | Trừ điểm khi trả hàng | 9 | Con 2 | KH-02, QUAY-10 | – |
| VH-08 | Sửa lỗi từ cửa hàng chạy thật | 9 | Con 2 | VH-07 | gián tiếp: QĐ-15, QĐ-16, QĐ-17 |
| ND-01 | Soạn bài viết và trang tĩnh | 10 | Con 2 → Con 1 | – | – |
| ND-02 | Chuyên mục tin tức | 10 | Con 1 | ND-01 | – |
| ND-03 | Tin tức trên trang web | 10 | Con 2 → Con 3 | ND-02 | – |
| ND-04 | Trang chính sách trên trang web | 10 | Con 3 | ND-01 | – |
| ND-05 | Tìm thấy trên công cụ tìm kiếm | 10 | Con 3 | ND-03 | – |
| WEB-02 | Thông báo trang web với cơ quan quản lý | 10 | Con 3 | ND-04 | – |
| WEB-03 | Trả bằng QR trên trang web | 11 | Con 2 → Con 1 → Con 3 | QUAY-16 | QĐ-13 |
| WEB-04 | Chuyển đơn sang cửa hàng khác | 11 | Con 2 → Con 3 | – | – |
| WEB-05 | Khách tự hủy đơn | 11 | Con 3 | NM-06† | – |
| WEB-06 | Báo qua thư | 11 | Con 2 | VH-01 | gián tiếp: QĐ-17 |
| WEB-07 | Tin nhắn thật | 11 | Con 2 | – | QĐ-19 |
| WEB-08 | Vị trí giao hàng thật | 11 | Con 2 → Con 3 | – | – |
| BC-01 | Doanh số theo người bán | 12 | Con 2 → Con 1 | QUAY-14 | – |
| BC-02 | Chỉ tiêu tháng | 12 | Con 2 → Con 1 | BC-01 | – |
| BC-03 | Đổi người bán sau khi hoàn thành | 12 | Con 1 | BC-01 | – |
| BC-04 | Biểu đồ theo ngày và so kỳ trước | 12 | Con 2 → Con 1 | – | – |
| BC-05 | Ô "chờ duyệt" trên bảng tổng quan | 12 | Con 1 | KHO-07 | – |
| BC-06 | Lãi gộp đã tách thuế | 12 | Con 2 | – | – |
| VH-09 | Nhân rộng cửa hàng | 12 | Con 2 | VH-07 | gián tiếp: QĐ-15, QĐ-16, QĐ-17 |
| BC-07 | Quy tắc hoa hồng | 13 | Con 2 → Con 1 | BC-01 | – |
| BC-08 | Tính hoa hồng | 13 | Con 2 | BC-07, QUAY-10 | – |
| BC-09 | Xuất bảng cho kế toán | 13 | Con 1 | BC-08 | – |
| BC-10 | Nhân viên xem hoa hồng tạm tính | 13 | Con 1 | BC-08 | – |
| ND-06 | Gửi và duyệt đánh giá sản phẩm | 13 | Con 2 → Con 1 → Con 3 | – | – |
| ND-07 | Bình luận dưới tin tức | 13 | Con 1 → Con 3 | ND-03, ND-06 | – |

**NM-01 không giao cho con nào.** Mã đã được lưu và đẩy lên `main` ngày 23/12/2026 (`4b9f05c`), nên các thẻ chờ NM-01 bắt đầu được sau khi con đó cập nhật nhánh từ `main`. Chủ còn nghiệm thu thẻ trên Trello.

## 3. Thẻ cần nhiều con

Số là thứ tự mục trong danh sách "Việc con" của thẻ trên Trello. Mục ghi cả "(máy chủ)" và "(giao diện)" là mục chia đôi, con làm sau mới đánh dấu. Con làm trước ghi hợp đồng vào [api-contract.md](api-contract.md) trước khi giao phần của mình. Con cuối cùng hoàn tất thẻ và kiểm mọi mục "Nghiệm thu".

| Mã thẻ | Làm trước | Làm tiếp và hoàn tất | Ghi chú |
|---|---|---|---|
| KHO-02 | Con 2: 1 (máy chủ), 2, 4, 5, 6 | Con 1: 1 (giao diện), 3 |  |
| KHO-03 | Con 2: 1, 2, 4 | Con 1: 3 |  |
| KHO-04 | Con 2: 1, 5 | Con 1: 2, 3, 4 |  |
| KHO-06 | Con 2: 1, 3, 4, 5 (máy chủ), 6 | Con 1: 2, 5 (giao diện) |  |
| KHO-07 | Con 2: 1, 4 | Con 1: 2, 3 |  |
| KHO-08 | Con 2: 3 (máy chủ), 4 | Con 1: 1, 2, 3 (giao diện) |  |
| KHO-09 | Con 2: 2, 3, 4 | Con 1: 1 |  |
| KHO-10 | Con 2: 1 (máy chủ), 2 | Con 3: 1 (giao diện), 3 | Chuyển từ con 1 sang con 3 ngày 24/12/2026 vì con 3 rảnh |
| BC-11 | Con 2: 1, 2 | Con 1: 3, 4 | Số mục theo phần 4 |
| KHO-11 | Con 2: 1, 4, 5 | Con 1: 2, 3 |  |
| KHO-13 | Con 2: 2, 3, 4 | Con 1: 1 |  |
| KHO-14 | Con 2: 1, 2, 4 | Con 1: 3, 5 | Con 2 chốt mẫu tệp trước, con 1 làm bước xem trước |
| QUAY-01 | Con 2: 1 (máy chủ), 2, 3 (máy chủ), 4, 5 | Con 1: 1 (giao diện), 3 (giao diện) | Con 1 làm màn hình mở ca, đóng ca |
| QUAY-02 | Con 2: 4 | Con 2: 1, 2, 3, 5 | Chủ chuyển phần màn hình từ con 1 sang con 2 ngày 24/12/2026, làm sau ND-06 |
| QUAY-03 | Con 2: 1, 2, 3 (máy chủ), 4, 5, 6 | Con 1: 3 (giao diện) | Con 1 nối nút thanh toán vào màn hình bán, thêm ô sê-ri và số điện thoại |
| QUAY-06 | Con 2: 1 (máy chủ), 3, 4 | Con 1: 1 (giao diện), 2 |  |
| QUAY-07 | Con 2: 1 (máy chủ), 2 (máy chủ), 3, 4 | Con 1: 1 (giao diện), 2 (giao diện) |  |
| QUAY-08 | Con 2: 2, 3, 4 | Con 1: 1 |  |
| QUAY-09 | Con 2: 2, 3, 4 | Con 1: 1 |  |
| QUAY-10 | Con 2: 2 (máy chủ), 3, 4, 5 (máy chủ), 6 | Con 1: 1, 2 (giao diện), 5 (giao diện) |  |
| QUAY-11 | Con 2: 1 (máy chủ), 2 (máy chủ), 4 | Con 3: 1 (giao diện), 2 (giao diện), 3 | Chuyển từ con 1 sang con 3 ngày 24/12/2026 vì con 3 rảnh |
| QUAY-12 | Con 2: 1, 4 | Con 1: 2, 3 |  |
| QUAY-13 | Con 2: 1, 3 (máy chủ), 4 | Con 1: 2, 3 (giao diện) |  |
| QUAY-15 | Con 2: 1, 2, 4 | Con 1: 3 | Mục 1 cần chủ đăng ký tài khoản thử |
| QUAY-16 | Con 2: 1, 2, 3, 5 (máy chủ), 6 | Con 1: 4, 5 (giao diện) |  |
| HD-02 | Con 2: 1, 2, 3, 6 | Con 1: 4, 5 |  |
| KH-01 | Con 2: 1, 4 | Con 3: 2, 3 | Chuyển từ con 1 sang con 3 ngày 24/12/2026 vì con 3 rảnh |
| KH-03 | Con 2: 2 (máy chủ), 3, 4 | Con 1: 1, 2 (giao diện) |  |
| KH-04 | Con 1: 1, 2, 3 (giao diện), 4 | Con 3: 3 (giao diện) | Con 1 hiện hạng ở quầy, con 3 hiện ở trang tài khoản khách |
| ND-01 | Con 2: 1, 3 (máy chủ), 5, 6 | Con 1: 2, 3 (giao diện), 4 |  |
| ND-03 | Con 2: 4 | Con 3: 1, 2, 3, 5 | Con 2 kèm truy vấn "bài đang hiện" để con 3 dùng |
| WEB-03 | Con 2: 1 (máy chủ), 2, 3, 4 (máy chủ), 5 | Con 1: 4 (giao diện); Con 3: 1 (giao diện) | Con 1 làm màn hình duyệt hoàn tiền, con 3 làm bước trả QR |
| WEB-04 | Con 2: 1 (máy chủ), 2, 3, 4 | Con 3: 1 (giao diện) | Con 3 làm hộp chọn cửa hàng và nút chuyển; chuyển từ con 1 ngày 24/12/2026 vì con 3 rảnh |
| WEB-08 | Con 2: 2, 3 | Con 3: 1, 4 |  |
| BC-01 | Con 2: 1, 4 | Con 1: 2, 3 |  |
| BC-02 | Con 2: 1, 5 | Con 1: 2, 3, 4 |  |
| BC-04 | Con 2: 1 (máy chủ), 2 (máy chủ), 3 | Con 1: 1 (giao diện), 2 (giao diện) |  |
| BC-07 | Con 2: 1, 3, 4 | Con 1: 2 |  |
| ND-06 | Con 2: 1 (máy chủ), 3, 4 | Con 1: 2; Con 3: 1 (giao diện) | Con 1 làm màn hình duyệt và trả lời, con 3 làm biểu mẫu gửi |
| ND-07 | Con 1: 1 (giao diện) | Con 3: 1 (giao diện), 2, 3 | Con 1 nối vào màn hình duyệt của ND-06, con 3 làm biểu mẫu gửi và phần hiện bình luận |

## 4. Thẻ thêm sau kế hoạch ban đầu

BC-11 và WEB-11 được chủ duyệt ngày 23/12/2026. Hai thẻ đã được tạo trên Trello ngày 24/12/2026 với nội dung dưới đây: [BC-11](https://trello.com/c/KrVw4oDT), [WEB-11](https://trello.com/c/A5jEfuDc). VH-10 chưa có thẻ.

### BC-11 · Bảng tổng quan cho 3 vai trò (5) · Đợt 2 · Con 2 → Con 1

**Hiện có:** một bảng tổng quan chung, lọc theo phạm vi. Chủ, Quản lý và Kế toán xem được; Thu ngân và Thủ kho mở trang đầu thì trống.

- Việc con:
  1. Con 2 làm số liệu cho từng vai trò, chặn theo quyền và phạm vi. Chọn bảng theo quyền của phân công đang dùng, không theo tên vai trò, vì chủ tự tạo được vai trò mới.
  2. Con 2 viết kiểm thử không xem được số của vai trò khác.
  3. Con 1 làm bố cục cho từng vai trò.
  4. Con 1 thử ở 375 điểm ảnh.
- **Ba vai trò** (chủ chốt 23/12/2026): chủ, quản lý, nhân viên. Nhân viên gồm thu ngân và thủ kho. Kế toán giữ nguyên bảng hiện tại.
- Nội dung từng bảng dưới đây là gợi ý, chủ chốt khi con 2 báo kế hoạch ở bước c:

  | Vai trò | Thấy gì |
  |---|---|
  | Chủ | Toàn công ty: doanh thu, lãi gộp, so sánh giữa các chuỗi, việc đang tồn đọng |
  | Quản lý | Trong phạm vi mình: doanh thu, lãi gộp, đơn chờ xử lý, hàng hết và sắp hết |
  | Thu ngân | Tại nơi đang làm: đơn trực tuyến chờ xác nhận và đang giao |
  | Thủ kho | Tại nơi đang làm: hàng hết và sắp hết, chỉ có số lượng |

- Nghiệm thu: tài khoản mẫu của chủ, quản lý và nhân viên thấy ba bảng khác nhau; kế toán thấy đúng bảng như hiện nay; thu ngân và thủ kho không thấy doanh thu, lãi gộp hay giá vốn; doanh thu trùng với "Xếp hạng cửa hàng".
- Khi làm xong, sửa mục 10 của `nghiep-vu.md`, vì mục này đang ghi chủ, quản lý và kế toán xem cùng một màn hình.
- Không gồm biểu đồ theo ngày (BC-04) và ô chờ duyệt (BC-05).

### WEB-11 · Tải dần và bộ nhớ đệm trang khách (5) · Đợt 8 · Con 3

**Con 3 làm trọn thẻ** (chủ chốt 24/12/2026), gồm cả phần máy chủ, để không phải chờ con 2.

**Hiện có:** nút "Xem thêm" hiện từng 12 sản phẩm, nhưng mỗi lần bấm máy chủ vẫn nạp toàn bộ sản phẩm rồi mới lọc (`DanhMucWeb::doc()`). Chỉ số "Đã bán" có bộ nhớ đệm, 10 phút.

- Việc con:
  1. Lọc, sắp xếp và phân trang ngay trong truy vấn.
  2. Thêm bộ nhớ đệm cho danh mục, tự xóa khi sản phẩm, giá hoặc tồn đổi.
  3. Viết kiểm thử giá và còn hàng luôn đúng sau khi đổi.
  4. Tự tải thêm khi cuộn, có khung chờ, vẫn giữ nút "Xem thêm".
  5. Thử ở 375 điểm ảnh với mạng chậm.
- Nghiệm thu: 1.000 sản phẩm mở dưới 2 giây; đổi giá trong `/admin` thì trang khách hiện giá mới ngay.
- Mục 1 thay cho mục 3 của VH-06 (chuyển phần lọc sang cơ sở dữ liệu). VH-06 làm sau thẻ này và chỉ còn đo.

### VH-10 · Chạy được sau bộ cân bằng tải (5) · để sau

Chủ quyết định ngày 23/12/2026: chờ kết quả đo của VH-06 rồi mới xét. Với 10–50 cửa hàng, một máy chủ có thể đã đủ.

**Còn thiếu để chạy nhiều máy chủ:** ảnh nằm trên ổ của từng máy, chưa khai báo máy chủ trung gian tin cậy, lịch chạy tự động chưa chặn chạy trùng. Phiên đăng nhập, bộ nhớ đệm và hàng đợi đã để ở Redis trong cấu hình mẫu.
