# Kế toán

Việc của bạn: tiền mặt, tiền chuyển khoản, trả nhà cung cấp, hoàn tiền cho khách, hóa đơn điện tử, hoa hồng. Đăng nhập, chấm công: [phần chung](README.md#ai-cũng-cần-biết).

## Đối chiếu tiền mỗi ngày

**Sổ quỹ**: chọn **Cửa hàng** và **Từ ngày / Đến ngày**, xem tồn đầu, thu, chi, tồn cuối. Tiền chuyển khoản, thẻ, QR hiện riêng, không nằm trong quỹ. **Xuất Excel** để lưu.

![Sổ quỹ](anh/ke-toan-01-so-quy.jpg)

## Tiền chuyển khoản chưa khớp đơn

1. **Tiền về chưa khớp** liệt kê khoản tiền chưa gắn được với đơn nào.
2. Thấy tiền trên sao kê mà máy chưa có: **Nhập tiền đã về** **(chưa bấm thử bước ghi)**, chép số tiền, nội dung (đúng như sao kê, có mã đơn) và mã giao dịch ngân hàng.
3. Xử lý xong bên ngoài (trả lại, đối chiếu): bấm **Đã xử lý**, ghi đã làm thế nào **(chưa bấm thử)**.

Ngân hàng tự báo tiền về vào máy: **sắp có**.

![Tiền về chưa khớp](anh/ke-toan-04-tien-ve-chua-khop.jpg)

## Đối chiếu chuyển khoản gõ tay

Mỗi ngày mở **Bán hàng** → **Đối chiếu chuyển khoản**, so từng dòng (mã giao dịch, số tiền) với sao kê ngân hàng.

- Thấy tiền: bấm **Đã khớp sao kê**.
- Không thấy: bấm **Không thấy tiền** và ghi chú. Đơn vẫn giữ nguyên, tiền két không đổi; quản lý hoặc chủ xử lý với thu ngân. Tiền về muộn thì bấm **Đã khớp sao kê**.

Quản lý cửa hàng chỉ xem được cửa hàng của mình, không bấm được.

## Hoàn tiền cho khách

**Cần hoàn tiền**: khách đã trả trước mà đơn bị hủy. Chuyển tiền lại cho khách ở ngân hàng **trước**, rồi mới bấm **Đã hoàn** và nhập mã giao dịch **(chưa bấm thử)**. Không sửa lại được.

![Cần hoàn tiền](anh/ke-toan-03-can-hoan-tien.jpg)

## Nhà cung cấp và công nợ

- Thêm mới: **Nhà cung cấp** → **Tạo mới nhà cung cấp**, điền tên, bấm **Tạo**.
- Xem nợ: cột **Còn nợ**.
- Trả nợ: bấm **Công nợ** ở dòng nhà cung cấp → **Ghi phiếu chi**, điền **Số tiền**, **Hình thức**, **Ngày chi** **(chưa bấm thử bước ghi)**. Số nợ tính toàn công ty; ghi phiếu chi **không** lấy tiền từ két. Phiếu chi vượt ngưỡng phải có quản lý duyệt.

![Nhà cung cấp](anh/ke-toan-02-nha-cung-cap.jpg)

![Công nợ](anh/ke-toan-07-cong-no.jpg)

## Hóa đơn điện tử

**Hóa đơn chưa gửi được** hiện hóa đơn lỗi và lý do. Sai thông tin người mua thì **Sửa người mua** **(chưa bấm thử)**.
**Kết nối nhà cung cấp hóa đơn điện tử thật: sắp có.** Hiện máy chạy bản thử, số hóa đơn không có giá trị với cơ quan thuế.

![Hóa đơn chưa gửi](anh/ke-toan-05-hoa-don-chua-gui.jpg)

## Hoa hồng

**Bảng hoa hồng**: doanh số và hoa hồng từng nhân viên. **Xuất Excel** khi tính lương.

![Bảng hoa hồng](anh/ke-toan-06-bang-hoa-hong.jpg)

## Lỗi hay gặp

| Tình huống | Làm gì |
|---|---|
| Sổ quỹ lệch với tiền thật | Xem ca của ngày đó (quản lý xác nhận chưa), phiếu thu chi và đơn đã hủy, đã trả. |
| Tiền đã vào tài khoản mà thu ngân chưa hoàn thành đơn được | Kiểm mã giao dịch và số tiền; khoản thừa hoặc sai nằm ở **Tiền về chưa khớp**. |
| Đã bấm nhầm **Đã hoàn** | Không sửa được trên máy. Ghi lại và báo chủ. |
| Không thấy dữ liệu một cửa hàng | Kiểm tra mình được phân công ở cấp nào (ô trên cùng). |
