# toc-do-du-lieu-lon Specification

## Purpose

Quy định tốc độ tối thiểu của các trang chính khi dữ liệu lớn.

## Requirements

### Requirement: Mở dưới 2 giây với dữ liệu lớn
Với 1.000 sản phẩm, 50 cửa hàng và 100.000 đơn, trang cửa hàng, ô chọn ảnh và bảng tổng quan MUST mở dưới 2 giây. Bộ sinh dữ liệu lớn MUST từ chối chạy trên môi trường thật và trên cơ sở dữ liệu đang dùng.

#### Scenario: Bộ nhớ đệm trống
- **WHEN** khách mở trang cửa hàng ngay sau khi bộ nhớ đệm bị xóa
- **THEN** trang vẫn mở dưới 2 giây

#### Scenario: Trỏ nhầm cơ sở dữ liệu
- **WHEN** chạy bộ sinh dữ liệu lớn khi đang trỏ vào `khoinghiep`
- **THEN** bộ sinh từ chối và không ghi gì
