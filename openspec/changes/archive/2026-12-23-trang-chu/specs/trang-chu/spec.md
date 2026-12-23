# Thay đổi đặc tả

## Purpose

Quy định nội dung trang chủ của trang web và cách khách đi tiếp từ đó.

## ADDED Requirements

### Requirement: Trang chủ giới thiệu bằng dữ liệu thật

Địa chỉ `/` MUST hiện phần mở đầu, ô danh mục, hàng có sẵn gần khu vực giao, một giá, các bước đặt hàng và danh sách cửa hàng đang hoạt động. Trang MUST NOT hiện số lượng tồn kho hay hứa tính năng chưa có.

#### Scenario: Khách mở trang chủ

- **WHEN** khách mở `/`
- **THEN** khách thấy các phần trên, mỗi ô danh mục dẫn tới danh sách đã lọc theo danh mục đó

#### Scenario: Đổi khu vực giao

- **WHEN** khách đổi "Giao đến"
- **THEN** hàng và cửa hàng gần nhất đổi theo, giá giữ nguyên, và `/cua-hang`, `/gio-hang` dùng cùng khu vực

#### Scenario: Không có hàng để hiện

- **WHEN** chưa có sản phẩm đang bán, hoặc khu vực giao không có hàng
- **THEN** trang vẫn mở được, nói rõ chưa có hàng quanh khu vực và dẫn tới `/cua-hang`

### Requirement: Thêm vào giỏ từ trang chủ

Sản phẩm trên trang chủ MUST thêm được vào giỏ theo cùng quy tắc với `/cua-hang`.

#### Scenario: Sản phẩm có nhiều biến thể

- **WHEN** khách bấm thêm ở sản phẩm có từ hai biến thể
- **THEN** khách chọn biến thể rồi mới thêm vào giỏ
