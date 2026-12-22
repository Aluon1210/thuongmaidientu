# Architecture-First

## Purpose

Để người yêu cầu và người triển khai cùng thấy phần nghiệp vụ sẽ thay đổi, nơi tái sử dụng mã và các luồng có nguy cơ hồi quy trước khi viết code.

## Quy trình

| Bước | Kết quả cần có |
| --- | --- |
| 1. Business Requirements | Xác định ai thực hiện thao tác, kết quả mong đợi, trường hợp bị từ chối và tiêu chí nghiệm thu quan sát được. Làm rõ yêu cầu còn mâu thuẫn. |
| 2. Codebase Discovery | Theo hướng dẫn CodeGraph trong AGENTS.md. Nêu điểm vào hiện tại, mã có thể dùng lại, caller trực tiếp hoặc gián tiếp và test liên quan. |
| 3. System Architecture | Xác định module chịu trách nhiệm, ranh giới giữa giao diện và nghiệp vụ, các luồng khác dùng chung dữ liệu hoặc quy tắc. |
| 4. Technical Design | Lần theo dữ liệu từ đầu vào đến nơi đọc/ghi và phản hồi. Ghi thay đổi hợp đồng, phân quyền, schema, tương thích dữ liệu cũ, lỗi và cách phục hồi ở những phần liên quan. |
| 5. Implementation Plan | Sắp thứ tự công việc theo phụ thuộc. Mỗi hạng mục có kết quả kiểm tra được, gồm cả kiểm thử cho caller hiện hữu. |
| 6. Architecture Approval | Trình phương án cho người yêu cầu hoặc người được ủy quyền. Ghi ai đã duyệt, phiên bản hoặc nội dung được duyệt và tham chiếu đến xác nhận trước khi sửa mã ứng dụng, migration hoặc test triển khai. |
| 7. Development | Thực hiện từng mục theo thiết kế đã duyệt. Nếu phát hiện cần đổi phạm vi, hợp đồng, quyền hoặc thiết kế dữ liệu, cập nhật phương án và xin duyệt phần thay đổi trước khi tiếp tục phần đó. |
| 8. Code Review & Testing | Đối chiếu diff với thiết kế, kiểm tra tái sử dụng, ranh giới module, quyền, dữ liệu và hồi quy. Ghi lệnh đã chạy, kết quả thực tế và phần chưa xác minh. |
| 9. Documentation | Cập nhật đặc tả và tài liệu bị tác động. Với OpenSpec, hoàn tất tasks, lưu kết quả review rồi archive để giữ lịch sử. Với thay đổi nhỏ, lưu tóm tắt và kết quả kiểm tra trong PR hoặc ghi chú thay đổi. |

## Requirements

### Requirement: Chín bước cho mỗi thay đổi

Agent MUST thực hiện chín bước ở mục Quy trình theo thứ tự, ghi nhận phê duyệt trước khi triển khai và kiểm chứng kết quả bằng tiêu chí nghiệm thu đã thống nhất.

#### Scenario: Thay đổi ảnh hưởng nhiều chức năng

- **WHEN** yêu cầu tác động đến nhiều module, API, schema, phân quyền hoặc một quy tắc nghiệp vụ dùng chung
- **THEN** Agent lưu proposal, delta spec, design và tasks trong cùng thư mục `openspec/changes/<ten-thay-doi>/`, kèm phạm vi ảnh hưởng và cách kiểm chứng
- **AND** thiết kế ghi nhận xác nhận của người duyệt trước khi bắt đầu triển khai.

#### Scenario: Thay đổi nhỏ và cục bộ

- **WHEN** công việc chỉ sửa nội dung hiển thị hoặc một lỗi cục bộ và đã xác minh phạm vi ảnh hưởng hẹp
- **THEN** Agent có thể gộp bước 1–5 vào một ghi chú ngắn trong hội thoại hoặc PR, nêu kết quả mong đợi, nơi sửa, caller bị ảnh hưởng và cách kiểm tra
- **AND** nếu người yêu cầu đã chỉ định và duyệt chính phương án đó, Agent dẫn lại xác nhận rồi thực hiện bước 7–9. Nếu mới có yêu cầu về kết quả, Agent trình phương án và chờ duyệt.

#### Scenario: Hồ sơ đã đủ nhưng chưa có phê duyệt

- **WHEN** OpenSpec báo các artifact đã sẵn sàng và chưa có xác nhận của người có thẩm quyền
- **THEN** Agent chỉ tiếp tục khảo sát hoặc hoàn thiện thiết kế và chờ xác nhận ở bước 6. Trạng thái của CLI và kết quả validate chỉ xác nhận cấu trúc hồ sơ.
