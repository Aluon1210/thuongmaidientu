## Khảo sát

Mọi chỗ chọn cửa hàng cho đơn web đi qua ba truy vấn:

- `DanhMucWeb::khung()['cuaHang']`: thẻ sản phẩm, trang chủ, trang sản phẩm ("Còn ở đâu"), lọc và sắp theo kho (`LocSanPham`), chọn phiên bản (`TrangMuaHang`), `NoiGiao::ngoaiVung`, dữ liệu cho máy tìm kiếm.
- `DatHang::chonCuaHang`.
- `XuLyDonHang::cuaHangDuHang`: chuyển tay và tự chuyển khi bị từ chối, kể cả lần kiểm lại trong giao dịch.

Không đổi: `TraCuuConHang` (nội bộ), quầy, `ChotDonChoTraTien` (đơn đã gán cửa hàng).

## Quyết định

- Phạm vi truy vấn `OrgUnit::nhanDonWeb()`: cửa hàng, đang hoạt động, `nhan_don_truc_tuyen` bật, `nhan_don_tu_ngay` trống hoặc không sau hôm nay. Ba truy vấn trên dùng chung.
- Cột sửa tại chỗ tệp tạo `org_units` (chưa có máy chủ thật). Máy đang chạy thêm cột bằng tay rồi bật cho cửa hàng đang có:

  ```sql
  ALTER TABLE org_units
    ADD COLUMN nhan_don_truc_tuyen TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active,
    ADD COLUMN nhan_don_tu_ngay DATE NULL AFTER nhan_don_truc_tuyen;
  UPDATE org_units SET nhan_don_truc_tuyen = 1 WHERE type = 'store';
  ```

  Quay lui: xóa hai cột.
- Quyền: `OrgUnitPolicy::batNhanDonWeb` = sửa được đơn vị, và là chủ hoặc đơn vị đang làm không phải chính cửa hàng đó. Quản lý tỉnh tính là cấp trên. Ô bị khóa thì Filament không lưu giá trị, nên chặn ở cả máy chủ.
- Cửa hàng chưa bật bị loại khỏi cả danh sách cửa hàng trên trang chủ và "Còn ở đâu": một danh sách duy nhất, không hiện cửa hàng chưa khai trương.
- Bán kính là số km nguyên từ 1, lưu `business.ban_kinh_giao_km`, giữ nghĩa "nhỏ hơn" như cũ. Bộ nhớ đệm danh mục thêm bán kính và ngày vào khóa nên đổi là có hiệu lực ngay, sang ngày mở cũng vậy.
- Giao diện (`thiet-ke-chuc-nang`): dùng lại biểu mẫu Filament sẵn có. Ô bật và ô ngày nằm cuối phần "Thông tin" của màn sửa đơn vị, chỉ hiện với cửa hàng, ô ngày chỉ hiện khi đã bật. Bán kính nằm trong phần "Trang web bán hàng" của Cài đặt. Không tạo màn mới.

## Phê duyệt

Chủ cho làm luôn không cần hỏi duyệt; phiên điều phối duyệt thay (lời giao việc ngày 28/12/2026).

## Rủi ro

- Công ty nạp cây đơn vị mới (`NapCayDonVi`) thì mọi cửa hàng đều tắt: phải bật từng cửa hàng mới nhận đơn web. Đã ghi vào hướng dẫn mở cửa hàng.
