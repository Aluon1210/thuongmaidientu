## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: `BienDongKho::trongPhamVi`, `DoiSoatKho::lech`, `BienDongKhoPolicy`, cách dựng danh sách của `PhieuNhapHangResource` và `DonHangResource` (xếp thẻ trên điện thoại, giờ Việt Nam). Đã gọi kỹ năng `thiet-ke-chuc-nang`.

## Quyết định

- **Luồng:** menu Kho › Sổ kho. Người xem lọc, đọc dòng, bấm vào tên chứng từ để sang trang chứng từ.
- **Cột:** lúc ghi, nơi, mặt hàng, số lượng (+ nhập xanh, − xuất đỏ), tồn sau, giá vốn, chứng từ, người làm. Điện thoại mỗi dòng thành một thẻ. Mới nhất trước, phân trang.
- **Lọc:** nơi (cửa hàng, kho trong phạm vi, kể cả đã ngừng vì còn lịch sử), sản phẩm (gõ để tìm), khoảng ngày theo giờ Việt Nam đổi sang UTC.
- **Mở chứng từ:** tên chứng từ là liên kết (đỡ một cột nút, bảng vừa màn hình) chỉ khi loại đó đã có màn hình và người xem qua được quy tắc của chứng từ. Còn lại chỉ hiện chữ "Phiếu … #số". Đơn bán tại quầy chưa có màn hình nên cũng chỉ hiện chữ.
- **Cảnh báo:** bảng "Tồn lệch với sổ kho" ở đầu trang, chỉ hiện khi lệch. Đối soát chạy một lần khi mở trang để biết có lệch không; lọc hay chuyển trang không chạy lại. Không gắn số lên menu vì phép đối soát cộng cả sổ.

## Quyền và trạng thái

Không có `ViewAny:BienDongKho` thì không thấy menu và bị 403. Danh sách lọc theo đơn vị đang làm việc. Rỗng thì hiện "Chưa có dòng sổ kho nào". Trang chỉ đọc nên không có biểu mẫu gửi đi.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc. Sổ lớn thì đối soát lúc mở trang chậm dần (đã ghi ở `DoiSoatKho`). Quay lui bằng cách bỏ phần mã.

## Phê duyệt

**Đã duyệt trước:** người yêu cầu đồng ý trước cho KHO-08 mục 1, 2, 3 (giao diện) khi giao việc cho phiên Con 1; CON TỔNG giao lượt 1 ngày 24/12/2026.
