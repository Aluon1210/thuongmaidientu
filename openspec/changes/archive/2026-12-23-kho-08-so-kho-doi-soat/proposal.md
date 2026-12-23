## Why

Số tồn (`ton_kho`) phải luôn bằng tổng sổ kho (`bien_dong_kho`). Chưa có chỗ nào kiểm điều đó, nên lệch thì không ai biết.

## What Changes

- Thêm phép đối soát: liệt kê các cặp đơn vị và biến thể có tồn khác tổng sổ kho, trong phạm vi người xem.
- Thêm mô hình chỉ đọc `BienDongKho` và quy tắc xem sổ kho (`ViewAny:BienDongKho`, `View:BienDongKho`) để trang xem sổ kho dùng.

**Tác nhân:** người có quyền xem sổ kho. **Tiêu chí nghiệm thu:** dòng cố ý làm lệch được liệt kê; không lệch thì danh sách rỗng; không có quyền hoặc khác cửa hàng thì không thấy.

**Ngoài phạm vi:** trang xem sổ kho, bộ lọc, mở chứng từ gốc, hiện cảnh báo (phần giao diện của thẻ); gán quyền cho vai trò mẫu (KHO-05); tự sửa số lệch; chạy theo lịch.

## Năng lực mới

- `so-kho`

## Ảnh hưởng

`app/Support/`, `app/Models/`, `app/Policies/`, `tests/`, `docs/api-contract.md`. Không đổi cấu trúc dữ liệu, không thêm thư viện.
