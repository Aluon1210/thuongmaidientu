# Đối chiếu chuyển khoản tự gõ

## Why

Chưa nối ngân hàng (chờ QĐ-13), thu ngân tự gõ mã giao dịch và số tiền khi khách chuyển khoản. Mã gõ bừa hoặc tiền chưa về vẫn hoàn thành được đơn, và chưa có chỗ nào để kế toán ghi lại kết quả so với sao kê. Khi gõ trùng mã, thông báo chỉ nói "đã dùng", không cho biết đơn nào.

## What Changes

- Mã giao dịch chuyển khoản gõ tay (khoản thu) không trùng trong toàn công ty; bị từ chối thì thông báo nêu đơn đã dùng mã đó.
- Trang mới "Đối chiếu chuyển khoản": các khoản gõ tay đã gắn đơn, gồm ngày, cửa hàng, người gõ, đơn, mã, số tiền. Kế toán và chủ bấm "Đã khớp sao kê" hoặc "Không thấy tiền" (bắt buộc ghi chú); lưu người và giờ bấm.
- Quản lý cửa hàng xem được trong phạm vi đơn vị mình, không bấm được.
- "Không thấy tiền" chỉ đánh dấu: không hủy đơn, không trừ tiền, không đổi tiền két.
- Ngân hàng báo lại đúng mã và số tiền của khoản gõ tay thì khoản đó tự thành "khớp".

Tác nhân: thu ngân (gõ mã), kế toán và chủ (đối chiếu), quản lý cửa hàng (xem và xử lý ngoài phần mềm).

Không làm: nối ngân hàng, nhập sao kê từ tệp, đối chiếu khoản thẻ và ví điện tử (không có mã), sửa số tiền hay mã đã ghi, sửa luồng hoàn tiền (thay đổi `tra-hang-don-truc-tuyen` đang làm phần đó).

Tiêu chí nghiệm thu: các kịch bản trong đặc tả `doi-chieu-chuyen-khoan` có kiểm thử đạt.
