## Khảo sát

- `TraHang` tạo đơn trả âm (`don_goc_id`, `dong_goc_id`), phát `DonHoanThanh`; `HuyDonTaiQuay` phát `DonDaHuy`. Cả hai phát trong giao dịch và đã khóa đơn gốc.
- `XuLyDonHang` chỉ hủy đơn trực tuyến chưa hoàn thành, chưa có hóa đơn.
- Dùng lại: `LapHoaDon`, `GuiHoaDon`, lịch `hoa-don:gui-sot`, trang `HoaDonChuaGui` (HD-02), lớp `DuongTruyenHoaDon` (HD-01).
- Giao diện: chỉ thêm cột và bộ lọc theo mẫu bảng Filament đang có, không cần thiết kế mới.

## Quyết định (chờ kế toán xác nhận cách điều chỉnh)

- Mỗi lần trả, hủy là một dòng trong `hoa_don_dien_tu` (`loai`, `hoa_don_goc_id`), ghi trong giao dịch trả, hủy; gửi sau giao dịch qua hàng đợi. Gửi hỏng thì "Gửi lại" hoặc lịch cuối ngày, như hóa đơn gốc.
- Chống trùng: không trùng (`don_hang_id`, `loai`), khóa bộ đệm theo dòng, `tra()` trước khi phát hành. Hủy đơn dùng mã tham chiếu `<mã đơn>-HUY` vì chung đơn với hóa đơn gốc.
- Gốc chưa phát hành: gửi gốc trước, `tra()` không thấy thì đánh dấu các dòng trả, hủy đang chờ là `bo` rồi gửi gốc với phần còn lại. `tra()` thấy gốc đã tới nơi (mất câu trả lời) thì điều chỉnh bình thường.
- Cách điều chỉnh chọn lúc lập dòng; hóa đơn gốc đã có dòng con thì giữ nguyên cách cũ, không trộn.
- `thay_the`: nội dung là phần còn lại sau lần trả đó, trỏ về lần thay thế gần nhất, lần trước chưa phát hành thì lần sau chờ.
- Tổng giảm không vượt gốc nhờ `TraHang` chia theo tỷ lệ lũy kế và chặn số lượng; hủy đơn đã có trả hàng bị từ chối.
- HD-01 thêm hàm `dieuChinh` (bên truyền thật phân biệt điều chỉnh với thay thế); kết quả thêm ký hiệu, yêu cầu thêm ký hiệu và ngày hóa đơn gốc.

## Dữ liệu, phục hồi

Sửa tại chỗ tệp tạo bảng `hoa_don_dien_tu`: thêm `loai`, `hoa_don_goc_id`, `ky_hieu`; thay không trùng `don_hang_id` bằng không trùng (`don_hang_id`, `loai`). Cơ sở dữ liệu đang chạy cần câu `ALTER TABLE` do phiên điều phối chạy. Dòng cũ nhận `loai = goc`, không bổ sung dữ liệu khác. Quay lui: xóa các dòng khác `goc`, bỏ ba cột, lập lại không trùng `don_hang_id`.

## Quyền

Không thêm quyền. Danh sách và gửi lại vẫn theo `XuLy:HoaDon` và phạm vi đơn vị.

## Phê duyệt

Chủ cho làm luôn không chờ duyệt (lời giao việc ngày 28/12/2026). Cách điều chỉnh chờ kế toán.
