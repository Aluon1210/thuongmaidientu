## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Đã gọi kỹ năng `thiet-ke-chuc-nang`.

- `BangTongQuan::khoi` quyết định ai thấy khối nào; `SoLieuTongQuan` vẽ hàng ô số và tự chặn ở `canView`.
- `ChoDuyet::dem` đếm đúng những phiếu `ChoDuyet::trang` liệt kê (chung một truy vấn), trang `PhieuChoDuyet` mở được khi có `QuyTacDuyet::QUYEN`. Dùng lại cả ba, không viết truy vấn mới.

## Quyết định

- **Ai thấy:** người có `QuyTacDuyet::QUYEN` ở phân công đang dùng, cùng điều kiện với trang "Chờ duyệt" nên bấm vào không bị từ chối. Vai trò mẫu: chủ và quản lý. Khối nằm ngoài danh sách `DAY_DU` vì kế toán không có quyền duyệt.
- **Phạm vi:** theo đơn vị đang làm việc, **không** theo bộ lọc "Đơn vị" và kỳ của bảng tổng quan. Trang "Chờ duyệt" không có bộ lọc đó, chạy theo bộ lọc thì số trên ô lệch với danh sách. Dòng phụ của ô ghi "mọi nơi trong phạm vi, hiện tại".
- **Vị trí:** ngay sau "Đơn đang giao", cùng nhóm việc cần làm. Quản lý thấy trước doanh thu, chủ thấy sau, theo `viecTruoc` sẵn có.
- **Trạng thái:** có phiếu thì ô màu vàng; không có thì hiện 0 màu xám, như ô "Đơn chờ xác nhận".
- **Màn hình:** bảy ô xếp 4 và 3 ở màn hình rộng (Filament tự chọn), một cột ở 375 điểm ảnh.

## Rủi ro, phục hồi

Hàng ô số tự tải lại mỗi 5 giây (mặc định của Filament, có từ trước) nên thêm một lần đếm phiếu mỗi lượt. Quay lui bằng cách bỏ phần mã.

## Phê duyệt

Chủ đồng ý kế hoạch ngày 25/12/2026, trả lời "Đồng ý" trong phiên của CON 1, gồm cả quyết định không theo bộ lọc "Đơn vị".
