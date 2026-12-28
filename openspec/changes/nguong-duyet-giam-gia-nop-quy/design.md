## Khảo sát

`BanTaiQuay::hoanThanh` là nơi duy nhất ghi đơn quầy có giảm giá; `ThuTien` giữ ô giảm giá, giỏ ở bộ đệm. `PhieuThuChi` đã có `cho_duyet`, `duyet` theo `QuyTacDuyet`. Trang mẫu cho danh sách duyệt: `CaChoXacNhan`.

## Quyết định

- **Yêu cầu giảm giá là bảng riêng `yeu_cau_giam_gia`, không tạo đơn chờ trong `don_hang`.** Đơn chờ trong `don_hang` phải lọc khỏi báo cáo, tra cứu, đơn trực tuyến, tồn; bảng riêng không đụng chỗ nào trong số đó.
- Trạng thái: `cho_duyet`, `da_duyet`, `tu_choi`, `da_dung`, `da_huy`. Lượt duyệt gắn với thu ngân, cửa hàng, giỏ, tiền hàng và số tiền giảm; lệch một thứ thì phải gửi lại.
- `hoanThanh` khóa dòng yêu cầu đã duyệt, gắn `don_hang_id` vào đó (người duyệt nằm ở yêu cầu, không thêm cột cho `don_hang`), lý do lấy từ yêu cầu. Mọi yêu cầu khác còn mở của thu ngân tại cửa hàng thành `da_huy`; đóng ca và xóa cả giỏ cũng vậy.
- "Vượt" là lớn hơn hẳn. Chủ bán hoặc lập phiếu thì không phải chờ (cùng quy tắc phiếu chi). Quản lý tự bán vẫn cần người khác duyệt.
- Phiếu nộp: chỉ đổi điều kiện `cho_duyet` trong `PhieuThuChi::lap`.
- Màn hình tự đổi bằng hỏi lại máy chủ (`wire:poll`), chỉ khi đang chờ. Tải lại trang thì ô giảm giá được điền lại từ yêu cầu còn mở.

## Dữ liệu và quyền

- Bảng mới thêm vào tệp `2026_12_22_120300_tao_bang_ban_hang.php`; khóa ngoại tới `org_units`, `users`, `don_hang`; chỉ mục `(don_vi_id, trang_thai)`, `(nguoi_gui_id, don_vi_id, trang_thai)`.
- Cài đặt: `business.giam_gia_can_duyet`, `business.phieu_nop_can_duyet` (tệp cài đặt mới); mặc định `business.discount_approval_percent` đổi 10 thành 20.
- Gửi: `BanTaiQuay:DonHang` và ca đang mở. Duyệt: `QuyTacDuyet::kiem` (quyền `Duyet:ChungTu`, bao trùm cửa hàng, không tự duyệt trừ chủ). Danh sách: `locDuyetDuoc`.
- Máy đang có dữ liệu: chạy `migrate`, tạo bảng bằng tay và đổi phần trăm cũ 10 thành 20. Quay lui: xóa bảng và hai dòng cài đặt.

## Phê duyệt

Chủ cho làm luôn ngày 28/12/2026; phiên điều phối duyệt thay hồ sơ.
