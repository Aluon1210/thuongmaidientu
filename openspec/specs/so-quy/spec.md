# so-quy Specification

## Purpose

Lập phiếu thu, chi, nộp về công ty theo ca và xem sổ quỹ tiền mặt theo ngày của cửa hàng.

## Requirements

### Requirement: Phiếu thu chi theo ca đang mở
Người có quyền lập MUST lập được phiếu thu, chi, nộp về công ty vào một ca đang mở trong phạm vi của mình, số tiền nguyên dương, có lý do. Chi và nộp MUST NOT vượt tiền đang có trong két. Lập lặp lại cùng một biểu mẫu MUST chỉ ra một phiếu.

#### Scenario: Bị từ chối
- **WHEN** ca đã đóng, số tiền không dương, chi quá tiền trong két, hoặc người lập không có quyền hay khác cửa hàng
- **THEN** không phiếu nào được ghi

### Requirement: Duyệt phiếu chi lớn
Phiếu chi trên mức ở Cài đặt MUST chờ duyệt và MUST NOT trừ quỹ cho đến khi người duyệt được theo quy tắc chung đồng ý khi ca còn mở.

#### Scenario: Chưa duyệt
- **WHEN** đóng ca khi phiếu còn chờ duyệt
- **THEN** tiền dự kiến không trừ phiếu đó và phiếu không duyệt được nữa

### Requirement: Sổ quỹ theo ngày hoặc khoảng ngày
Trang sổ quỹ MUST hiện tồn đầu, từng dòng thu chi tiền mặt, tồn cuối, và tổng chuyển khoản, thẻ, QR nằm ngoài quỹ; MUST xuất được Excel. Người không có quyền xem hoặc ngoài phạm vi MUST bị từ chối.

#### Scenario: Một ngày
- **WHEN** bán tiền mặt 2.000.000đ, thu hộ 500.000đ, chi 300.000đ, nộp 1.500.000đ
- **THEN** tồn cuối bằng tồn đầu cộng 700.000đ và bằng tiền phải có khi đóng ca
