## Why

Năm việc cần quản lý đồng ý (nhập vượt hạn mức, chuyển kho, chênh lệch kiểm kê, giảm giá, hủy đơn) sắp làm ở nhiều thẻ. Nếu mỗi thẻ tự viết phép kiểm thì quyền, phạm vi và việc tự duyệt sẽ lệch nhau.

## What Changes

- Thêm quyền `Duyet:ChungTu`, gán sẵn cho vai trò mẫu Quản lý.
- Thêm `App\Actions\QuyTacDuyet`: kiểm quyền và phạm vi bao trùm đơn vị của phiếu; người lập không tự duyệt phiếu kho, trừ chủ (QĐ-04).
- Thêm hàm duyệt phiếu dùng chung cho ba phiếu kho: khóa phiếu, chỉ nhận phiếu chờ duyệt, lưu người duyệt và thời điểm.
- Phép xét "đơn vị này bao trùm đơn vị kia" chuyển thành `OrgUnit::baoTrum`, `User::canAccessUnit` dùng chung.

**Tác nhân:** người có quyền duyệt. **Tiêu chí nghiệm thu:** đúng cấp thì duyệt được; khác nhánh, thiếu quyền, tự duyệt thì bị từ chối; chủ tự duyệt được; hai người cùng duyệt một phiếu thì chỉ một người có hiệu lực.

**Ngoài phạm vi:** phiếu, nút bấm, mã PIN, từ chối kèm lý do, danh sách chờ duyệt, QĐ-11, đổi cấu trúc bảng.

## Năng lực mới

- `quy-tac-duyet`

## Ảnh hưởng

`app/Actions/`, `app/Models/OrgUnit.php`, `app/Models/User.php`, `config/filament-shield.php`, `database/seeders/RoleSeeder.php`, `tests/`. Không có tệp thay đổi cơ sở dữ liệu, không thêm thư viện.
