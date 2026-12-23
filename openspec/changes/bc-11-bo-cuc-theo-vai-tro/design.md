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
