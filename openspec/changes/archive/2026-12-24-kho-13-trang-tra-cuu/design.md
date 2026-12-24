## Khảo sát

`CodeGraph` không kết nối được nên tìm bằng tìm kiếm văn bản. Áp dụng kỹ năng `thiet-ke-chuc-nang`. `App\Support\TraCuuConHang` đã có `tim`, `noiCon` và tự chặn người không phải nhân viên; trang chỉ gọi và hiển thị, không truy vấn tồn.

## Trang

- Menu "Kho" → "Còn hàng ở đâu". Mở cho mọi vai trò: trang nằm trong `filament-shield.pages.exclude`.
- Một ô tìm, Enter để tìm; sau khi tìm, chữ trong ô được bôi đen để lần quét kế ghi đè.
- Một kết quả thì hiện cửa hàng luôn; nhiều kết quả thì danh sách nút chọn (tối đa 20, có ghi chú khi chạm trần).
- Mỗi cửa hàng một thẻ: tên, số còn, địa chỉ, điện thoại bấm gọi được, khoảng cách, "Nơi bạn đang làm". Thiếu tọa độ nơi đang làm thì ghi "xếp theo tên".
- Ba câu trả lời: mã lạ, mặt hàng ngừng bán (không gọi `noiCon`), không cửa hàng nào còn.
- 375 điểm ảnh: mọi thứ xếp một cột.

Số còn là lúc tìm; tìm lại để xem số mới.

## Quyền, rủi ro, quay lui

Không thêm quyền. Quay lui bằng cách gỡ mã.

## Phê duyệt

**Đã duyệt:** người yêu cầu đồng ý trực tiếp trong phiên ngày 24/12/2026 ("Đồng ý làm") với kế hoạch KHO-13 mục 1.

## Kết quả thử trên trang thật (24/12/2026)

`http://khoinghiep-con1.test`, tài khoản thu ngân A01, 375 và 1440 điểm ảnh. Chỉ đọc, không tạo dữ liệu.

- Gõ tên: 20 mặt hàng để chọn; chọn xong trang cuộn tới kết quả. Gõ mã hàng: hiện cửa hàng ngay. Không cuộn ngang.
- Cửa hàng A01 đứng đầu, ghi "Nơi bạn đang làm". Dữ liệu mẫu chưa có địa chỉ, điện thoại nên hiện "Chưa có"; liên kết gọi điện kiểm bằng `ConHangManHinhTest`.
- Chưa thử máy quét thật và điện thoại thật.
