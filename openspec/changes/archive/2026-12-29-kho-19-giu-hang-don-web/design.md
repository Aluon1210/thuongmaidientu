## Bối cảnh

Khảo sát: tồn chỉ đổi qua `GhiKho`; nơi đọc để bán là `HangTaiQuay`, `DatHang::chonCuaHang`, `XuLyDonHang::cuaHangDuHang`, `ChotDonChoTraTien` (cảnh báo), `DanhMucWeb`, `LocSanPham`, `TrangMuaHang`, `TraCuuConHang`, `DonHangResource`. Bảng `don_hang` đã có chỉ mục `(don_vi_id, trang_thai)`, `chi_tiet_don_hang` có chỉ mục theo `don_hang_id`.

## Quyết định

- **Một chỗ tính:** `DonTrucTuyen\Support\GiuHang`. `theo()` trả số giữ theo cửa hàng và biến thể; `conHang()` thêm điều kiện "tồn lớn hơn số giữ" vào truy vấn `ton_kho` của trang web. Luôn lọc theo danh sách cửa hàng để dùng chỉ mục sẵn có.
- **Không lưu số giữ:** tính từ trạng thái đơn, nên hủy hay hết hạn không cần bước trả hàng. Phương án cột `ton_kho.dang_giu` bị loại vì phải cập nhật ở mọi nơi đổi trạng thái.
- **Khóa:** `DatHang` gọi `GhiKho::khoa` cho các cửa hàng trong bán kính theo thứ tự id (như chuyển đơn), rồi mới đọc tồn và số giữ; giao dịch thử lại 5 lần. Đang trong giao dịch thì `GiuHang::theo` đọc bằng khóa chia sẻ: ảnh chụp dữ liệu của MariaDB có thể đã có từ trước khi khóa tồn, đọc thường sẽ sót đơn vừa đặt.
- **Đơn chờ trả bằng QR (`cho_tra_tien`)** không giữ hàng, đúng quyết định đã chốt; khi tiền về mà thiếu thì văn phòng được báo như trước.
- **Bộ nhớ tạm trang web:** xóa sau khi đặt đơn, đổi trạng thái hoặc chuyển cửa hàng.
- **Giao diện:** chỉ đổi chữ trên màn hình sẵn có (câu báo ở quầy, nút kết quả tìm ghi "đang giữ cho đơn trực tuyến", dòng món của đơn). Đã gọi kỹ năng `thiet-ke-chuc-nang`; không thêm màn hình nên không khảo sát thêm.

## Rủi ro

- Khóa chia sẻ trên đơn chờ có thể khóa chéo với thao tác xử lý đơn; cả hai phía đều thử lại giao dịch.
- Chuyển kho và kiểm kê vẫn lấy được hàng đang giữ (ngoài phạm vi thẻ).

## Người duyệt

Trợ lý tự duyệt ngày 28/12/2026: chủ cho phép trong lời giao thẻ KHO-19; quyết định nghiệp vụ do phiên điều phối chốt, ghi ở `docs/lich-su-duyet-thay.md`.

## Kết quả rà soát và kiểm thử

- `composer ci:check` đạt trên bản đã gộp WEB-13 và VH-15: 1025 kiểm thử đạt, 40 ca cần MariaDB được bỏ qua trên SQLite (chạy riêng trên `khoinghiep_kiem_thu`).
- EXPLAIN trên `khoinghiep_do_tai` (219 đơn chờ trên 100.257 đơn, 50 cửa hàng): dùng chỉ mục `(don_vi_id, trang_thai)`. Chạy ấm: số giữ khoảng 10 ms; lọc "còn hàng" trên web 17 → 75 ms; sắp theo cửa hàng gần 52 → 70 ms.
- Chưa đi lại trên trình duyệt: thay đổi giao diện chỉ là chữ, đã kiểm bằng kiểm thử Livewire và nghiệp vụ.
