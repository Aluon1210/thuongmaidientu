# Thiết kế

## Context

Kết quả khảo sát (CodeGraph không kết nối được, dùng tìm kiếm thông thường):

- Tệp `2026_12_22_100000_create_org_units_table.php` đã tạo sẵn đơn vị gốc mã `DN`.
- `DatabaseSeeder` gọi `RoleSeeder` ở mọi môi trường và `DemoOrgSeeder` chỉ khi `local`.
- `OrgUnit` tự kiểm tra vị trí trong cây khi lưu (`ensureValidPlacement`), cột `code` không trùng, thuộc tính `coordinates` nhận chuỗi "vĩ độ, kinh độ".
- Nơi gọi dữ liệu mẫu: `OrgScopeTest` và `StaffProfileTest` gọi thẳng `RoleSeeder`, `DemoOrgSeeder`, không qua `DatabaseSeeder`, nên không bị tác động.

## Goals / Non-Goals

**Goals:** một lệnh nạp đủ vai trò, công ty và cửa hàng trên máy chủ mới; chạy lại an toàn.

**Non-Goals:** đồng bộ thay đổi từ tệp vào cây đang dùng; nhập từ Excel; sản phẩm; tài khoản.

## Decisions

1. **Dùng tệp dữ liệu mẫu, không dùng tệp thay đổi cơ sở dữ liệu.** Tệp thay đổi cơ sở dữ liệu chạy cả khi kiểm thử, dữ liệu thật sẽ lẫn vào đó.
2. **Dữ liệu là tệp CSV UTF-8** (thay cho hằng mảng trong mã ở bản trước). Cột đúng với bảng chủ nộp theo QĐ-16: `ma,ten,loai,thuoc,tinh,dien_thoai,dia_chi,toa_do`. `loai` là một trong `doanh_nghiep`, `chuoi`, `vung`, `tinh`, `cua_hang`, `kho`; `thuoc` là mã đơn vị cha; `tinh` là mã tỉnh của cửa hàng. Đơn vị cha và tỉnh khai ở dòng trên. Dòng đầu tiên sau tiêu đề là doanh nghiệp, mã `DN` (đơn vị gốc có sẵn). Lý do: chủ lập bảng bằng Excel được, không phải sửa mã; kho mã công khai nên tệp thật nằm ở `storage/app/cong-ty.csv` trên máy chủ; kho mã chỉ có tệp mẫu `Công ty Mẫu`. CSV đọc bằng `fgetcsv`, không thêm thư viện.
3. **Chỉ nạp khi gốc chưa có đơn vị con.** So khớp từng mã rồi chỉ thêm mã thiếu sẽ làm sống lại đơn vị chủ đã xóa mỗi lần triển khai.
4. **Một giao dịch cơ sở dữ liệu, lỗi ghi theo dòng.** `NapCayDonVi` (mô-đun `Nen`) kiểm tra từng dòng những gì `OrgUnit` không tự chặn (tiêu đề cột, số ô, mã hóa UTF-8, ô bắt buộc, độ dài, mã trùng, mã cha hoặc tỉnh chưa khai, dạng tọa độ), còn vị trí trong cây để `OrgUnit` tự kiểm tra. Lỗi nào cũng kèm số dòng và hủy toàn bộ.
5. **`DatabaseSeeder` gọi theo `app()->isProduction()`;** `CongTySeeder` tự từ chối ở môi trường khác `production` và `testing` (thẻ VH-03 yêu cầu chạy trên máy phát triển bị từ chối). Thiếu `storage/app/cong-ty.csv` thì cảnh báo và bỏ qua, để `migrate --seed` không hỏng; tuyệt đối không tự lấy tệp mẫu thay thế.

Luồng: `migrate` (tạo gốc) → `RoleSeeder` → `CongTySeeder` (đổi tên gốc, tạo đơn vị con) → người triển khai chạy `make:filament-user` và `shield:super-admin`. Quyền và cấu trúc dữ liệu không đổi.

## Risks / Trade-offs

- [Quên chép tệp thật lên máy chủ] → lệnh in cảnh báo; chép tệp rồi chạy lại, cây còn trống nên vẫn nạp được.
- [Tệp thật bị đưa vào kho mã công khai] → `storage/app` đã bị Git bỏ qua.
- [Thêm cửa hàng sau này không qua tệp] → thêm trong `/admin`.
- [Nạp sai thông tin] → sửa trong `/admin`; tên, địa chỉ sửa được, loại đơn vị thì không.

## Phê duyệt

Ngày 28/12/2026 phiên điều phối giao viết phần nạp với tệp mẫu dữ liệu giả và nhận duyệt thay chủ. Chờ phiên điều phối xem các điểm đổi: tệp CSV thay hằng mảng, tệp thật ở `storage/app`, từ chối chạy trên máy phát triển. Còn chờ chủ gửi thông tin công ty và danh sách đơn vị (QĐ-16).
