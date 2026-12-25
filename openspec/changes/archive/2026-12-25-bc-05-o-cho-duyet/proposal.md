## Why

Người duyệt mở trang đầu không biết có phiếu nào đang chờ mình, phải nhìn số trên menu hoặc chuông.

## What Changes

- Thêm ô "Chờ duyệt" vào hàng ô số của bảng tổng quan: số phiếu đang chờ người xem duyệt, bấm vào mở trang "Chờ duyệt" (KHO-07).

**Tác nhân:** chủ, quản lý (người có quyền duyệt chứng từ). **Vào từ:** trang đầu `/admin`.

**Tiêu chí nghiệm thu:** số trên ô bằng số dòng ở trang "Chờ duyệt", theo đơn vị đang làm việc; bấm vào mở trang đó; thu ngân không thấy ô này.

**Ngoài phạm vi:** duyệt ngay trên bảng tổng quan, đổi trang "Chờ duyệt" hay cách đếm phiếu, quyền mới.

## Năng lực bị đổi

- `bang-tong-quan`

## Ảnh hưởng

`BangTongQuan`, `SoLieuTongQuan`, `TongQuanTest` và tài liệu. Không đổi cơ sở dữ liệu, quyền hay hợp đồng của `ChoDuyet`.
