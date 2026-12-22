# Quy tắc làm việc trong dự án Khởi Nghiệp

Áp dụng cho mọi thay đổi trong repository. Đọc [quy trình Architecture-First](openspec/specs/architecture-first/spec.md) trước khi sửa mã. OpenSpec là nơi lưu yêu cầu, thiết kế, kế hoạch và lịch sử thay đổi. Các skill hỗ trợ thực hiện từng bước của quy trình này.

<!-- CODEGRAPH_START -->
## CodeGraph

Khi thư mục `.codegraph/` tồn tại ở gốc dự án, dùng `codegraph_explore` hoặc `codegraph explore "<tệp, symbol hoặc câu hỏi>"` **trước khi** tìm kiếm văn bản hoặc đọc mã để định vị chức năng. Ghi lại điểm vào, phần có thể tái sử dụng, nơi gọi và kiểm thử liên quan. Đối chiếu với mã hiện tại đối với route, middleware, policy, cấu hình package và các liên kết động của Livewire/Filament. Khi thiếu chỉ mục, dùng công cụ tìm kiếm thông thường. Việc tạo chỉ mục do người dùng quyết định.
<!-- CODEGRAPH_END -->

## Ranh giới kiến trúc hiện tại

- **Giao diện và nghiệp vụ.** Route, controller, Livewire và Filament tiếp nhận dữ liệu, gọi nghiệp vụ và trả phản hồi. Trước khi thêm logic vào form hoặc component, tìm quy tắc tương ứng trong `app/Models`, `app/Actions`, `app/Concerns` và `app/Policies`. Khi hai điểm vào thực hiện cùng một thao tác, để chúng gọi chung phần xử lý. Chỉ tách lớp khi xác định được trách nhiệm cụ thể.
- **Phân quyền và phạm vi dữ liệu.** Kiểm tra cả quyền thao tác và phạm vi đơn vị ở phía server. Khi thay đổi luồng chọn đơn vị, lần theo route `active-unit.switch`, `SwitchActiveOrgUnitController`, khóa session của `SetActiveOrgUnit`, ngữ cảnh quyền Spatie và truy vấn/policy dùng ngữ cảnh này. Kiểm tra cả danh sách và truy cập trực tiếp bản ghi. Giữ các điều kiện phạm vi trong policy viết tay khi dùng Filament Shield.
- **Hợp đồng và dữ liệu.** Với route hoặc API thay đổi, ghi rõ caller, middleware, đầu vào, phản hồi thành công và lỗi, kể cả redirect nếu có. Với thay đổi schema, mô tả khóa, ràng buộc, chỉ mục theo truy vấn, dữ liệu hiện hữu, thứ tự migration/backfill và cách phục hồi. Xác định ranh giới transaction nếu một thao tác ghi nhiều bản ghi phụ thuộc nhau.
- **Kiểm chứng.** Chọn test từ luồng bị tác động. Ví dụ, khi sửa quyền theo đơn vị hãy chạy `php artisan test --filter=OrgScopeTest` và kiểm tra quyền truy cập ở điểm vào liên quan. `composer ci:check` là bộ kiểm tra chung gồm Pint, PHPStan/Larastan và PHPUnit. Chạy `npm run build` khi đổi asset hoặc cấu hình Vite.

## Làm việc với OpenSpec

Khởi tạo công cụ trên máy mới bằng `npm install -g @fission-ai/openspec@2.4.2`, sau đó chạy `openspec init . --tools claude --scope project --language Vietnamese` từ gốc dự án để tạo các skill cục bộ cho Claude Code. Mở phiên Claude Code mới để nạp skill.

Với thay đổi cần hồ sơ đầy đủ, dùng `/openspec-propose` trong Claude Code hoặc `openspec new change <ten-thay-doi>` từ CLI. Viết các artifact theo `openspec instructions <artifact> --change <ten-thay-doi>`. Kiểm tra bằng `openspec validate <ten-thay-doi> --strict`. Chỉ chuyển sang triển khai sau khi có phê duyệt ở bước 6. Cuối thay đổi, chạy `openspec archive <ten-thay-doi>` và kiểm tra lại bằng `openspec validate --all --strict`.
