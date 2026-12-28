## Khảo sát và tái dùng

- Điểm vào: `CreateBaiViet`, `EditBaiViet`, cùng dùng `BaiVietForm`; lưu qua `LuuBaiViet`; bộ soạn `KhungSoan` với `KeoThaKhoi` (`resources/js/filament/keo-tha-khoi.js`), dùng chung với `SanPhamForm`.
- Xem trước: đường dẫn `bai-viet.xem-truoc`, `TinTucController::xemTruoc`, dùng lại giao diện `tin-tuc.bai` như trang công khai.
- Cách dùng: `docs/bai-viet.md`. Đặc tả hiện hành: `openspec/specs/bai-viet-tin-tuc`.

## Quyết định

- Không đổi cấu trúc dữ liệu, không đổi quyền: xem trước vẫn đòi đăng nhập và quyền sửa bài, trả `noindex` và không lưu đệm; chỉ bỏ điều kiện loại tin tức. Bài trong thùng rác vẫn báo không tìm thấy.
- Điện thoại (dưới 640 điểm ảnh): cụm nút xếp dọc, chừa lề phải 2,75rem thay vì 5,8rem.

## Kỹ năng và nguồn

Theo `thiet-ke-chuc-nang`. Bám kiểu trang soạn sản phẩm (`them-san-pham-kieu-wordpress`). Đi lại luồng trên trình duyệt trong ứng dụng ở 1280 và 375 điểm ảnh; không mở trang mẫu bên ngoài.

## Phê duyệt

| Mục | Nội dung |
|---|---|
| **Người duyệt** | Phiên điều phối duyệt thay (chủ cho làm không cần hỏi) |
| **Trạng thái** | Chủ chưa duyệt; mục "Chủ duyệt thiết kế" trên thẻ để chủ tick |
