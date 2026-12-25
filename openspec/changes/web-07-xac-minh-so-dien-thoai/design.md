## Trạng thái

**Chờ chủ duyệt.** Mục "Cần chủ chọn" ghi phương án đề xuất; chưa viết mã trước khi có câu trả lời.

## Bảng `yeu_cau_xac_minh_so`

| Cột | Kiểu | Ghi chú |
|---|---|---|
| `id` | khóa chính | |
| `tai_khoan_id` | khóa ngoại `users` | Xóa tài khoản thì xóa yêu cầu |
| `so_dien_thoai` | chuỗi 20 | Đã chuẩn hóa |
| `ma` | chuỗi 6 | Lưu dạng đọc được để khách mở lại trang vẫn thấy; biết mã mà không nhắn được từ số đó thì vô dụng |
| `trang_thai` | chuỗi 20 | `cho_xac_nhan`, `da_xac_nhan`, `tu_choi`, `da_huy` |
| `het_han_luc` | thời điểm | Lúc tạo cộng 24 giờ; "hết hạn" tính từ cột này, không phải một trạng thái |
| `nguoi_xu_ly_id` | khóa ngoại `users`, được trống | Xóa nhân viên thì để trống, nhật ký vẫn còn |
| `xu_ly_luc` | thời điểm, được trống | |
| `created_at`, `updated_at` | | |

Chỉ mục: `(trang_thai, het_han_luc)` cho danh sách chờ; `(so_dien_thoai, trang_thai)` để đóng các yêu cầu khác cùng số; khóa ngoại `tai_khoan_id`.

Bảng mới nên không phải bổ sung dữ liệu cũ. Quay lui là bỏ bảng; liên kết đã ghi ở `khach_hang` vẫn còn.

## Luồng khách

1. Ở `/tai-khoan`, khách nhập số, bấm "Lấy mã". Yêu cầu cũ đang chờ của tài khoản chuyển `da_huy` trong cùng giao dịch, khóa dòng `users` để bấm đúp không sinh hai yêu cầu.
2. Trang hiện số công ty, mã, câu cần nhắn và nút "Mở tin nhắn" (liên kết `sms:` điền sẵn). Câu nhắn nêu rõ mục đích để người bị lừa nhắn hộ còn nhận ra: "Xac minh tai khoan ghé: 123456".
3. Trang ghi "Đang chờ xác nhận", tự kiểm lại mỗi 30 giây khi đang mở. Xong thì hiện "Đã xác minh"; bị từ chối hoặc hết hạn thì nói rõ và cho lấy mã mới.

Đang đổi số thì liên kết cũ giữ nguyên tới khi số mới được xác nhận.

## Luồng nhân viên

1. Khách hàng › "Số chờ xác minh" (`/admin/khach-hang/cho-xac-minh`): số, tên tài khoản, lúc gửi, còn hạn đến lúc nào.
2. Nhân viên tìm dòng theo **số đã gửi tin**, bấm "Xác nhận", gõ mã đọc được trong tin. Danh sách không hiện mã.
3. Máy chủ khóa dòng, kiểm lại quyền, trạng thái, hạn và mã, rồi gọi `lienKet` trong cùng giao dịch. Các yêu cầu khác đang chờ cùng số chuyển `da_huy`.
4. "Từ chối" chỉ đổi trạng thái. Nhật ký ghi người bấm, số và kết quả, không ghi mã.

## Quyền

`XacMinhSo:KhachHang`, kiểm ở quy tắc phân quyền và lại một lần trong hàm xử lý. Yêu cầu không thuộc cửa hàng nào và danh sách có số điện thoại của khách ngoài phạm vi, nên chỉ có tác dụng khi đang làm ở **đơn vị gốc**, giống duyệt đánh giá. Quyền này không mở hồ sơ hay lịch sử mua của khách. Không ai tự xác nhận yêu cầu của chính tài khoản mình.

## Trường hợp lỗi

| Trường hợp | Xử lý |
|---|---|
| Chưa nhập số công ty | Báo "Cửa hàng chưa mở xác minh số điện thoại." và không sinh mã |
| Hai tài khoản cùng xin một số | Đều được chờ, mỗi bên một mã khác nhau; mã trong tin quyết định ai đúng |
| Số đã thuộc tài khoản khác | Lúc xin không báo, để không lộ số nào đã có tài khoản. Lúc xác nhận thì không liên kết, chuyển `tu_choi`; khách được hướng dẫn liên hệ cửa hàng |
| Mã quá 24 giờ | Không xác nhận được; khách lấy mã mới |
| Xác nhận hai lần, hoặc hai nhân viên cùng bấm | Lần sau thấy "Yêu cầu đã được xử lý", không đổi gì |
| Nhân viên gõ sai mã | Báo sai, yêu cầu vẫn chờ |
| Xin quá nhiều | Giữ 1 lần mỗi phút, 5 lần mỗi ngày, theo tài khoản và theo số |

## Rủi ro

- Số người gửi trên tin nhắn có thể bị giả bằng dịch vụ chuyên dụng. Kẻ giả chỉ xem được lịch sử mua; không đổi điểm, tiền hay đơn.
- Xác nhận chậm khi không có người trực số công ty. Trang ghi "trong vòng 24 giờ".

## Cần chủ chọn

1. **Ai được xác nhận?** Đề xuất: chỉ chủ và người được chủ cấp quyền, không vai trò mẫu nào có sẵn. Cách khác: mọi Quản lý, khi đó bỏ điều kiện đơn vị gốc và họ thấy số của khách ở nơi khác.
2. **Đối chiếu mã thế nào?** Đề xuất: nhân viên gõ mã trong tin vào ô, máy so. Cách khác, như thẻ ghi: hiện mã cạnh số, nhân viên so bằng mắt rồi bấm; nhanh hơn nhưng dễ bấm nhầm.
