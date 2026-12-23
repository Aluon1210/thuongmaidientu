## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Chưa có mô hình cho sổ kho, chưa có phép đối soát. Dùng lại: `OrgUnit::queryVisibleTo` (phạm vi), cách viết quy tắc của `DonHangPolicy`, mô hình `TonKho` và quan hệ `donVi`, `bienThe`.

## Quyết định

- `App\Support\DoiSoatKho::lech` gộp hai bảng rồi cộng theo đơn vị và biến thể trong **một** câu truy vấn, nên thấy một thời điểm nhất quán: giao dịch ghi kho đang dở không tạo lệch giả. MariaDB không có nối ngoài hai phía nên dùng `UNION ALL`.
- Trả `Builder<TonKho>` để nơi gọi phân trang và nạp quan hệ; thêm số thứ tự làm `id` để bảng Filament phân biệt được dòng.
- Quyền xem sổ kho chưa gán cho vai trò mẫu (người yêu cầu chọn); KHO-05 gán.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc, chỉ đọc. Phép so cộng toàn bộ sổ kho mỗi lần chạy; khi sổ lớn cần chốt số dư định kỳ. Quay lui bằng cách bỏ phần mã.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Làm đúng kế hoạch: đối soát, mô hình và quy tắc xem sổ kho; chưa gán vai trò".
