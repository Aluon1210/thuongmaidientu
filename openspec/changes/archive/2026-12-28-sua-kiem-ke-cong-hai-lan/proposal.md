# Proposal

## Why

Hàng đã về kho nhưng phiếu nhập hoặc phiếu chuyển chưa xong thì người đếm vẫn đếm thấy nó. Duyệt kiểm kê cộng phần "thừa" vào tồn, rồi hoàn thành phiếu kia cộng lần nữa: tồn tăng gấp đôi số hàng về (đã tái hiện bằng kiểm thử).

Tác nhân: người đếm, người duyệt kiểm kê, người lập phiếu nhập. Mục tiêu: tồn và sổ kho chỉ cộng mỗi lô hàng một lần.

## What Changes

- Kiểm kê từ chối ghi số đếm, gửi và duyệt khi mặt hàng được đếm còn nằm trên phiếu nhập `ban_nhap`/`cho_duyet` của đơn vị, hoặc phiếu chuyển `dang_chuyen` đến đơn vị; lỗi nêu rõ phiếu nào.
- Gửi và duyệt cũng bị từ chối khi mặt hàng được cộng tồn (phiếu nhập, nhận chuyển, tồn đầu kỳ) sau lúc đếm; phải xóa số đã đếm và đếm lại. Bán hàng trong lúc chờ không chặn.
- Thêm thao tác hủy phiếu nhập còn bản nháp (trạng thái `da_huy` đã có), để phiếu lập thừa không chặn kiểm kê mãi.

Ngoài phạm vi: phiếu chuyển đi còn chờ duyệt (hàng chưa rời kho); phiếu nhập chỉ lập sau khi kiểm kê đã duyệt (cộng tồn bình thường).

Nghiệm thu: với phiếu nhập hoặc phiếu chuyển đến còn dở, không thứ tự thao tác nào trong các kiểm thử làm tồn cộng hai lần; mặt hàng không nằm trên phiếu dở vẫn đếm bình thường.

## Capabilities

### New Capabilities

Không có.

### Modified Capabilities

- `kiem-ke`: thêm điều kiện hàng phải vào sổ xong mới được đếm, gửi, duyệt.
- `phieu-nhap-hang`: thêm hủy phiếu bản nháp.

## Impact

`app/Actions/KiemKe.php`, `app/Actions/NhapHang.php`, trang xem phiếu nhập (nút "Hủy phiếu"). Thêm cột `chi_tiet_phieu_kiem_ke.bien_dong_cuoi_id` (sửa tệp tạo bảng tại chỗ), không thêm quyền.
