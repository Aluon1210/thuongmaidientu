# Hợp đồng giữa phần máy chủ và giao diện

**Trạng thái:** khung, chưa có hợp đồng của thẻ nào. Con 2 bổ sung theo từng thẻ, trước khi giao phần của mình cho con 1 hoặc con 3. Riêng KH-04 và ND-07 do con 1 ghi, vì con 1 làm trước. Phân công ở [phan-cong-the.md](phan-cong-the.md).

Phần lớn giao diện (Filament, Livewire) gọi thẳng lớp PHP, không qua đường dẫn. Vì vậy hợp đồng thường là **một hàm**: tham số, kết quả, lỗi, quyền. Chỉ ghi đường dẫn khi có nơi bên ngoài gọi vào, ví dụ nhà cung cấp QR báo tiền.

## 1. Quy ước chung

Rút từ mã đang có, thẻ mới làm theo:

- **Kiểm ở máy chủ.** Hàm nghiệp vụ tự kiểm quyền, phạm vi đơn vị và trạng thái. Giao diện ẩn nút chỉ để dễ dùng, không thay cho phép kiểm.
- **Sai dữ liệu hoặc sai trạng thái:** ném `ValidationException`, khóa là tên ô trên biểu mẫu, nội dung là câu tiếng Việt hiện thẳng cho người dùng.
- **Không có quyền hoặc ngoài phạm vi:** ném `AuthorizationException`.
- **Tiền:** số nguyên, đơn vị đồng.
- **Thời gian:** lưu theo giờ `UTC`, hiện và tính kỳ theo giờ Việt Nam.
- **Giá vốn, số CCCD, email khách:** không trả về cho màn hình không cần; nếu có trả về thì ghi rõ trong hợp đồng.
- **Đổi hợp đồng đã giao:** sửa ở đây trong cùng lần lưu phiên bản với mã, và ghi nơi gọi bị ảnh hưởng.

## 2. Mẫu

Chép mẫu này xuống phần 3. Dòng nào không áp dụng thì ghi "không có".

```markdown
### <MÃ THẺ> · <Tên>

**Trạng thái:** đang viết | đã giao, <ngày>

#### `<Lớp>::<hàm>(<tham số>): <kết quả>`

- **Dùng để:**
- **Quyền và phạm vi:**
- **Tham số:** tên, kiểu, bắt buộc hay không, giới hạn
- **Kết quả:** kiểu, từng trường
- **Lỗi:** khóa → câu báo, khi nào
- **Dữ liệu trống:** trả về gì
- **Ghi vào:** bảng nào, có nằm trong một giao dịch không
- **Bấm hai lần hoặc hai người cùng bấm:** kết quả
- **Nơi gọi:**
- **Kiểm thử:**
```

Đường dẫn gọi từ bên ngoài thì thêm: phương thức và địa chỉ, cách xác thực, dữ liệu gửi mẫu, mã trả về khi thành công và khi lỗi.

## 3. Hợp đồng theo thẻ

Xếp theo thứ tự thẻ trong [phan-cong-the.md](phan-cong-the.md). Chưa có mục nào.
