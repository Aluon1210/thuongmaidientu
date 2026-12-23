# Thiết kế

## Khảo sát

- Bảng `nha_cung_cap` có từ `2026_12_22_120100_tao_bang_kho.php`; `phieu_nhap_hang` và `phieu_chi_nha_cung_cap` trỏ tới bằng khóa ngoại chặn xóa. Hai bảng chứng từ chưa có mô hình (KHO-02, KHO-04).
- Danh mục dùng chung đã có `DanhMucPolicy` và màn hình mẫu `NhomHangResource` (danh sách kèm hộp thêm, sửa).
- CodeGraph không kết nối được, đã tìm bằng công cụ tìm văn bản.

## Quyết định

- `NhaCungCapPolicy` kế thừa `DanhMucPolicy`; tên quyền `ViewAny|View|Create|Update|Delete:NhaCungCap` (KHO-05 dùng các tên này).
- Chặn xóa ở sự kiện `deleting` của mô hình vì chủ vượt qua quy tắc phân quyền; kiểm thẳng hai bảng chứng từ.
- Màn hình theo mẫu `NhomHangResource`, thêm lọc trạng thái. Người chỉ được xem có nút xem chi tiết để đọc ghi chú. Trên màn hình hẹp ẩn địa chỉ và mã số thuế trong bảng.
- Đã đọc kỹ năng `thiet-ke-chuc-nang`; dùng lại giao diện Filament sẵn có nên không khảo sát giao diện ngoài. Trạng thái: đang tải (Filament), trống, lỗi nhập, không có quyền (403), thành công (thông báo Filament).

## Phê duyệt

Chủ dự án duyệt ngày 23/12/2026 trong phiên Claude Code của con 1, câu xác nhận "Duyệt kế hoạch — Chỉ người ở cấp công ty thêm, sửa; quyền vai trò để KHO-05".

## Kết quả rà soát và kiểm thử (23/12/2026)

- `NhaCungCapTest` (7 kiểm thử) đạt, gồm quyền chỉ xem và người có quyền sửa nhưng đang làm ở cửa hàng.
- Trên `khoinghiep-con1.test`: chủ thấy trạng thái trống, lỗi số điện thoại sai dạng, thêm, tìm theo số điện thoại, tắt, bị chặn xóa nhà cung cấp có phiếu chi kèm lý do. Xem ở 375, 768, 1440px; ở 375px bảng cuộn ngang, đã đặt bề rộng tối thiểu cho cột tên.
- Quản lý chuỗi A và quản lý cửa hàng A01: không thấy nhóm trình đơn "Kho", mở thẳng đường dẫn bị 403.
- Chưa thử trên trình duyệt: người chỉ có quyền xem (phải đổi quyền vai trò trong cơ sở dữ liệu dùng chung), đã kiểm bằng kiểm thử tự động.
- Dữ liệu thử đã xóa.

