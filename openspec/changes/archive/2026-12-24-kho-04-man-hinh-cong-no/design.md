# Thiết kế

## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `ChiNhaCungCap::ghi`, `NhaCungCap::kemCongNo()`, `PhieuChiNhaCungCapPolicy`, cách làm nút của `ViewDonHang`, `DonCuaKhach::tien`.

## Quyết định

- Trang công nợ mang khóa trang `cong-no`, không phải `view`, để nút "Xem" và bấm vào dòng của người không có quyền công nợ không bị đưa tới trang 403.
- Một cổng cho mọi chỗ: `can('viewAny', PhieuChiNhaCungCap::class)`. Lịch sử phiếu nhập không lọc theo đơn vị đang chọn, để khớp số nợ toàn công ty.
- Hai bảng lịch sử là bảng quan hệ của Filament (phân trang sẵn).
- Ghi hoặc xóa xong thì tải lại trang, để ba số tổng và hai bảng cùng mới.

## Phê duyệt

**Đã duyệt ngày 24/12/2026** trong phiên Con 1: "Làm đủ, có nút xóa cho chủ, thử trên trang thật rồi dọn", gồm chèn bằng SQL một nhà cung cấp và hai phiếu thử trên cơ sở dữ liệu dùng chung.

## Kết quả rà soát và kiểm thử (24/12/2026)

- `CongNoManHinhTest` (4 kiểm thử) đạt: 30 + 20 triệu, trả 35 còn 15; chi quá nợ và ngày tương lai bị báo; chỉ chủ xóa; người ở cửa hàng dù có quyền cũng không thấy.
- Trên `khoinghiep-con1.test` bằng tài khoản chủ, với một nhà cung cấp và hai phiếu 30, 20 triệu chèn bằng SQL: cột còn nợ 50.000.000đ; chi 60 triệu bị từ chối; chi 35 triệu còn 15.000.000đ; xóa phiếu chi thì nợ về 50.000.000đ. Quản lý cửa hàng nhận 403 ở cả danh sách và trang công nợ.
- Xem ở 375, 768, 1440px. Đã sửa cột còn nợ bị cắt trên điện thoại (bảng xếp dọc) và tiêu đề hộp thoại xóa không dấu.
- Dữ liệu thử đã xóa; tồn kho và sổ kho không đổi. Dòng nhật ký hoạt động sinh ra khi thử được giữ nguyên.

