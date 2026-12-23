# Đề xuất

## Why

Một tỉnh có cửa hàng của nhiều chuỗi. Cần một người quản lý tỉnh quản tất cả cửa hàng đó và quản lý của chúng, và thấy cửa hàng nào kinh doanh tốt nhất. Cây tổ chức hiện đặt vùng bên trong từng chuỗi, nên không ai (trừ chủ) thấy được cửa hàng của hai chuỗi cùng lúc.

## What Changes

- Thêm loại đơn vị **Tỉnh / Thành phố**, đặt ngay dưới doanh nghiệp.
- Mỗi cửa hàng được chủ gắn vào một tỉnh. Cửa hàng vẫn nằm trong chuỗi như cũ.
- Người làm tại đơn vị tỉnh thấy và quản mọi cửa hàng gắn với tỉnh đó, của mọi chuỗi; bổ nhiệm và sửa được quản lý, nhân viên của các cửa hàng ấy.
- Thêm trang **Xếp hạng cửa hàng** trong `/admin`: theo doanh thu trong kỳ, mỗi người chỉ thấy cửa hàng trong phạm vi của mình.

**Tác nhân:** chủ doanh nghiệp (tạo tỉnh, gắn cửa hàng, bổ nhiệm quản lý tỉnh), quản lý tỉnh, quản lý chuỗi, vùng, cửa hàng, kế toán.

**Đã chốt:** quản lý tỉnh quản mọi chuỗi trong tỉnh; đo bằng doanh thu.

**Ngoài phạm vi:** chỉ tiêu, lãi gộp, biểu đồ, xuất tệp; màn hình bán hàng tại quầy.

**Lưu ý trước khi duyệt:** hiện chưa có đơn nào hoàn thành được (chưa có bán hàng tại quầy, màn hình xử lý đơn trực tuyến chưa làm), nên bảng xếp hạng sẽ toàn số 0 cho đến khi một trong hai phần đó chạy.

**Tiêu chí nghiệm thu:**

1. Quản lý tỉnh thấy cửa hàng của cả hai chuỗi trong tỉnh mình, không thấy và không mở thẳng được cửa hàng tỉnh khác.
2. Quản lý tỉnh bổ nhiệm được quản lý cửa hàng trong tỉnh, không bổ nhiệm được người ngang mình ở cấp tỉnh.
3. Quản lý chuỗi, vùng, cửa hàng giữ nguyên phạm vi như trước.
4. Xếp hạng tính đúng doanh thu đơn hoàn thành trong kỳ, đã trừ hàng trả.

## Năng lực

### Năng lực mới

- `quan-ly-tinh`: phạm vi và quyền của người quản lý theo tỉnh.
- `xep-hang-cua-hang`: xếp hạng cửa hàng theo doanh thu.

### Năng lực sửa đổi

Không có đặc tả chính nào về cơ cấu tổ chức; quy tắc hiện ở `docs/nghiep-vu.md` mục 2 và 3, sẽ cập nhật.

## Tác động

`app/Enums/OrgUnitType.php`, `app/Models/OrgUnit.php`, `app/Models/User.php`, `app/Filament/`, `database/migrations` (bảng `org_units`), `database/seeders/`, kiểm thử phạm vi, `docs/`.
