# Cơ sở dữ liệu

Tài liệu tra cứu cấu trúc dữ liệu của dự án: các bảng nghiệp vụ, quan hệ giữa chúng, quy ước đặt tên và cách thêm bảng mới mà không phá dữ liệu cũ. Lý do của từng quyết định nằm trong hồ sơ OpenSpec `thiet-ke-co-so-du-lieu` (mục Thiết kế). Mỗi thay đổi có đổi cấu trúc dữ liệu phải cập nhật tài liệu này.

Tiền là số nguyên, không có phần lẻ; tiền tệ (đồng hoặc kíp) lấy theo nước của đơn vị trên chứng từ (`org_units.quoc_gia_id`), bảng không lưu cột tiền tệ. Số lượng là số nguyên có dấu. Mọi tệp thay đổi cơ sở dữ liệu nằm trong `database/migrations/`.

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

Giữ nguyên tiếng Anh: `id`, `created_at`, `updated_at`, `deleted_at` (Laravel tự điền; `deleted_at` là cột xóa mềm, tức thùng rác), các bảng có sẵn của Laravel, thư viện và giai đoạn 1 (`users`, `org_units`, `roles`, `model_has_roles`, `media`, `activity_log`…), và cột `email`.

Khóa ngoại không ghi hành vi xóa thì mặc định **chặn xóa** bản ghi đang được trỏ tới. Các ngoại lệ:

- **Xóa theo** (`cascadeOnDelete`): các bảng `chi_tiet_*` theo chứng từ; `bai_viet_chuyen_muc`, `binh_luan` theo bài viết; `san_pham_anh`, `danh_gia` theo sản phẩm.
- **Tự để trống** (`nullOnDelete`): `khach_hang.tai_khoan_id`, `binh_luan.tai_khoan_id`, `danh_gia.tai_khoan_id` khi tài khoản bị xóa; `anh.album_anh_id` khi album bị xóa.

## 2. Lưu ý khi viết lớp dữ liệu

Laravel mặc định đoán tên bảng và khóa ngoại theo tiếng Anh số nhiều (ví dụ đoán bảng `san_phams`). Vì vậy:

- Mỗi lớp khai báo tên bảng: `protected $table = 'san_pham';`. Tên lớp vẫn tiếng Anh, ví dụ `Product`.
- Tệp thay đổi cơ sở dữ liệu luôn ghi rõ bảng được trỏ: `foreignId('san_pham_id')->constrained('san_pham')`.
- Quan hệ luôn ghi rõ cột khóa ngoại: `belongsTo(Product::class, 'san_pham_id')`, `hasMany(ProductVariant::class, 'san_pham_id')`.
- Quan hệ đa hình của `bien_dong_kho` ghi rõ cột: `morphTo('chung_tu', 'loai_chung_tu', 'chung_tu_id')`, và khai báo bảng ánh xạ tên ngắn bằng `Relation::morphMap` trong `AppServiceProvider`. Đã khai: `anh` (bảng `media`), `san_pham`, `bien_the`, `gia_ban_theo_nuoc`, `nhom_hang`, `don_hang`, `phieu_nhap_hang`, `phieu_kiem_ke`, `phieu_chuyen_kho`, `bai_viet`, `chuyen_muc`. Không dùng `enforceMorphMap`: hàm này bắt mọi lớp phải có tên ngắn, trong khi bảng phân công đang lưu tên lớp `App\Models\User`.
- Quên một chỗ thì báo lỗi ngay khi chạy (bảng hoặc cột không tồn tại); kiểm thử của giai đoạn đó sẽ bắt được.

## 3. Thêm bảng, cột hoặc quan hệ mới

1. **Khi chưa có máy chủ thật:** sửa thẳng tệp tạo bảng, không tạo tệp vá thêm cột; dữ liệu mẫu cũng sửa thẳng trong `database/seeders/`. Tệp đã chạy không tự chạy lại, nên máy phát triển phải chạy `php artisan migrate:fresh --seed` (**xóa hết dữ liệu**) hoặc sửa tay trong cơ sở dữ liệu. **Khi máy chủ thật đã chạy:** tạo tệp thay đổi mới, kể cả khi sửa lỗi.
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

`org_units` là cây đơn vị (doanh nghiệp → quốc gia → chuỗi → vùng → cửa hàng hoặc kho), lưu bằng cột `parent_id`, `_lft`, `_rgt`. Mỗi dòng `model_has_roles` là một phân công: người + vai trò + đơn vị (`org_unit_id`). Mọi bảng nghiệp vụ bên dưới có `don_vi_id` trỏ `org_units` để lọc phạm vi theo cây.

`org_units.ma_quoc_gia` (2 ký tự, không trùng, cho phép trống) chỉ có ở đơn vị loại `country`, khớp khóa trong `config/quoc-gia.php`. `org_units.quoc_gia_id` (cho trống, khóa ngoại tự trỏ, có chỉ mục) ghi nước của mỗi đơn vị: đơn vị quốc gia trỏ vào chính nó, doanh nghiệp để trống, đơn vị khác lấy theo đơn vị cha lúc tạo và không đổi. Tệp tạo bảng tạo sẵn doanh nghiệp (`id` 1) và nước Việt Nam.

`org_units.province_id` (cho trống, khóa ngoại tự trỏ) gắn cửa hàng vào một đơn vị loại `province`. Đây là nhóm xuyên chuỗi, không phải quan hệ cha con: phạm vi của quản lý tỉnh là chính đơn vị tỉnh và các dòng có `province_id` bằng nó (`OrgUnit::queryWithin`). Cửa hàng chỉ nhận đơn trên trang web khi `nhan_don_truc_tuyen` bật và `nhan_don_tu_ngay` trống hoặc đã đến (`OrgUnit::nhanDonWeb`).

**Liên hệ của khách** nằm trên `users`: `so_dien_thoai`, `dia_chi` là thông tin tự khai lúc đăng ký, **chưa xác minh** (số đã xác minh nằm ở `khach_hang`, liên kết qua `tai_khoan_id`). Mọi cột số của khách lưu theo nước: số Việt Nam `0` và 9 chữ số, số nước khác `+` đầu số và số (`SoDienThoai`, `config/quoc-gia.php`).

**Hồ sơ nhân viên** nằm trên `users` (tệp `0001_01_01_000000_create_users_table`); tài khoản khách để trống các cột này:

- `ma_nhan_vien` chuỗi 20, không trùng. Mặc định `NV` + số thứ tự tài khoản đủ 4 chữ số (`User::staffCode()`), sửa được.
- `so_cccd` lưu **dạng mã hóa** bằng `APP_KEY` (kiểu ép `encrypted`), nằm trong `$hidden` của `User` nên không ra khi chuyển thành mảng hoặc JSON; không tìm và không chặn trùng được theo cột này. Mất hoặc đổi `APP_KEY` mà không đưa khóa cũ vào `APP_PREVIOUS_KEYS` thì không đọc lại được, nên phải sao lưu `APP_KEY` cùng cơ sở dữ liệu.
- `ngay_cap_cccd` kiểu ngày, `noi_cap_cccd` chuỗi.
- Nhật ký thay đổi ghi `ma_nhan_vien`, không ghi các cột CCCD.

### 4.2 Danh mục sản phẩm (tệp `2026_12_22_120000_tao_bang_danh_muc_san_pham`, gồm cả kho ảnh)

```mermaid
erDiagram
    nhom_hang ||--o{ nhom_hang : "nhom_cha_id"
    nhom_hang |o--o{ san_pham : "nhom_hang_id"
    san_pham ||--|{ bien_the : "san_pham_id"

    nhom_hang {
        string duong_dan "không trùng, cho phép trống"
    }
    san_pham {
        string duong_dan "không trùng"
        smallint so_thang_bao_hanh "0 = không bảo hành"
        string thue_suat "0, 5, 8, 10, KCT, KKKNT"
        string ten_thuoc_tinh_1
        string ten_thuoc_tinh_2
        string trang_thai "ban_nhap, cho_duyet, da_dang"
        timestamp dang_luc "ở tương lai = hẹn giờ"
        bigint anh_dai_dien_id "trỏ anh"
    }
    bien_the {
        string ma_hang "không trùng"
        string ma_vach "không trùng, cho phép trống"
        string thuoc_tinh_1
        string thuoc_tinh_2
        bigint anh_id "trỏ anh"
    }
```

- Giá bán nằm ở `gia_ban_theo_nuoc` (`bien_the_id`, `quoc_gia_id` trỏ đơn vị quốc gia, `gia_ban`): không trùng (`bien_the_id`, `quoc_gia_id`), chỉ mục (`quoc_gia_id`, `bien_the_id`). Không có dòng giá là chưa bán ở nước đó.
- Biến thể là đơn vị bán và lưu kho; tồn kho, chi tiết phiếu và chi tiết đơn đều trỏ `bien_the`, không trỏ `san_pham`.
- `dang_hoat_dong` là "còn kinh doanh" (quầy và trang web); `trang_thai` chỉ quyết định việc hiện trên trang web. Ảnh sản phẩm, bộ ảnh, ảnh biến thể lấy từ kho ảnh: xem 4.6.

### 4.3 Kho (tệp `2026_12_22_120100_tao_bang_kho`)

```mermaid
erDiagram
    org_units ||--o{ ton_kho : "don_vi_id"
    bien_the ||--o{ gia_ban_theo_nuoc : "bien_the_id"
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
- **Mọi thay đổi tồn đi qua `App\Actions\GhiKho`**, không viết thẳng vào `ton_kho.so_luong` hay `bien_dong_kho` ở nơi khác. Cách gọi ở [api-contract.md](api-contract.md).
- **Phiếu nhập hàng:** `gia_nhap` trên dòng là giá chưa thuế GTGT và là giá vốn khi ghi kho; `thue_suat` theo dòng; `tien_thue` và `tong_tien` (gồm thuế) do `App\Actions\NhapHang` tính. Phiếu `hoan_thanh` không sửa, không xóa. `nguoi_sua_id` là người sửa cuối (không tự duyệt); `ly_do_tu_choi` ghi khi phiếu bị trả về bản nháp.
- **Công nợ nhà cung cấp** = tổng `tong_tien` các phiếu nhập hàng `hoan_thanh` − tổng `phieu_chi_nha_cung_cap.so_tien`. Không lưu số dư. Công nợ tính riêng từng nước; `don_vi_id` của phiếu chi là đơn vị quốc gia (phiếu cũ ghi ở đơn vị gốc tính cho Việt Nam); không chi quá số còn nợ của nước đó (`App\Actions\ChiNhaCungCap`).
- Mã trạng thái phiếu nhập hàng, phiếu kiểm kê: `ban_nhap`, `cho_duyet`, `hoan_thanh`, `da_huy`. Phiếu chuyển kho: `ban_nhap`, `cho_duyet`, `dang_chuyen`, `da_nhan`, `da_huy`.
- `phieu_kiem_ke.loai`: `kiem_ke` hoặc `ton_dau_ky` (mặc định, do nhập tồn đầu kỳ ghi). `chi_tiet_phieu_kiem_ke.so_luong_dem` trống là chưa đếm, khác 0. Chênh lệch = `so_luong_dem` − `so_luong_he_thong_luc_dem`; khi duyệt cộng phần này vào tồn, không ghi đè bằng số đếm. `bien_dong_cuoi_id` là mốc sổ kho lúc đếm: có nhập vào sổ sau mốc thì phải đếm lại. `phieu_kiem_ke.nguoi_dem` (JSON) là id mọi người từng ghi số đếm, chỉ thêm; những người này không tự duyệt.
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
- Xóa tài khoản trang web chỉ làm mất liên kết; khách và lịch sử mua còn nguyên. Đơn trực tuyến khách tự đặt được để trống `nguoi_tao_id` ngay trước khi xóa (`User::booted`); đơn nhân viên lập tại quầy vẫn chặn xóa.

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
        string ly_do_giam_gia "bắt buộc khi giảm vượt ngưỡng"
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
- **Tọa độ giao:** `don_hang.vi_do_giao`, `kinh_do_giao` là tọa độ trung tâm **phường khách chọn** khi đặt trên trang web, không phải địa chỉ nhà. Chỉ dùng để xếp cửa hàng gần khách; không dùng để chỉ đường giao hàng. Đơn quầy và đơn cũ để trống.
- **Bảo hành:** `bao_hanh_den` = ngày hoàn thành (đơn trực tuyến là ngày giao xong) + `san_pham.so_thang_bao_hanh`. Đơn có hàng bảo hành phải gắn khách (kiểm tra ở nghiệp vụ, cột vẫn cho phép trống).
- **Số sê-ri hoặc IMEI:** ghi lúc bán, mỗi dòng một máy (số lượng 1). Cho phép trùng vì máy trả lại rồi bán lại xuất hiện ở hai dòng.
- **Thuế suất:** mã chuỗi `0`, `5`, `8`, `10`, `KCT`, `KKKNT`. Giá bán đã gồm thuế; tiền trước thuế tính lúc xuất hóa đơn.
- **Thanh toán:** hình thức `tien_mat`, `chuyen_khoan` (kể cả QR), `the_ngan_hang`, `vi_dien_tu`, `thu_ho`; trạng thái `cho_thanh_toan`, `da_thanh_toan`, `that_bai`. `ma_giao_dich` không trùng để ngân hàng báo lặp lại không ghi tiền hai lần. Bảng `tien_ve` (QUAY-16) giữ mọi khoản chuyển khoản đã về, cũng không trùng mã giao dịch; `don_hang_id` trống và chưa xử lý là tiền chưa khớp. Khoản gõ tay (`nguon = bam_tay`) đã gắn đơn được kế toán đối chiếu sao kê: `doi_chieu` (`khop`, `khong_thay`, trống là chưa), `doi_chieu_luc`, `nguoi_doi_chieu_id`, `ghi_chu_doi_chieu`. Tiền thu hộ tính vào ca của người giao.
- **Điểm:** số điểm hiện có = tổng `lich_su_diem.so_diem`; mỗi đơn mỗi lý do chỉ một dòng (ràng buộc không trùng `don_hang_id`, `ly_do`), `nguoi_tao_id` trống là hệ thống tự cộng; hạng thành viên tính từ đơn trong 12 tháng. Không lưu số dư.
- **Ca làm:** theo từng thu ngân; một người một ca đang mở, bảng không có ràng buộc nên `CaLamViec::mo()` khóa dòng người dùng để giữ; chênh lệch két = `tien_mat_dem_duoc` − `tien_mat_du_kien`, không lưu riêng.
- **Duyệt giảm giá** (28/12/2026): `yeu_cau_giam_gia` giữ yêu cầu chờ duyệt ở quầy (`cho_duyet`, `da_duyet`, `tu_choi`, `da_dung`, `da_huy`); đơn đã bán ghi người duyệt ở `yeu_cau_giam_gia.nguoi_duyet_id` (nối bằng `don_hang_id`).
- Mã trạng thái đơn: `cho_xac_nhan`, `dang_giao`, `hoan_thanh`, `giao_that_bai`, `da_huy`. Đơn trực tuyến: trừ tồn khi sang `dang_giao`, cộng lại khi `giao_that_bai`; `ly_do_huy` giữ cả lý do hủy và lý do giao không thành.
- **Thông báo trong trang quản trị** nằm ở bảng `notifications` có sẵn của Laravel.

### 4.6 Nội dung trang web (tệp `2026_12_22_130000_tao_bang_noi_dung_trang_web`)

Quản lý theo cách WordPress (nháp, chờ duyệt, đăng, hẹn giờ, thùng rác, chuyên mục, kho ảnh, bình luận có duyệt) nhưng mỗi loại nội dung là một bảng có cột rõ ràng. Một trang web chung cho cả doanh nghiệp, nên các bảng này không có `don_vi_id`.

```mermaid
erDiagram
    album_anh |o--o{ anh : "album_anh_id (trống khi xóa album)"
    anh ||--o{ san_pham_anh : "anh_id"
    san_pham ||--o{ san_pham_anh : "san_pham_id"
    anh |o--o{ san_pham : "anh_dai_dien_id"
    anh |o--o{ bien_the : "anh_id"
    anh |o--o{ bai_viet : "anh_dai_dien_id"
    users ||--o{ bai_viet : "nguoi_viet_id"
    chuyen_muc ||--o{ chuyen_muc : "chuyen_muc_cha_id"
    bai_viet ||--o{ bai_viet_chuyen_muc : "bai_viet_id"
    chuyen_muc ||--o{ bai_viet_chuyen_muc : "chuyen_muc_id"
    bai_viet ||--o{ binh_luan : "bai_viet_id"
    san_pham ||--o{ danh_gia : "san_pham_id"
    users |o--o{ binh_luan : "tai_khoan_id"
    users |o--o{ danh_gia : "tai_khoan_id"

    anh {
        string van_ban_thay_the "chữ mô tả ảnh"
    }
    san_pham_anh {
        smallint thu_tu "thứ tự trong bộ ảnh"
    }
    bai_viet {
        string loai "bai_viet, trang"
        string duong_dan "không trùng, kể cả trong thùng rác"
        longtext noi_dung
        string trang_thai "ban_nhap, cho_duyet, da_dang"
        timestamp dang_luc
        timestamp deleted_at "thùng rác"
    }
    chuyen_muc {
        string duong_dan "không trùng"
    }
    binh_luan {
        string ho_ten
        string email "khách vãng lai"
        string trang_thai "cho_duyet, da_duyet, thu_rac"
        text tra_loi "cửa hàng trả lời"
    }
    danh_gia {
        tinyint so_sao "1-5, kiểm tra ở nghiệp vụ"
        string trang_thai "cho_duyet, da_duyet, thu_rac"
        text tra_loi "cửa hàng trả lời"
    }
```

- **Đang hiện trên trang web:** `trang_thai = 'da_dang'` và `dang_luc <= hiện tại`; bài viết thêm điều kiện `deleted_at` trống, sản phẩm thêm `dang_hoat_dong`. Hẹn giờ là `da_dang` với `dang_luc` ở tương lai, không cần tác vụ định kỳ.
- **Kho ảnh:** mỗi dòng `anh` có đúng một tệp trong bảng `media` (bộ sưu tập `tep`), thư viện tạo ảnh thu nhỏ qua hàng đợi. Một ảnh dùng được cho nhiều sản phẩm, biến thể, bài viết. Ảnh đang là ảnh đại diện, ảnh biến thể hoặc nằm trong bộ ảnh thì **không xóa được**; ảnh chèn trong `bai_viet.noi_dung` chỉ là đường dẫn, không có khóa ngoại; `Anh::dangDung()` dò theo tên tệp (kể cả bài trong thùng rác) để không cho xóa.
- **Album** chỉ để sắp xếp trong trang quản trị; mỗi ảnh tối đa một album.
- **Trang tĩnh** (`loai = 'trang'`) không có chuyên mục và không nhận bình luận: kiểm tra ở nghiệp vụ.
- **Bình luận, đánh giá:** chỉ dòng `da_duyet` hiện trên trang web; điểm đánh giá trung bình tính lúc đọc từ các dòng `da_duyet`. `email` của khách vãng lai không hiện trên trang web.
- **Thùng rác** chỉ có ở bài viết. Sản phẩm vẫn "ngừng bán thì tắt, không xóa".
- SEO của sản phẩm, nhóm hàng, bài viết, chuyên mục dùng bảng `seo` có sẵn; lịch sử sửa dùng `activity_log`.

### 4.7 Địa chỉ bài viết

Tệp `2026_12_24_230000_tao_bang_duong_dan_bai_viet` tạo `duong_dan_bai_viet`: khóa chính `id`, khóa ngoại có chỉ mục `bai_viet_id` tới `bai_viet.id` (xóa hẳn thì xóa theo), `duong_dan` dài 255 không trùng toàn bảng và hai mốc thời gian Laravel. Bảng giữ cả địa chỉ hiện hành lẫn địa chỉ đã dùng, kể cả bài trong thùng rác và trang tĩnh. Địa chỉ đích được lấy từ mã bài, không nối các chuyển hướng thành chuỗi.

Tệp bổ sung địa chỉ hiện hành cho mọi bài cũ theo lô 500 dòng, không đổi nội dung bài. Việc lưu bài, chuyên mục, SEO và đăng ký địa chỉ dùng một giao dịch trong `LuuBaiViet`; ràng buộc không trùng quyết định khi hai yêu cầu cùng giữ địa chỉ. SEO dùng quan hệ đa hình `bai_viet` trong bảng `seo` của thư viện, chỉ có dòng khi đã nhập tiêu đề hoặc mô tả riêng. Xóa mềm giữ nguyên SEO và địa chỉ.

Khi nâng cấp tạm dừng ghi bài trong lúc chạy tệp và bổ sung dữ liệu. Quay lui mã có thể giữ bảng để không mất lịch sử; quay lui tệp sẽ xóa lịch sử nên phải sao lưu trước. Địa chỉ bị đổi trước lần nâng cấp này không thể phục dựng. Chi tiết vận hành ở [Soạn bài viết và SEO](bai-viet.md).

### 4.8 Chấm công

`cham_cong`: mỗi dòng một lượt làm của `nhan_vien_id` tại `don_vi_id`, `vao_luc`, `ra_luc` (trống = chưa tan), `ip_vao`, `ip_ra`. Mỗi người chỉ một lượt chưa tan: MariaDB không có chỉ mục có điều kiện nên `App\Modules\Nen\Actions\ChamCong` khóa dòng `users` trước khi ghi. Người đã có lượt chấm thì không xóa được tài khoản. Lần sửa giờ ghi ở `activity_log`, sự kiện `sua_gio`.

### 4.9 Chỉ tiêu tháng

Tệp `2026_12_25_130000_tao_bang_chi_tieu_thang` tạo `chi_tieu_thang`: `thang` (ngày đầu tháng, giờ Việt Nam), `don_vi_id` tới `org_units`, `nhan_vien_id` tới `users` (trống = chỉ tiêu của cả cửa hàng; có giá trị = phần chia riêng cho nhân viên đó tại cửa hàng này). Không trùng theo ba cột `thang`, `don_vi_id`, `nhan_vien_id`; vì MariaDB không chặn hai dòng `nhan_vien_id` trống trùng nhau trong chỉ mục không trùng, bảng thêm cột ảo `nhan_vien_id_khoa` (`coalesce(nhan_vien_id, 0)`) và đặt chỉ mục không trùng trên ba cột `thang`, `don_vi_id`, `nhan_vien_id_khoa`. Đặt và chia chỉ tiêu, cùng cách tính % đạt, nằm trong `BaoCaoBanHang` (BC-02).

Tệp `2026_12_27_100000_tao_bang_hoa_hong` tạo `hoa_hong` (BC-08): một dòng cho mỗi dòng đơn và mỗi `loai` (`ban`, `tra_hang`, `huy_don`), gồm `don_hang_id`, `chi_tiet_don_hang_id`, `nguoi_ban_id`, `don_vi_id`, `kieu`, `muc` (chép lúc tính), `so_luong`, `co_so` (tiền thực thu của dòng), `so_tien` (hoa hồng), `ghi_nhan_luc` (quyết định tháng). `co_so` và `so_tien` âm ở trả hàng và hủy. Không trùng theo `chi_tiet_don_hang_id`, `loai`. Chỉ đơn tại quầy có người bán; ghi bởi `TinhHoaHong`, tính bù bằng `hoa-hong:tinh-bu`.

### 4.10 Giám sát truy cập (tệp `2026_12_27_100000_tao_bang_giam_sat_truy_cap`)

- `luot_truy_cap`: một dòng cho mỗi yêu cầu tới Laravel (thời điểm, IP, phương thức, mẫu đường dẫn, mã phản hồi, thời gian ms, có bị chặn). Không lưu đường dẫn thật, tham số, dữ liệu biểu mẫu hay người dùng. Giữ 7 ngày.
- `lenh_chan_ip`: lệnh chặn IP có hạn. `ip_dang_chan` không trùng, chứa IP khi lệnh chưa đóng, nên mỗi IP chỉ một lệnh đang mở. Giữ 90 ngày kể từ khi kết thúc.
- Lịch mỗi giờ chạy `model:prune` cho hai bảng.

### 4.11 Bảo hành (tệp `2026_12_29_090000_tao_bang_phieu_bao_hanh`)

- `phieu_bao_hanh`: một dòng cho mỗi lần giữ máy của khách, trỏ dòng đơn gốc (`chi_tiet_don_hang_id`), khách và **cửa hàng tiếp nhận** (`don_vi_id`, có thể khác cửa hàng bán). Mã hiển thị `BH000123` lấy từ `id`.
- Trạng thái chỉ đi tới: `tiep_nhan`, `dang_xu_ly`, `cho_tra`, `da_tra`. Mỗi dòng đơn chỉ có một phiếu chưa `da_tra`; `XuLyBaoHanh` và `TraHang` khóa đơn gốc rồi dòng đơn theo cùng thứ tự để giữ quy tắc này.
- `ten_hang`, `so_seri`, `bao_hanh_den` chép lúc nhận. Phiếu không xóa được, không đổi tồn kho, thanh toán hay doanh thu. Lịch sử ở `activity_log`, tên nhật ký `bao_hanh`.

### 4.13 Quà năm mới (tệp `2026_12_31_100000_tao_bang_qua_nam_moi`)

`qua_nam_moi`: `nam`, `tai_khoan_id` (`users`, để trống khi tài khoản bị xóa), `so_hop` (1 đến 3), `bien_the_id` (xóa theo), `don_hang_id` (trống cho tới khi đặt hàng), `tien_giam`. Không trùng `(nam, tai_khoan_id, so_hop)` và `(nam, tai_khoan_id, bien_the_id)`. Món quà là "đã dùng" khi `don_hang_id` trỏ tới đơn không thuộc `da_huy`, `giao_that_bai`, `het_han`.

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
