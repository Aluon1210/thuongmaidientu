## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `ChonSanPham::datMucToiThieu`, quyền `chonHang`, cách chọn cửa hàng của `ChonHang`, cột `TextInputColumn` của Filament, điều kiện "hàng còn kinh doanh" như `HangSapHet`. Đã nạp kỹ năng `thiet-ke-chuc-nang`.

## Quyết định

- **Luồng:** menu Hàng hóa › Mức tồn tối thiểu. Chọn cửa hàng, tìm theo tên hoặc mã hàng, gõ mức vào từng dòng, bấm "Lưu".
- **Nháp:** ô nhập không ghi ngay. Trang giữ các dòng đã sửa (kể cả qua trang khác và khi tìm kiếm), "Lưu" chỉ gửi các dòng đó. Gõ lại đúng mức cũ thì dòng ra khỏi nháp. Đổi cửa hàng thì bỏ nháp.
- **Lỗi:** dòng nhập sai hiện nhãn "Mức không hợp lệ" ngay ở dòng (lỗi dạng chú giải nổi của cột không đọc được trên điện thoại). "Lưu" khi còn dòng sai thì không ghi dòng nào và nêu tên mặt hàng sai.
- **Bảng:** mặt hàng (tên, thuộc tính), còn, mức tối thiểu, tình trạng: "Chưa lưu", "Mức không hợp lệ", "Hết hàng", "Sắp hết". Hàng ngừng kinh doanh không hiện.
- **375 điểm ảnh:** mỗi dòng thành một thẻ; nút "Lưu" ở đầu bảng.
- **Quyền:** `canAccess` dùng `can('chonHang', SanPham::class)`; `ChonSanPham` kiểm lại quyền, phạm vi và cửa hàng khi ghi.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc. Ghi qua nghiệp vụ sẵn có. Rời trang khi chưa lưu thì mất nháp (nhãn "Chưa lưu" và số trên nút "Lưu" nhắc). Quay lui bằng cách bỏ trang.

## Thử trên trang thật (24/12/2026, quản lý A01)

- 1440 điểm ảnh: mức sai bị chặn, nêu đúng tên; sửa xong bấm "Lưu" ngay thì lưu đủ hai dòng.
- 375 điểm ảnh: không cuộn ngang; ô "Hết và sắp hết hàng" hiện đúng hai mặt hàng vừa đặt mức.
- **Lỗi đã sửa:** gõ ô sau trong lúc ô trước đang gửi thì phản hồi ghi đè số đang gõ, vì Filament đưa giá trị đầu vào ô dạng số rồi đồng bộ lại dạng chuỗi. Ô nhận chuỗi từ đầu (có kiểm thử).
- Dữ liệu thử đã trả về mức 0.

## Phê duyệt

CON TỔNG giao KHO-10 cho CON 3 ngày 24/12/2026, chuyển lời chủ ủy quyền giao và duyệt thẻ; ở phiên CON 3 chủ đã nhắn làm tiếp các đầu việc trong Agile và Trello. Khi đang làm, chủ nhắn ở phiên CON 3: "Duyệt thay tôi". Chủ chưa xem riêng thiết kế này. QĐ-07 chủ chốt 24/12/2026.
