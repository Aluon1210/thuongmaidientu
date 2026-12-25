## Vì sao cần hóa đơn

Mã gửi qua email chứng minh khách có hộp thư, không chứng minh số điện thoại là của họ. Nếu chỉ gõ số là xem được thì ai cũng mở được lịch sử mua của người khác.

| Số khách nhập | Cần gì ngoài mã email |
|---|---|
| Chưa có hồ sơ khách | Không |
| Hồ sơ có email do nhân viên ghi, đúng email vừa nhận mã | Không |
| Mọi đơn của số đó do chính tài khoản này đặt trên trang web | Không |
| Còn lại | Mã một đơn tại quầy, đã hoàn thành, của đúng số đó |

Không nhận mã đơn đặt trên trang web: ai cũng đặt được đơn bằng số của người khác.
Trang web không ghi email của khách vào hồ sơ: nếu ghi thì người gắn trước rồi bỏ số có thể quay lại xem đơn của chủ thật.
Khách mất hóa đơn thì cửa hàng ghi email vào hồ sơ khách, khách làm lại không cần hóa đơn.

## Chống dò

Mã đơn là số tăng dần, nên mỗi lần sai cũng tính vào hạn mức 5 lần mỗi ngày, theo tài khoản và theo số. Điều kiện được kiểm lại lúc nhập mã, với đúng email đã nhận mã.

## Quét mã

Dùng `BarcodeDetector` có sẵn trong trình duyệt, không thêm thư viện. Trình duyệt không hỗ trợ thì ẩn nút, khách gõ mã. Hóa đơn in mã vạch là việc của QUAY-05.

## Rủi ro

- Người gắn trước một số chưa có hồ sơ sẽ thấy đơn tại quầy phát sinh sau này của số đó. Chủ chọn cho gõ tay nên chấp nhận.
- Người nhặt được hóa đơn và biết số điện thoại thì gắn được số đó.
