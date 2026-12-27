## Why

Quản lý chưa biết mỗi ngày tiền mặt của cửa hàng vào bao nhiêu, ra bao nhiêu, còn bao nhiêu và vì sao (thẻ QUAY-17).

## What Changes

- Bảng `phieu_thu_chi` (thu, chi, nộp về công ty); phiếu đã duyệt cộng hoặc trừ vào tiền phải có trong két của ca đang mở.
- Phiếu chi trên mức đặt ở Cài đặt (mặc định 1.000.000đ) chờ duyệt theo quy tắc duyệt chung.
- Trang `/admin/so-quy`: xem sổ theo ngày hoặc khoảng ngày, lập phiếu, duyệt, xuất Excel.
- Quyền mới: `View:SoQuy` (Quản lý, Kế toán), `Lap:PhieuThuChi` (Quản lý).

Tác nhân: quản lý cửa hàng lập và duyệt, kế toán xem. Vào từ menu "Bán hàng". Luồng chịu tác động: đóng ca (số dự kiến gồm cả phiếu). Không làm: sổ tiền gửi ngân hàng, hạch toán, phiếu chi nhà cung cấp.

Nghiệm thu: theo mục "Nghiệm thu" của thẻ.
