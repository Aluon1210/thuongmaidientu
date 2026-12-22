# Thiết kế

## Bối cảnh

Lý do và phạm vi: xem `proposal.md`. Yêu cầu dữ liệu: xem các tệp trong `specs/`.

**Khảo sát mã nguồn (theo AGENTS.md, ngày 22/12/2026):**

- Đã chạy `codegraph explore` (chỉ mục được dựng lại). Máy chủ công cụ của CodeGraph không kết nối được, nên dùng lệnh dòng lệnh và đọc trực tiếp mã.
- Hiện có 12 tệp thay đổi cơ sở dữ liệu. Các bảng nghiệp vụ duy nhất là `org_units` (cây đơn vị lưu bằng cột `_lft`/`_rgt`, có `latitude`/`longitude`, `is_active`) và các bảng phân quyền theo đơn vị (`model_has_roles.org_unit_id`). Bảng `users` có `is_active`.
- Kiểm thử chạy trên SQLite trong bộ nhớ, có bật khóa ngoại (`config/database.php`, `foreign_key_constraints`). Máy phát triển và máy chủ dùng MariaDB.
- Quy ước tiền đã có: `App\Settings\BusinessSettings` ghi "Tien tinh bang dong (VND), khong co phan le", các ngưỡng là số nguyên.

**Dùng lại được:**

- Tọa độ trên `org_units` để tìm cửa hàng gần nhất. Không thêm bảng địa điểm.
- Ngưỡng duyệt và quy tắc điểm trong `BusinessSettings`. Không thêm bảng cài đặt.
- Bảng `media` (`spatie/laravel-medialibrary`) cho ảnh sản phẩm. Không thêm cột ảnh.
- Truy vấn "đơn vị và mọi đơn vị con" bằng `_lft`/`_rgt` của `OrgUnit` để lọc phạm vi các bảng mới theo `don_vi_id`.
- Nhật ký thay đổi `spatie/laravel-activitylog` cho lịch sử sửa sản phẩm, giá, nhà cung cấp khi có lớp dữ liệu.

**Nơi gọi bị ảnh hưởng:**

- `OrgUnit::canBeDeleted()` (`app/Models/OrgUnit.php:134`) chỉ kiểm tra đơn vị con và phân công. Sau này xóa đơn vị đã có tồn kho hoặc đơn sẽ bị khóa ngoại chặn và báo lỗi cơ sở dữ liệu thay vì thông báo dễ hiểu.
- Xóa người dùng ở trang Nhân viên (`EditUser`, `User::booted()` chỉ gỡ phân công): tương tự với người đã có chứng từ.
- Khách tự xóa tài khoản trang web (`⚡delete-user-modal`): không bị chặn, vì `khach_hang.tai_khoan_id` để trống khi tài khoản bị xóa và đơn trực tuyến không trỏ vào bảng `users` cho phía khách.

Hiện các bảng mới chưa có dữ liệu, nên chưa nơi gọi nào đổi hành vi. Giai đoạn đầu tiên ghi dữ liệu vào các bảng này phải mở rộng hai điều kiện chặn xóa trên.

## Mục tiêu và ngoài phạm vi

**Mục tiêu:**

- Đủ bảng cho giai đoạn 2–5 mà không phải đổi cột đã có khi làm các giai đoạn đó.
- Mọi ràng buộc quan trọng về tiền và tồn kho nằm ở cơ sở dữ liệu (khóa không trùng, khóa ngoại), không chỉ ở biểu mẫu.
- Chạy giống nhau trên MariaDB và SQLite.
- Tên bảng, tên cột và mã lưu trữ của bảng mới bằng tiếng Việt không dấu, theo mục Ngôn ngữ trong `AGENTS.md`.

**Ngoài phạm vi:**

- Lớp dữ liệu, trang quản trị Filament, quy tắc phân quyền, nghiệp vụ tính giá vốn, trừ kho, tích điểm. Các giai đoạn sau làm.
- Đổi tên bảng, cột có sẵn (`users`, `org_units`, bảng phân quyền, `media`…): Laravel và thư viện cần đúng các tên đó.
- Bảng chỉ tiêu và hoa hồng: chờ chốt 11 câu hỏi. Các bảng đó sẽ thêm mới, không sửa bảng ở đây (đơn đã có `nguoi_ban_id`).
- Ràng buộc kiểm tra giá trị (`CHECK`, ví dụ số lượng không âm): Laravel không có cú pháp chung cho cả hai hệ cơ sở dữ liệu; kiểm tra ở nghiệp vụ.
- Phiếu tiếp nhận bảo hành (nhận máy, gửi hãng, trả khách) và theo dõi số sê-ri trong kho: chưa làm. Phiếu bảo hành sau này là một bảng mới trỏ vào `chi_tiet_don_hang`.
- Bảng hóa đơn điện tử: giai đoạn 6, thêm mới (mục 13), không sửa bảng ở đây.

## Quyết định

### 1. Quy ước chung

| Loại | Kiểu cột | Ghi chú |
|---|---|---|
| Tiền | `bigInteger` (đồng, có dấu) | Đơn trả và hoàn tiền là số âm |
| Số lượng | `integer` (có dấu) | Không quy đổi đơn vị tính |
| Trạng thái, kênh, hình thức | `string(20)` | Lưu mã tiếng Việt không dấu, giao diện hiển thị có dấu |
| Người thực hiện | `foreignId('nguoi_..._id')->constrained('users')` | Chặn xóa (`restrictOnDelete`) |
| Đơn vị | `foreignId('don_vi_id')->constrained('org_units')` | Chặn xóa |
| Chi tiết của phiếu, đơn | Khóa ngoại tới phiếu với `cascadeOnDelete` | Xóa phiếu nháp thì xóa luôn các dòng chi tiết |
| Chi tiết của phiếu, đơn | Không có cột thời điểm tạo, sửa | Thời gian nằm ở phiếu |

Không có cột mã chứng từ riêng: giao diện hiển thị mã từ số thứ tự (ví dụ `PN000123`, `DH000456`). Nội dung chuyển khoản qua mã QR dùng mã này.

*Phương án khác:* bảng đánh số chứng từ theo cửa hàng. Bỏ, vì không ai yêu cầu số liên tục theo cửa hàng và phải khóa bảng mỗi lần cấp số.

### 2. Danh sách bảng

**Ký hiệu:** `?` sau tên cột là cho phép trống; `= x` là giá trị mặc định; `[50]` là độ dài chuỗi; **tg** là hai cột thời điểm tạo và sửa (`created_at`, `updated_at`, giữ tên tiếng Anh vì Laravel tự điền). Cột tiền và số lượng theo kiểu ở mục 1.

**Tệp 1 – `tao_bang_danh_muc_san_pham`**

| Bảng | Cột | Khóa, chỉ mục |
|---|---|---|
| `nhom_hang` | `id`, `nhom_cha_id?`, `ten`, tg | khóa ngoại `nhom_cha_id` → `nhom_hang`, chặn xóa |
| `san_pham` | `id`, `nhom_hang_id?`, `ten`, `duong_dan`, `mo_ta?` (văn bản dài), `ten_thuoc_tinh_1?` `[50]`, `ten_thuoc_tinh_2?` `[50]`, `so_thang_bao_hanh` (số nguyên dương nhỏ, `= 0`), `thue_suat` `[10]` `= '10'`, `dang_hoat_dong`, tg | `duong_dan` không trùng; khóa ngoại `nhom_hang_id` chặn xóa |
| `bien_the` | `id`, `san_pham_id`, `ma_hang` `[50]`, `ma_vach?` `[50]`, `thuoc_tinh_1?` `[50]`, `thuoc_tinh_2?` `[50]`, `gia_ban`, `dang_hoat_dong`, tg | `ma_hang` không trùng; `ma_vach` không trùng; khóa ngoại `san_pham_id` xóa theo sản phẩm (`cascadeOnDelete`) |

`duong_dan` là phần đường dẫn trang sản phẩm trên trang web (ví dụ `ao-thun-co-tron`). `ten_thuoc_tinh_1` là tên thuộc tính như "Màu", `thuoc_tinh_1` là giá trị như "Đỏ".

**Tệp 2 – `tao_bang_kho`**

| Bảng | Cột | Khóa, chỉ mục |
|---|---|---|
| `ton_kho` | `id`, `don_vi_id`, `bien_the_id`, `so_luong = 0`, `gia_von_binh_quan = 0`, `ton_toi_thieu = 0` (0 là không cảnh báo), tg | không trùng (`don_vi_id`, `bien_the_id`); chỉ mục (`bien_the_id`, `so_luong`) |
| `bien_dong_kho` | `id`, `don_vi_id`, `bien_the_id`, `so_luong`, `gia_von`, `ton_sau`, `loai_chung_tu` `[30]`, `chung_tu_id`, `nguoi_thuc_hien_id?`, tg | chỉ mục (`don_vi_id`, `bien_the_id`, `created_at`); chỉ mục (`loai_chung_tu`, `chung_tu_id`) |
| `nha_cung_cap` | `id`, `ten`, `so_dien_thoai?` `[30]`, `dia_chi?`, `ma_so_thue?` `[20]`, `ghi_chu?` (văn bản dài), `dang_hoat_dong`, tg | |
| `phieu_nhap_hang` | `id`, `don_vi_id`, `nha_cung_cap_id`, `trang_thai = 'ban_nhap'`, `tong_tien = 0`, `ghi_chu?`, `nguoi_tao_id`, `nguoi_duyet_id?`, `duyet_luc?`, `hoan_thanh_luc?`, tg | chỉ mục (`don_vi_id`, `trang_thai`) |
| `chi_tiet_phieu_nhap_hang` | `id`, `phieu_nhap_hang_id`, `bien_the_id`, `so_luong`, `gia_nhap` | |
| `phieu_chi_nha_cung_cap` | `id`, `nha_cung_cap_id`, `don_vi_id`, `so_tien`, `hinh_thuc` (`tien_mat` hoặc `chuyen_khoan`), `chi_luc`, `ghi_chu?`, `nguoi_tao_id`, tg | |
| `phieu_chuyen_kho` | `id`, `tu_don_vi_id`, `den_don_vi_id`, `trang_thai = 'ban_nhap'`, `ghi_chu?`, `nguoi_tao_id`, `nguoi_duyet_id?`, `duyet_luc?`, `xuat_luc?`, `nhan_luc?`, `nguoi_nhan_id?`, tg | khóa ngoại `tu_don_vi_id`, `den_don_vi_id` → `org_units` |
| `chi_tiet_phieu_chuyen_kho` | `id`, `phieu_chuyen_kho_id`, `bien_the_id`, `so_luong`, `gia_von = 0` (điền lúc xuất) | |
| `phieu_kiem_ke` | `id`, `don_vi_id`, `trang_thai = 'ban_nhap'`, `ghi_chu?`, `nguoi_tao_id`, `nguoi_duyet_id?`, `duyet_luc?`, `hoan_thanh_luc?`, tg | |
| `chi_tiet_phieu_kiem_ke` | `id`, `phieu_kiem_ke_id`, `bien_the_id`, `so_luong_he_thong`, `so_luong_dem` | không trùng (`phieu_kiem_ke_id`, `bien_the_id`) |

Mã trạng thái phiếu nhập hàng và phiếu kiểm kê: `ban_nhap`, `cho_duyet`, `hoan_thanh`, `da_huy`. Phiếu chuyển kho: `ban_nhap`, `cho_duyet`, `dang_chuyen`, `da_nhan`, `da_huy`.

**Tệp 3 – `tao_bang_khach_hang`**

| Bảng | Cột | Khóa, chỉ mục |
|---|---|---|
| `khach_hang` | `id`, `tai_khoan_id?`, `so_dien_thoai` `[20]`, `ten`, `email?`, `dia_chi?`, `ghi_chu?` (văn bản dài), tg | `so_dien_thoai` không trùng; `tai_khoan_id` không trùng, khóa ngoại tới `users`, để trống khi tài khoản bị xóa (`nullOnDelete`) |

**Tệp 4 – `tao_bang_ban_hang`**

| Bảng | Cột | Khóa, chỉ mục |
|---|---|---|
| `ca_lam` | `id`, `don_vi_id`, `thu_ngan_id`, `tien_dau_ca`, `mo_luc`, `dong_luc?`, `tien_mat_du_kien?`, `tien_mat_dem_duoc?`, `ghi_chu?`, `nguoi_xac_nhan_id?`, `xac_nhan_luc?`, tg | chỉ mục (`thu_ngan_id`, `dong_luc`) |
| `don_hang` | `id`, `kenh` (`tai_quay` hoặc `truc_tuyen`), `trang_thai`, `don_vi_id`, `khach_hang_id?`, `don_goc_id?`, `nguoi_tao_id?`, `nguoi_ban_id?`, `tien_hang`, `tien_giam_gia = 0`, `nguoi_duyet_giam_gia_id?`, `tien_tru_diem = 0`, `tong_tien`, `ghi_chu?`, `ten_nguoi_nhan?`, `so_dien_thoai_nhan?`, `dia_chi_giao?`, `vi_do_giao?`, `kinh_do_giao?`, `nguoi_giao_id?`, `bat_dau_giao_luc?`, `hoan_thanh_luc?`, `huy_luc?`, `nguoi_huy_id?`, `nguoi_duyet_huy_id?`, `ly_do_huy?`, tg | chỉ mục (`don_vi_id`, `hoan_thanh_luc`); chỉ mục (`don_vi_id`, `trang_thai`); chỉ mục (`khach_hang_id`, `hoan_thanh_luc`); khóa ngoại `don_goc_id` → `don_hang` |
| `chi_tiet_don_hang` | `id`, `don_hang_id`, `bien_the_id`, `dong_goc_id?`, `ten_hang`, `so_luong`, `don_gia`, `gia_von`, `thue_suat` `[10]`, `bao_hanh_den?` (ngày), `so_seri?` `[100]` | chỉ mục (`so_seri`); khóa ngoại `dong_goc_id` → `chi_tiet_don_hang` |
| `thanh_toan` | `id`, `don_hang_id`, `ca_lam_id?`, `hinh_thuc`, `trang_thai = 'da_thanh_toan'`, `so_tien`, `ma_giao_dich?` `[100]`, `nguoi_thu_id?`, `thanh_toan_luc?`, tg | `ma_giao_dich` không trùng |
| `lich_su_diem` | `id`, `khach_hang_id`, `don_hang_id?`, `so_diem`, `ly_do` (`tich_diem`, `doi_diem`, `tra_hang`, `dieu_chinh`), `nguoi_tao_id?`, tg | |
| `users` (sửa) | thêm `ma_pin?` sau `password` | |

Mã trạng thái đơn: `cho_xac_nhan`, `dang_giao`, `hoan_thanh`, `giao_that_bai`, `da_huy`. Hình thức thanh toán: `tien_mat`, `chuyen_khoan` (kể cả mã QR), `the_ngan_hang`, `vi_dien_tu`, `thu_ho`. Trạng thái thanh toán: `cho_thanh_toan`, `da_thanh_toan`, `that_bai`. Mọi cột người dùng trên `don_hang` và `thanh_toan` cho phép trống (đơn trực tuyến do khách đặt, tiền QR do ngân hàng báo). `ma_pin` lưu mã PIN đã băm.

### 3. Dòng tồn kho kiêm danh mục cửa hàng

Một dòng `ton_kho` vừa là tồn kho, vừa nghĩa là "cửa hàng này bán biến thể này". Cửa hàng chọn sản phẩm thì tạo dòng tồn số lượng 0 cho các biến thể.

*Phương án khác:* thêm bảng `san_pham_cua_hang` theo sản phẩm. Bỏ, vì phải giữ hai bảng khớp nhau. Đổi lại: khi văn phòng thêm biến thể mới cho sản phẩm đã có ở cửa hàng, nghiệp vụ giai đoạn 2 phải tạo dòng tồn cho các cửa hàng đó.

### 4. Giá vốn bình quân theo từng đơn vị

`gia_von_binh_quan` nằm trên dòng tồn. Khi nhập: giá mới = (tồn × giá cũ + nhập × giá nhập) / (tồn + nhập), làm tròn đến đồng. Nếu tồn trước khi nhập ≤ 0 thì lấy giá nhập. Chuyển kho mang giá vốn của nơi gửi sang nơi nhận. Dòng chi tiết đơn lưu lại giá vốn lúc bán để tính lãi gộp.

*Phương án khác:* một giá vốn cho cả doanh nghiệp trên biến thể. Bỏ, vì cửa hàng tự nhập từ nhà cung cấp với giá khác nhau, lãi gộp theo cửa hàng sẽ sai.

### 5. Bảng biến động kho thay vì cộng ngược từ các phiếu

Mọi thay đổi tồn ghi một dòng `bien_dong_kho` với `loai_chung_tu`/`chung_tu_id`. `loai_chung_tu` lưu tên ngắn: `phieu_nhap_hang`, `phieu_chuyen_kho`, `phieu_kiem_ke`, `don_hang`; khi có lớp dữ liệu sẽ khai báo bảng ánh xạ tên ngắn sang lớp (`Relation::enforceMorphMap`). Thẻ kho và tồn đầu kỳ chỉ cần đọc một bảng.

*Phương án khác:* cộng dòng từ năm loại phiếu. Bỏ, vì truy vấn phức tạp và không có số tồn sau mỗi lần để đối chiếu.

### 6. Trả hàng là đơn âm

Đơn trả là một dòng `don_hang` có `don_goc_id`, các dòng chi tiết âm trỏ `dong_goc_id`, hoàn tiền là một dòng `thanh_toan` âm, trừ điểm là một dòng `lich_su_diem` âm. Cộng các đơn hoàn thành ra ngay doanh thu ròng, số lượng bán ròng, và (sau này) doanh số người bán đã trừ hàng trả theo tháng trả. Đơn giá trên dòng trả là số tiền thực hoàn cho mỗi cái (đã chia phần giảm giá của đơn gốc).

*Phương án khác:* bảng `phieu_tra_hang` riêng. Bỏ, vì mọi báo cáo phải trừ thêm một bảng. Đổi lại: các cột giao hàng và hủy không dùng cho đơn trả; mọi truy vấn "đơn bán" phải nhớ đơn trả mang số âm.

### 7. Duyệt bằng cột trên chứng từ, không có bảng yêu cầu duyệt chung

Phiếu nhập hàng, chuyển kho, kiểm kê có `trang_thai = 'cho_duyet'`, `nguoi_duyet_id`, `duyet_luc`. Giảm giá vượt ngưỡng và hủy đơn đã thu tiền được duyệt bằng mã PIN tại máy, lưu `nguoi_duyet_giam_gia_id`, `nguoi_duyet_huy_id`. Lịch sử từ chối và sửa lại do nhật ký thay đổi ghi khi có lớp dữ liệu.

*Phương án khác:* bảng `yeu_cau_duyet` chung. Bỏ, vì mỗi chứng từ chỉ có một bước duyệt và đã chốt không làm luồng duyệt nhiều bước. Đổi lại: danh sách "việc chờ duyệt" phải gộp ba truy vấn.

### 8. Không lưu số dư tính lại được

Công nợ nhà cung cấp, số điểm hiện có, hạng thành viên và chênh lệch chốt ca đều tính từ chứng từ. Chỉ lưu những gì phải chụp lại tại thời điểm xảy ra: giá vốn trên dòng chi tiết đơn, `ton_sau` trong biến động kho, `tien_mat_du_kien` khi đóng ca, `tong_tien` của phiếu nhập hàng (để so ngưỡng duyệt và cộng công nợ).

Hai lần đổi điểm cùng lúc cho một khách: nghiệp vụ khóa dòng `khach_hang` (`lockForUpdate`) rồi mới ghi `lich_su_diem`.

### 9. Luồng ghi và ranh giới giao dịch cơ sở dữ liệu (cho các giai đoạn sau)

Mỗi thao tác sau là **một** giao dịch cơ sở dữ liệu:

- **Hoàn thành phiếu nhập hàng:** khóa các dòng tồn theo thứ tự `bien_the_id` → cập nhật số lượng và giá vốn → ghi biến động kho → đổi trạng thái phiếu.
- **Xuất và nhận chuyển kho:** như trên ở nơi gửi (lúc xuất) và nơi nhận (lúc nhận).
- **Duyệt kiểm kê:** ghi chênh lệch (số đếm − số hệ thống lúc đếm) vào tồn và biến động kho.
- **Bán tại quầy:** tạo đơn và các dòng chi tiết → trừ tồn, ghi biến động kho → ghi thanh toán vào ca đang mở → ghi lịch sử điểm.
- **Đơn trực tuyến:** trừ tồn khi cửa hàng chuyển đơn sang `dang_giao`; hủy sau khi giao không thành thì cộng lại tồn.
- **Báo nhận tiền QR:** tìm lần thanh toán `cho_thanh_toan` của đơn, ghi `ma_giao_dich`; nếu `ma_giao_dich` đã có thì bỏ qua.

Khóa các dòng theo thứ tự cố định để hai giao dịch không chờ nhau mãi (khóa chéo).

### 10. Quyền và phạm vi

Không đổi quy tắc phân quyền trong thay đổi này. Mọi bảng nghiệp vụ có `don_vi_id` (phiếu chuyển kho có `tu_don_vi_id` và `den_don_vi_id`), nên các giai đoạn sau lọc phạm vi bằng truy vấn cây có sẵn. Hai ngoại lệ đã chốt:

- Ai cũng đọc được số lượng tồn ở mọi cửa hàng, không đọc được giá vốn hay doanh thu.
- Người có quyền "Tra cứu hóa đơn" (mặc định bật cho các vai trò bán hàng, chủ tắt được theo vai trò) tra được đơn của mọi cửa hàng theo số điện thoại, mã hóa đơn hoặc số sê-ri, để bảo hành ở bất kỳ cửa hàng nào. Kết quả tra cứu không hiện giá vốn. Danh sách đơn thông thường vẫn lọc theo phạm vi.

### 11. Chỉ mục theo truy vấn

| Truy vấn | Chỉ mục |
|---|---|
| Quét mã vạch tại quầy | `bien_the.ma_vach` không trùng |
| "Còn hàng ở đâu" | `ton_kho(bien_the_id, so_luong)` |
| Hàng sắp hết của một cửa hàng | `ton_kho(don_vi_id, bien_the_id)` không trùng |
| Thẻ kho, tồn đầu kỳ | `bien_dong_kho(don_vi_id, bien_the_id, created_at)` |
| Doanh thu theo cửa hàng và ngày | `don_hang(don_vi_id, hoan_thanh_luc)` |
| Đơn trực tuyến chờ xử lý của cửa hàng | `don_hang(don_vi_id, trang_thai)` |
| Ca đang mở của thu ngân | `ca_lam(thu_ngan_id, dong_luc)` |
| Ngân hàng báo nhận tiền lặp lại | `thanh_toan.ma_giao_dich` không trùng |
| Tra đơn theo số điện thoại | `khach_hang.so_dien_thoai` không trùng → `don_hang(khach_hang_id, hoan_thanh_luc)` |
| Tra đơn theo mã hóa đơn | khóa chính `don_hang.id` (mã `DH000456` → số 456) |
| Tra đơn theo số sê-ri | `chi_tiet_don_hang(so_seri)` |

Các khóa ngoại khác có chỉ mục riêng do MariaDB tự tạo. Tên chỉ mục do Laravel tự đặt (bảng + cột + loại) đều dưới giới hạn 64 ký tự của MariaDB; dài nhất là `chi_tiet_phieu_kiem_ke_phieu_kiem_ke_id_bien_the_id_unique` (58 ký tự).

### 12. Mở rộng và bảo trì

**Quy ước đặt tên** (áp dụng cho mọi bảng sau này, để đọc tên là đoán được ý nghĩa):

| Mẫu | Ý nghĩa | Ví dụ |
|---|---|---|
| Tiếng Việt không dấu, số ít, chữ thường nối bằng gạch dưới | Tên bảng, một loại dữ liệu | `phieu_nhap_hang` |
| `chi_tiet_<tên bảng>` | Các dòng của một chứng từ | `chi_tiet_phieu_nhap_hang` |
| `<tên bảng được trỏ>_id` | Khóa ngoại | `nha_cung_cap_id` |
| `<vai trò>_<tên bảng>_id` hoặc `<vai trò>_id` | Nhiều khóa tới cùng bảng, hoặc tự trỏ | `tu_don_vi_id`, `nhom_cha_id`, `don_goc_id` |
| `nguoi_<việc>_id` | Người thực hiện (trỏ `users`) | `nguoi_duyet_id` |
| `<việc>_luc` | Thời điểm | `hoan_thanh_luc` |
| `dang_<trạng thái>` | Cờ đúng/sai | `dang_hoat_dong` |
| `tien_*`, `gia_*`, `tong_tien`, `so_tien` | Tiền, tính bằng đồng, `bigInteger` | `tien_giam_gia` |
| `so_luong*` | Số lượng | `so_luong_dem` |
| Mã lưu trữ (trạng thái, kênh, hình thức) | Cụm từ không dấu, không dùng từ hai nghĩa | `ban_nhap`, `cho_duyet` |

Giữ nguyên tiếng Anh: `id`, `created_at`, `updated_at`, các bảng và cột có sẵn (`users`, `org_units`…), và `email` (từ đã quen dùng, không có từ tiếng Việt ngắn tương đương).

**Lưu ý khi viết lớp dữ liệu ở các giai đoạn sau** (vì Laravel mặc định đoán tên tiếng Anh số nhiều):

- Mỗi lớp khai báo tên bảng: `protected $table = 'san_pham';`. Tên lớp vẫn tiếng Anh theo quy tắc, ví dụ `Product`.
- Khóa ngoại luôn ghi rõ bảng được trỏ: `foreignId('san_pham_id')->constrained('san_pham')`. Viết `constrained()` không tham số sẽ đoán thành bảng `san_phams` và lỗi.
- Quan hệ luôn ghi rõ tên cột khóa ngoại: `belongsTo(Product::class, 'san_pham_id')`, `hasMany(ProductVariant::class, 'san_pham_id')`.
- Quan hệ đa hình của `bien_dong_kho` ghi rõ tên cột: `morphTo('chung_tu', 'loai_chung_tu', 'chung_tu_id')`.
- Quên một chỗ thì báo lỗi ngay khi chạy (bảng hoặc cột không tồn tại), nên kiểm thử của mỗi giai đoạn sẽ bắt được.

**Thêm bảng hoặc quan hệ mới mà không phá dữ liệu cũ:**

- Mỗi thay đổi cấu trúc dữ liệu là một tệp thay đổi cơ sở dữ liệu mới, kể cả sửa lỗi. Không sửa tệp đã chạy trên máy chủ.
- Chỉ thêm: thêm bảng, thêm cột cho phép trống hoặc có giá trị mặc định. Ví dụ bảng chỉ tiêu và hoa hồng sau này chỉ trỏ vào `don_hang`, `users`, `nhom_hang`, không đổi các bảng đó.
- Khi buộc phải đổi hoặc bỏ cột, làm ba bước, mỗi bước một lần triển khai: thêm cột mới và ghi cả hai cột → chuyển dữ liệu cũ và chuyển chỗ đọc sang cột mới → bỏ cột cũ.
- Trạng thái lưu bằng chuỗi, không dùng kiểu `enum` của cơ sở dữ liệu, nên thêm trạng thái mới không cần tệp thay đổi cơ sở dữ liệu.
- `loai_chung_tu` trong biến động kho lưu tên ngắn, không lưu tên lớp PHP, nên đổi tên hoặc chuyển thư mục lớp dữ liệu không làm hỏng dữ liệu.

**Xử lý sự cố:**

- **Đối soát được:** `ton_kho.so_luong` luôn phải bằng tổng `bien_dong_kho.so_luong` của cùng đơn vị và biến thể. Giai đoạn 3 thêm một lệnh đối soát chạy hằng đêm và báo những dòng lệch. Công nợ, điểm, hạng không lưu số dư nên không thể lệch.
- **Truy được ai làm gì:** chứng từ có `nguoi_tao_id`, `nguoi_duyet_id` và thời điểm; nhật ký thay đổi ghi các lần sửa dữ liệu gốc (sản phẩm, giá, nhà cung cấp).
- **Không mất lịch sử:** khóa ngoại chặn xóa dữ liệu đã có chứng từ; ngừng dùng thì tắt `dang_hoat_dong`.
- **Sao lưu trước khi chạy tệp thay đổi trên máy chủ:** chạy `php artisan backup:run` (`spatie/laravel-backup` đã cài) trước `php artisan migrate --force`. Việc đưa bản sao lưu ra ngoài máy chủ là mục 7 của bản rà soát chất lượng ngày 22/12/2026, còn tồn.
- **Một nơi để tra:** tài liệu `docs/co-so-du-lieu.md` có sơ đồ quan hệ (vẽ bằng Mermaid), quy ước trên và các bước thêm bảng; mỗi thay đổi OpenSpec có đổi cấu trúc dữ liệu phải cập nhật tài liệu này.

### 13. Bảo hành, tra cứu và chuẩn bị hóa đơn điện tử

Theo câu trả lời của chủ doanh nghiệp ngày 22/12/2026: ghi số sê-ri lúc bán, bảo hành theo từng sản phẩm, chỉ tra cứu (chưa có phiếu bảo hành), hàng bảo hành bắt buộc số điện thoại, công ty kê khai thuế theo phương pháp khấu trừ, mọi nhân viên bán hàng được tra cứu.

**Lưu hạn bảo hành vào dòng chi tiết đơn.** `chi_tiet_don_hang.bao_hanh_den` = ngày hoàn thành + `san_pham.so_thang_bao_hanh`, ghi lúc đơn chuyển sang `hoan_thanh` (đơn trực tuyến là lúc giao xong). Màn hình tra cứu chỉ so `bao_hanh_den` với hôm nay.
*Phương án khác:* tính hạn khi tra cứu từ thời hạn hiện tại của sản phẩm. Bỏ, vì đổi chính sách sẽ đổi luôn hạn của hàng đã bán.

**Số sê-ri chỉ ghi lúc bán, mỗi dòng một máy.** `chi_tiet_don_hang.so_seri` có chỉ mục thường, cho phép trùng, vì một máy trả lại rồi bán lại sẽ xuất hiện ở hai dòng. Dòng trả hàng không cần ghi lại số sê-ri: nó trỏ về dòng gốc qua `dong_goc_id`.
*Phương án khác:* bảng số sê-ri theo dõi từ lúc nhập kho, chuyển kho tới lúc bán. Bỏ lúc này vì mọi phiếu kho phải nhập số sê-ri; nếu sau này cần thì thêm bảng mới, không đổi cột `so_seri`.

**Bắt buộc khách khi có hàng bảo hành:** kiểm tra ở nghiệp vụ bán hàng giai đoạn 4 (`don_hang.khach_hang_id` vẫn cho phép trống vì đơn không có hàng bảo hành không cần khách).

**Thuế suất lưu bằng mã chuỗi** (`0`, `5`, `8`, `10`, `KCT`, `KKKNT`) trên `san_pham.thue_suat`, lưu lại vào `chi_tiet_don_hang.thue_suat` lúc bán. Dùng chuỗi vì hóa đơn điện tử cần cả hai mã không phải số. Giá bán đã gồm thuế; tiền trước thuế = thành tiền / (1 + thuế suất), tính lúc xuất hóa đơn.
*Phương án khác:* thuế suất theo nhóm hàng. Bỏ, vì mặt hàng giảm thuế được xác định theo từng mặt hàng, không theo nhóm hàng của doanh nghiệp.

**Luồng tra cứu (giai đoạn 4):**

1. Số điện thoại → khách theo `khach_hang.so_dien_thoai` → các đơn theo `don_hang(khach_hang_id, hoan_thanh_luc)`, mới nhất trước.
2. Mã hóa đơn → bỏ tiền tố, lấy số thứ tự → `don_hang.id`. Hóa đơn giấy in thêm mã vạch của mã đơn để quét bằng máy quét có sẵn.
3. Số sê-ri → `chi_tiet_don_hang.so_seri` → đơn của dòng đó.
4. Với mỗi đơn: đọc các dòng chi tiết, cộng số đã trả từ các dòng trả hàng trỏ về (`dong_goc_id`), so `bao_hanh_den` với hôm nay.

**Bảng hóa đơn điện tử (giai đoạn 6, phác thảo để chắc chắn không phải sửa bảng ở đây):** `hoa_don_dien_tu` gồm `id`, `don_hang_id` (không trùng), `ten_nguoi_mua`, `ma_so_thue_nguoi_mua`, `dia_chi_nguoi_mua`, `email_nguoi_mua`, `so_hoa_don`, `trang_thai`, `xuat_luc`, `nguoi_xuat_id`, tg. Dòng hóa đơn lấy từ `chi_tiet_don_hang` (tên hàng, số lượng, đơn giá, thuế suất lúc bán) và phần giảm giá của đơn.

## Rủi ro và đánh đổi

- [Xóa đơn vị hoặc người đã có chứng từ báo lỗi cơ sở dữ liệu] → giai đoạn đầu tiên ghi dữ liệu mở rộng `OrgUnit::canBeDeleted()` và điều kiện xóa người dùng, kèm kiểm thử.
- [Tên tiếng Việt không theo cách Laravel tự đoán tên bảng và khóa ngoại] → mỗi lớp dữ liệu và quan hệ phải khai báo tay (mục 12); quên thì lỗi ngay khi chạy và kiểm thử bắt được. Cơ sở dữ liệu có hai thứ tiếng: bảng có sẵn tiếng Anh, bảng mới tiếng Việt; chấp nhận vì không đổi tên được bảng của thư viện.
- [Đơn trả mang số âm dễ bị cộng nhầm] → quy ước ghi trong thiết kế và trong chú thích lớp dữ liệu; kiểm thử báo cáo ở giai đoạn 6 có đơn trả.
- [Biến thể mới không tự có ở cửa hàng đã chọn sản phẩm] → nghiệp vụ giai đoạn 2 tạo dòng tồn, có kiểm thử.
- [Làm tròn giá vốn đến đồng gây lệch nhỏ] → chấp nhận; giá vốn chỉ dùng cho lãi gộp, lệch dưới 1 đồng mỗi cái.
- [Ca theo người: hai thu ngân dùng chung một két thì khó đối chiếu] → mỗi thu ngân một két là cách đã chốt ở câu 28; nếu dùng chung két thì thêm cột máy hoặc két sau (thêm cột, không đổi cột cũ).
- [Gõ sai số sê-ri lúc bán thì sau này không tra được] → máy quét đọc mã vạch số sê-ri trên hộp; tra theo số điện thoại vẫn còn vì hàng bảo hành bắt buộc gắn khách.
- [Tra cứu ở mọi cửa hàng làm lộ lịch sử mua của khách] → chỉ người có quyền "Tra cứu hóa đơn", phải gõ đúng số điện thoại, mã đơn hoặc số sê-ri (không có danh sách xem tự do), không hiện giá vốn.
- [Sửa tệp thay đổi cơ sở dữ liệu sau khi đã lên máy chủ] → chỉ sửa các tệp này trước khi chạy thật; sau đó mọi thay đổi là tệp mới.

## Kế hoạch triển khai và quay lui

1. Thêm 4 tệp thay đổi cơ sở dữ liệu theo thứ tự ở mục 2, cùng ngày 22/12/2026, sau các tệp hiện có. Không cần bổ sung dữ liệu cũ: mọi bảng mới đều rỗng.
2. Kiểm tra trên MariaDB: `php artisan migrate`, rồi `php artisan migrate:rollback --step=4`, rồi `php artisan migrate` lại; `php artisan migrate:fresh --seed` chạy được.
3. Kiểm tra trên SQLite: chạy toàn bộ kiểm thử.
4. **Phục hồi:** `php artisan migrate:rollback --step=4` xóa các bảng mới và cột `ma_pin`. Chỉ an toàn trước khi có dữ liệu thật; sau đó không quay lui mà viết tệp sửa mới.

**Phạm vi kiểm chứng trong thay đổi này:** các kịch bản về ràng buộc (trùng khóa, chặn xóa, để trống khi tài khoản bị xóa) được kiểm bằng kiểm thử. Các kịch bản về cách tính và thao tác (giá vốn, công nợ, biến động kho, điểm, hạng, chốt ca, hạn bảo hành, bắt buộc số điện thoại, tra cứu và quyền tra cứu) ở đây chỉ kiểm được cột lưu trữ; phần tính toán được kiểm ở giai đoạn làm nghiệp vụ đó.

## Câu hỏi còn mở

Các câu sau không đổi bảng; trả lời khi làm giai đoạn tương ứng:

- Có cho bán khi tồn kho về âm không? (giai đoạn 4)
- Hủy đơn đã thu tiền: quản lý duyệt bằng mã PIN ngay tại máy (mặc định trong thiết kế này), hay gửi yêu cầu rồi duyệt sau? Duyệt sau chỉ thêm một mã trạng thái. (giai đoạn 4)
- Cách lấy tọa độ từ địa chỉ khách nhập trên trang web. (giai đoạn 5)
- Chuẩn hóa số điện thoại khách trước khi lưu (chỉ giữ chữ số, đầu 0). (giai đoạn 4)
- Kế toán xác nhận thuế suất của từng nhóm mặt hàng (mặc định `10`, mặt hàng giảm thuế đặt `8`). (giai đoạn 2, khi nhập sản phẩm)
- Kế toán xác nhận doanh nghiệp có bắt buộc xuất hóa đơn điện tử cho mọi lần bán không. Nếu có, bảng hóa đơn điện tử chuyển lên giai đoạn 4; bảng ở đây không đổi.

## Phê duyệt

| | |
|---|---|
| **Người duyệt** | Chủ doanh nghiệp (người yêu cầu) |
| **Nội dung trình duyệt** | `proposal.md`, `specs/` (4 tệp), `design.md`, `tasks.md` của thay đổi `thiet-ke-co-so-du-lieu`, bản ngày 22/12/2026 đã thêm bảo hành, số sê-ri, thuế suất, tra cứu (mục 13), viết hoàn toàn bằng tiếng Việt và đặt tên bảng, cột bằng tiếng Việt không dấu |
| **Trạng thái** | Đã duyệt ngày 22/12/2026 |
| **Tham chiếu xác nhận** | Chủ doanh nghiệp trả lời "Duyệt, bắt đầu viết" trong cuộc trao đổi, sau khi xem bản đặt tên tiếng Việt |

## Kết quả kiểm tra (22/12/2026)

| Lệnh | Kết quả |
|---|---|
| `php artisan migrate` rồi `php artisan migrate:rollback --step=1` bốn lần (MariaDB 11.8) | Mỗi lần quay lui gỡ đúng các bảng của một tệp; tệp 4 gỡ cả cột `users.ma_pin` |
| `php artisan migrate:fresh --seed` (MariaDB) | Thành công, dữ liệu mẫu tạo đủ 8 tài khoản và 11 đơn vị |
| `php artisan migrate:rollback --step=4` rồi `php artisan migrate` (MariaDB) | Thành công |
| `php artisan test --filter=DatabaseSchemaTest` (SQLite) | 15 kiểm thử đạt |
| `php artisan test` (SQLite) | 77 kiểm thử đạt, 227 khẳng định |
| `vendor/bin/pint --test` trên 4 tệp thay đổi và tệp kiểm thử mới | Đạt |
| `vendor/bin/phpstan analyse` | Chỉ còn 2 lỗi có từ trước trong `config/media-library.php` và `config/settings.php` |
| Hiển thị 4 sơ đồ Mermaid trong `docs/co-so-du-lieu.md` | Cả 4 vẽ được, không lỗi cú pháp |
| Rà soát | Tự rà soát: đối chiếu từng bảng, cột, khóa ngoại, chỉ mục trong 4 tệp với mục 2 và 11; MariaDB tạo được mọi chỉ mục (tên đều dưới 64 ký tự). Chưa có người khác rà soát. |
