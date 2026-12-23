# Thiết kế

## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `NhapHang::duyet`, `tuChoi`, `duocDuyet`; cách làm nút kèm lý do và ghi nhớ trạng thái đang xem của `ViewDonHang`.

## Quyết định

- Nút hiện theo quyền lúc mở trang (`duocXet`), không theo cơ sở dữ liệu lúc bấm, để người bấm sau được báo thay vì không có gì xảy ra.
- Trang nhớ `updated_at` đang xem; khác thì không duyệt, không từ chối, để không ai duyệt số chưa nhìn thấy.
- Câu xác nhận "Hoàn thành" so tổng trên màn hình với hạn mức trong Cài đặt; thông báo sau đó theo `trang_thai` máy chủ trả về.
- Lý do từ chối ở dòng phụ dưới tiêu đề trang sửa và trang xem.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 1: "Duyệt kế hoạch", gồm việc thử một phiếu thật trên cơ sở dữ liệu dùng chung rồi xóa.

## Kết quả rà soát và kiểm thử (23/12/2026)

- `PhieuNhapManHinhTest` (11 kiểm thử) đạt, gồm: đúng bằng hạn mức thì nhập kho, vượt 1đ thì chờ duyệt; từ chối thiếu lý do; người lập không thấy nút, quản lý thấy; trang cũ không duyệt được bản phiếu đã đổi.
- Trên `khoinghiep-con1.test` bằng tài khoản chủ: phiếu 27.500.000đ chuyển chờ duyệt, từ chối kèm lý do, gửi lại, duyệt. Tồn A01 từ 2 lên 3, giá vốn 18.392.000đ thành 20.594.667đ, một dòng sổ kho. Xem ở 375, 768, 1440px.
- Quản lý cửa hàng A01 mở danh sách phiếu nhập bị 403 và không thấy mục trên thanh bên (chờ KHO-05).
- Dữ liệu thử đã xóa bằng SQL; tồn và giá vốn trả về như cũ.
- Đã bỏ kiểu "không tự tắt" của thông báo chờ duyệt vì che tiêu đề trên điện thoại; dòng phụ trên trang đã nói điều đó.

