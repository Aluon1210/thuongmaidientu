## Khảo sát

- Sự kiện `DonHoanThanh` (bán, trả hàng, giao đơn trực tuyến) và `DonDaHuy` đã có, phát trong giao dịch.
- `QuyTacHoaHong::mucCho(sản phẩm, ngày)` (BC-07); `muc` kiểu `phan_tram` là phần vạn, kiểu `so_tien` là đồng trên mỗi sản phẩm.
- `TraHang` tạo đơn âm có `don_goc_id`, dòng âm có `dong_goc_id`; `HuyDonTaiQuay` chỉ hủy đơn chưa trả.
- BC-03 đã có (`DoiNguoiBan`) nên phải chuyển hoa hồng theo.

## Dữ liệu

`hoa_hong`: `don_hang_id`, `chi_tiet_don_hang_id`, `loai` (`ban`, `tra_hang`, `huy_don`), `nguoi_ban_id`, `don_vi_id`, `kieu`, `muc`, `so_luong`, `co_so`, `so_tien`, `ghi_nhan_luc`. Không trùng (`chi_tiet_don_hang_id`, `loai`); chỉ mục (`nguoi_ban_id`, `ghi_nhan_luc`), (`don_vi_id`, `ghi_nhan_luc`). Tệp thay đổi cơ sở dữ liệu mới, quay lui bằng xóa bảng; bổ sung dữ liệu cũ bằng `hoa-hong:tinh-bu`.

## Cách tính

- `co_so`: `tong_tien` của đơn chia cho các dòng theo tỷ lệ `don_gia * so_luong`, chia lũy kế làm tròn xuống nên tổng đúng bằng `tong_tien`. Đơn trả chia cùng cách nên tổng `co_so` bằng doanh số ở BC-01.
- `so_tien` đơn bán: phần trăm là `co_so * muc / 10000` làm tròn xuống; số tiền là `muc * so_luong`. Quy tắc lấy theo ngày hoàn thành (giờ Việt Nam).
- Đơn trả: trừ lũy kế `so_tien dòng gốc * số đã trả / số đã bán` (làm tròn xuống) trừ đi phần đã trừ; trả hết thì về 0. `ghi_nhan_luc` là lúc trả.
- Đơn hủy: đảo dòng `ban`, `ghi_nhan_luc` bằng lúc hoàn thành để khớp BC-01 (bỏ đơn hủy khỏi tháng bán).
- Đơn không phải tại quầy hoặc không có người bán: không ghi.

## Giao dịch

Lớp nghe chạy ngay trong giao dịch bán, trả, hủy; lỗi thì cả đơn quay lui (như tích điểm).

## Phê duyệt

Chủ duyệt trong phiên ngày 27/12/2026: kế hoạch BC-08, chọn phương án A (thêm một dòng gọi `TinhHoaHong` trong `DoiNguoiBan`).
