# Thiết kế

## Context

QUAY-15 đặt nội dung chuyển khoản là mã tạm `TQ` + 8 ký tự của giỏ, vì đơn chỉ được tạo khi thu tiền. Cột `thanh_toan.ma_giao_dich` đã không trùng. `BanTaiQuay::hoanThanh` đã là một giao dịch cơ sở dữ liệu.

## Decisions

- **Bảng `tien_ve`**: `so_tien`, `noi_dung`, `ma_giao_dich` (không trùng), `nhan_luc`, `nguon` (`bam_tay`/`ngan_hang`), `ma_tham_chieu` (có chỉ mục, `TQ…` hoặc `DH…` tìm trong nội dung), `don_hang_id`, `nguoi_nhap_id`, `xu_ly_luc`, `nguoi_xu_ly_id`, `ghi_chu_xu_ly`. Tệp thay đổi mới, quay lui bằng xóa bảng.
- **Ghép trong giao dịch đơn**: khóa dòng theo `ma_tham_chieu`, tổng phải đúng bằng các khoản chuyển khoản. Không tự hoàn thành đơn từ thông báo.
- **Bấm tay**: mã tham chiếu lấy từ giỏ ở máy chủ, người nhập phải có ca đang mở.
- **Tự động**: `POST /tien-ve/thong-bao`, thân JSON `{so_tien, noi_dung, ma_giao_dich}`, tiêu đề `X-Chu-Ky` = HMAC-SHA256 hex với `TIEN_VE_KHOA`; miễn kiểm CSRF, giới hạn 60 lần mỗi phút. Phát lại vô hại vì mã giao dịch không trùng.
- **Lý do chưa khớp**: hộp thu tiền lưu số tiền đang chờ theo mã tạm vào bộ đệm một ngày, chỉ để hiện lý do, không dùng để quyết định tiền.

## Risks / Trade-offs

- Bấm tay dựa vào mắt thu ngân → đơn lưu người bấm, mã giao dịch không trùng để đối chiếu sao kê.
- Thu ngân gõ mã khác mã ngân hàng báo → thành hai khoản, khoản thừa hiện ở danh sách chưa khớp.
- Nguồn báo thật chưa có → chờ QĐ-13.

## Phê duyệt

Chủ đồng ý kế hoạch trong phiên ngày 27/12/2026 ("Đồng ý, làm đi"), gồm: chuyển khoản tại quầy bắt buộc có tiền về; trang chưa khớp chỉ cho đơn vị gốc.
