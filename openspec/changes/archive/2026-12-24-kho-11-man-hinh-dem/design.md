## Khảo sát

`CodeGraph` không kết nối được nên tìm bằng tìm kiếm văn bản. Đã áp dụng kỹ năng `thiet-ke-chuc-nang`. Mọi thao tác ghi đã có ở `App\Actions\KiemKe` (hợp đồng KHO-11). Theo mẫu màn hình phiếu nhập: phạm vi ở `getEloquentQuery`, lỗi `ValidationException` hiện thành thông báo, `databaseTransaction(false)`.

## Màn hình

| Trang | Nội dung |
|---|---|
| Danh sách `/admin/phieu-kiem-ke` (nhóm Kho) | lọc loại, trạng thái, đơn vị; nút "Lập phiếu kiểm kê" (chọn nơi, ghi chú) rồi vào thẳng phiếu |
| Phiếu `/admin/phieu-kiem-ke/{id}` | ô quét (khi đang đếm và được đếm) · tóm tắt trạng thái, số chưa đếm, số lệch · bảng mặt hàng |

Một trang cho cả đếm lẫn xem: người đếm, người duyệt cùng nhìn một bảng, chỉ khác nút.

- **Ô quét:** Enter tìm đúng `ma_vach`, rồi đúng `ma_hang`, gọi `congSoDem`. Ô không gắn `wire:model` và được xóa ngay trên trình duyệt, nên quét tiếp trong lúc chờ máy chủ không bị đè; các lượt gọi xếp hàng lần lượt. Livewire 4 gộp các lời gọi giống hệt nhau đang chờ gửi (thử thật: quét 6 lượt chỉ ghi 2), nên mỗi lượt gửi kèm số thứ tự. Dưới ô ghi món vừa quét và tổng. Mã lạ: thông báo đỏ giữ trên màn hình. Không tìm theo tên ở ô quét (tự cộng nhầm món): tìm tên bằng ô tìm của bảng rồi "Nhập số".
- **Gõ số:** nút "Nhập số" ở từng dòng, ô để trống (không điền sẵn, tránh bấm Lưu nhầm thành đếm lại), gửi `ghiSoDem` kèm số đang thấy. Gõ đúng số cũ thì bỏ đếm rồi ghi lại để lấy số hệ thống mới. Nút "Bỏ đếm" cho dòng quét nhầm: "chưa đếm" khác "đếm được 0".
- **Hai tab, hai người:** quét cộng ở máy chủ nên không mất; gõ số mà dòng vừa đổi thì máy chủ từ chối, không ghi.
- **Bảng:** Hàng, Đếm được ("Chưa đếm" khi trống), Hệ thống, Chênh; lọc Chưa đếm, Đã đếm, Lệch. Phiếu chờ duyệt mặc định lọc Lệch. Không hiện giá vốn cho ai.
- **Danh sách lệch trước khi gửi:** hộp xác nhận "Gửi" liệt kê hệ thống, đếm được, chênh, và số mặt hàng chưa đếm. Duyệt, từ chối dùng cùng danh sách. Số đếm đổi sau khi mở hộp thì không gửi, không duyệt: bảo xem lại.
- **375 điểm ảnh:** bảng thành thẻ (`stackedOnMobile`), ô quét rộng cả hàng.

Hiện số hệ thống trong lúc đếm (không đếm mù): danh sách lệch cần số này và thẻ không yêu cầu giấu.

## Quyền

Tài nguyên mới dùng `PhieuKiemKePolicy` viết tay; gỡ bốn dòng `custom_permissions` để mỗi quyền chỉ khai một chỗ.

## Quay lui

Gỡ mã, trả lại bốn dòng quyền.

## Phê duyệt

**Đã duyệt:** người yêu cầu đồng ý trực tiếp trong phiên ngày 24/12/2026 ("Đồng ý làm") với kế hoạch KHO-11 mục 2, 3.

## Kết quả thử trên trang thật (24/12/2026)

`http://khoinghiep-con1.test`, tài khoản thủ kho A01, 375 và 1440 điểm ảnh.

- Lập phiếu, quét 11 lượt bắn liên tiếp (trùng mã, xen mã lạ): đủ cả 11. Chưa có máy quét thật, thử bằng gõ mã rồi Enter (phát sự kiện bằng mã trong trình duyệt).
- Hộp "Gửi" liệt kê đúng ba dòng lệch và số chưa đếm; không xác nhận gửi. "Nhập số" 0, lọc Lệch, "Hủy phiếu" chạy đúng; 375 điểm ảnh không cuộn ngang.
- Đã xóa đúng phiếu thử #10 và 36 dòng của nó. Duyệt, từ chối chỉ chạy bằng kiểm thử tự động. Dữ liệu trống, sai quyền, ngoài phạm vi: `KiemKeManHinhTest`.
