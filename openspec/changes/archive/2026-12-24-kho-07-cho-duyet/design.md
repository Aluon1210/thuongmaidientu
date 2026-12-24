## Khảo sát và tái dùng

- Luật duyệt ở `QuyTacDuyet::duocDuyet` và `duocDuyet` của `NhapHang`, `ChuyenKho`, `KiemKe`. Gọi `duocDuyet` cho từng dòng thì phải nạp hết phiếu nên không phân trang được.
- Trang một phiếu đã có nút duyệt, lọc theo đơn vị đang làm việc (`trongPhamVi`).

## Quyết định

- Luật viết thành điều kiện truy vấn một chỗ: `QuyTacDuyet::locDuyetDuoc`; mỗi lớp nghiệp vụ có `choDuyet()` ngay cạnh `duocDuyet()`. Kiểm thử so từng người, từng phiếu để hai cách không lệch nhau.
- Danh sách chỉ lấy phiếu trong phạm vi đơn vị đang làm việc và vai trò ở đó được xem loại phiếu đó, nên dòng nào cũng mở được. Người nhiều phân công muốn thấy nơi khác thì chuyển đơn vị như mọi màn hình.
- `App\Support\ChoDuyet` gộp ba truy vấn bằng `union`, phân trang ở cơ sở dữ liệu, cũ nhất trước. Giờ chờ lấy từ `updated_at` vì phiếu chờ duyệt không sửa được.
- Người nhận chuông: người có quyền duyệt bao trùm nơi của phiếu và duyệt được phiếu đó; không có ai thì báo chủ. Chờ chủ quyết có muốn chỉ báo cấp gần nhất không.
- Chưa có chỉ mục theo trạng thái ở ba bảng phiếu; thêm khi bảng lớn.

## Phê duyệt

Chủ cho CON 2 tự làm ("TỰ ĐỘNG LÀM CHO TÔI"); CON TỔNG giao thẻ ngày 24/12/2026.
