# Danh sách việc

## 1. Chặn hoàn tiền thu hộ chưa vào ca

- [x] 1.1 Kiểm ở `TraHang::khoanHoan`, thêm kiểm thử chưa nộp bị từ chối, nhận vào ca rồi trả được; `TraHangDonTrucTuyenTest` đạt
- [x] 1.2 Sửa kiểm thử cũ trong `HoanTienMatTest` đang trả đơn thu hộ chưa vào ca; kiểm thử trả hàng khác đạt

## 2. Lý do khi hủy khoản

- [x] 2.1 `HoanTienMat::duyet` bắt lý do khi hủy và ghi nhật ký; kiểm thử thiếu lý do, có lý do, bấm hai lần đạt
- [x] 2.2 `HoanTienMatQuay` thêm ô lý do ở hộp "Hủy khoản"; kiểm thử qua trang thật (Livewire) đạt
