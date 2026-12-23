# Đề xuất

## Why

Hàng trên kệ cần tem có tên, giá và mã vạch để quét khi bán và kiểm kê (KHO-15). Chưa có chỗ nào in tem và chưa biến thể nào có mã vạch.

## What Changes

- Thêm trang "In tem" mở từ từng dòng sản phẩm: chọn số tem cho mỗi biến thể, xem trước, in bằng hộp in của trình duyệt.
- Tem cuộn 50×30 mm, mỗi hàng một tem, mã Code 128 bằng thư viện đã cài.
- Mã trên tem là mã vạch của biến thể, chưa có thì dùng mã hàng.

**Tác nhân:** người có quyền xem sản phẩm (`View:SanPham`); hiện chỉ có chủ doanh nghiệp.

**Phạm vi:** không ghi mã vạch vào dữ liệu, không đổi cấu trúc dữ liệu, không thêm thư viện, không đổi quyền vai trò, không làm ô quét bán hàng (QUAY-02).

**Tiêu chí nghiệm thu (theo thẻ):** tem in ra quét lại đúng biến thể.
