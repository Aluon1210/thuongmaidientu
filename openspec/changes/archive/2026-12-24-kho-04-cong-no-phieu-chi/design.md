## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Dùng lại: bảng `phieu_chi_nha_cung_cap` có sẵn, khóa chống gửi lặp như `DatHang`, `LogsActivity` như `NhaCungCap`, cách viết quy tắc của `PhieuNhapHangPolicy`.

## Quyết định

- Một số nợ cho mỗi nhà cung cấp, toàn công ty; `don_vi_id` của phiếu chi là đơn vị gốc.
- `ChiNhaCungCap::ghi` khóa dòng nhà cung cấp rồi đọc khóa hai tổng, nên không chi quá nợ khi nhiều người cùng ghi.
- Danh sách lấy công nợ bằng một truy vấn: `NhaCungCap::kemCongNo()`.
- Ngày chi là ngày theo giờ Việt Nam, lưu UTC.
- Nhà cung cấp đã ngừng hợp tác vẫn ghi chi được để trả hết nợ.

## Dữ liệu

Không đổi cấu trúc.

## Rủi ro

Chống gửi lặp chỉ giữ 10 giây. Chưa ghi được nợ đã có từ trước khi dùng phần mềm.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Làm theo đề xuất: nợ chung toàn công ty, cấp công ty ghi chi, không chi quá nợ".
