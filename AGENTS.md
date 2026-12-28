# Quy tắc làm việc trong dự án Khởi Nghiệp

Áp dụng cho mọi thay đổi trong kho mã. Đọc [quy trình Thiết kế trước khi viết mã](openspec/specs/architecture-first/spec.md) trước khi sửa mã. OpenSpec là nơi lưu yêu cầu, thiết kế, kế hoạch và lịch sử thay đổi. Các kỹ năng của Claude Code hỗ trợ từng bước của quy trình này.

## Ngôn ngữ

- **Viết toàn bộ bằng tiếng Việt có dấu:** tài liệu, hồ sơ OpenSpec, nhãn và thông báo trên giao diện, câu trả lời cho người dùng. Không dùng từ tiếng Anh khi đã có từ tiếng Việt; dùng bảng thuật ngữ bên dưới.
- **Tên bảng, tên cột và mã lưu trong cơ sở dữ liệu** (trạng thái, kênh, phương thức…) của các bảng mới: tiếng Việt không dấu, chữ thường nối bằng gạch dưới, ví dụ `phieu_nhap`, `nguoi_duyet_id`, `cho_duyet`. Chọn từ không bị hiểu hai nghĩa khi bỏ dấu (viết `ban_nhap` cho "bản nháp", không viết `nhap`). Quy ước chi tiết ở `docs/co-so-du-lieu.md`.
- **Giữ nguyên:** cột `id`, `created_at`, `updated_at`, `deleted_at` (Laravel và thư viện cần); các bảng có sẵn của Laravel, thư viện và giai đoạn 1 (`users`, `org_units`, `roles`, `media`…); tên lớp, hàm, biến, lệnh, đường dẫn tệp và tên riêng của sản phẩm hoặc thư viện (Laravel, Filament, OpenSpec, MariaDB…), đặt trong dấu `code`. Các chữ viết tắt đã quen dùng trong kinh doanh như QR, PIN, IMEI cũng giữ nguyên.
- **Hồ sơ OpenSpec:** chỉ giữ những từ khóa công cụ bắt buộc phải đọc được (liệt kê trong `openspec/config.yaml`), ngoài ra viết tiếng Việt.
- **Chú thích trong mã và nội dung lưu phiên bản (commit):** tiếng Việt không dấu, theo cách mã hiện có đang viết.
- Tài liệu cũ còn từ tiếng Anh thì chuyển sang tiếng Việt khi có dịp sửa tới.

**Bảng thuật ngữ:**

| Từ gốc | Dùng |
|---|---|
| repository | kho mã |
| commit / branch / merge / push | lưu phiên bản / nhánh / gộp nhánh / đẩy lên máy chủ mã nguồn |
| migration | tệp thay đổi cơ sở dữ liệu |
| schema | cấu trúc dữ liệu |
| seed, seeder | dữ liệu mẫu |
| backfill | bổ sung dữ liệu cũ |
| rollback | quay lui |
| index / unique / foreign key | chỉ mục / không trùng / khóa ngoại |
| transaction | giao dịch cơ sở dữ liệu |
| route / controller / middleware | đường dẫn / bộ điều khiển / lớp kiểm tra yêu cầu |
| policy | quy tắc phân quyền |
| form / component | biểu mẫu / thành phần giao diện |
| caller | nơi gọi |
| redirect | chuyển hướng |
| session | phiên đăng nhập |
| test | kiểm thử |
| asset | tài nguyên giao diện |
| proposal / spec / design / tasks | đề xuất / đặc tả / thiết kế / danh sách việc |
| artifact | hồ sơ |
| validate / archive | kiểm tra hồ sơ / lưu trữ hồ sơ |
| review | rà soát |
| deploy | triển khai lên máy chủ |
| skill | kỹ năng |
| website / online | trang web / trực tuyến |

<!-- CODEGRAPH_START -->
## CodeGraph

Khi thư mục `.codegraph/` có ở gốc dự án, dùng `codegraph_explore` hoặc `codegraph explore "<tệp, tên hàm hoặc câu hỏi>"` **trước khi** tìm kiếm văn bản hoặc đọc mã để định vị chức năng. Ghi lại điểm vào, phần có thể dùng lại, nơi gọi và kiểm thử liên quan. Đối chiếu với mã hiện tại đối với đường dẫn, lớp kiểm tra yêu cầu, quy tắc phân quyền, cấu hình thư viện và các liên kết động của Livewire/Filament. Khi chưa có chỉ mục, dùng công cụ tìm kiếm thông thường. Việc tạo chỉ mục do người dùng quyết định.
<!-- CODEGRAPH_END -->

## Khi yêu cầu liên quan đến giao diện

Khi người dùng yêu cầu thêm, sửa hoặc rà soát màn hình, điều hướng, biểu mẫu hay luồng thao tác trên trang web hoặc trang quản trị, chủ động gọi kỹ năng dự án `thiet-ke-chuc-nang` ngay từ lúc khảo sát. Người dùng có thể mô tả nhu cầu bằng tiếng Việt hoặc gọi trực tiếp `/thiet-ke-chuc-nang` trong Claude Code. Nếu công cụ hiện tại không nạp kỹ năng này, đọc và thực hiện [hướng dẫn thiết kế chức năng](.claude/skills/thiet-ke-chuc-nang/SKILL.md). Với thay đổi chỉ xử lý phía máy chủ, theo quy trình kiến trúc hiện tại.

## Gọi kỹ năng nào, lúc nào

Trợ lý MUST tự gọi kỹ năng (công cụ `Skill`) theo bảng dưới, không chờ người dùng gõ lệnh. Mỗi bước của [quy trình chín bước](openspec/specs/architecture-first/spec.md) đi với một kỹ năng. Nếu công cụ không nạp được kỹ năng, đọc tệp `.claude/skills/<ten>/SKILL.md` và làm theo.

| Tình huống | Kỹ năng | Bước |
|---|---|---|
| Yêu cầu còn mơ hồ, cần cân nhắc phương án trước khi chốt | `openspec-explore` | 1–3 |
| Yêu cầu chạm màn hình, biểu mẫu, điều hướng, luồng thao tác | `thiet-ke-chuc-nang` (gọi trước, rồi mới tới OpenSpec) | 1–4 |
| Thay đổi cấu trúc dữ liệu, quyền, cách tính tiền, tồn, điểm, hoặc nhiều mô-đun, mà chưa có hồ sơ trong `openspec/changes/` | `openspec-propose` | 1–6 |
| Đã có hồ sơ, nay đổi phạm vi, thiết kế hoặc thêm quyết định mới | `openspec-update-change` | 7 |
| Hồ sơ đã được duyệt, bắt đầu hoặc làm tiếp phần viết mã | `openspec-apply-change` | 7–8 |
| Đã tick đủ danh sách việc và kiểm thử đạt, trước khi báo xong hoặc gộp `main` | `openspec-archive-change` | 9 |
| Không rõ nên dùng kỹ năng OpenSpec nào, hỏi tình trạng hồ sơ, sửa `openspec/config.yaml` | `openspec` | — |

Thay đổi nhỏ và cục bộ theo kịch bản "Thay đổi nhỏ và cục bộ" của quy trình thì không cần kỹ năng OpenSpec.

Khi giao việc cho trợ lý khác, chuyển mục tiêu, nguồn đã kiểm tra, quyết định đã duyệt, câu hỏi còn mở và kỹ năng phù hợp với phần việc. Trợ lý nhận việc kiểm tra công cụ khả dụng trong phiên của mình và trả lại kết quả cùng căn cứ để người phụ trách đối chiếu với hồ sơ `OpenSpec`.

## Ranh giới kiến trúc hiện tại

- **Giao diện và nghiệp vụ.** Đường dẫn, bộ điều khiển, Livewire và Filament tiếp nhận dữ liệu, gọi nghiệp vụ và trả phản hồi. Trước khi thêm xử lý vào biểu mẫu hoặc thành phần giao diện, tìm quy tắc tương ứng trong `app/Models`, `app/Actions`, `app/Concerns` và `app/Policies`. Khi hai điểm vào thực hiện cùng một thao tác, để chúng gọi chung phần xử lý. Chỉ tách lớp khi xác định được trách nhiệm cụ thể.
- **Phân quyền và phạm vi dữ liệu.** Kiểm tra cả quyền thao tác và phạm vi đơn vị ở phía máy chủ. Khi thay đổi luồng chọn đơn vị, lần theo đường dẫn `active-unit.switch`, `SwitchActiveOrgUnitController`, khóa phiên đăng nhập của `SetActiveOrgUnit`, ngữ cảnh quyền của Spatie và các truy vấn, quy tắc phân quyền dùng ngữ cảnh này. Kiểm tra cả danh sách và việc mở thẳng từng bản ghi. Giữ các điều kiện phạm vi trong quy tắc phân quyền viết tay khi dùng Filament Shield.
- **Hợp đồng và dữ liệu.** Với đường dẫn hoặc giao diện lập trình thay đổi, ghi rõ nơi gọi, lớp kiểm tra yêu cầu, đầu vào, phản hồi khi thành công và khi lỗi, kể cả chuyển hướng nếu có. Với thay đổi cấu trúc dữ liệu, mô tả khóa, ràng buộc, chỉ mục theo truy vấn, dữ liệu hiện có, thứ tự tệp thay đổi cơ sở dữ liệu và bổ sung dữ liệu cũ, cùng cách phục hồi. Xác định ranh giới giao dịch cơ sở dữ liệu nếu một thao tác ghi nhiều bản ghi phụ thuộc nhau.
- **Kiểm chứng.** Chọn kiểm thử theo luồng bị tác động. Ví dụ, khi sửa quyền theo đơn vị hãy chạy `php artisan test --filter=OrgScopeTest` và kiểm tra quyền truy cập ở điểm vào liên quan. `composer ci:check` là bộ kiểm tra chung gồm Pint, PHPStan/Larastan và PHPUnit. Chạy `npm run build` khi đổi tài nguyên giao diện hoặc cấu hình Vite.

## Làm việc với OpenSpec

Cài công cụ trên máy mới bằng `npm install -g @fission-ai/openspec@2.4.2`, sau đó chạy `openspec init . --tools claude --scope project --language Vietnamese` từ gốc dự án để tạo các kỹ năng cục bộ cho Claude Code. Mở phiên Claude Code mới để nạp kỹ năng.

Với thay đổi cần hồ sơ đầy đủ, dùng `/openspec-propose` trong Claude Code hoặc `openspec new change <ten-thay-doi>` từ dòng lệnh. Viết từng hồ sơ theo `openspec instructions <ho-so> --change <ten-thay-doi>`. Kiểm tra hồ sơ bằng `openspec validate <ten-thay-doi> --strict`. Chỉ chuyển sang triển khai sau khi có phê duyệt ở bước 6. Cuối thay đổi, chạy `openspec archive <ten-thay-doi>` để lưu trữ hồ sơ và kiểm tra lại bằng `openspec validate --all --strict`.
