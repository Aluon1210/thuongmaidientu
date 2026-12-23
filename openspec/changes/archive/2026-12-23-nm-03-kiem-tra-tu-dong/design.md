# Thiết kế

## Khảo sát

- `.github/workflows/tests.yml` đã dùng PHP 8.4, chạy `composer setup` rồi `composer ci:check`.
- `composer ci:check` gọi `test`, gồm `lint:check`, `types:check` và `php artisan test`.
- Trong `composer.lock`, các gói `symfony/*` 8.2 và `spatie/robots-txt` đòi PHP từ 8.4.1.
- Kiểm thử đã đặt `memory_limit` 512 MB trong `phpunit.xml`; chỉ PHPStan còn dùng 128 MB.

## Quyết định

- Đặt `--memory-limit=1G` ngay trong `types:check`, để máy phát triển và máy chủ mã nguồn dùng chung, không phải sửa `php.ini`.
- Đổi yêu cầu PHP rồi chạy `composer update --lock`.

## Phê duyệt

Chủ dự án duyệt ngày 23/12/2026 trong phiên Claude Code của con 3, câu xác nhận "Làm và đẩy", cho kế hoạch đã trình: các việc sẽ làm, tệp sẽ sửa, cách kiểm tra, đẩy nhánh `storefront-progressive-loading` và mở yêu cầu gộp vào `main`.

## Kết quả rà soát và kiểm thử (23/12/2026)

- Trước khi sửa: PHPStan với bộ nhớ đệm trống và giới hạn 128 MB sập vì thiếu bộ nhớ.
- Sau khi sửa: `composer ci:check` đạt cả ba bước với giới hạn PHP 128 MB, PHPStan dựng bộ nhớ đệm mới; 234 kiểm thử, 231 đạt, 3 bỏ qua vì cần MariaDB.
- `composer validate` đạt; `composer.lock` chỉ đổi `content-hash` và yêu cầu PHP.
- `openspec validate --all --strict` đạt 21/21.
- Kết quả kiểm tra tự động trên GitHub ghi ở yêu cầu gộp.
- Ngoài phạm vi: `composer audit` báo một cảnh báo mức cao ở `openspout/openspout`.
