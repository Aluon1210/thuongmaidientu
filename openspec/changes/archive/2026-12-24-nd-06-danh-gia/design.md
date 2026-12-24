## Khảo sát và tái dùng

- Bảng `danh_gia` có sẵn; trang sản phẩm, bộ lọc số sao và dữ liệu `Product` đã đọc các dòng `da_duyet`; `DanhMucWeb::xoaDem`; `DanhMucPolicy`.

## Quyết định

- Đánh giá thuộc sản phẩm, có email khách: xem và làm đều cần quyền **và** đơn vị gốc. Không vai trò mẫu nào có.
- Một đánh giá đang chờ hoặc đã duyệt cho mỗi tài khoản (so theo `tai_khoan_id`) hoặc email vãng lai (chỉ so với dòng vãng lai, không phân biệt hoa thường). Bảng không có ràng buộc không trùng nên khóa dòng sản phẩm trước khi kiểm.
- Vãng lai gửi trùng được trả lời như đã nhận để không lộ email nào đã gửi.
- Chặn rác: ô bẫy; 20 lần/giờ theo địa chỉ mạng, 5 lần/giờ theo tài khoản hoặc email.
- Từ chối giữ dòng. Duyệt, từ chối, trả lời là một câu cập nhật có điều kiện nên bấm cùng lúc chỉ một bên được.
- Email: giấu khỏi mảng và JSON, không ghi nhật ký.
- `KiemDuyetNoiDung`, `ChanGuiRac` dùng lại được cho `binh_luan`.

## Phê duyệt

CON TỔNG duyệt thiết kế và thêm bốn điểm sửa thay chủ ngày 24/12/2026, theo lời ủy quyền của chủ.
