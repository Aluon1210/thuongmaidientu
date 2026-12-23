# Đề xuất

## Why

Thẻ NM-03. `composer.json` khai PHP `^8.3` trong khi thư viện đang khóa đòi từ 8.4.1. PHPStan chạy với giới hạn 128 MB mặc định nên sập khi chưa có bộ nhớ đệm, làm `composer ci:check` không chạy hết.

## What Changes

- `composer.json` khai PHP `^8.4.1`; `composer.lock` chỉ cập nhật phần ghi yêu cầu nền, không đổi phiên bản thư viện nào.
- Lệnh `types:check` chạy PHPStan với giới hạn bộ nhớ 1 GB.

**Tác nhân:** người phát triển chạy `composer ci:check`, và kiểm tra tự động trên GitHub.

**Phạm vi:** không đổi mã ứng dụng, không đổi `.github/workflows/tests.yml` (đã dùng PHP 8.4 từ trước).

**Tiêu chí nghiệm thu (theo thẻ):** kiểm tra tự động dùng PHP đáp ứng 8.4.1; `composer ci:check` chạy hết trên máy phát triển, không dừng ở 128 MB.
