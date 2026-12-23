## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Đã gọi kỹ năng `thiet-ke-chuc-nang`. Trang `TongQuan` xếp các thành phần theo `getSort`, hai cột; `HangBanChay` và `HangSapHet` mỗi bảng nửa hàng; `SoLieuTongQuan` chứa các ô số.

## Bố cục (đề xuất, chờ CON TỔNG soát)

| Người xem | Thứ tự trên trang | Độ rộng |
|---|---|---|
| Chủ, Kế toán | ô số (tiền, đơn bán, đơn chờ, tồn) · theo chuỗi · bán chạy · hết và sắp hết | như hiện nay |
| Quản lý | ô số (**đơn chờ trước**, rồi tiền, tồn) · **hết và sắp hết** · bán chạy | hai bảng rộng cả hàng |
| Thu ngân | hai ô đơn chờ xác nhận, đang giao (bấm mở danh sách đơn) | cả hàng |
| Thủ kho | hết và sắp hết | cả hàng |
| Cả hai quyền nhân viên | hai ô đơn, rồi hết và sắp hết | cả hàng |
| Không quyền nào | câu giải thích dưới tiêu đề, kèm thẻ tài khoản sẵn có | — |

- **Việc trước, tiền sau cho quản lý:** quản lý là người xử lý đơn và bổ sung hàng trong ngày, mở trang trên điện thoại phải thấy ngay việc đó. Chủ xem kết quả nên tiền trước. Kế toán giữ nguyên theo nghiệm thu.
- "Quản lý" nhận ra bằng khối được xem: có doanh thu mà không có so sánh chuỗi (`BangTongQuan::viecTruoc`), không theo tên vai trò.
- **375 điểm ảnh:** mọi ô và bảng xếp một cột, bảng thành thẻ (đã có `stackedOnMobile`).

## Quyền, dữ liệu, rủi ro, phục hồi

Không đổi quyền, truy vấn hay cách tính; mỗi thành phần vẫn tự chặn ở `canView`. Quay lui bằng cách bỏ phần mã.

## Phê duyệt

**Đã duyệt trước:** người yêu cầu đồng ý trước cho BC-11 mục 3, 4; CON TỔNG giao lượt 5 ngày 24/12/2026 (nội dung khối đã duyệt, bố cục soát sau).

## Kết quả thử trên trang thật (24/12/2026)

Trang `http://khoinghiep-con1.test/admin`, năm tài khoản mẫu (chủ, quản lý A01, kế toán, thu ngân A01, thủ kho A01), 375 và 1440 điểm ảnh.

- Thứ tự và độ rộng đúng bảng trên; thu ngân chỉ có hai ô đơn, thủ kho chỉ có bảng hết và sắp hết, không thấy tiền.
- 375 điểm ảnh: không trang nào cuộn ngang, bảng thành thẻ.
- Doanh thu của chủ và kế toán 22.990.000đ, bằng tổng "Xếp hạng cửa hàng" cùng kỳ "Tháng này" (chỉ A02 có đơn).
- Dữ liệu thử: thêm hai dòng tồn số lượng 0 ở A01 để bảng hết hàng có dòng, đã xóa đúng hai dòng đó.
- Chưa thử trên trình duyệt: vai trò tự tạo (có cả hai quyền, hoặc không quyền nào), vì phải đổi vai trò trong cơ sở dữ liệu dùng chung; đã có kiểm thử `TongQuanTest`. Chưa thử trên điện thoại thật.
