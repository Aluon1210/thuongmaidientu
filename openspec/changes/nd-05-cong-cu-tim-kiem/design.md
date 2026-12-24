## Context

`ralphjsmit/laravel-seo` 1.8.3, `spatie/laravel-sitemap` 8.2.2, `spatie/schema-org` 5.0.3 đã cài, chưa nơi nào dùng.

## Decisions

- Dựng `SEOData` rồi truyền vào `seo()`; không gắn `HasSEO` vào mô hình (nó ghi thêm dòng vào bảng `seo`). Khung trang chỉ in một thẻ `<title>`.
- Địa chỉ tuyệt đối ghép từ `config('app.url')`. Địa chỉ chuẩn: `/cua-hang` chỉ giữ `nhom`; sản phẩm bỏ `bt`; tin giữ `page` từ trang 2; bỏ `kv`.
- Chặn lập chỉ mục bằng header `X-Robots-Tag` cho mọi đường dẫn ngoài danh sách trang công khai, nên trang mới mặc định không bị lập chỉ mục.
- Sơ đồ trang sinh mỗi lần gọi, không đệm, để bài hẹn giờ tự vào đúng giờ. Số truy vấn không tăng theo số sản phẩm, số bài.
- `robots.txt` không chặn trang nào, để máy tìm kiếm đọc được header `noindex`.
- Mỗi phiên bản một `Offer`; còn hàng là `InStock`, hoặc `InStoreOnly` khi tắt nhận đơn trực tuyến; hết ở mọi cửa hàng là `OutOfStock`. Sao chỉ khi có đánh giá đã duyệt. Không ghi thương hiệu, mã.

## Risks / Trade-offs

- Sơ đồ trang tối đa 50.000 địa chỉ một tệp: đủ cho hiện tại, vượt thì tách tệp.
- Máy tìm kiếm thấy khoảng cách theo khu vực mặc định; giá không đổi theo khu vực.

## Kiểm chứng

Kiểm thử tự động theo các trường bắt buộc. Chưa thử được bằng công cụ của Google vì chưa có tên miền.

## Thử trên trang thật (24/12/2026)

`robots.txt` và sơ đồ trang trả 200 trên Herd; giỏ hàng có header `noindex`; trang sản phẩm có một thẻ tiêu đề, đổi phiên bản vẫn chạy; trang `?nhom=laptop` có địa chỉ chuẩn đúng. Dữ liệu mẫu không có ảnh tệp thật nên thẻ ảnh chia sẻ chỉ được kiểm bằng kiểm thử tự động.

## Phê duyệt

CON TỔNG duyệt thay chủ, 24/12/2026, kèm sáu điểm bổ sung.
