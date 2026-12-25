## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Đã gọi kỹ năng `thiet-ke-chuc-nang`.

- `BangTongQuan::khoi` quyết định ai thấy khối nào; `SoLieuTongQuan` vẽ hàng ô số và tự chặn ở `canView`.
- `ChoDuyet::dem` đếm đúng những phiếu `ChoDuyet::trang` liệt kê (chung một truy vấn), trang `PhieuChoDuyet` mở được khi có `QuyTacDuyet::QUYEN`. Dùng lại cả ba, không viết truy vấn mới.

## Quyết định

- **Ai thấy:** người có `QuyTacDuyet::QUYEN` ở phân công đang dùng, cùng điều kiện với trang "Chờ duyệt" nên bấm vào không bị từ chối. Vai trò mẫu: chủ và quản lý. Khối nằm ngoài danh sách `DAY_DU` vì kế toán không có quyền duyệt.
- **Phạm vi:** theo đơn vị đang làm việc, **không** theo bộ lọc "Đơn vị" và kỳ của bảng tổng quan. Trang "Chờ duyệt" không có bộ lọc đó, chạy theo bộ lọc thì số trên ô lệch với danh sách. Dòng phụ của ô ghi "mọi nơi trong phạm vi, hiện tại".
- **Vị trí:** ngay sau "Đơn đang giao", cùng nhóm việc cần làm. Quản lý thấy trước doanh thu, chủ thấy sau, theo `viecTruoc` sẵn có.
- **Trạng thái:** có phiếu thì ô màu vàng; không có thì hiện 0 màu xám, như ô "Đơn chờ xác nhận".
- **Màn hình:** giữ 3 cột ở màn hình rộng như khi có sáu ô, một cột ở 375 điểm ảnh. Kế hoạch ban đầu ghi hàng 4 và hàng 3 (Filament tự chọn khi có bảy ô); thử trên trang thật thì "1.649.152.000đ" tràn khỏi ô ở 1440 điểm ảnh nên đặt cố định 3 cột.

## Rủi ro, phục hồi

Hàng ô số tự tải lại mỗi 5 giây (mặc định của Filament, có từ trước) nên thêm một lần đếm phiếu mỗi lượt: 13 truy vấn, không tăng theo số phiếu, vì `ChoDuyet` tra lại phân công cho từng loại trong ba loại phiếu. Số đếm trên menu đã tốn đúng chừng đó ở mỗi trang. Gộp thành một lần tra là việc riêng, thẻ này chỉ gọi `ChoDuyet`. Quay lui bằng cách bỏ phần mã.

## Phê duyệt

Chủ đồng ý kế hoạch ngày 25/12/2026, trả lời "Đồng ý" trong phiên của CON 1, gồm cả quyết định không theo bộ lọc "Đơn vị".

## Kết quả thử trên trang thật (25/12/2026)

Trang `http://khoinghiep-con1.test/admin`, ba tài khoản mẫu, 1440 và 375 điểm ảnh. Thêm bốn phiếu thử vào cơ sở dữ liệu chung, đã xóa đúng bốn phiếu đó.

| Người xem | Ô "Chờ duyệt" | Trang "Chờ duyệt" |
|---|---|---|
| Chủ, chưa có phiếu | 0, màu xám | không mở |
| Chủ | 4, màu vàng; lọc theo A02 vẫn 4 | bấm vào ô: 4 dòng |
| Quản lý A01 | 2, đứng trước doanh thu (không tính phiếu tự lập và phiếu xuất từ B01) | bấm vào ô: 2 dòng |
| Quản lý A01 chuyển sang A02 (thu ngân) | không có ô | không có trên menu |
| Thu ngân A01 | không có ô | mở thẳng bị từ chối (403) |

- 375 điểm ảnh: một cột, không cuộn ngang, chữ không tràn.
- Chưa thử trên trình duyệt: kế toán, thủ kho (có trong `TongQuanTest`), phiếu nhập hàng (dữ liệu chung chưa có nhà cung cấp; kiểm thử dùng phiếu nhập). Chưa thử trên điện thoại thật, chưa đo với dữ liệu lớn.
