## Khảo sát và tái dùng

- Thứ tự khớp mã vạch, mã hàng, tên như `TraCuuConHang`; tên hiển thị `DanhMucWeb::tenBienThe`.
- "Bán được ở quầy" là sản phẩm và biến thể còn kinh doanh, không cần đăng trang web (nghiệp vụ mục 7.1); "cửa hàng đã chọn bán" là có dòng `ton_kho` (KHO-09).
- Quyền và cửa hàng: dùng `CaLamViec::cuaHangDangLam` (mở thành công khai).

## Quyết định

- `App\Support\HangTaiQuay`: `quet`, `timTen`, `gio`; chỉ đọc.
- Lỗi về hàng trả trong kết quả (`loi`), không ném, để giỏ trên màn hình không mất. Chỉ ném khi không có quyền hoặc giỏ quá 200 dòng.
- Giỏ chỉ gửi mã biến thể và số lượng; giá gửi lên không được nhận.
- Đọc giá không đòi ca đang mở; bán thì QUAY-03 kiểm bằng `caDeBan` và kiểm lại tồn có khóa.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
