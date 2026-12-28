# Đề xuất

## Why

Đơn web trả khi nhận đang hoàn được tiền mặt từ két dù tiền thu hộ của đơn đó chưa được nhận vào ca nào, nên két chi ra tiền chưa từng vào. "Hủy khoản" ở trang Hoàn tiền mặt không bắt ghi lý do, dù hàng đã vào kho mà khách không được hoàn (thẻ QUAY-18, đợt 15).

## What Changes

- Thu ngân trả hàng đơn web trả khi nhận: nếu khoản thu hộ của đơn chưa vào ca thì bị từ chối ở máy chủ, câu báo chỉ rõ phải vào mục "Ca làm" nhận tiền thu hộ trước. Nhận rồi thì trả và hoàn như trước.
- Người duyệt hủy khoản hoàn tiền mặt phải nhập lý do (tối đa 255 ký tự), kiểm ở biểu mẫu và ở máy chủ, lý do lưu vào nhật ký hoạt động.

Người dùng vào từ trang "Đổi trả hàng" (thu ngân) và trang "Hoàn tiền mặt" (người duyệt). Tiêu chí nghiệm thu: đơn thu hộ chưa nộp thì không hoàn được, nộp rồi thì hoàn được; hủy khoản không có lý do bị máy chủ từ chối; bấm hai lần chỉ một lần có tác dụng.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `ban-tai-quay`: thêm điều kiện hoàn tiền mặt cho đơn thu hộ và lý do bắt buộc khi hủy khoản hoàn.

## Impact

`TraHang`, `HoanTienMat`, `HoanTienMatQuay` và kiểm thử của hai luồng này. Không đổi cấu trúc dữ liệu, quyền hay đường dẫn. Phần nhận tiền thu hộ (QUAY-13) giữ nguyên.
