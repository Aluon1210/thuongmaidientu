## Khảo sát và tái dùng

- Máy chủ: `HangTaiQuay::quet`, `timTen`, `gio` (mục 4, đã gộp). Nhắc mở ca: `CaLamViec::dangMo`; quyền và cửa hàng: `CaLamViec`.
- Màn hình mẫu: `CaLamCuaToi`, `ConHang` (kiểu viết trực tiếp trong trang, không có tệp CSS riêng cho trang quản trị).
- Thiết kế do CON 1 trình, chủ duyệt "Làm cho tôi" lúc 14:46 ngày 24/12/2026, chọn "Thêm giữ giỏ" (`docs/lich-su-duyet-thay.md`).

## Quyết định

- **Giỏ** nằm trong bộ đệm, khóa theo phiên đăng nhập, người và cửa hàng, chỉ gồm mã biến thể và số lượng. Không ghi vào phiên: chuông thông báo hỏi lại mỗi 30 giây và Laravel ghi đè cả phiên, có thể làm mất món vừa quét. Không có thuộc tính công khai nào chứa giỏ hay giá, nên trình duyệt không sửa được.
- **Một hàng đợi ở trình duyệt** cho mọi thay đổi giỏ (quét, thêm, cộng, trừ, sửa số, xóa). Livewire gộp các lời gọi giống hệt nhau đang chờ, nên không xếp hàng thì quét nhanh hai lần cùng mã có thể chỉ tính một.
- **Ô quét** `inputmode="none"` để không bật bàn phím ảo; `wire:ignore` để vẽ lại không xóa chữ đang gõ. Phím gõ khi con trỏ ở ngoài mọi ô nhập cũng dồn vào ô này, nên máy quét không phụ thuộc con trỏ.
- Hàng ngừng bán, đã xóa hoặc cửa hàng bỏ chọn thì tự ra khỏi giỏ và hiện tên. Hàng chỉ thiếu số lượng thì giữ, báo lỗi trên dòng, vẫn cho giảm.
- Chưa chừa nút thu tiền (không đặt nút giả); chỗ dưới tổng tiền dành cho QUAY-03.

## Trạng thái và thiết bị

- Đơn vị đang làm không phải cửa hàng hoặc không được bán: trang chỉ hiện lý do.
- Kết quả quét: một dòng lớn, chữ "Đã thêm" màu xanh hoặc "Chưa thêm" màu đỏ, không chỉ dựa vào màu; `role="status"`.
- Mất mạng khi quét: báo mã chưa thêm, hàng đợi chạy tiếp.
- Máy tính bảng hai cột, điện thoại xếp dọc (lưới tự xuống hàng).

## Đã kiểm trên trình duyệt (24/12/2026)

Máy chủ riêng với SQLite, không dùng cơ sở dữ liệu chung. 375, 768 và 1024 điểm ảnh, không tràn ngang, không lỗi JavaScript. Hai lần quét liền cùng mã ra số 2; quét năm lần tức thì cộng đúng 5; bấm "+" ba lần tức thì cộng đúng 3; quét khi con trỏ ở ngoài mọi ô vẫn vào giỏ; gõ tìm tên không bị giành con trỏ; số vượt tồn bị từ chối; tải lại còn giỏ.

## Cách chủ thử mục 1.5 (iPad và máy tính bảng Android, máy quét thật)

1. Nối máy quét (Bluetooth hoặc USB) ở chế độ bàn phím, đặt gửi phím Enter sau mỗi mã.
2. Đăng nhập tài khoản thu ngân, mở "Bán hàng". Không chạm vào ô nào, quét một mã: hàng phải vào giỏ, bàn phím ảo không bật.
3. Quét nhanh cùng một mã năm lần: số lượng phải là 5.
4. Quét một mã lạ: báo đỏ, giỏ giữ nguyên.
5. Sửa số lượng rồi bấm Xong trên bàn phím, sau đó quét tiếp: hàng vẫn vào giỏ.
6. Gõ tên hàng ở ô tìm, chọn một món: món vào giỏ, ô tìm trống lại.
7. Tải lại trang: giỏ còn nguyên. Ghi lại bước nào trượt, trên máy nào.
