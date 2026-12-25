## ADDED Requirements

### Requirement: Đặt quy tắc hoa hồng cho nhóm hàng hoặc sản phẩm
Hệ thống MUST cho Chủ đặt một quy tắc hoa hồng gắn với đúng một nhóm hàng HOẶC đúng một sản phẩm, kèm kiểu (phần trăm hoặc số tiền mỗi sản phẩm bán ra), mức và ngày áp dụng. Người không phải Chủ MUST NOT đặt được quy tắc, kể cả khi mở thẳng đường dẫn màn hình.

#### Scenario: Chủ đặt quy tắc theo phần trăm cho một nhóm hàng
- **WHEN** Chủ đặt mức 5% cho một nhóm hàng, áp dụng từ hôm nay
- **THEN** hệ thống lưu quy tắc đó cho đúng nhóm hàng và ngày áp dụng

#### Scenario: Chủ đặt mức riêng theo số tiền cho một sản phẩm
- **WHEN** Chủ đặt mức 20.000đ mỗi sản phẩm bán ra cho một sản phẩm cụ thể
- **THEN** hệ thống lưu quy tắc riêng cho sản phẩm đó, không ảnh hưởng quy tắc của nhóm hàng chứa sản phẩm

#### Scenario: Người không phải Chủ bị chặn kể cả khi gọi thẳng máy chủ
- **WHEN** người không có vai trò Chủ gọi thẳng hàm đặt quy tắc hoặc mở thẳng đường dẫn màn hình đặt quy tắc
- **THEN** hệ thống từ chối và không lưu

### Requirement: Không trùng quy tắc theo đối tượng và ngày áp dụng
Hệ thống MUST chặn hai quy tắc cùng một đối tượng (cùng nhóm hàng hoặc cùng sản phẩm) có cùng ngày áp dụng.

#### Scenario: Đặt hai quy tắc cùng sản phẩm, cùng ngày áp dụng
- **WHEN** Chủ đặt quy tắc thứ hai cho cùng một sản phẩm với cùng ngày áp dụng của quy tắc đã có
- **THEN** hệ thống từ chối lưu dòng thứ hai

### Requirement: Chọn mức hoa hồng theo sản phẩm, rồi nhóm gần nhất, rồi nhóm cha
Hệ thống MUST chọn mức áp dụng cho một sản phẩm tại một ngày theo thứ tự: quy tắc của sản phẩm đó trước, rồi quy tắc của nhóm hàng chứa sản phẩm, rồi lần lượt các nhóm cha của nhóm đó; không có quy tắc nào thì mức là 0. Trong cùng một đối tượng, hệ thống MUST lấy quy tắc có ngày áp dụng không sau ngày hỏi và mới nhất trong các quy tắc thỏa điều kiện đó.

#### Scenario: Sản phẩm có quy tắc riêng thắng quy tắc của nhóm hàng
- **WHEN** một sản phẩm có quy tắc riêng và nhóm hàng chứa sản phẩm đó cũng có quy tắc
- **THEN** hệ thống dùng mức của quy tắc riêng sản phẩm

#### Scenario: Nhóm con thắng nhóm cha
- **WHEN** một sản phẩm không có quy tắc riêng, nhóm hàng chứa nó có quy tắc, và nhóm cha của nhóm đó cũng có quy tắc khác
- **THEN** hệ thống dùng mức của nhóm hàng gần sản phẩm nhất, không dùng mức của nhóm cha

#### Scenario: Không có quy tắc nào thì mức bằng 0
- **WHEN** sản phẩm, nhóm hàng chứa nó và mọi nhóm cha đều không có quy tắc nào
- **THEN** hệ thống trả về mức 0

#### Scenario: Quy tắc đặt ở tương lai chưa có hiệu lực hôm nay
- **WHEN** quy tắc mới nhất của một đối tượng có ngày áp dụng sau ngày đang hỏi
- **THEN** hệ thống bỏ qua quy tắc đó, dùng quy tắc liền trước có ngày áp dụng không sau ngày hỏi, hoặc mức 0 nếu không có

### Requirement: Quy tắc đã tới ngày áp dụng không được sửa hay xóa
Hệ thống MUST NOT cho sửa hoặc xóa một quy tắc đã tới ngày áp dụng (ngày áp dụng không sau ngày hiện tại). Đổi mức hoa hồng MUST thực hiện bằng cách thêm một quy tắc mới có ngày áp dụng sau ngày hiện tại.

#### Scenario: Đổi mức khi tháng đang chạy không đổi số đã tính trước đó
- **WHEN** Chủ thêm quy tắc mới cho một đối tượng với ngày áp dụng là ngày mai
- **THEN** mức áp dụng cho hôm nay vẫn là quy tắc cũ, mức mới chỉ có hiệu lực từ ngày mai
