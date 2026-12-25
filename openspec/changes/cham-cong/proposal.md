## Why

Hiện hệ thống không ghi giờ làm của nhân viên. "Ca làm" (`ca_lam`) chỉ dùng để chốt két của thu ngân, còn thủ kho, người giao hàng và quản lý thì không mở ca. Chủ cần biết ai làm ở cửa hàng nào, vào và về lúc mấy giờ, mỗi tháng được bao nhiêu công để tính lương. Hiện việc này đang ghi tay ngoài hệ thống.

## What Changes

- Mọi nhân viên có phân công đều bấm được **"Vào làm"** và **"Tan làm"** ngay trên khối "Công việc của tôi" ở trang `/tai-khoan`. Lượt chấm ghi theo cửa hàng đang làm, lấy giờ của máy chủ chứ không lấy giờ trên máy nhân viên.
- Mỗi người chỉ có một lượt vào làm chưa tan. Lượt chấm hoàn toàn tách khỏi ca làm: chấm công không mở ca, mở ca cũng không tự chấm công.
- Nhân viên xem được bảng công tháng của chính mình: từng ngày, giờ vào, giờ về, số giờ và tổng tháng.
- Quản lý xem bảng công của những người thuộc đơn vị mình phụ trách. Quản lý sửa được giờ vào và giờ về khi nhân viên quên bấm, bắt buộc ghi lý do, và lần sửa được ghi vào nhật ký thao tác.
- Thêm bảng mới `cham_cong` và quyền mới `ChamCong:Sua`.

Không làm ở thay đổi này: lịch xếp ca và tính đi muộn hoặc về sớm, tính lương, xuất Excel cho kế toán, chống chấm hộ bằng vị trí hoặc ảnh. Các phần này chờ chủ chốt câu hỏi ở `design.md` rồi tách thẻ riêng.

## Capabilities

### New Capabilities
- `cham-cong`: ghi lượt vào làm và tan làm của nhân viên theo cửa hàng, xem bảng công tháng, quản lý sửa giờ có lý do.

### Modified Capabilities

Không có. Khối "Công việc của tôi" ở `/tai-khoan` chưa có đặc tả riêng, nên các nút chấm công được mô tả trong đặc tả `cham-cong`.

## Impact

- **Tác nhân:** mọi nhân viên có phân công (chấm công và xem công của mình); quản lý (xem và sửa trong phạm vi đơn vị); chủ doanh nghiệp (xem tất cả).
- **Vào từ đâu:** khối "Công việc của tôi" ở `/tai-khoan`; trang quản trị có thêm mục "Bảng công" trong nhóm "Tổ chức".
- **Mã:** mô-đun `Nen` thuộc nhóm "Nhân viên và hệ thống" (Con 1), thêm `Actions/ChamCong`, `Support/BangCong`, mô hình `ChamCong` cùng quy tắc phân quyền, và một trang Filament. Trang `resources/views/pages/⚡tai-khoan.blade.php` thêm nút chấm công.
- **Cơ sở dữ liệu:** thêm bảng `cham_cong`. Đang trước khi chạy thật nên viết thẳng tệp tạo bảng, không cần bổ sung dữ liệu cũ. `RoleSeeder` thêm quyền `ChamCong:Sua` cho vai trò Quản lý.
- **Tiêu chí nghiệm thu:**
  - Thu ngân bấm "Vào làm" rồi "Tan làm" thì bảng công tháng hiện đúng một dòng và đúng số giờ.
  - Nhân viên đã vào làm mà bấm "Vào làm" lần nữa thì bị từ chối kèm thông báo tiếng Việt.
  - Quản lý A01 sửa được giờ của nhân viên A01 nhưng không sửa được giờ của nhân viên B02, kể cả khi mở thẳng đường dẫn.
  - Nhân viên tự đổi mã người trên đường dẫn thì vẫn chỉ thấy công của mình.
