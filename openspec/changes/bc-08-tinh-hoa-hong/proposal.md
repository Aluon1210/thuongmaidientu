## Why

Chủ đã đặt quy tắc hoa hồng (BC-07) nhưng hệ thống chưa tính hoa hồng cho đơn nào, nên kế toán và nhân viên không có số để xuất và xem (BC-09, BC-10).

## What Changes

- Bảng mới `hoa_hong`: hoa hồng theo dòng đơn, chép lại mức và người bán lúc tính.
- Đơn tại quầy có người bán hoàn thành thì ghi hoa hồng; đơn trả ghi dòng âm vào tháng trả; đơn hủy ghi dòng âm.
- Đổi người bán (BC-03) thì hoa hồng chuyển theo.
- Lệnh `hoa-hong:tinh-bu` tính bù đơn cũ, chạy lại không cộng thêm.

Tác nhân: nhân viên bán tại quầy (được tính), quản lý (đổi người bán). Không có màn hình mới.

Ngoài phạm vi: xuất Excel (BC-09), trang xem tạm tính (BC-10), hoa hồng đơn trực tuyến (chưa có người bán), thưởng quản lý theo % chỉ tiêu, tính lương.

Tiêu chí nghiệm thu: đơn 1.000.000đ giảm 10%, mức 5% ra 45.000đ; đổi quy tắc không đổi số cũ; trả một nửa thì trừ một nửa vào tháng trả.
