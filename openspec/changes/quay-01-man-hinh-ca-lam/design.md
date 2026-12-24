## Context

`CaLamViec::mo`, `dong`, `dangMo` đã có, tự kiểm quyền, phạm vi và tiền. Thu ngân dùng máy tính bảng, đứng ở quầy.

## Goals / Non-Goals

**Goals:** mở và đóng ca bằng ít thao tác, nút lớn, ô tiền bật bàn phím số, nói rõ đang ở đâu.

**Non-Goals:** đếm két và xác nhận ca (QUAY-12), đóng ca hộ, màn hình bán (QUAY-02).

## Decisions

- **Ô tiền nằm ngay trên trang**, không nằm trong hộp thoại: mở ca là gõ tiền rồi bấm một nút.
- **Ô tiền là ô chữ với bàn phím số**, không dùng ô số: ô số hiểu "500.000" là 500. Trang chỉ bỏ dấu phân nhóm khi các nhóm đúng ba chữ số; còn lại để máy chủ từ chối.
- **Đóng ca có hỏi lại**, và đóng đúng ca đang hiện trên màn hình: ca đã đóng ở máy khác thì báo, không đóng nhầm ca mới.
- **Ai vào được:** `CaLamViec::QUYEN`. Đơn vị đang làm không phải cửa hàng thì chỉ báo, không có ô mở ca.

## Đã duyệt

Chủ đồng ý kế hoạch ngày 24/12/2026.

## Kết quả thử ngày 24/12/2026

Trên `khoinghiep-con1.test`, thu ngân A01: gõ "500.000", mở ca (375 điểm ảnh, ô tiền bật bàn phím số), thấy ca đang mở (768), bấm "Đóng ca", xác nhận (1440), trang trở về ô mở ca. Không cuộn ngang. Ca thử đã đóng. Chưa thử trên máy tính bảng thật.
