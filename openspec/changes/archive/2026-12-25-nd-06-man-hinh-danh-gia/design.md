## Khảo sát

Hợp đồng ở `docs/api-contract.md` mục ND-06; ca sử dụng UC-704, UC-705. Máy chủ `codegraph` không kết nối được nên dùng tìm kiếm văn bản.

- **Dùng lại ở trang khách:** kiểu `.bieu-mau`, `.loi`, `.hop-bao`, `.an-chu`; khung gập `details` của "Hủy đơn" (`⚡chi-tiet-don.blade.php`); cách báo lỗi từng ô của giỏ hàng.
- **Dùng lại ở quản trị:** thẻ trạng thái của `ListDonHang`, cách gọi nghiệp vụ và báo lỗi của `ViewDonHang`.
- `DanhMucWeb::chiTiet` không đọc cột `email`, nên trang khách không có gì để lộ.
- Kỹ năng đã dùng: `thiet-ke-chuc-nang`. Không khảo sát trang ngoài: các mẫu có sẵn trong kho mã đã đủ trả lời.

## Quyết định

**Trang sản phẩm**

- Khung "Viết đánh giá" nằm sau bảng điểm, trước danh sách, để khách không phải cuộn qua 20 đánh giá. Khung đóng sẵn cho trang gọn.
- Chọn sao bằng năm nút chọn một thật của trình duyệt, vẽ thành ngôi sao: dùng được bằng phím mũi tên và trình đọc màn hình. Sao đã chọn đặc, chưa chọn rỗng, không chỉ khác nhau ở màu. Mỗi sao rộng 44 điểm ảnh.
- Khách có tài khoản chỉ thấy tên sẽ hiện, không có ô họ tên, email.
- Lỗi của ô nào hiện dưới ô đó; lỗi chung (gửi quá nhiều, đã gửi rồi) hiện trên nút gửi. Nội dung đã nhập còn nguyên.
- Gửi xong, khung đổi thành "Đã nhận đánh giá, chờ duyệt." và con trỏ bàn phím chuyển vào câu đó. Ô bẫy và email gửi trùng cũng nhận đúng câu này.
- Sản phẩm bị gỡ khi trang đang mở: cả trang không còn (mã 404) như mọi thao tác khác ở trang này, không lưu gì.

**Quản trị**

- Một trang danh sách, không có trang xem riêng: nội dung hiện đủ ngay trong dòng, câu trả lời hiện bên dưới. Thẻ "Chờ duyệt" mở sẵn.
- Duyệt, Từ chối bấm một lần là xong vì đổi lại được. Trả lời mở hộp nhập, ghi rõ chỉ trả lời được một lần.
- Email hiện dưới tên người gửi, lấy thẳng thuộc tính theo hợp đồng.
- Nút hiện theo trạng thái. Người khác vừa xử lý trước thì Filament lặng lẽ bỏ qua nút đã ẩn; vì vậy nút đang được bấm luôn coi là hiện, để `KiemDuyetNoiDung` trả lời đúng câu "Nội dung đã được xử lý…". Quyền vẫn kiểm ở cả nút lẫn nghiệp vụ.
- Tài nguyên đặt ở `app/Filament/Resources/DanhGia` cạnh mã cũ của mô-đun `NoiDung`, để dời một lượt.

## Quyền

`ViewAny`, `View`, `Update`, `Delete:DanhGia`, chỉ có tác dụng ở đơn vị gốc (`DanhGiaPolicy`). Không vai trò mẫu nào có. Shield gộp quyền mặc định (`merge = true`) nên màn hình Vai trò hiện thêm vài ô như "Tạo", bật lên không có tác dụng, giống `KhachHang`.

## Thử trên trang thật (25/12/2026)

`http://khoinghiep-con3.test`, sản phẩm "Củ sạc Apple 20W USB-C", hai đánh giá thử đã xóa.

- **1440, khách vãng lai:** gửi bằng phím Enter khi thiếu sao và sai email: lỗi hiện đúng ô, nội dung còn nguyên. Chọn 3 sao, phím mũi tên sang 4 sao, gửi được; câu báo nhận con trỏ; tải lại trang chưa thấy đánh giá.
- **375, có tài khoản:** không có ô họ tên, email; gửi được; không cuộn ngang.
- **Quản lý A01 mở thẳng `/admin/danh-gia`:** mã 403.
- **Chủ, 1440:** duyệt thì dòng rời thẻ "Chờ duyệt"; bấm duyệt đánh giá người khác vừa duyệt thì hiện "Nội dung đã được xử lý…".
- **Chủ, 375:** hộp trả lời vừa màn hình; người khác trả lời trước thì hiện "Nội dung này đã được trả lời." ngay trong hộp.
- **Điểm:** 3,0 (2 lượt), từ chối đánh giá 2 sao thì còn 4,0 (1 lượt). Tìm hai email trong mã nguồn trang: không có.
- **Lưu ý:** trình duyệt trong ứng dụng chặn máy chủ Vite đang chạy ở thư mục này nên khi thử phải chèn tệp kiểu đã dựng. Chưa thử điện thoại thật và trình đọc màn hình thật.

## Phê duyệt

Phiên điều phối giao ngày 25/12/2026. Theo mục "Lời duyệt" trong `docs/dieu-phoi.md`, CON 3 nhận thẻ là làm luôn (chủ nhắn "làm tiếp các đầu việc khác trong Agile + Trello"); ngày 25/12 chủ nhắn "Bỏ tạm dừng".
