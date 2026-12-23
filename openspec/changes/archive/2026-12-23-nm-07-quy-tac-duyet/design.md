## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Chưa có phần nào kiểm việc duyệt. Dùng lại: `StaffAssignment` (đọc mọi phân công, không theo đơn vị đang chọn), phép xét phạm vi trong `User::canAccessUnit`, cột `nguoi_tao_id`, `nguoi_duyet_id`, `duyet_luc` có sẵn trên ba phiếu kho. `NhapTonDauKy` ghi người lập cũng là người duyệt; giữ nguyên vì là tồn đầu kỳ, không phải chênh lệch kiểm kê.

## Quyết định

- Một quyền `Duyet:ChungTu` cho cả năm việc (người yêu cầu chọn).
- `QuyTacDuyet::duocDuyet` và `kiem` nhận đơn vị và người lập. Không truyền người lập thì không chặn tự duyệt; việc tại quầy chờ QĐ-11.
- `QuyTacDuyet::duyetPhieu(bảng, id, người, trạng thái sau, việc kèm theo, cột đơn vị)`. Trạng thái sau là tham số bắt buộc, nên không thể quên đổi và để phiếu bị duyệt lại.
- Kiểm quyền trước giao dịch, vì đọc thường trong giao dịch rồi mới khóa tồn thì MariaDB 11.8 báo lỗi 1020. Trong giao dịch khóa phiếu rồi đối chiếu lại trạng thái, đơn vị, người lập.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc. Vai trò Quản lý trên cơ sở dữ liệu đang chạy chỉ nhận quyền mới sau khi chạy `RoleSeeder` (chỉ thêm quyền). Quay lui bằng cách bỏ phần mã.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Một quyền chung: làm đúng kế hoạch, một quyền Duyệt cho cả năm việc".
