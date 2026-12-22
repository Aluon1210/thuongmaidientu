# Cơ sở dữ liệu

Tài liệu tra cứu cấu trúc dữ liệu của dự án: các bảng nghiệp vụ, quan hệ giữa chúng, quy ước đặt tên và cách thêm bảng mới mà không phá dữ liệu cũ. Lý do của từng quyết định nằm trong hồ sơ OpenSpec `thiet-ke-co-so-du-lieu` (mục Thiết kế). Mỗi thay đổi có đổi cấu trúc dữ liệu phải cập nhật tài liệu này.

Tiền tính bằng đồng, số nguyên, không có phần lẻ. Số lượng là số nguyên có dấu. Mọi tệp thay đổi cơ sở dữ liệu nằm trong `database/migrations/`.

## 1. Quy ước đặt tên

Bảng và cột mới đặt bằng tiếng Việt không dấu, chữ thường, nối bằng gạch dưới.

| Mẫu | Ý nghĩa | Ví dụ |
|---|---|---|
| Danh từ số ít | Tên bảng, một loại dữ liệu | `phieu_nhap_hang` |
| `chi_tiet_<tên bảng>` | Các dòng của một chứng từ | `chi_tiet_phieu_nhap_hang` |
| `<tên bảng được trỏ>_id` | Khóa ngoại | `nha_cung_cap_id` |
| `<vai trò>_<tên bảng>_id` hoặc `<vai trò>_id` | Nhiều khóa tới cùng bảng, hoặc tự trỏ | `tu_don_vi_id`, `nhom_cha_id`, `don_goc_id` |
| `don_vi_id` | Khóa ngoại tới bảng đơn vị `org_units` | `ton_kho.don_vi_id` |
| `nguoi_<việc>_id` | Người thực hiện, trỏ `users` | `nguoi_duyet_id` |
| `<việc>_luc` | Thời điểm | `hoan_thanh_luc` |
| `dang_<trạng thái>` | Cờ đúng/sai | `dang_hoat_dong` |
| `tien_*`, `gia_*`, `tong_tien`, `so_tien` | Tiền (`bigInteger`, có dấu) | `tien_giam_gia` |
| `so_luong*` | Số lượng (`integer`, có dấu) | `so_luong_dem` |
| Mã lưu trữ | Trạng thái, kênh, hình thức: cụm từ không dấu, không dùng từ hai nghĩa khi bỏ dấu | `ban_nhap` (không viết `nhap`), `cho_duyet` |

Giữ nguyên tiếng Anh: `id`, `created_at`, `updated_at` (Laravel tự điền), các bảng có sẵn của Laravel, thư viện và giai đoạn 1 (`users`, `org_units`, `roles`, `model_has_roles`, `media`, `activity_log`…), và cột `email`.

Khóa ngoại không ghi hành vi xóa thì mặc định **chặn xóa** bản ghi đang được trỏ tới. Chỉ có hai ngoại lệ: các bảng `chi_tiet_*` bị xóa theo chứng từ (`cascadeOnDelete`), và `khach_hang.tai_khoan_id` tự để trống khi tài khoản bị xóa (`nullOnDelete`).

## 2. Lưu ý khi viết lớp dữ liệu

Laravel mặc định đoán tên bảng và khóa ngoại theo tiếng Anh số nhiều (ví dụ đoán bảng `san_phams`). Vì vậy:

- Mỗi lớp khai báo tên bảng: `protected $table = 'san_pham';`. Tên lớp vẫn tiếng Anh, ví dụ `Product`.
- Tệp thay đổi cơ sở dữ liệu luôn ghi rõ bảng được trỏ: `foreignId('san_pham_id')->constrained('san_pham')`.
- Quan hệ luôn ghi rõ cột khóa ngoại: `belongsTo(Product::class, 'san_pham_id')`, `hasMany(ProductVariant::class, 'san_pham_id')`.
- Quan hệ đa hình của `bien_dong_kho` ghi rõ cột: `morphTo('chung_tu', 'loai_chung_tu', 'chung_tu_id')`, và khai báo bảng ánh xạ tên ngắn bằng `Relation::enforceMorphMap` (`phieu_nhap_hang`, `phieu_chuyen_kho`, `phieu_kiem_ke`, `don_hang`).
- Quên một chỗ thì báo lỗi ngay khi chạy (bảng hoặc cột không tồn tại); kiểm thử của giai đoạn đó sẽ bắt được.

## 3. Thêm bảng, cột hoặc quan hệ mới

1. Tạo **tệp thay đổi cơ sở dữ liệu mới**, kể cả khi sửa lỗi. Không sửa tệp đã chạy trên máy chủ.
2. Chỉ thêm: thêm bảng, thêm cột cho phép trống hoặc có giá trị mặc định. Bảng mới trỏ vào bảng cũ, không đổi bảng cũ. Ví dụ bảng chỉ tiêu và hoa hồng sau này chỉ trỏ vào `don_hang`, `users`, `nhom_hang`.
3. Khi buộc phải đổi hoặc bỏ cột, làm ba bước, mỗi bước một lần triển khai: thêm cột mới và ghi cả hai cột → chuyển dữ liệu cũ và chuyển chỗ đọc sang cột mới → bỏ cột cũ.
4. Trạng thái mới chỉ là một mã chuỗi mới; không dùng kiểu `enum` của cơ sở dữ liệu nên không cần tệp thay đổi.
5. Thêm kiểm thử ràng buộc vào `tests/Feature/DatabaseSchemaTest.php` (trùng khóa, chặn xóa).
6. Cập nhật sơ đồ và mục liên quan trong tài liệu này.
7. Trên máy chủ: chạy `php artisan backup:run` trước `php artisan migrate --force`.

Tên chỉ mục do Laravel tự đặt (bảng + cột + loại) phải dưới 64 ký tự (giới hạn của MariaDB); nếu dài hơn thì đặt tên chỉ mục bằng tay.

## 4. Sơ đồ quan hệ

Sơ đồ chỉ ghi khóa và vài cột chính; danh sách cột đầy đủ xem trong tệp thay đổi cơ sở dữ liệu tương ứng.

### 4.1 Tổ chức và phân quyền (giai đoạn 1)

`org_units` là cây đơn vị (doanh nghiệp → chuỗi → vùng → cửa hàng hoặc kho), lưu bằng cột `parent_id`, `_lft`, `_rgt`. Mỗi dòng `model_has_roles` là một phân công: người + vai trò + đơn vị (`org_unit_id`). Mọi bảng nghiệp vụ bên dưới có `don_vi_id` trỏ `org_units` để lọc phạm vi theo cây.

### 4.2 Danh mục sản phẩm (tệp `2026_12_22_120000_tao_bang_danh_muc_san_pham`)

```mermaid
erDiagram
    nhom_hang ||--o{ nhom_hang : "nhom_cha_id"
    nhom_hang |o--o{ san_pham : "nhom_hang_id"
    san_pham ||--|{ bien_the : "san_pham_id"

    san_pham {
        string duong_dan "không trùng"
        smallint so_thang_bao_hanh "0 = không bảo hành"
        string thue_suat "0, 5, 8, 10, KCT, KKKNT"
        string ten_thuoc_tinh_1
        string ten_thuoc_tinh_2
    }
    bien_the {
        string ma_hang "không trùng"
        string ma_vach "không trùng, cho phép trống"
        string thuoc_tinh_1
        string thuoc_tinh_2
        bigint gia_ban "một giá chung"
    }
```

- Biến thể là đơn vị bán và lưu kho; tồn kho, chi tiết phiếu và chi tiết đơn đều trỏ `bien_the`, không trỏ `san_pham`.
- Ảnh sản phẩm dùng bảng `media` có sẵn.

### 4.3 Kho (tệp `2026_12_22_120100_tao_bang_kho`)

```mermaid
erDiagram
    org_units ||--o{ ton_kho : "don_vi_id"
    bien_the ||--o{ ton_kho : "bien_the_id"
    org_units ||--o{ bien_dong_kho : "don_vi_id"
    bien_the ||--o{ bien_dong_kho : "bien_the_id"

    nha_cung_cap ||--o{ phieu_nhap_hang : "nha_cung_cap_id"
    org_units ||--o{ phieu_nhap_hang : "don_vi_id"
    phieu_nhap_hang ||--|{ chi_tiet_phieu_nhap_hang : "phieu_nhap_hang_id"
    nha_cung_cap ||--o{ phieu_chi_nha_cung_cap : "nha_cung_cap_id"

    org_units ||--o{ phieu_chuyen_kho : "tu_don_vi_id, den_don_vi_id"
    phieu_chuyen_kho ||--|{ chi_tiet_phieu_chuyen_kho : "phieu_chuyen_kho_id"

    org_units ||--o{ phieu_kiem_ke : "don_vi_id"
    phieu_kiem_ke ||--|{ chi_tiet_phieu_kiem_ke : "phieu_kiem_ke_id"

    ton_kho {
        int so_luong
        bigint gia_von_binh_quan "riêng từng đơn vị"
        int ton_toi_thieu "0 = không cảnh báo"
    }
    bien_dong_kho {
        int so_luong "cộng hoặc trừ"
        bigint gia_von
        int ton_sau
        string loai_chung_tu "tên ngắn"
        bigint chung_tu_id
    }
```

- **Một dòng `ton_kho` cho mỗi cặp đơn vị – biến thể** (khóa không trùng). Có dòng nghĩa là đơn vị đó bán hoặc chứa biến thể đó; cửa hàng chọn sản phẩm thì tạo dòng tồn số lượng 0.
- **Đối soát:** `ton_kho.so_luong` luôn phải bằng tổng `bien_dong_kho.so_luong` của cùng đơn vị và biến thể. Lệch là có lỗi ghi kho.
- **Công nợ nhà cung cấp** = tổng `tong_tien` các phiếu nhập hàng `hoan_thanh` − tổng `phieu_chi_nha_cung_cap.so_tien`. Không lưu số dư.
- Mã trạng thái phiếu nhập hàng, phiếu kiểm kê: `ban_nhap`, `cho_duyet`, `hoan_thanh`, `da_huy`. Phiếu chuyển kho: `ban_nhap`, `cho_duyet`, `dang_chuyen`, `da_nhan`, `da_huy`.
- Mọi phiếu có `nguoi_tao_id`, `nguoi_duyet_id`, `duyet_luc` để truy ai làm gì.

### 4.4 Khách hàng (tệp `2026_12_22_120200_tao_bang_khach_hang`)

```mermaid
erDiagram
    users |o--o| khach_hang : "tai_khoan_id"

    khach_hang {
        string so_dien_thoai "không trùng"
        bigint tai_khoan_id "không trùng, trống khi tài khoản bị xóa"
    }
```

- Khách dùng chung toàn doanh nghiệp, nhận diện bằng số điện thoại.
- Xóa tài khoản trang web chỉ làm mất liên kết; khách và lịch sử mua còn nguyên.

### 4.5 Bán hàng (tệp `2026_12_22_120300_tao_bang_ban_hang`)

```mermaid
erDiagram
    org_units ||--o{ don_hang : "don_vi_id"
    khach_hang |o--o{ don_hang : "khach_hang_id"
    don_hang |o--o{ don_hang : "don_goc_id (đơn trả)"
    don_hang ||--|{ chi_tiet_don_hang : "don_hang_id"
    bien_the ||--o{ chi_tiet_don_hang : "bien_the_id"
    chi_tiet_don_hang |o--o{ chi_tiet_don_hang : "dong_goc_id (dòng trả)"
    don_hang ||--o{ thanh_toan : "don_hang_id"
    ca_lam |o--o{ thanh_toan : "ca_lam_id"
    org_units ||--o{ ca_lam : "don_vi_id"
    users ||--o{ ca_lam : "thu_ngan_id"
    khach_hang ||--o{ lich_su_diem : "khach_hang_id"
    don_hang |o--o{ lich_su_diem : "don_hang_id"

    don_hang {
        string kenh "tai_quay, truc_tuyen"
        string trang_thai
        bigint tien_hang
        bigint tien_giam_gia
        bigint tien_tru_diem
        bigint tong_tien
        timestamp hoan_thanh_luc
    }
    chi_tiet_don_hang {
        string ten_hang "chụp lúc bán"
        int so_luong
        bigint don_gia "chụp lúc bán"
        bigint gia_von "chụp lúc bán"
        string thue_suat "chụp lúc bán"
        date bao_hanh_den
        string so_seri "chỉ mục, cho phép trùng"
    }
    thanh_toan {
        string hinh_thuc
        string trang_thai
        bigint so_tien "hoàn tiền là số âm"
        string ma_giao_dich "không trùng"
    }
    lich_su_diem {
        int so_diem "cộng hoặc trừ"
        string ly_do
    }
```

- **Đơn trả hàng là đơn âm:** một dòng `don_hang` có `don_goc_id`, các dòng chi tiết số lượng âm trỏ `dong_goc_id`, hoàn tiền là `thanh_toan` âm, trừ điểm là `lich_su_diem` âm. Cộng các đơn `hoan_thanh` theo `hoan_thanh_luc` ra ngay doanh thu đã trừ hàng trả. Mọi truy vấn "đơn bán" phải nhớ đơn trả mang số âm.
- **Chụp lại lúc bán:** tên, đơn giá, giá vốn, thuế suất và hạn bảo hành nằm trên dòng chi tiết, nên đổi sản phẩm sau này không đổi hóa đơn cũ.
- **Bảo hành:** `bao_hanh_den` = ngày hoàn thành (đơn trực tuyến là ngày giao xong) + `san_pham.so_thang_bao_hanh`. Đơn có hàng bảo hành phải gắn khách (kiểm tra ở nghiệp vụ, cột vẫn cho phép trống).
- **Số sê-ri hoặc IMEI:** ghi lúc bán, mỗi dòng một máy (số lượng 1). Cho phép trùng vì máy trả lại rồi bán lại xuất hiện ở hai dòng.
- **Thuế suất:** mã chuỗi `0`, `5`, `8`, `10`, `KCT`, `KKKNT`. Giá bán đã gồm thuế; tiền trước thuế tính lúc xuất hóa đơn.
- **Thanh toán:** hình thức `tien_mat`, `chuyen_khoan` (kể cả QR), `the_ngan_hang`, `vi_dien_tu`, `thu_ho`; trạng thái `cho_thanh_toan`, `da_thanh_toan`, `that_bai`. `ma_giao_dich` không trùng để ngân hàng báo lặp lại không ghi tiền hai lần. Tiền thu hộ tính vào ca của người giao.
- **Điểm:** số điểm hiện có = tổng `lich_su_diem.so_diem`; hạng thành viên tính từ đơn trong 12 tháng. Không lưu số dư.
- **Ca làm:** theo từng thu ngân; chênh lệch két = `tien_mat_dem_duoc` − `tien_mat_du_kien`, không lưu riêng.
- **Duyệt bằng mã PIN:** `users.ma_pin` lưu mã đã băm; đơn lưu `nguoi_duyet_giam_gia_id`, `nguoi_duyet_huy_id`.
- Mã trạng thái đơn: `cho_xac_nhan`, `dang_giao`, `hoan_thanh`, `giao_that_bai`, `da_huy`.

## 5. Tra cứu đơn để bảo hành và xuất hóa đơn

| Nhân viên nhập | Đường tra | Chỉ mục |
|---|---|---|
| Số điện thoại khách | `khach_hang.so_dien_thoai` → `don_hang` theo `khach_hang_id`, mới nhất trước | `khach_hang.so_dien_thoai` không trùng, `don_hang(khach_hang_id, hoan_thanh_luc)` |
| Mã hóa đơn (`DH000456`, quét mã vạch trên hóa đơn giấy) | Bỏ tiền tố, lấy số → `don_hang.id` | khóa chính |
| Số sê-ri | `chi_tiet_don_hang.so_seri` → đơn của dòng đó | `chi_tiet_don_hang(so_seri)` |

Với mỗi đơn: đọc các dòng chi tiết, cộng số đã trả từ các dòng trỏ về qua `dong_goc_id`, so `bao_hanh_den` với hôm nay. Người có quyền "Tra cứu hóa đơn" tra được đơn ở mọi cửa hàng nhưng không thấy giá vốn.

Không có cột mã chứng từ riêng: mã hiển thị lấy từ `id` (phiếu nhập `PN000123`, đơn `DH000456`).

Bảng hóa đơn điện tử (giai đoạn 6) sẽ là bảng mới `hoa_don_dien_tu` trỏ `don_hang_id` (không trùng), lấy dòng hóa đơn từ `chi_tiet_don_hang`; không phải sửa bảng nào ở trên.

## 6. Khi nghi có sự cố dữ liệu

- **Tồn kho sai:** so `ton_kho.so_luong` với tổng `bien_dong_kho.so_luong`; từng dòng biến động trỏ về chứng từ gốc qua `loai_chung_tu`, `chung_tu_id`.
- **Không xóa được đơn vị, người dùng, biến thể, nhà cung cấp hoặc khách:** đó là khóa ngoại chặn xóa dữ liệu đã có chứng từ. Ngừng dùng thì tắt cờ (`dang_hoat_dong`, `users.is_active`, `org_units.is_active`) thay vì xóa.
- **Ai đã làm:** chứng từ có `nguoi_tao_id`, `nguoi_duyet_id` và các cột `*_luc`; sửa dữ liệu gốc được ghi trong `activity_log`.
- **Quay lui tệp thay đổi:** `php artisan migrate:rollback --step=<số tệp>` chỉ dùng trước khi có dữ liệu thật; sau đó viết tệp sửa mới.
- **Sao lưu:** `php artisan backup:run`. Bản sao lưu hiện còn nằm trên chính máy chủ; đưa ra ngoài là việc còn tồn.

## 7. Kiểm tra

```powershell
# Kiểm thử ràng buộc của các bảng nghiệp vụ (SQLite trong bộ nhớ)
php artisan test --filter=DatabaseSchemaTest

# Xem cột, chỉ mục, khóa ngoại của một bảng trên MariaDB
php artisan db:table don_hang
```
