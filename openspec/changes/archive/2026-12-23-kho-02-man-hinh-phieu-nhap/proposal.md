# Đề xuất

## Why

Phần máy chủ của phiếu nhập hàng (KHO-02) đã có nhưng chưa có màn hình để lập và hoàn thành phiếu.

## What Changes

- Thêm mục "Phiếu nhập hàng" trong nhóm "Kho": danh sách, lập phiếu, sửa bản nháp, xem phiếu đã hoàn thành.
- Một ô quét hoặc tìm mặt hàng theo tên, mã hàng, mã vạch.
- Nút "Hoàn thành" lưu dữ liệu đang hiện rồi mới ghi kho.
- Tách phép làm tròn thuế trong `NhapHang` thành hàm dùng chung cho số xem trước.

**Tác nhân:** người có quyền phiếu nhập trong phạm vi đơn vị; hiện chỉ có chủ doanh nghiệp (vai trò mẫu chờ KHO-05).

**Phạm vi:** không làm duyệt theo hạn mức (KHO-03), công nợ, phiếu chi (KHO-04), quyền vai trò mẫu (KHO-05), in phiếu.

**Tiêu chí nghiệm thu (theo thẻ):** nháp → hoàn thành tăng tồn và tính lại giá vốn; phiếu hoàn thành không sửa được; thủ kho A01 không mở được phiếu của B01.
