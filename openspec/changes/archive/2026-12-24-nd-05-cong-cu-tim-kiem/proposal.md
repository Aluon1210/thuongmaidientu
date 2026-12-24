## Why

Trang web chưa có thẻ mô tả, sơ đồ trang hay dữ liệu sản phẩm, nên máy tìm kiếm khó đọc và chia sẻ liên kết không có ảnh. Đợt 10 cần trang web đủ để mở bán (thẻ ND-05).

## What Changes

- Thẻ tiêu đề, mô tả, ảnh chia sẻ, địa chỉ chuẩn cho trang chủ, cửa hàng, sản phẩm, tin; lấy từ dữ liệu có sẵn.
- `/sitemap.xml` và `/robots.txt` sinh theo `APP_URL`.
- Dữ liệu có cấu trúc `Product` ở trang sản phẩm.
- Mọi trang khác báo không lập chỉ mục.

## Capabilities

### New Capabilities

- `tim-thay-tren-cong-cu-tim-kiem`: thẻ mô tả, sơ đồ trang, dữ liệu sản phẩm và chặn lập chỉ mục.

## Impact

Khung `layouts/cua-hang`, các trang khách, `routes/web.php`, `bootstrap/app.php`. Dùng ba thư viện đã cài. Không đổi cơ sở dữ liệu. Không thêm ô nhập trong trang quản trị.
