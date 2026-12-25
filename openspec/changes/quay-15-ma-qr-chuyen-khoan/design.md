# Thiết kế

## Context

Đơn tại quầy chỉ được tạo, và hoàn thành ngay, khi thu ngân bấm "Thu tiền" (`BanTaiQuay::hoanThanh`). Khách phải quét mã trước lúc đó, nên khi hiện mã **đơn chưa có mã đơn**.

Nguồn đã đọc:

- NAPAS, "Tài liệu quy định về định dạng mã VietQR trong dịch vụ chuyển nhanh NAPAS247", phiên bản 1.0, 09/2021 (`vietqr.net/portal-service/download/documents/QR_Format_T&C_v1.0_VN_092021.pdf`), mục 5.2 và 6.1.
- Mã ngân hàng: danh sách mã NAPAS do BNP Paribas công bố ngày 18/11/2026, đối chiếu với danh sách của `banklookup.net` ngày 06/08/2026.

## Goals / Non-Goals

- Mục tiêu: số tiền, tài khoản, nội dung đều do máy chủ quyết; không tạo đơn thừa.
- Không làm: xác nhận tiền đã về (QUAY-16).

## Decisions

### Chuỗi

| Mã trường | Giá trị |
|---|---|
| 00 | `01` |
| 01 | `12` (mã dùng một lần) |
| 38 | `A000000727`; mã ngân hàng và số tài khoản; `QRIBFTTA` (chuyển đến tài khoản) |
| 53, 54, 58 | `704`; số tiền; `VN` |
| 62 | trường con 08 (mục đích): nội dung chuyển khoản |
| 63 | CRC-16, đa thức `1021`, giá trị đầu `FFFF`, tính cả `6304` |

Ví dụ QR động đến tài khoản (mục 6.1.3) có mã kiểm `2E2E`, QR tĩnh (mục 6.1.1) có `F4E5`; cách tính của mình khớp cả hai. Ví dụ QR tĩnh ghi độ dài số tài khoản là 12 trong khi giá trị có 13 ký tự, nên chỉ dùng nó để thử mã kiểm; cấu trúc lấy theo ví dụ QR động.

### Nội dung chuyển khoản là mã tạm của giỏ

Mã dạng `TQ` và 8 ký tự ngẫu nhiên, máy chủ sinh khi có khoản chuyển khoản đầu tiên, giữ trong bộ đệm cạnh giỏ (tải lại trang vẫn là mã đó), bỏ khi giỏ trống. Bán xong thì ghi mã này vào nhật ký của đơn để lần ngược từ sao kê ra đơn.

Đã bỏ:

- Tạo đơn trước để lấy mã đơn: phải thêm trạng thái "chờ trả" cho đơn quầy, sinh đơn thừa khi khách đổi ý.
- Hiện mã sau khi thu tiền: đơn đã ghi là đã trả khi khách chưa trả.

QUAY-16 cần tìm đơn theo mã tạm này; nên lưu nó thành cột có chỉ mục khi làm thẻ đó.

### Tài khoản nhận tiền

Ba mục `nhan_tien_ngan_hang`, `nhan_tien_so_tai_khoan`, `nhan_tien_chu_tai_khoan` trong `BusinessSettings`, mặc định trống trong lớp nên cơ sở dữ liệu chưa chạy tệp thay đổi vẫn dùng được. Trang Cài đặt có thể cấp cho vai trò khác, nên khối này chỉ hiện và chỉ nhận dữ liệu khi người dùng là chủ (`isOwner`). Lưu và ghi nhật ký trong cùng giao dịch.

Kho mã công khai: kiểm thử chỉ dùng số tài khoản mẫu của tài liệu chuẩn.

### Giao diện

Mã hiện ngay dưới dòng "Chuyển khoản", tạo lại khi số tiền đổi. Kèm chữ để khách gõ tay được, và lời nhắc xem tiền đã vào tài khoản rồi mới bấm thu.

## Risks / Trade-offs

- [Nội dung không phải mã đơn] → lần ngược qua nhật ký đơn.
- [Khách trả rồi thu ngân đổi số tiền] → thu ngân đối chiếu bằng mắt cho tới QUAY-16.
- [Ứng dụng ngân hàng hiểu khác] → cần quét thử bằng ba ứng dụng thật trước khi dùng.

## Migration Plan

Một tệp thay đổi trong `database/settings`, chỉ thêm ba dòng trống; quay lui bằng cách xóa ba dòng.

## Phê duyệt

Thẻ QUAY-15 (chủ chốt tự viết ngày 24/12/2026), phiên điều phối giao ngày 25/12/2026. Mã tạm thay mã đơn: chờ chủ xem khi nghiệm thu.
