## Context

Thứ tự trong giao dịch theo mục KH-03 của `docs/api-contract.md`: khóa tồn, ghi đơn, `DoiDiem::tru`, ghi `tien_tru_diem` và `tong_tien`, ghi thanh toán, `DonHoanThanh`.

## Decisions

- Kiểm "số đang hiện cho thu ngân" bằng chính `tong_da_xem` sau khi trừ điểm: đổi giá, giỏ hay mức điểm đều bị từ chối, giao dịch quay lui cả đơn lẫn dòng điểm.
- Đổi số điện thoại thì xóa số điểm đã gõ, tránh trừ nhầm điểm của khách khác.
- Màn hình chỉ đọc số điểm theo số điện thoại, không đọc hồ sơ khách.
