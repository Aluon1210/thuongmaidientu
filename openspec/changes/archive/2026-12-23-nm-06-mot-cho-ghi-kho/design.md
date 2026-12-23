## Khảo sát

CodeGraph không kết nối được nên tìm bằng tìm kiếm văn bản. Nơi ghi `ton_kho`, `bien_dong_kho` trong `app/`, `database/seeders/`, `resources/`:

| Nơi | Ghi gì |
|---|---|
| `XuLyDonHang::ghiKho` | cập nhật tồn, thêm sổ kho (xác nhận giao, giao không thành) |
| `NhapTonDauKy::handle` | thêm dòng tồn, thêm sổ kho |

`DemoSanPhamSeeder` ghi qua `NhapTonDauKy`. `DatHang`, `DanhMucWeb`, `TrangMuaHang`, các ô tổng quan chỉ đọc.

## Quyết định

- `GhiKho::khoa(int $donVi, iterable $bienThe)` khóa dòng tồn theo thứ tự biến thể. `GhiKho::ghi(int $donVi, array $dong, string $loaiChungTu, int $chungTuId, User $nguoi)` nhận số lượng có dấu, trả giá vốn từng dòng.
- `ghi` bắt buộc nằm trong giao dịch của nơi gọi, vì phiếu, tồn và trạng thái phải cùng thành hoặc cùng hỏng.
- Tính đủ mọi dòng rồi mới ghi, nên một dòng bị từ chối thì không dòng nào được ghi.
- Dòng chưa có thì `insert` thường (không `insertOrIgnore`): trùng thì lỗi to, không cộng dồn âm thầm.
- Quyền, phạm vi và trạng thái chứng từ do nơi gọi kiểm. `ghi` không chống gửi lặp theo chứng từ; khóa trạng thái của nơi gọi lo việc đó.

## Đồng thời

MariaDB 11.8 bật `innodb_snapshot_isolation`: khóa một dòng đã bị người khác sửa sau lần đọc thường đầu tiên của giao dịch thì báo lỗi 1020. Kiểm thử tám đơn cùng lấy một món cho thấy mã cũ hết 5 lượt thử và ba người nhận lỗi hệ thống. `XuLyDonHang` vì thế khóa dòng hàng và dòng tồn ngay sau khi khóa đơn.

Nơi gọi dùng `DB::transaction(..., 5)` để thử lại khi MariaDB báo lỗi 1020 hoặc khóa chéo. Trang quản trị bật `databaseTransactions()`, giao dịch bọc ngoài làm Laravel không thử lại được, nên nút nhập tồn đầu kỳ tắt giao dịch đó như `ViewDonHang` đã làm.

## Dữ liệu, rủi ro, phục hồi

Không đổi cấu trúc và dữ liệu cũ. Quay lui bằng cách bỏ phần mã. Số truy vấn: một lần khóa, mỗi dòng một lần ghi tồn, một lần thêm sổ kho cho cả chứng từ.

## Phê duyệt

**Đã duyệt ngày 23/12/2026** trong phiên Con 2. Người yêu cầu trả lời "Đồng ý cả kế hoạch: làm ở khoinghiep-con2, tạo khoinghiep_kiem_thu và chạy migration chỉ trong đó".

## Rà soát và kiểm chứng (23/12/2026)

- MariaDB 11.8, cơ sở dữ liệu `khoinghiep_kiem_thu`: `GhiKhoCungLucTest` đạt 3/3, chạy lặp 3 lượt; thử tạm 20 đơn cùng một món đạt.
- Trên MariaDB, `ProductAdminTest::test_moi_bang_tro_toi_anh_va_bien_the_deu_duoc_kiem_tra_truoc_khi_xoa` lỗi vì liệt kê khóa ngoại của mọi cơ sở dữ liệu mà tài khoản thấy được. Không thuộc thay đổi này; trên SQLite đạt.
- `XacNhanDonCungLucTest` bắt câu lệnh theo kiểu trích dẫn của SQLite, chỉ có nghĩa trên SQLite.
- Thêm ngoài kế hoạch: `tests/TestCase.php` từ chối chạy kiểm thử trên cơ sở dữ liệu không phải `:memory:` hoặc `*_kiem_thu`.
