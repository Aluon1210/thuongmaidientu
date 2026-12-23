# Thiết kế

## Context

Khảo sát ngày 23/12/2026:

- `DonCuaKhach::truyVan()` là ranh giới quyền xem đơn (đơn tự đặt trên trang web và đơn của khách đã xác minh số). Danh sách, chi tiết đều đi qua đó; phân trang 10 đơn.
- `don_hang.trang_thai`: `cho_xac_nhan`, `dang_giao`, `hoan_thanh`, `giao_that_bai`, `da_huy`. Đơn trả hàng có `don_goc_id`.
- Ảnh món: `bien_the.anh_id`, không có thì `san_pham.anh_dai_dien_id`; dùng cỡ `thu_nho`.
- `lich_su_diem` có bảng nhưng chưa mã nào ghi.
- Nguồn giao diện: ảnh chụp người yêu cầu gửi. Giữ màu và thẻ của `cua-hang.css`, không chép màu vàng. Kỹ năng đã gọi: `thiet-ke-chuc-nang`.

## Goals / Non-Goals

**Goals:** như đề xuất. **Non-Goals:** mục "Ngoài phạm vi".

## Màn hình

| Vùng | Nội dung | Hành động |
|---|---|---|
| Cột trái | tên, số đã xác minh (chưa có thì số tự khai), điểm | ba mục điều hướng, mục đang xem được đánh dấu |
| Đầu danh sách | "Đơn hàng đã mua", "Từ 23/12/2025 - 23/12/2026" | **Đổi**: mở hai ô ngày và nút Áp dụng |
| Tab | Tất cả · Đang tiếp nhận · Đang giao · Đã giao · Đã hủy | lọc |
| Thẻ đơn | mã (nút sao chép), trạng thái, ngày, cửa hàng, ảnh, tên món đầu, "và N món khác", tổng tiền | **Xem chi tiết** |

Máy tính: cột trái rộng khoảng 300 px, danh sách bên phải. Điện thoại: cột trái thành khối gọn ở trên, tab cuộn ngang.

Rỗng: "Không có đơn nào trong khoảng này", kèm gợi ý đổi ngày hoặc tab. Chưa xác minh số: giữ lời nhắc hiện có.

## Decisions

1. Tab và khoảng ngày nằm trên địa chỉ trang (`tab`, `tu`, `den`); giá trị lạ thì về mặc định; đổi bộ lọc thì về trang 1. Ngày tính theo giờ Việt Nam, đổi sang UTC khi truy vấn `created_at`.
2. "Đã hủy" gồm `da_huy` và `giao_that_bai`; thẻ vẫn ghi đúng "Giao không thành". Đơn trả hàng chỉ nằm ở "Tất cả".
3. Món và ảnh của các đơn trong trang đọc bằng số truy vấn cố định, chỉ theo mã đơn đã qua `truyVan()`. Không đọc giá vốn.
4. Điểm hiện khi khách đã xác minh và có ghi nhận trong `lich_su_diem`; không thì ẩn, không hiện "0 điểm" khi hệ thống chưa tích điểm.
5. Sao chép mã đơn dùng bộ nhớ tạm của trình duyệt; trang không chạy HTTPS thì dùng cách sao chép cũ. Báo "Đã chép".
6. Cột tài khoản là một thành phần `Blade` dùng chung cho ba trang.

## Kiểm chứng

Kiểm thử: từng tab, khoảng ngày (gồm biên nửa đêm giờ Việt Nam và nhập ngược), giá trị lạ trên địa chỉ, ảnh và tên món, đơn người khác không lộ, điểm ẩn khi chưa có. Trình duyệt: 375 px và máy tính, chuột và bàn phím.

## Risks / Trade-offs

- [Đơn cũ hơn 12 tháng không hiện mặc định] → dòng "Từ … - …" luôn thấy được và đổi được.
- [Dữ liệu mẫu chưa có ảnh] → thẻ dùng biểu tượng thay thế.

Phục hồi: không đổi dữ liệu, quay lui bằng cách bỏ phần mã.

## Phê duyệt

**Đã duyệt ngày 23/12/2026.** Người yêu cầu trả lời "Duyệt thiết kế" cho câu hỏi "Bạn duyệt thiết kế trang đơn hàng để mình viết mã chứ?".

## Rà soát và kiểm chứng (23/12/2026)

- `php artisan test`, Pint, PHPStan, `npm run build` đều đạt.
- Trên `http://khoinghiep.test` bằng Playwright với một tài khoản tạm và ba đơn tạm (đã xóa sau khi xem): tab lọc đúng và ghi trên địa chỉ trang, nhập ngày ngược báo lỗi, đổi khoảng ngày lọc đúng, nút chép báo "Đã chép"; ở 375 px danh sách và trang thông tin không tràn ngang; không có lỗi bảng điều khiển.
- Chưa kiểm trên trình duyệt: thẻ đơn có ảnh thật, dòng điểm tích lũy (mới kiểm bằng kiểm thử), phân trang, thao tác bằng bàn phím, đăng xuất từ cột trái, nội dung bộ nhớ tạm sau khi chép.
