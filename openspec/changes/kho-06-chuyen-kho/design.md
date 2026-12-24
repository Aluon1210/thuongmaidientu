# Thiết kế

## Vòng đời

`ban_nhap` → `cho_duyet` → `dang_chuyen` → `da_nhan`. Từ chối đưa `cho_duyet` về `ban_nhap`. Hủy (`da_huy`) chỉ khi nháp hoặc chờ duyệt. Đang chuyển không hủy được: hàng đã rời kho, phải nhận rồi lập phiếu chuyển ngược.

Duyệt và xuất là một bước, đúng nghiệm thu "đang chuyển (trừ nơi gửi)". Hàng đang chuyển không nằm trong `ton_kho` của nơi nào.

## Ai làm gì

| Việc | Quyền | Phạm vi |
|---|---|---|
| Lập, sửa, gửi | `Create:` / `Update:PhieuChuyenKho` | nơi gửi trong đơn vị đang làm; **chỉ người lập** sửa và gửi |
| Duyệt và xuất, từ chối | `Duyet:ChungTu` | bao trùm nơi gửi; người lập không tự duyệt, trừ chủ |
| Nhận | `Update:PhieuChuyenKho` | nơi nhận trong đơn vị đang làm |
| Hủy | `Update:PhieuChuyenKho` | nơi gửi |

Chỉ người lập sửa được vì bảng không có cột người sửa: nhờ vậy người duyệt không thể là người vừa sửa nội dung.

## Khác chuỗi

Được, nhưng người lập phải bao trùm cả hai nơi (chủ, cấp công ty). Cùng chuỗi thì chỉ cần nơi gửi. Đơn vị không thuộc chuỗi nào tính như khác chuỗi.

## Trạng thái đơn vị

Lập và duyệt cần cả hai nơi đang hoạt động. Nhận thì không xét: hàng đã đi, chặn là mất hàng.

## Tồn và giá vốn

Chỉ qua `GhiKho`. Xuất theo giá vốn bình quân nơi gửi, chép vào `chi_tiet_phieu_chuyen_kho.gia_von`; nhận cộng theo đúng số đó nên bình quân nơi nhận tính lại. Thiếu tồn một dòng thì không dòng nào được ghi, phiếu vẫn chờ duyệt.

## Nhận thiếu (QĐ-06)

Nhận đủ theo phiếu, phần thiếu kiểm kê ở nơi nhận. Không thêm cột hay bảng.

## Không làm

Lý do từ chối không lưu: bảng không có cột, thêm cột phải sửa cơ sở dữ liệu chung.
