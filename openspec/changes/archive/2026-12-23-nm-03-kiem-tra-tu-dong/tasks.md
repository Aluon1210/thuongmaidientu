# Danh sách việc

## 1. Cấu hình

- [x] 1.1 `composer.json` đòi PHP `^8.4.1`, cập nhật `composer.lock` không đổi thư viện
- [x] 1.2 `types:check` chạy PHPStan với `--memory-limit=1G`

## 2. Nghiệm thu

- [x] 2.1 `composer ci:check` đạt khi PHPStan chưa có bộ nhớ đệm, giới hạn PHP 128 MB
- [x] 2.2 `composer validate`, `openspec validate --all --strict`
