## Why

Mọi lần bán đều phải có hóa đơn điện tử (thẻ HD-02; bán lẻ trực tiếp thuộc diện hóa đơn từ máy tính tiền). Hiện đơn hoàn thành không lập hóa đơn nào.

## What Changes

- Bảng mới `hoa_don_dien_tu`: mỗi đơn bán một dòng, giữ số, mã tra cứu, trạng thái, lỗi, số lần gửi và thông tin người mua.
- Nghe `DonHoanThanh`, gửi qua hàng đợi sau khi giao dịch bán xong; lịch cuối ngày gửi nốt.
- Hộp thu tiền tại quầy thêm ô người mua (không bắt buộc).
- Trang "Hóa đơn chưa gửi được" có nút "Gửi lại" (quyền `XuLy:HoaDon`).
- Hóa đơn giấy in số và mã tra cứu, chưa có thì in "Hóa đơn điện tử đang gửi".

- Cùng trang đó có nút "Sửa người mua" cho hóa đơn đang lỗi (bên nhận từ chối vì sai thông tin): sửa, ghi nhật ký, gửi lại.

Tác nhân: thu ngân (bán, nhập người mua), kế toán và quản lý (xem lỗi, gửi lại). Vào từ màn "Bán hàng" và nhóm menu "Bán hàng".

Ngoài phạm vi: đường gửi thật (QĐ-14), điều chỉnh khi trả hoặc hủy (HD-03), sửa người mua của hóa đơn đã phát hành, lập bù cho đơn đã xong trước khi có chức năng.

Nghiệm thu: đường truyền hỏng vẫn bán được; gửi lại ba lần chỉ ra một hóa đơn; đơn hai mức thuế ghi đủ; đơn trả, hủy không hỏng.
