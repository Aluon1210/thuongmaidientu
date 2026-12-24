## Khảo sát

`CodeGraph` không kết nối được nên tìm bằng tìm kiếm văn bản. Áp dụng kỹ năng `thiet-ke-chuc-nang`. Mọi thay đổi trạng thái đi qua `App\Actions\ChuyenKho`; màn hình theo mẫu phiếu nhập (`PhieuNhapHangResource`, `ViewPhieuNhapHang`).

## Màn hình

- **Danh sách** (menu "Kho"): phiếu có nơi gửi hoặc nơi nhận trong phạm vi; lọc theo trạng thái.
- **Lập, sửa nháp:** nơi gửi (trong phạm vi), nơi nhận (cùng chuỗi với nơi gửi, hoặc trong phạm vi người lập), ghi chú, dòng hàng tìm theo tên, mã hàng, mã vạch. Cho chọn cả hàng ngừng bán (có ghi chú) để rút được hàng còn tồn. Lưu xong sang trang xem; chỉ người lập sửa được.
- **Xem phiếu:** nút theo trạng thái và quyền, tính lúc mở trang để người bấm sau được báo lỗi. Duyệt, Từ chối so `updated_at`. Nhận có hộp xác nhận ghi: nhận theo phiếu, phần thiếu thì kiểm kê ở nơi nhận (QĐ-06).
- Không hiện giá vốn ở màn hình này.
- 375 điểm ảnh: bảng xếp dọc, biểu mẫu một cột.

## Quyền, rủi ro, quay lui

Không thêm quyền; bốn quyền `PhieuChuyenKho` chuyển từ khai tay sang tài nguyên. Quay lui bằng cách gỡ mã.

## Phê duyệt

**Đã duyệt:** người yêu cầu đồng ý trực tiếp trong phiên ngày 24/12/2026 ("Đồng ý làm"), thử trên trang thật chỉ lập nháp rồi hủy.

## Kết quả thử trên trang thật (24/12/2026)

`http://khoinghiep-con1.test`, quản lý Chuỗi A, 375 và 1440 điểm ảnh, không cuộn ngang. Lập phiếu nháp #1 (Kho Chuỗi A → A01, 1 cái `SP001-01`) rồi hủy; phiếu còn lại ở trạng thái "Đã hủy" trong cơ sở dữ liệu chung, không đổi tồn. Duyệt, nhận và liên kết Sổ kho kiểm bằng `ChuyenKhoManHinhTest`.
