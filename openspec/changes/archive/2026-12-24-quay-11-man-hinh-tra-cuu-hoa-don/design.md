## Context

Hợp đồng ở `docs/api-contract.md`, mục QUAY-11. Người dùng: nhân viên quầy đang đứng trước khách, gõ hoặc quét mã; dùng cả máy tính và điện thoại.

## Decisions

- Theo trang "Còn hàng ở đâu": một ô, Enter là tìm (máy quét tự gửi Enter), tìm xong bôi đen chữ để lần quét sau ghi đè.
- Từ khóa không lên địa chỉ trang. Kết quả `#[Locked]`. Trang không tự truy vấn, chỉ gọi `TraCuuHoaDon::tim`.
- Mỗi hóa đơn một khối: mã, cửa hàng, ngày mua; mỗi món: số lượng, số đã trả, sê-ri, bảo hành (còn đến ngày nào, hết hạn, không bảo hành) bằng chữ kèm màu.
- Gõ sai, gõ thiếu, không có, đơn chưa hoàn thành dùng chung một câu, để không lộ đơn đang có.
- `canAccess()` theo `TraCuuHoaDon::QUYEN`; không khai quyền lần hai.

## Thử trên trang thật (24/12/2026)

Tra `DH000003` (đơn có sẵn): gõ rồi Enter ra đúng cửa hàng, ngày mua, sê-ri, hạn bảo hành; chữ trong ô được bôi đen, địa chỉ trang không đổi. 1280 và 375 điểm ảnh không cuộn ngang. Không tạo dữ liệu thử. Chưa thử bằng máy quét thật và điện thoại thật.

## Phê duyệt

CON TỔNG giao, 24/12/2026: thiết kế đúng hợp đồng thì làm luôn.
