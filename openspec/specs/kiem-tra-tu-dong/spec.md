# Kiểm tra tự động

## Purpose

Quy định lệnh kiểm tra chung của dự án chạy được trên máy phát triển và trên máy chủ mã nguồn, với phiên bản PHP đúng theo thư viện.

## Requirements

### Requirement: Lệnh kiểm tra chung chạy hết trên máy phát triển

`composer ci:check` MUST chạy đủ ba bước định dạng, phân tích tĩnh và kiểm thử trên máy có giới hạn bộ nhớ PHP mặc định 128 MB.

#### Scenario: Chưa có bộ nhớ đệm phân tích

- **Trước đó** PHP để giới hạn bộ nhớ 128 MB và PHPStan chưa có bộ nhớ đệm
- **WHEN** người phát triển chạy `composer ci:check`
- **THEN** cả ba bước chạy đến hết, không dừng vì thiếu bộ nhớ

### Requirement: Phiên bản PHP khai đúng theo thư viện

`composer.json` MUST đòi phiên bản PHP không thấp hơn mức mà thư viện đang khóa đòi, và kiểm tra tự động MUST chạy trên phiên bản đáp ứng yêu cầu đó.

#### Scenario: Máy có PHP quá cũ

- **WHEN** cài thư viện trên máy có PHP thấp hơn 8.4.1
- **THEN** `composer` từ chối và báo phiên bản PHP cần có
