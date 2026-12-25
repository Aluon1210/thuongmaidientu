# Rà soát và kiểm chứng

## Phạm vi đã triển khai

- `SanPhamForm` bật đúng cấu hình `baiViet: true` của `KhungSoan`, đổi nhãn và thêm hướng dẫn. Mô-đun bài viết dùng cùng mã hiện có, không có bản sao bộ soạn.
- `MoTaSanPham::hien` dùng `NoiDungBaiViet::hien` sau khi chuyển mô tả cũ thành HTML. Mã đọc trang sản phẩm và SEO tiếp tục đi qua điểm này.
- Giữ cột dữ liệu, quyền, giới hạn độ dài và các nút lưu hiện có. Không cần tệp thay đổi cơ sở dữ liệu hay thay tài nguyên giao diện.
- Cập nhật `docs/bai-viet.md` và mục sản phẩm trong `docs/nghiep-vu.md`.

## Kết quả tự động ngày 25/12/2026

- Nhóm `ThemSanPhamTest`, `TrangSanPhamTest`, `ProductAdminTest`, `BaiVietWordpressTest`, `OrgScopeTest`: lần chạy gồm 67 kiểm thử, 66 đạt; kiểm thử mới ban đầu kỳ vọng màu nguyên văn `red` trong khi Filament chuẩn hóa màu sang `oklch`. Đã sửa kiểm thử để kiểm tra mã màu được chọn và thuộc tính màu sau chuẩn hóa.
- Chạy lại riêng `test_mo_ta_nhu_bai_viet_luu_mo_lai_va_hien_dinh_dang_an_toan`: đạt, 31 xác nhận. Kiểm tra tạo, nạp lại, lưu lần hai, thứ tự nội dung, ảnh, căn lề, màu, tô nền, giữ ảnh đang dùng và lọc nội dung không an toàn.
- Pint trên ba tệp PHP thay đổi: đạt.
- PHPStan toàn dự án: đạt, không có lỗi.
- `openspec validate mo-ta-san-pham-dung-bo-soan-bai-viet --strict`: đạt.
- `git diff --check`: đạt.
- `composer ci:check`: đạt, mã kết thúc 0. Pint đạt; PHPStan không có lỗi; PHPUnit chạy 543 kiểm thử, 523 đạt, 20 bỏ qua, 3.802 xác nhận; thời gian PHPUnit khoảng 581 giây. Lượt này bao gồm toàn bộ các kiểm thử liên quan sau khi sửa kỳ vọng màu.

## Kiểm tra trình duyệt

Chạy ngày 25/12/2026 trên máy chủ thử cục bộ với cơ sở dữ liệu tạm và tài khoản chủ mẫu, không dùng cơ sở dữ liệu `khoinghiep`.

- Trang sửa sản phẩm: tiêu đề, in đậm, canh giữa, nút chuyển khối lên, phím Alt + ↓, chèn ảnh từ kho (tự lấy mô tả ảnh), kéo góc ảnh thu nhỏ còn 326 điểm ảnh. Bấm Cập nhật rồi mở lại: đúng thứ tự, định dạng và cỡ ảnh.
- Trang khách ở bề rộng 375, 777 và 1366 điểm ảnh: không tràn ngang, ảnh co theo khung và giữ tỷ lệ. Nút Xem thêm / Thu gọn thử ở bề rộng 375: chạy đúng.
- Mô tả văn bản cũ giữ xuống dòng, mô tả rỗng không hiện gì (gọi trực tiếp `MoTaSanPham::hien`).
- Chưa thử bằng chuột: kéo khối bằng tay nắm ⠿, màu chữ và tô nền; màu chữ và tô nền đã có trong kiểm thử tự động.
