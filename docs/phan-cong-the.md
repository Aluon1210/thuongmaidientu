# Phân công theo module

**Lập ngày:** 23/12/2026 · **Đổi sang chia theo module:** 25/12/2026 (chủ đồng ý). Bản cũ chia theo lớp máy chủ và giao diện xem trong lịch sử kho mã.
**Nguồn:** [bảng Trello](https://trello.com/b/8NucHDJC) và [phiếu việc](phieu-viec.md). Tệp này chỉ giữ người làm và thứ tự; phải làm gì thì xem phiếu. Cách làm một thẻ: mục "Quy trình một thẻ" trong [CLAUDE.md](../CLAUDE.md).

**Quy tắc:** mỗi người giữ trọn module của mình, làm cả máy chủ, giao diện và kiểm thử. Thẻ đã xong mà chủ trả lại thì người đang giữ module sửa, dù trước đây ai làm.

| Con | Việc còn lại | Nhánh | Thư mục | Địa chỉ chạy thử |
|---|---|---|---|---|
| **Con 1** | 13 thẻ, 42 điểm | `admin-dashboards` | `C:\xampp\htdocs\khoinghiep-con1` | `http://khoinghiep-con1.test` |
| **Con 2** | 14 thẻ, 47 điểm | `backend-security-scaling` | `C:\xampp\htdocs\khoinghiep-con2` | `http://khoinghiep-con2.test` |
| **Con 3** | 11 thẻ, 31 điểm | `storefront-progressive-loading` | `C:\xampp\htdocs\khoinghiep-con3` | `http://khoinghiep-con3.test` |
| **Chưa có người** | 11 thẻ, 35 điểm | – | – | – |

Tên nhánh giữ như cũ để khỏi dựng lại thư mục, không còn nói lên phần việc.

**Ba con dùng chung cơ sở dữ liệu `khoinghiep`** (chủ chốt 23/12/2026), chung cả với thư mục gốc:

- Thêm bảng mới thì chạy `php artisan migrate` như thường.
- **Không tự chạy `migrate:fresh`, `migrate:refresh`, `migrate:rollback` hay `db:wipe`**, vì sẽ xóa dữ liệu của cả ba con. Khi phải sửa một tệp tạo bảng đã chạy, dừng và báo chủ để chọn lúc dựng lại.
- Kiểm thử tự động dùng SQLite trong bộ nhớ, không đụng cơ sở dữ liệu chung.
- Ảnh tải lên nằm trong thư mục của con đã tải, nên con khác thấy bản ghi mà không thấy ảnh.

## 1. Ai giữ module nào

Cột cuối là thư mục trong [`app/Modules`](../app/Modules/README.md). Mô-đun chưa dời thì mã còn ở chỗ cũ, README của mô-đun ghi rõ tệp nào.

| Người giữ | Module trên Trello | Mô-đun trong mã |
|---|---|---|
| **Con 1** | ADMIN · Dashboard | `BaoCao` |
| **Con 1** | ADMIN · Hàng hóa | `SanPham`, `Kho` |
| **Con 1** | ADMIN · Kho | `Kho` |
| **Con 1** | ADMIN · Nhân viên và hệ thống | `Nen`, `HoaDonVanHanh` |
| **Con 1** | ADMIN · Doanh số và hoa hồng | `BaoCao` |
| **Con 1** | CHUNG · Nền móng mã nguồn | `Nen` |
| **Con 2** | ADMIN · Bán tại quầy | `BanTaiQuay` |
| **Con 2** | ADMIN · Đơn hàng | `DonTrucTuyen` |
| **Con 2** | CHUNG · Thanh toán QR | `BanTaiQuay` |
| **Con 3** | ADMIN · Khách hàng và điểm | `KhachHang` |
| **Con 3** | ADMIN · Bài viết và bình luận | `NoiDung` |
| **Con 3** | WEB · Mua hàng | `DonTrucTuyen` |
| **Con 3** | WEB · Tài khoản khách | `KhachHang`, `DonTrucTuyen` |
| **Con 3** | WEB · Tin tức và chính sách | `NoiDung` |
| **Chưa có người** | CHUNG · Hóa đơn điện tử | `HoaDonVanHanh` |
| **Chưa có người** | CHUNG · Máy chủ và vận hành | `HoaDonVanHanh` |

**Hai người cùng chạm một mô-đun trong mã thì chia như sau:**

- `DonTrucTuyen`: Con 2 giữ phần xử lý đơn ở trang quản trị (`XuLyDonHang`, `DonHangResource`). Con 3 giữ phần khách mua (`DatHang`, `GioHang`, `DanhMucWeb`, giao diện trang web).
- `Kho`, `SanPham`, `BaoCao`, `Nen`: một mình Con 1. `BanTaiQuay`: một mình Con 2. `KhachHang`, `NoiDung`: một mình Con 3.

## 2. Thứ tự thẻ

Lấy thẻ trên cùng của mình chưa làm và không còn gì ở hai cột "Chờ". Thẻ phải chờ thì bỏ qua, làm thẻ kế. Ô ghi "chỉ…" hoặc "gửi thật" nghĩa là viết mã ngay được, chỉ phần đó phải chờ. "Chờ thẻ" tính là xong khi mã đã vào `main`. Số trong ngoặc là điểm công.

**Bắt đầu cùng lúc được ngay:** Con 1 làm BC-05, Con 2 làm NM-08, Con 3 làm ND-06.

**Dời mã vào `app/Modules`:** mỗi con tự dời mô-đun mình giữ, xem [dieu-phoi.md](dieu-phoi.md).

### Con 1

| Thứ tự | Mã | Việc | Module | Chờ thẻ | Chờ chủ |
|--:|---|---|---|---|---|
| 1 | BC-05 | Thêm ô "Chờ duyệt" vào bảng tổng quan (1) | ADMIN · Dashboard | – | – |
| 2 | BC-06 | Tách thuế khỏi lãi gộp (2) | ADMIN · Dashboard | – | – |
| 3 | BC-04 | Vẽ doanh thu theo ngày và so với kỳ trước (3) | ADMIN · Dashboard | BC-06 | – |
| 4 | NM-09 | Tách hàm dùng chung và chặn lẫn ranh giới (2) | CHUNG · Nền móng mã nguồn | Không ai mở nhánh, không đang dời mô-đun | – |
| 5 | KHO-14 | Nhập sản phẩm và tồn đầu kỳ từ tệp (5) | ADMIN · Hàng hóa | – | QĐ-02 |
| 6 | QUAY-14 | Kiểm số liệu quầy trong báo cáo (2) | ADMIN · Dashboard | QUAY-10 | – |
| 7 | BC-01 | Xem doanh số theo người bán (3) | ADMIN · Doanh số và hoa hồng | QUAY-14 | – |
| 8 | BC-02 | Đặt chỉ tiêu tháng và hiện phần trăm đạt (5) | ADMIN · Doanh số và hoa hồng | BC-01 | – |
| 9 | BC-07 | Đặt quy tắc hoa hồng (5) | ADMIN · Doanh số và hoa hồng | BC-01 | – |
| 10 | BC-08 | Tính hoa hồng khi đơn hoàn thành (5) | ADMIN · Doanh số và hoa hồng | BC-07, QUAY-10, KH-02 | – |
| 11 | BC-09 | Xuất bảng hoa hồng cho kế toán (2) | ADMIN · Doanh số và hoa hồng | BC-08 | – |
| 12 | BC-10 | Cho nhân viên xem hoa hồng tạm tính (2) | ADMIN · Doanh số và hoa hồng | BC-08 | – |
| 13 | VH-11 | Làm trang giám sát truy cập (5) | ADMIN · Nhân viên và hệ thống | – | Duyệt thiết kế `giam-sat-truy-cap` |

NM-09 chạm hơn 30 tệp. Chọn lúc cả ba nhánh vừa gộp xong, làm một mình rồi hai con kia cập nhật nhánh. Gặp được lúc đó thì làm ngay, không cần đợi đúng thứ tự.

### Con 2

| Thứ tự | Mã | Việc | Module | Chờ thẻ | Chờ chủ |
|--:|---|---|---|---|---|
| 1 | NM-08 | Tách phần đơn hàng dùng chung khỏi xử lý đơn trực tuyến (3) | ADMIN · Đơn hàng | Dời xong mô-đun `KhachHang` | – |
| 2 | QUAY-03 | Thu tiền mặt và lưu đơn tại quầy (5) | ADMIN · Bán tại quầy | NM-08 | – |
| 3 | QUAY-04 | Tách quyền bán tại quầy khỏi quyền xử lý đơn trực tuyến (2) | ADMIN · Bán tại quầy | QUAY-03 | – |
| 4 | QUAY-07 | Thêm giảm giá trên đơn (2) | ADMIN · Bán tại quầy | QUAY-03 | – |
| 5 | QUAY-08 | Cho hủy đơn đã thu tiền trong ca (3) | ADMIN · Bán tại quầy | QUAY-03, NM-08 | – |
| 6 | QUAY-09 | Cho trả một đơn bằng nhiều cách (3) | ADMIN · Bán tại quầy | QUAY-03 | – |
| 7 | QUAY-15 | Tự sinh mã QR chuyển khoản theo đơn (3) | CHUNG · Thanh toán QR | QUAY-09 | QĐ-13, chỉ để chạy thật |
| 8 | QUAY-16 | Tự viết phần xác nhận tiền đã về (5) | CHUNG · Thanh toán QR | QUAY-15 | QĐ-13, chỉ cho mức tự động |
| 9 | QUAY-05 | In hóa đơn từ trình duyệt và mở két (5) | ADMIN · Bán tại quầy | QUAY-03 | QĐ-10, chỉ cho bước 4, 5 |
| 10 | QUAY-10 | Làm đổi và trả hàng (5) | ADMIN · Bán tại quầy | QUAY-03, QUAY-07, NM-08 | – |
| 11 | QUAY-12 | Đếm két khi đóng ca và quản lý xác nhận (3) | ADMIN · Bán tại quầy | QUAY-08, QUAY-10 | – |
| 12 | QUAY-13 | Nhận tiền thu hộ chưa có ca vào ca (3) | ADMIN · Bán tại quầy | QUAY-12 | – |
| 13 | WEB-06 | Gửi thư báo tình trạng đơn (3) | ADMIN · Đơn hàng | Gửi thật: VH-01 | – |
| 14 | BC-03 | Cho quản lý đổi người bán của đơn đã xong (2) | ADMIN · Đơn hàng | BC-01 | – |

### Con 3

| Thứ tự | Mã | Việc | Module | Chờ thẻ | Chờ chủ |
|--:|---|---|---|---|---|
| 1 | ND-06 | Làm biểu mẫu gửi và màn hình duyệt đánh giá (5) | ADMIN · Bài viết và bình luận | – | – |
| 2 | ND-07 | Cho bình luận dưới tin tức (2) | ADMIN · Bài viết và bình luận | ND-06 | – |
| 3 | WEB-08 | Lấy vị trí giao hàng thật thay bốn khu vực cố định (3) | WEB · Mua hàng | – | – |
| 4 | WEB-07 | Tự viết xác minh số điện thoại, không mua dịch vụ tin nhắn (3) | WEB · Tài khoản khách | Dời xong mô-đun `KhachHang` | Không |
| 5 | KH-02 | Tích điểm khi đơn hoàn thành (3) | ADMIN · Khách hàng và điểm | QUAY-03 | – |
| 6 | KH-04 | Hiện hạng thành viên (2) | ADMIN · Khách hàng và điểm | KH-02 | – |
| 7 | KH-03 | Đổi điểm thành tiền tại quầy (3) | ADMIN · Khách hàng và điểm | KH-02 | – |
| 8 | KH-05 | Thu hồi điểm khi trả hàng hoặc hủy đơn (2) | ADMIN · Khách hàng và điểm | KH-02, KH-03, QUAY-08, QUAY-10 | – |
| 9 | WEB-03 | Cho trả bằng QR khi đặt hàng trên trang web (5) | WEB · Mua hàng | QUAY-16 | – |
| 10 | ND-04 | Đăng các trang chính sách (2) | WEB · Tin tức và chính sách | – | Nội dung sáu trang |
| 11 | WEB-02 | Gắn biểu tượng xác nhận của cơ quan quản lý (1) | WEB · Tin tức và chính sách | ND-04 | Hồ sơ và mã nhúng |

### Chưa có người

Chỉ giao khi chủ thêm người hoặc chỉ định con nào nhận.

| Thứ tự | Mã | Việc | Module | Chờ thẻ | Chờ chủ |
|--:|---|---|---|---|---|
| 1 | HD-01 | Viết lớp gửi hóa đơn (2) | CHUNG · Hóa đơn điện tử | – | QĐ-14, chỉ cho bước 2, 3 |
| 2 | HD-02 | Tự lập hóa đơn khi đơn hoàn thành (5) | CHUNG · Hóa đơn điện tử | HD-01 bước 1, QUAY-03, KH-02 | QĐ-01, QĐ-02 |
| 3 | HD-03 | Điều chỉnh hóa đơn khi trả hàng hoặc hủy (3) | CHUNG · Hóa đơn điện tử | HD-02, QUAY-08, QUAY-10 | Cách điều chỉnh của kế toán |
| 4 | VH-01 | Dựng máy chủ thật (5) | CHUNG · Máy chủ và vận hành | – | QĐ-17 |
| 5 | VH-02 | Sao lưu ra ngoài và khôi phục thử (3) | CHUNG · Máy chủ và vận hành | VH-01 | QĐ-17 |
| 6 | VH-03 | Nạp dữ liệu công ty (2) | CHUNG · Máy chủ và vận hành | VH-01 | QĐ-16 |
| 7 | VH-04 | Báo lỗi cho người trực (2) | CHUNG · Máy chủ và vận hành | VH-01 | – |
| 8 | VH-05 | Rà soát bảo mật trước khi chạy thật (3) | CHUNG · Máy chủ và vận hành | QUAY-16 | – |
| 9 | VH-07 | Viết hướng dẫn và tập huấn cửa hàng đầu (2) | CHUNG · Máy chủ và vận hành | VH-03 | QĐ-15 |
| 10 | VH-08 | Sửa lỗi từ cửa hàng chạy thật (5) | CHUNG · Máy chủ và vận hành | VH-07 | – |
| 11 | VH-09 | Mở cửa hàng thứ hai theo danh sách kiểm (3) | CHUNG · Máy chủ và vận hành | VH-07 | – |

ND-08 (soạn bài kiểu WordPress) không còn trong danh sách: mã đã vào `main` (`6ec43fa`), chờ chủ nghiệm thu.

## 3. Thẻ có phần của hai người

Người giữ thẻ làm phần chính, hoàn tất thẻ và kiểm mọi mục "Nghiệm thu". Người kia chỉ làm đúng phần ghi ở đây. Ai cung cấp hàm thì ghi hợp đồng vào [api-contract.md](api-contract.md) trước.

| Thẻ | Người giữ thẻ | Người kia làm |
|---|---|---|
| KH-02 Tích điểm | Con 3 | Con 2 rà dòng phát sự kiện "đơn đã xong" trong `BanTaiQuay` và `XuLyDonHang` |
| KH-03 Đổi điểm | Con 3: trừ điểm ở máy chủ | Con 2: ô "dùng điểm" ở hộp thu tiền |
| KH-04 Hạng | Con 3: cách tính hạng, trang tài khoản | Con 2: hiện hạng ở hộp thu tiền |
| KH-05 Thu hồi điểm | Con 3 | Con 2 rà chỗ gọi từ trả hàng và hủy đơn |
| WEB-03 QR trên trang web | Con 3 | Con 2 rà cách gọi phần QR và đối chiếu tiền |
| BC-03 Đổi người bán | Con 2 | Con 1 rà ảnh hưởng tới doanh số |
| HD-02 Tự lập hóa đơn | Chưa có người | Con 2: ô thông tin người mua ở hộp thu tiền, mã tra cứu trên hóa đơn giấy |

**Thẻ chạm tiền, tồn, điểm, quyền** phải có một con khác rà trước khi gộp, vì nay một người làm trọn cả thẻ.

## 4. Quyết định đã chốt

Việc còn chờ chủ xem [phiếu việc mục 4](phieu-viec.md#4-việc-của-chủ).

- **Đã chốt sau ngày lập bảng:** QĐ-03 (chủ chốt 23/12/2026): giá nhập ghi trên phiếu là giá **chưa thuế** GTGT, thuế ghi riêng. Kế toán chưa xác nhận.
  - **QĐ-06** (chủ chốt 24/12/2026): chuyển kho mà nhận thiếu thì nhận theo phiếu, rồi kiểm kê phần thiếu ở nơi nhận.
  - **QĐ-07** (chủ chốt 24/12/2026): quản lý đặt mức tồn tối thiểu cho cửa hàng của mình.
  - **QĐ-08** (chủ chốt 24/12/2026): người tư vấn bán và người thu tiền có thể khác nhau; mặc định là người lập đơn.
  - **QĐ-09** (chủ chốt 24/12/2026): không cho bán tại quầy khi tồn về âm, giống đơn trực tuyến.
  - **QĐ-11** (chủ chốt 24/12/2026): chỉ hủy đơn đã thu tiền khi ca còn mở; ca đã đóng thì dùng trả hàng. **Chủ đổi 25/12/2026:** bỏ mã PIN; giảm giá vượt ngưỡng và hủy đơn thì thu ngân làm luôn kèm lý do, quản lý được báo để xem lại. QUAY-06 bỏ. **Chủ đổi 28/12/2026:** giảm giá vượt ngưỡng phải được quản lý duyệt trước khi thu tiền (vẫn không PIN); hủy đơn giữ nguyên.
  - **QĐ-12** (chủ chốt 24/12/2026): trả trong 7 ngày, tại cửa hàng đã bán, hoàn tiền từ ca đang mở.
  - **QĐ-18** (chủ chốt 24/12/2026): tạm giữ mốc hạng 5, 20, 50 triệu; xem lại sau ba tháng.
  - **QĐ-20** (chủ chốt 24/12/2026): khách chọn tỉnh, phường và bấm "dùng vị trí của tôi".
  - **QĐ-21** (chủ chốt 24/12/2026): đơn QR trực tuyến hết hạn sau 15 phút, không giữ hàng; đã trả mà hủy thì hoàn tay, có người duyệt.
  - **QĐ-22** (chủ chốt 24/12/2026): theo gợi ý của mọi câu ở mục 11.4 trong `nghiep-vu.md`.

## 5. Để sau

### VH-10 · Chạy được sau bộ cân bằng tải (5) · để sau

Chủ quyết định ngày 23/12/2026: chờ kết quả đo của VH-06 rồi mới xét. Với 10–50 cửa hàng, một máy chủ có thể đã đủ.

**Còn thiếu để chạy nhiều máy chủ:** ảnh nằm trên ổ của từng máy, chưa khai báo máy chủ trung gian tin cậy, lịch chạy tự động chưa chặn chạy trùng. Phiên đăng nhập, bộ nhớ đệm và hàng đợi đã để ở Redis trong cấu hình mẫu.
