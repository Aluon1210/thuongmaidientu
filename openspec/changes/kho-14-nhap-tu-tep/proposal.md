# Đề xuất

## Why

Đưa hàng nghìn sản phẩm và tồn đầu kỳ vào hệ thống bằng cách gõ từng biểu mẫu thì không làm nổi (KHO-14). Chưa có chỗ nhập từ tệp.

## What Changes

- Thêm trang "Nhập từ tệp" mở từ danh sách sản phẩm: tải mẫu `.xlsx`, tải tệp lên, xem trước lỗi theo dòng, nút "Nhập" chỉ bật khi hết lỗi.
- Ghi tất cả trong một giao dịch: sản phẩm, biến thể và tồn đầu kỳ (qua `NhapTonDauKy`). Sai một dòng thì không ghi dòng nào.
- Sản phẩm nhập vào ở trạng thái bản nháp.

**Tác nhân:** văn phòng, người có quyền tạo sản phẩm (`Create:SanPham`); muốn nhập tồn thì cần thêm `NhapTonDauKy:SanPham` ở đơn vị gốc, đúng như màn hình sửa sản phẩm.

**Vào từ đâu:** Hàng hóa → Sản phẩm → nút "Nhập từ tệp". Luồng thêm, sửa sản phẩm và nhập tồn đầu kỳ từng sản phẩm không đổi.

**Phạm vi:** không cập nhật sản phẩm đã có, không nhập ảnh, không tự tạo nhóm hàng, không đổi cấu trúc dữ liệu, quyền vai trò hay cách tính giá vốn.

**Tiêu chí nghiệm thu (theo thẻ):** tệp 100 sản phẩm nhập đủ và tồn bằng tổng sổ kho; một dòng sai thì không thêm sản phẩm nào và chỉ đúng số dòng; nhập lại cùng tệp bị từ chối vì trùng mã hàng.
