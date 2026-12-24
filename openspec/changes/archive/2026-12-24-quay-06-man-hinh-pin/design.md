## Context

Chủ duyệt ngày 24/12: đặt trong trang Hồ sơ đang có (`/settings/profile`), không làm trang quản trị riêng. Hợp đồng: `docs/api-contract.md`, mục QUAY-06, "Màn hình đặt PIN".

## Decisions

- Thành phần Livewire riêng `pages::settings.ma-pin`, chỉ gắn vào trang Hồ sơ khi `MaPin::duocDat`; `mount` chặn 403, `dat()` kiểm lại khi lưu.
- Màn hình chỉ tự so hai lần nhập PIN; mật khẩu, PIN dễ đoán và khóa khi sai nhiều do `MaPin::dat` kiểm.
- Ba ô được xóa trắng trước khi kiểm, nên lỗi hay thành công đều trống và không nằm lại trong trạng thái Livewire.
- Hai ô PIN là `type="text"` che bằng `-webkit-text-security`, không dùng `type="password"`: trình duyệt có thể đề nghị lưu PIN đè lên mật khẩu đăng nhập. Trình duyệt không hỗ trợ kiểu che đó thì chuyển về `type="password"`.
- Trạng thái chỉ là "đã đặt" hoặc "chưa đặt".

## Risks / Trade-offs

- Người có quyền duyệt chưa biết phải đặt PIN: màn hình bán (mục 2) sẽ báo "Mã PIN không đúng" như hợp đồng; chưa làm nhắc nhở ở đây.
