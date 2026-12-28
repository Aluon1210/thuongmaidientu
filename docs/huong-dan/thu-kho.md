# Thủ kho

Việc của bạn: nhập hàng, chuyển hàng, đếm kho, biết hàng còn ở đâu. Đăng nhập, chấm công: [phần chung](README.md#ai-cũng-cần-biết).

## Mỗi ngày

Mở **Bảng điều khiển**: xem **Hết và sắp hết hàng** và cửa hàng nào **chưa kiểm kê**.

![Bảng điều khiển](anh/thu-kho-01-tong-quan.jpg)

## Nhập tồn đầu kỳ khi mở cửa hàng hoặc kho

Việc của **quản lý hoặc chủ**; thủ kho đếm và điền tệp. Dùng cho hàng đã nằm sẵn ở đó mà máy chưa ghi gì. Hàng mua mới thì dùng phiếu nhập.

1. **Kho** → **Nhập tồn đầu kỳ** → **Tải tệp mẫu**.
2. Mỗi dòng một món: **Mã hàng hoặc mã vạch**, **Số lượng** (lớn hơn 0), **Giá vốn chưa thuế** một cái (hàng tặng ghi 0). Định dạng cột mã là "Văn bản" để không mất số 0 ở đầu.
3. Chọn **Nơi nhập tồn**, tải tệp lên.
4. Xem số dòng, tổng số lượng, tổng giá trị. Dòng sai hiện ở đầu bảng kèm số dòng: sửa trong tệp rồi tải lại. Còn một dòng sai thì không dòng nào được ghi.
5. Bấm **Ghi tồn** và xác nhận. Ghi rồi không nhập lại được; lệch thì **Kiểm kê**.

## Nhập hàng khi nhà cung cấp giao

1. **Phiếu nhập hàng** → **Lập phiếu nhập**.
2. Chọn **Nơi nhận hàng** và **Nhà cung cấp** (chưa có nhà cung cấp thì nhờ kế toán hoặc quản lý tạo).
3. Mục **Hàng nhập**: quét mã hoặc gõ tên rồi nhấn **Enter**, điền **Số lượng**, **Giá chưa thuế** và **Thuế suất**.
4. Đếm hàng thật, so với giấy giao hàng.
5. Bấm **Lưu nháp**. Đúng hết thì bấm **Hoàn thành** → **Xác nhận**: hàng cộng vào kho **(chưa bấm thử)**, phiếu không sửa được nữa.

![Danh sách phiếu nhập](anh/thu-kho-02-phieu-nhap.jpg)

![Lập phiếu nhập](anh/thu-kho-03-lap-phieu-nhap.jpg)

Phiếu vượt hạn mức sẽ **chờ duyệt**: hàng chưa vào kho cho đến khi quản lý duyệt. Bị từ chối thì phiếu về bản nháp, đầu phiếu ghi lý do: bấm **Chỉnh sửa** rồi gửi lại, hoặc **Hủy phiếu**.

## Chuyển hàng giữa kho và cửa hàng

1. **Chuyển kho** → **Lập phiếu chuyển**: chọn **Nơi gửi**, **Nơi nhận**, chọn **Mặt hàng** (gõ tên để tìm) và **Số lượng**; nhiều món thì bấm **Thêm mặt hàng**.
2. **Lưu nháp**, rồi ở phiếu bấm **Gửi duyệt** → **Xác nhận**.
3. Quản lý bấm **Duyệt** **(chưa bấm thử)**: hàng trừ khỏi kho nơi gửi.
4. Người ở **nơi nhận** đếm hàng rồi bấm **Nhận hàng** **(chưa bấm thử)**. Thiếu hàng thì vẫn nhận theo phiếu, sau đó kiểm kê nơi nhận và báo quản lý.

![Phiếu chuyển](anh/thu-kho-05-chuyen-kho.jpg)

![Lập phiếu chuyển](anh/thu-kho-06-lap-phieu-chuyen.jpg)

## Kiểm kê (đếm kho)

1. **Kiểm kê** → **Lập phiếu kiểm kê**, chọn **Nơi kiểm kê**, bấm **Bắt đầu đếm**.
2. Đếm từng món. **Mỗi lần quét mã cộng 1** vào số đã đếm (đầu trang hiện "Vừa quét … đã đếm N"). Đếm nhiều thì bấm **Nhập số** và gõ tổng. Món chưa đếm giữ nguyên tồn.
3. Đếm xong bấm **Gửi**. Máy liệt kê **Mặt hàng lệch**: xem lại, đúng thì bấm **Gửi duyệt** **(chưa bấm thử)**. Quản lý duyệt thì tồn mới đổi.
4. Lập nhầm: **Hủy phiếu**, tồn giữ nguyên.

Trước khi đếm, làm xong hết **phiếu nhập** còn dở và **nhận hàng** của phiếu chuyển đến: món đang nằm trên phiếu dở máy không cho ghi vào tồn.

![Danh sách kiểm kê](anh/thu-kho-04-kiem-ke.jpg)

![Lập phiếu kiểm kê](anh/thu-kho-09-lap-kiem-ke.jpg)

![Đếm hàng](anh/thu-kho-10-dem-hang.jpg)

Nên đếm ngoài giờ đông khách.

## Tra hàng

- **Còn hàng ở đâu**: quét mã hoặc gõ tên, nhấn **Enter**.
- **Sổ kho**: mỗi lần hàng ra, vào đều có một dòng kèm chứng từ. Dùng khi số trên máy khác số trên kệ.

![Còn hàng ở đâu](anh/thu-kho-07-con-hang.jpg)

![Sổ kho](anh/thu-kho-08-so-kho.jpg)

## Lỗi hay gặp

| Máy báo, tình huống | Làm gì |
|---|---|
| "Mặt hàng đã có tồn hoặc nhập xuất ở nơi này" (khi nhập tồn đầu kỳ) | Bỏ dòng đó khỏi tệp; hàng mới về thì lập phiếu nhập, số sai thì kiểm kê. |
| "Đơn vị này đang có phiếu kiểm kê chưa xong" | Mở phiếu cũ làm tiếp, hoặc **Hủy phiếu**. |
| "… còn nằm trên Phiếu nhập (hoặc Phiếu chuyển) #… chưa xong" | Hoàn thành hoặc hủy phiếu nhập (phiếu chuyển thì nhận hàng) rồi mới đếm; món đã có số đếm thì bấm **Bỏ đếm** và đếm lại. |
| "… vừa được người khác đếm. Tải lại phiếu rồi nhập lại." | Tải lại trang, nhập lại. |
| "Phiếu đã được xử lý hoặc đã đổi" | Tải lại trang xem trạng thái mới. |
| "… đếm thừa nhưng chưa có giá vốn" | Nhập món đó bằng phiếu nhập (báo quản lý). |
| "Chỉ người ở nơi nhận mới nhận được hàng" | Để người ở nơi nhận bấm **Nhận hàng**. |
| Nhập sai sau khi đã hoàn thành | Không sửa phiếu được. Báo quản lý để kiểm kê điều chỉnh. |
