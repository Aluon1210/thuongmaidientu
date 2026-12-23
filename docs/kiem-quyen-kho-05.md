# KHO-05 mục 3: quyền theo vai trò

Kiểm ngày 24/12/2026 trên cơ sở dữ liệu chung, bằng tài khoản mẫu. Cách kiểm: gọi từng đường dẫn qua ứng dụng, đăng nhập bằng mã (không gõ mật khẩu vào ô đăng nhập), mọi ghi đều quay lui. Chưa xem bằng mắt trên trình duyệt.

Trang có ghi "(có menu)": menu hiện đúng khi đường dẫn mở được, ẩn khi bị chặn. `403` là không có quyền, `404` là bản ghi ngoài phạm vi.

| Trang | Chủ | QL chuỗi A | QL A01 | Thủ kho A01 | Kế toán | Thu ngân A01 |
|---|---|---|---|---|---|---|
| Tổng quan (có menu) | mở được | mở được | mở được | mở được | mở được | mở được |
| Nhà cung cấp (có menu) | mở được | mở được | mở được | mở được | mở được | 403 |
| Phiếu nhập (có menu) | mở được | mở được | mở được | mở được | mở được | 403 |
| Lập phiếu nhập | mở được | mở được | mở được | mở được | 403 | 403 |
| Sổ kho (có menu) | mở được | mở được | mở được | mở được | mở được | 403 |
| Chọn hàng (có menu) | mở được | mở được | mở được | 403 | 403 | 403 |
| Sản phẩm (có menu) | mở được | mở được | mở được | mở được | 403 | 403 |
| Thêm sản phẩm | mở được | 403 | 403 | 403 | 403 | 403 |
| Sửa sản phẩm | mở được | 403 | 403 | 403 | 403 | 403 |
| In tem | mở được | mở được | mở được | mở được | 403 | 403 |
| Đơn hàng (có menu) | mở được | mở được | mở được | 403 | mở được | mở được |
| Mở đơn của A01 | mở được | mở được | mở được | 403 | mở được | mở được |
| Mở đơn của A02 | mở được | mở được | 404 | 404 | mở được | 404 |
| Nhân viên (có menu) | mở được | mở được | mở được | 403 | mở được | 403 |
| Sửa nhân viên chuỗi B | mở được | 404 | 404 | 404 | 403 | 404 |
| Đơn vị (có menu) | mở được | mở được | mở được | 403 | mở được | 403 |
| Sửa đơn vị B01 | mở được | 404 | 404 | 404 | 403 | 404 |
| Xếp hạng cửa hàng (có menu) | mở được | mở được | mở được | 403 | mở được | 403 |
| Vai trò (có menu) | mở được | 403 | 403 | 403 | 403 | 403 |
| Sửa vai trò | mở được | 403 | 403 | 403 | 403 | 403 |
| Cài đặt (có menu) | mở được | 403 | 403 | 403 | 403 | 403 |
| Nhóm hàng (có menu) | mở được | 403 | 403 | 403 | 403 | 403 |
| Kho ảnh (có menu) | mở được | 403 | 403 | 403 | 403 | 403 |
| Album (có menu) | mở được | 403 | 403 | 403 | 403 | 403 |

Phần không thử được trên dữ liệu thật (chưa có nhà cung cấp, phiếu nhập) hoặc là thao tác, xem bằng kiểm thử:

| Việc | Kiểm thử |
|---|---|
| Công nợ, phiếu chi: chỉ cấp công ty (Kế toán, chủ) | `QuyenKhoTest::test_tung_vai_tro_mo_thang_duong_dan`, `CongNoManHinhTest::test_a_store_user_sees_no_debt_even_with_the_permissions` |
| Mở, sửa phiếu nhập của cửa hàng khác | `QuyenKhoTest::test_nguoi_cua_hang_khac_khong_mo_duoc_phieu` |
| Chỉ người duyệt thấy nút Duyệt | `PhieuNhapManHinhTest::test_only_an_approver_sees_the_buttons` |
| Thủ kho lập, Quản lý duyệt, Kế toán ghi phiếu chi | `QuyenKhoTest::test_thu_kho_lap_quan_ly_duyet_ke_toan_chi` |
| Quản lý đủ quyền của Thủ kho, Kế toán (kể cả phiếu kiểm kê) | `QuyenKhoTest::test_quan_ly_bao_quyen_va_bo_nhiem_duoc` |
