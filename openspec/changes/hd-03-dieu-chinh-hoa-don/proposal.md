## Why

Đơn trả (QUAY-10) và đơn hủy (QUAY-08) sau khi đã lập hóa đơn điện tử hiện không làm gì với hóa đơn, nên số liệu trên hóa đơn lớn hơn số thực bán. Thẻ HD-03.

Cách điều chỉnh dưới đây theo cách làm phổ biến (Nghị định 123/2020/NĐ-CP, sửa đổi bởi Nghị định 70/2025/NĐ-CP). **Chưa được kế toán xác nhận**; kế toán chọn khác thì đổi cấu hình.

## What Changes

- Tác nhân: hệ thống (tự lập khi trả, hủy), kế toán và quản lý (xem, gửi lại).
- Trả một phần: hóa đơn điều chỉnh giảm đúng dòng, đúng số lượng trả, tham chiếu hóa đơn gốc (ký hiệu, số, ngày). Trả nhiều lần: mỗi lần một hóa đơn.
- Hủy đơn đã phát hành hóa đơn: hóa đơn điều chỉnh giảm toàn bộ.
- Hóa đơn gốc chưa phát hành hoặc bị từ chối: không lập điều chỉnh, gửi gốc với phần còn lại, không còn món nào thì bỏ gốc.
- Cấu hình `HOA_DON_DIEN_TU_CACH_DIEU_CHINH`: `dieu_chinh` (mặc định) hoặc `thay_the`.
- Trang `/admin/hoa-don-chua-gui` đổi tên thành "Hóa đơn điện tử", mặc định vẫn hiện hóa đơn chưa gửi được, thêm bộ lọc; hóa đơn điều chỉnh nằm ngay dưới hóa đơn gốc.
- Chạy trên bản giả lập (đường gửi thật chờ QĐ-14).

Ngoài phạm vi: thông báo sai sót lên cơ quan thuế, mẫu in hóa đơn điều chỉnh, đơn trực tuyến (chỉ hủy được trước khi hoàn thành nên chưa có hóa đơn).

Nghiệm thu: các kịch bản trong đặc tả đạt; trả hai lần trên một đơn ra hai hóa đơn điều chỉnh cùng nối về gốc.
