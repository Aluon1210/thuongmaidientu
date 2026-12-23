## Vì sao

Thẻ KHO-03: phiếu nhập lớn phải có người duyệt trước khi hàng vào tồn. Hiện phiếu nào cũng hoàn thành được ngay.

## Thay đổi

- Hoàn thành phiếu có tổng tiền (gồm thuế) vượt hạn mức trong Cài đặt thì chuyển sang chờ duyệt, chưa ghi kho.
- Duyệt thì ghi kho; từ chối kèm lý do thì phiếu về bản nháp.
- Người lập và người sửa cuối không tự duyệt, trừ chủ.
- Thêm cột `nguoi_sua_id`, `ly_do_tu_choi` vào `phieu_nhap_hang`.

Không làm: nút trên giao diện (con 1), gán quyền (KHO-05), rút phiếu đang chờ, thông báo.

## Năng lực

### Mới

Không có.

### Sửa

- `phieu-nhap-hang`: thêm duyệt theo hạn mức.

## Ảnh hưởng

`App\Actions\NhapHang`, mô hình `PhieuNhapHang`, tệp tạo bảng kho, tài liệu. Dùng lại `QuyTacDuyet` của NM-07, không sửa.
