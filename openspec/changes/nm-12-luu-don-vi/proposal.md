## Why

Quản lý cửa hàng mở màn Đơn vị, sửa cửa hàng mình rồi bấm Lưu thì ô "Thuộc đơn vị" báo không hợp lệ, vì đơn vị cha nằm ngoài phạm vi của họ. Họ không lưu được cả số điện thoại hay địa chỉ (thẻ NM-12).

## What Changes

- Người không được đổi đơn vị cha (quản lý đang sửa chính đơn vị mình, quản lý tỉnh) thấy ô "Thuộc đơn vị" chỉ đọc với đơn vị cha hiện có, và lưu được các thông tin khác.
- Máy chủ không nhận đơn vị cha khác do trình duyệt gửi lên từ những người này.
- Người được đổi vẫn chỉ chọn được đơn vị trong phạm vi và hợp lệ với loại.
- Không đổi cây đơn vị, không đổi quyền của vai trò, không đổi cơ sở dữ liệu.

## Capabilities

### New Capabilities
- `ho-so-don-vi`: sửa hồ sơ một đơn vị và ai được đổi đơn vị cha.

### Modified Capabilities

Không có.

## Impact

`OrgUnitForm` (màn sửa Đơn vị) và kiểm thử `OrgScopeTest`. Tác nhân: quản lý cửa hàng, quản lý chuỗi hoặc vùng (sửa chính đơn vị mình), quản lý tỉnh; vào từ Cơ cấu tổ chức → Sửa. Chủ doanh nghiệp không đổi hành vi.

Nghiệm thu: quản lý cửa hàng lưu được cửa hàng mình; gửi thẳng `parent_id` khác lên máy chủ không đổi được đơn vị cha; không mở được cửa hàng khác; `OrgScopeTest` đạt.
