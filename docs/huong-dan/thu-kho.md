# Thủ kho

Việc của bạn: nhập hàng, chuyển hàng, đếm kho, biết hàng còn ở đâu. Đăng nhập, chấm công: [phần chung](README.md#ai-cũng-cần-biết).

## Mỗi ngày

Mở **Bảng điều khiển**: xem **Hết và sắp hết hàng** và cửa hàng nào **chưa kiểm kê**.

![Bảng điều khiển](anh/thu-kho-01-tong-quan.jpg)

## Nhập hàng khi nhà cung cấp giao

1. **Phiếu nhập hàng** → **Lập phiếu nhập**.
2. Chọn **Nơi nhận hàng** và **Nhà cung cấp** (chưa có nhà cung cấp thì nhờ kế toán hoặc quản lý tạo).
3. Mục **Hàng nhập**: quét mã hoặc gõ tên rồi nhấn **Enter**, điền số lượng, giá nhập (chưa thuế) và thuế.
4. Đếm hàng thật, so với giấy giao hàng.
5. Bấm **Lưu nháp**. Đúng hết thì bấm **Hoàn thành**: hàng cộng vào kho, phiếu không sửa được nữa.

![Danh sách phiếu nhập](anh/thu-kho-02-phieu-nhap.jpg)

![Lập phiếu nhập](anh/thu-kho-03-lap-phieu-nhap.jpg)

Phiếu vượt hạn mức sẽ **chờ duyệt**: hàng chưa vào kho cho đến khi quản lý duyệt.

## Chuyển hàng giữa kho và cửa hàng

1. **Chuyển kho** → **Lập phiếu chuyển**: chọn **Nơi gửi**, **Nơi nhận**, thêm mặt hàng và số lượng.
2. **Lưu nháp**, rồi mở phiếu bấm **Gửi duyệt**.
3. Quản lý bấm **Duyệt**: hàng trừ khỏi kho nơi gửi.
4. Người ở **nơi nhận** đếm hàng rồi bấm **Nhận hàng**. Thiếu hàng thì vẫn nhận theo phiếu, sau đó kiểm kê nơi nhận và báo quản lý.

![Phiếu chuyển](anh/thu-kho-05-chuyen-kho.jpg)

![Lập phiếu chuyển](anh/thu-kho-06-lap-phieu-chuyen.jpg)

## Kiểm kê (đếm kho)

1. **Kiểm kê** → **Lập phiếu kiểm kê**, chọn **Nơi kiểm kê**, bấm **Bắt đầu đếm**.
2. Đếm từng món, quét mã hoặc bấm **Nhập số**. Món chưa đếm giữ nguyên tồn.
3. Đếm xong bấm **Gửi**. Món lệch chờ quản lý duyệt thì tồn mới đổi.

![Danh sách kiểm kê](anh/thu-kho-04-kiem-ke.jpg)

![Lập phiếu kiểm kê](anh/thu-kho-09-lap-kiem-ke.jpg)

Nên đếm ngoài giờ đông khách.

## Tra hàng

- **Còn hàng ở đâu**: quét mã hoặc gõ tên, nhấn **Enter**.
- **Sổ kho**: mỗi lần hàng ra, vào đều có một dòng kèm chứng từ. Dùng khi số trên máy khác số trên kệ.

![Còn hàng ở đâu](anh/thu-kho-07-con-hang.jpg)

![Sổ kho](anh/thu-kho-08-so-kho.jpg)

## Lỗi hay gặp

| Máy báo, tình huống | Làm gì |
|---|---|
| "Đơn vị này đang có phiếu kiểm kê chưa xong" | Mở phiếu cũ làm tiếp, hoặc **Hủy phiếu**. |
| "… vừa được người khác đếm. Tải lại phiếu rồi nhập lại." | Tải lại trang, nhập lại. |
| "Phiếu đã được xử lý hoặc đã đổi" | Tải lại trang xem trạng thái mới. |
| "… đếm thừa nhưng chưa có giá vốn" | Nhập món đó bằng phiếu nhập (báo quản lý). |
| "Chỉ người ở nơi nhận mới nhận được hàng" | Để người ở nơi nhận bấm **Nhận hàng**. |
| Nhập sai sau khi đã hoàn thành | Không sửa phiếu được. Báo quản lý để kiểm kê điều chỉnh. |
