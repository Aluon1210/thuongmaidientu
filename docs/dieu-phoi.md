# Điều phối

Việc phải làm, người làm, thứ tự và trạng thái: chỉ xem [bảng Trello](https://trello.com/b/8NucHDJC) (nhãn CON 1, 2, 3; thẻ "Đọc trước" có thứ tự). Tệp này chỉ giữ cách điều phối. Bản dài trước 25/12/2026 xem trong lịch sử kho mã.

| Con | Nhánh | Thư mục | Mô-đun trong `app/Modules` |
|---|---|---|---|
| CON 1 | `admin-dashboards` | `khoinghiep-con1` | `Nen`, `XacThuc`, `SanPham`, `Kho`, `BaoCao` |
| CON 2 | `backend-security-scaling` | `khoinghiep-con2` | `BanTaiQuay`, `DonTrucTuyen`, `ThanhToan` |
| CON 3 | `storefront-progressive-loading` | `khoinghiep-con3` | `KhachHang`, `NoiDung`, phần khách mua của `DonTrucTuyen` |

**Dời mã:** từ 25/12/2026 mỗi con tự dời tệp cũ của mô-đun mình giữ vào `app/Modules`, lưu phiên bản riêng, không đổi hành vi, rồi mới làm thẻ. `Kho`, `SanPham`, `Nen` dời khi tới thẻ của chúng; `XacThuc` dời cùng `Nen`. `ThanhToan` tách ở đầu thẻ QUAY-03, lúc đó bỏ `thanh_toan` và UC-503 khỏi README của `DonTrucTuyen`.

**Con báo xong thì:** xem thay đổi, đối chiếu thẻ, gộp `--no-ff`, chạy bộ kiểm tra và `npm run build`, đẩy `main` (chủ cho phép 24/12), xem kiểm tra tự động, rồi giao thẻ kế. Kiểm tra tự động hỏng thì sửa hoặc quay lui trước, chưa giao thẻ mới. Chỉ phiên điều phối đẩy, chỉ nhánh `main`, không ép ghi đè, không triển khai lên máy chủ. Kho trên mạng công khai: quét thông tin riêng trước mỗi lần đẩy.

**Trello khi giao:** kéo sang Đang làm, bình luận mục đang làm, giờ nhận, nhánh. Khi gộp: đánh dấu mục có bằng chứng, bình luận mã phiên bản, đủ mọi mục thì kéo sang Chờ nghiệm thu. Chỉ chủ kéo sang Increment.

**Dặn kèm khi giao:** đưa nhánh lên `main` mới nhất; gộp `main` lần nữa trước khi chạy `composer ci:check`; đọc `ke-hoach-agile-scrum.md` mục 1, mục 3; mở đầu báo cáo bằng "Mục tiêu đợt: … · Thẻ này góp: …"; không viết thêm tệp `.md`. Thẻ chạm tiền, tồn, điểm hoặc quyền phải có con khác rà trước khi gộp. PHP đúng bản: `~/.config/herd/bin/php85`.

**Lời duyệt:** CON 2 nhận thẻ là làm luôn (chủ: "TỰ ĐỘNG LÀM CHO TÔI"), CON 3 cũng vậy (chủ: "làm tiếp các đầu việc khác trong Agile + Trello"). CON 1 cũng vậy từ 25/12 (chủ: "thực hiện code các module theo kiến trúc architechture openspec được trello phân công công việc cho tôi"). Chủ nhắn phiên điều phối 24/12: "con nào xong thì tự động giao thêm việc hoặc tạo phiên làm viẹc mới mà không cần tôi duyệt". Hai phiên không dùng chung một thư mục.

## Chờ chủ quyết

Hiện không còn mục nào: bốn câu hỏi đã được phiên điều phối quyết thay ngày 28/12/2026 (xem `lich-su-duyet-thay.md`).

## Lỗi nhỏ đã thấy, chưa có thẻ

- Dữ liệu thử còn trong `khoinghiep`: bài nháp #1, "Ảnh thử ND-01", hai chuyên mục "Thử ND-02"; của VH-07 ở cửa hàng A01: một ca đã đóng chờ quản lý xác nhận, đơn DH000015 và đơn trả DH000016, hóa đơn giả lập GL000001.
- Kiểm kê: hàng đã nằm trên kệ lúc đếm, sau khi duyệt xong mới lập phiếu nhập thì vẫn cộng hai lần; phần mềm không biết được, phải dặn thủ kho.
- Dữ liệu thử của VH-07 (lần 2): nhà cung cấp "Nhà cung cấp THỬ VH-07" (đã tắt), phiếu nhập #5, phiếu chuyển #5, kiểm kê #13 (đều đã hủy). A01 còn một ca 24/12 "Chưa đếm" chờ xác nhận, có từ trước.
- Dữ liệu thử kiểm kê (28/12, A01): sản phẩm #58 "Hàng THỬ kiểm kê (bỏ qua)", biến thể #210 `THU-KK-01`, nhà cung cấp "NCC THỬ kiểm kê", phiếu nhập #6 (hủy), #7 (hoàn thành, tồn 1), kiểm kê #14 (hủy).
- Dữ liệu thử ND-08: bài nháp #16 "THỬ ND-08 bài soạn thử" (đường dẫn `thu-nd-08-doi-duong-dan`, địa chỉ cũ `thu-nd-08-bai-soan-thu`).
- `config/activitylog.php` giữ nhật ký 365 ngày nhưng chưa có lịch chạy lệnh dọn. Thẻ VH-13.
- Phông chữ tải từ `fonts.bunny.net` (dịch vụ ngoài nhận địa chỉ mạng của khách). Thẻ VH-14.
- Quản lý cửa hàng không lưu được chính cửa hàng mình ở màn Đơn vị: ô "Thuộc đơn vị" báo không hợp lệ vì đơn vị cha ngoài phạm vi của họ. Thẻ NM-12.
- Trang chính sách giao hàng (bài nháp trên cơ sở dữ liệu) còn ghi "100 km", không tự đổi theo Cài đặt. Thẻ ND-09.
- Trả hàng đơn web: đơn trả khi nhận hoàn được từ két dù người giao chưa nộp tiền thu hộ vào ca. Thẻ QUAY-18.
- Bài "Chính sách đổi trả" (nháp trên cơ sở dữ liệu) chưa có đoạn trả hàng đơn web; đoạn mới nằm trong lệnh `noi-dung:tao-trang-chinh-sach`, chủ dán vào bài.
- "Hủy khoản" hoàn tiền mặt chờ duyệt không bắt nhập lý do, dù hàng đã vào kho mà khách không được hoàn. Thẻ QUAY-18.
- Hồ sơ `tra-hang-don-truc-tuyen` (2.3, 375px) và `quen-dong-ca` (3.2, 768/1024px) còn bước đi lại trên trình duyệt với cơ sở dữ liệu tạm, nên chưa lưu trữ. Thẻ NM-14.
- Dòng gợi ý dưới ô "Thuộc đơn vị" vẫn ghi "trong phạm vi của bạn" khi ô đã khóa (thấy ở NM-12). Thẻ NM-13.
- Phông Instrument Sans ở trang bảng điều khiển không có bộ chữ tiếng Việt, chữ có dấu dùng phông dự phòng (thấy ở VH-14). Thẻ VH-15.
