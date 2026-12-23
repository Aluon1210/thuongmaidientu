# Thiết kế

## Khảo sát

- `NhapHang::luu`, `NhapHang::hoanThanh`, `PhieuNhapHangPolicy`, `trongPhamVi` đã có; hợp đồng ở `docs/api-contract.md` mục KHO-02.
- Mẫu màn hình: `DonHangResource` (phạm vi, trang xem, `stackedOnMobile`), `EditSanPham` (ô lặp không dùng quan hệ).
- CodeGraph không kết nối được, đã tìm bằng công cụ tìm văn bản.

## Quyết định

- Bốn trang của Filament: danh sách, lập, sửa, xem. Phạm vi lọc ngay ở truy vấn gốc nên phiếu ngoài phạm vi không mở được.
- Ô quét là ô chữ bắt phím Enter (máy quét gõ mã rồi Enter): khớp đúng `ma_vach` rồi `ma_hang`; không khớp thì tìm theo tên, nhiều kết quả thì hiện danh sách chọn. Ô chọn có tìm kiếm của Filament không dùng được cho máy quét vì kết quả về sau phím Enter.
- "Hoàn thành" chỉ có ở trang sửa; trang lập lưu xong chuyển sang trang sửa.
- Đã đọc kỹ năng `thiet-ke-chuc-nang`; dùng thành phần Filament sẵn có nên không khảo sát giao diện ngoài. Trạng thái: đang tải (Filament khóa nút khi gửi), trống, lỗi (dưới ô và thông báo), không có quyền, thành công.

## Phê duyệt

Chủ dự án duyệt ngày 23/12/2026 trong phiên Claude Code của con 1, câu xác nhận "Duyệt kế hoạch", gồm việc hoàn thành một phiếu thử trên cơ sở dữ liệu dùng chung rồi xóa bằng SQL.

## Kết quả rà soát và kiểm thử (23/12/2026)

- `PhieuNhapManHinhTest` (7 kiểm thử) đạt: không hoàn thành bằng số cũ khi đang gõ sai, không cộng kho hai lần, quét, tìm theo tên, lưu nháp rồi hoàn thành theo số đang hiện, lỗi máy chủ hiện đúng dòng, thủ kho A01 không mở được phiếu B01, không quyền thì 403.
- Trên `khoinghiep-con1.test` bằng tài khoản chủ: trạng thái trống; quét `SP001-01` hai lần thành một dòng số lượng 2; gõ "iphone" hiện ô chọn; lưu nháp; đổi số lượng thành 3 rồi bấm "Hoàn thành" chưa lưu. Tồn A01 từ 2 lên 5, giá vốn bình quân 18.392.000đ thành 7.416.800đ, một dòng sổ kho.
- Xem ở 375, 768, 1440px. Đã sửa ô giá bị cắt ở 768px và tên mặt hàng bị cắt ở màn hình hẹp.
- Dữ liệu thử (phiếu, dòng, dòng sổ kho, nhà cung cấp) đã xóa bằng SQL; tồn và giá vốn trả về như cũ.
- Chưa thử bằng máy quét thật (ô quét được thử bằng gõ phím rồi Enter). Chưa thử trên trình duyệt bằng thủ kho, vì vai trò mẫu chưa có quyền (KHO-05).

