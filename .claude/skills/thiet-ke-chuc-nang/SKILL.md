---
name: thiet-ke-chuc-nang
description: Dùng khi người dùng muốn thiết kế, bổ sung, sửa hoặc rà soát màn hình, biểu mẫu, điều hướng hay luồng thao tác trên trang bán hàng hoặc trang quản trị của Khởi Nghiệp. Xác định nghiệp vụ, chọn kỹ năng thiết kế đang có và ghi căn cứ vào OpenSpec trước khi viết mã.
---

# Thiết kế chức năng có giao diện

Áp dụng cùng chín bước trong `openspec/specs/architecture-first/spec.md`. Đường dẫn bên dưới tính từ gốc kho mã. Nếu đang tiếp tục một thay đổi, mở hồ sơ hiện có và dùng lại phần khảo sát còn đúng.

## Hiểu việc người dùng cần làm

- Lần theo một thao tác từ lúc bắt đầu đến khi biết kết quả. Ai thực hiện, ở đơn vị nào, vào từ đâu, cần thấy thông tin gì để quyết định, bấm xong thì dữ liệu nào đổi và ai dùng kết quả tiếp theo? Ghi những mắt xích có liên quan đến yêu cầu.
- Đọc mục tương ứng trong `docs/nghiep-vu.md`, đặc tả ở `openspec/specs/` và thiết kế đã duyệt của thay đổi. Dùng `CodeGraph` theo `AGENTS.md`, đối chiếu đường dẫn, thành phần đang chạy, nguồn dữ liệu, quyền phía máy chủ và kiểm thử. Nếu tài liệu và hành vi hiện tại khác nhau, ghi cả hai cùng điểm cần quyết định.
- Xem `tham-khao/README.md`, ảnh trong `tham-khao/anh-chup/` hoặc màn hình trong `tham-khao/giao-dien-mau/` khi chúng giúp giải quyết câu hỏi thiết kế. Nếu còn thiếu căn cứ, tra tài liệu chính thức đúng phiên bản cho hành vi thư viện, hoặc khảo sát một luồng tương tự cho cách tương tác. Ghi đường dẫn hoặc liên kết, điều thực sự quan sát được và quyết định áp dụng hay bỏ cùng lý do. Đánh dấu phần suy đoán, nguồn chưa mở được và số liệu minh họa.

## Gọi kỹ năng theo quyết định đang cần đưa ra

Trong `Claude Code`, dùng công cụ `Skill` gọi đúng tên kỹ năng mà phiên hiện tại cung cấp, kể cả tiền tố phần bổ trợ nếu có. Bảng dưới gợi ý cách chọn. Nếu phiên có kỹ năng khác phù hợp hơn, chọn theo mô tả và hướng dẫn thực tế của kỹ năng đó. Dùng kết quả của kỹ năng để giải quyết câu hỏi đang mở trước khi chọn bước tiếp theo.

Ở bước khảo sát và thiết kế, chỉ dùng phần hướng dẫn phục vụ hai bước này. Các thao tác sửa mã thực hiện sau phê duyệt ở bước 6. Nếu kỹ năng chưa có hoặc chỉ cho người dùng gọi, dùng nguồn dự án hay công cụ tương đương đang có quyền sử dụng và ghi cách đã làm. Chỉ ghi tên kỹ năng đã thực sự gọi.

| Khi cần | Kỹ năng hoặc công cụ ứng với phần việc |
| --- | --- |
| Xác định người dùng đi qua những trang nào, vào và quay lại từ đâu | `site-architecture` cho sơ đồ trang và điều hướng. |
| So sánh cách các trang xử lý cùng một thao tác | `ui-research` để khảo sát đúng luồng và ghi bằng chứng. |
| Chọn thứ tự thông tin, bố cục điện thoại, cách nhập liệu hoặc biểu đạt trạng thái | `ui-ux-pro-max` để cân nhắc theo người dùng và thiết bị. Khi cần thống nhất màu, chữ, khoảng cách hoặc thành phần dùng lại, dùng `design-system` và đối chiếu giao diện hiện có. |
| Thiết kế màn hình mới hoặc cải thiện màn hình hiện tại | `frontend-design` cho phương án tạo hình hoặc `impeccable` để rà soát và tinh chỉnh. Áp dụng phương án vào `Blade`, `Livewire` hoặc `Filament` tại điểm vào đã khảo sát. |
| Kiểm chứng giao diện đã chạy | `web-design-guidelines` cho rà soát khả năng sử dụng và tiếp cận. Dùng `ego-browser` hoặc công cụ trình duyệt của `Playwright` nếu phiên cung cấp, để thực hiện lại thao tác trên trang thật. |

## Ghi thiết kế và kiểm chứng

Ghi vào `design.md` của thay đổi, hoặc ghi chú ngắn cho sửa đổi cục bộ theo quy trình dự án. Nêu tác nhân và luồng chính, thông tin và hành động ưu tiên trên mỗi màn hình, thành phần dùng lại, dữ liệu thật hoặc mẫu, quyền và các trạng thái ảnh hưởng đến thao tác. Chẳng hạn, với danh sách lọc từ xa, mô tả lúc chờ, khi có kết quả, khi rỗng và cách thử lại khi lỗi. Với biểu mẫu, ghi cách nhận biết lỗi, sửa và gửi lại bằng bàn phím. Nêu cách bố trí trên màn hình hẹp và rộng khi chúng khác nhau.

**Ví dụ ở trang cửa hàng.** Khi khách chọn “Giao đến”, đối chiếu quy tắc một giá chung và việc tìm cửa hàng gần còn hàng trong `docs/nghiep-vu.md` với ghi chép tại `tham-khao/README.md`. Có thể học vị trí đặt bộ chọn khu vực. Một tiêu chí nghiệm thu là đổi khu vực vẫn giữ nguyên giá của cùng sản phẩm. Kiểm tra nguồn tồn kho mà trang đang đọc trước khi khẳng định kết quả trên màn hình phản ánh tồn thực tế.

Trước khi viết mã, trình các quyết định cần duyệt theo bước 6. Nếu thiếu quyết định làm đổi nghiệp vụ, quyền hoặc phạm vi, nêu câu hỏi cụ thể và tiếp tục phần khảo sát độc lập. Sau triển khai, đi lại luồng chính và trường hợp biên trong danh sách việc, kiểm tra ở kích thước và bằng cách nhập đã nêu. Ghi trang đã mở, thao tác, kết quả quan sát được và phần còn chưa kiểm chứng vào hồ sơ đang dùng.
