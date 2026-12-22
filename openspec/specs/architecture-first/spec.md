# Thiết kế trước khi viết mã

## Purpose

Để người yêu cầu và người thực hiện cùng thấy phần nghiệp vụ sẽ thay đổi, nơi dùng lại mã và các luồng có nguy cơ hỏng lại trước khi viết mã.

## Quy trình

| Bước | Kết quả cần có |
| --- | --- |
| 1. Yêu cầu nghiệp vụ | Xác định ai thực hiện thao tác, kết quả mong đợi, trường hợp bị từ chối và tiêu chí nghiệm thu quan sát được. Làm rõ yêu cầu còn mâu thuẫn. |
| 2. Khảo sát mã nguồn | Theo hướng dẫn CodeGraph trong AGENTS.md. Nêu điểm vào hiện tại, mã có thể dùng lại, nơi gọi trực tiếp hoặc gián tiếp và kiểm thử liên quan. |
| 3. Kiến trúc hệ thống | Xác định phần chịu trách nhiệm, ranh giới giữa giao diện và nghiệp vụ, các luồng khác dùng chung dữ liệu hoặc quy tắc. |
| 4. Thiết kế kỹ thuật | Lần theo dữ liệu từ đầu vào đến nơi đọc, ghi và phản hồi. Ghi thay đổi hợp đồng, phân quyền, cấu trúc dữ liệu, tương thích dữ liệu cũ, lỗi và cách phục hồi ở những phần liên quan. |
| 5. Kế hoạch triển khai | Sắp thứ tự công việc theo phụ thuộc. Mỗi hạng mục có kết quả kiểm tra được, gồm cả kiểm thử cho các nơi gọi hiện có. |
| 6. Phê duyệt thiết kế | Trình phương án cho người yêu cầu hoặc người được ủy quyền. Ghi ai đã duyệt, phiên bản hoặc nội dung được duyệt và nơi có câu xác nhận, trước khi sửa mã ứng dụng, tệp thay đổi cơ sở dữ liệu hoặc kiểm thử triển khai. |
| 7. Viết mã | Thực hiện từng mục theo thiết kế đã duyệt. Nếu phát hiện cần đổi phạm vi, hợp đồng, quyền hoặc thiết kế dữ liệu, cập nhật phương án và xin duyệt phần thay đổi trước khi làm tiếp phần đó. |
| 8. Rà soát mã và kiểm thử | Đối chiếu phần mã thay đổi với thiết kế, kiểm tra việc dùng lại, ranh giới giữa các phần, quyền, dữ liệu và chức năng cũ có bị hỏng không. Ghi lệnh đã chạy, kết quả thực tế và phần chưa xác minh. |
| 9. Tài liệu | Cập nhật đặc tả và tài liệu bị tác động. Với OpenSpec, hoàn tất danh sách việc, lưu kết quả rà soát rồi lưu trữ hồ sơ để giữ lịch sử. Với thay đổi nhỏ, lưu tóm tắt và kết quả kiểm tra trong yêu cầu gộp mã hoặc ghi chú thay đổi. |

## Requirements

### Requirement: Chín bước cho mỗi thay đổi

Người thực hiện, kể cả trợ lý AI, MUST thực hiện chín bước ở mục Quy trình theo thứ tự, ghi nhận phê duyệt trước khi triển khai và kiểm chứng kết quả bằng tiêu chí nghiệm thu đã thống nhất.

#### Scenario: Thay đổi ảnh hưởng nhiều chức năng

- **WHEN** yêu cầu tác động đến nhiều phần, giao diện lập trình, cấu trúc dữ liệu, phân quyền hoặc một quy tắc nghiệp vụ dùng chung
- **THEN** người thực hiện lưu đề xuất, đặc tả thay đổi, thiết kế và danh sách việc trong cùng thư mục `openspec/changes/<ten-thay-doi>/`, kèm phạm vi ảnh hưởng và cách kiểm chứng
- **Và** thiết kế ghi nhận xác nhận của người duyệt trước khi bắt đầu triển khai.

#### Scenario: Thay đổi nhỏ và cục bộ

- **WHEN** công việc chỉ sửa nội dung hiển thị hoặc một lỗi cục bộ và đã xác minh phạm vi ảnh hưởng hẹp
- **THEN** người thực hiện có thể gộp bước 1–5 vào một ghi chú ngắn trong cuộc trao đổi hoặc yêu cầu gộp mã, nêu kết quả mong đợi, nơi sửa, nơi gọi bị ảnh hưởng và cách kiểm tra
- **Và** nếu người yêu cầu đã chỉ định và duyệt chính phương án đó, người thực hiện dẫn lại câu xác nhận rồi làm bước 7–9. Nếu mới có yêu cầu về kết quả, người thực hiện trình phương án và chờ duyệt.

#### Scenario: Hồ sơ đã đủ nhưng chưa có phê duyệt

- **WHEN** OpenSpec báo các hồ sơ đã sẵn sàng và chưa có xác nhận của người có thẩm quyền
- **THEN** người thực hiện chỉ tiếp tục khảo sát hoặc hoàn thiện thiết kế và chờ xác nhận ở bước 6. Trạng thái của công cụ dòng lệnh và kết quả kiểm tra hồ sơ chỉ xác nhận cấu trúc hồ sơ.
