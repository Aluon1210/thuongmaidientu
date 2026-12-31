# Hợp đồng giữa phần máy chủ và giao diện

**Ai ghi (từ 25/12/2026):** mỗi con làm trọn module của mình, nên chỉ ghi hợp đồng khi module khác cần gọi vào. Người giữ hàm ghi trước, người gọi làm sau. Ai giữ module nào xem [phan-cong-the.md](phan-cong-the.md). Các mục cũ bên dưới còn ghi con làm lúc đó.

Phần lớn giao diện (Filament, Livewire) gọi thẳng lớp PHP, không qua đường dẫn. Vì vậy hợp đồng thường là **một hàm**: tham số, kết quả, lỗi, quyền. Chỉ ghi đường dẫn khi có nơi bên ngoài gọi vào, ví dụ ngân hàng báo tiền về.

## 1. Quy ước chung

Rút từ mã đang có, thẻ mới làm theo:

- **Kiểm ở máy chủ.** Hàm nghiệp vụ tự kiểm quyền, phạm vi đơn vị và trạng thái. Giao diện ẩn nút chỉ để dễ dùng, không thay cho phép kiểm.
- **Sai dữ liệu hoặc sai trạng thái:** ném `ValidationException`, khóa là tên ô trên biểu mẫu, nội dung là câu tiếng Việt hiện thẳng cho người dùng.
- **Không có quyền hoặc ngoài phạm vi:** ném `AuthorizationException`.
- **Tiền:** số nguyên, đơn vị đồng.
- **Thời gian:** lưu theo giờ `UTC`, hiện và tính kỳ theo giờ Việt Nam.
- **Giá vốn, số CCCD, email khách:** không trả về cho màn hình không cần; nếu có trả về thì ghi rõ trong hợp đồng.
- **Đổi hợp đồng đã giao:** sửa ở đây trong cùng lần lưu phiên bản với mã, và ghi nơi gọi bị ảnh hưởng.

## 2. Mẫu

Chép mẫu này xuống phần 3. Dòng nào không áp dụng thì ghi "không có".

```markdown
### <MÃ THẺ> · <Tên>

**Trạng thái:** đang viết | đã giao, <ngày>

#### `<Lớp>::<hàm>(<tham số>): <kết quả>`

- **Dùng để:**
- **Quyền và phạm vi:**
- **Tham số:** tên, kiểu, bắt buộc hay không, giới hạn
- **Kết quả:** kiểu, từng trường
- **Lỗi:** khóa → câu báo, khi nào
- **Dữ liệu trống:** trả về gì
- **Ghi vào:** bảng nào, có nằm trong một giao dịch không
- **Bấm hai lần hoặc hai người cùng bấm:** kết quả
- **Nơi gọi:**
- **Kiểm thử:**
```

Đường dẫn gọi từ bên ngoài thì thêm: phương thức và địa chỉ, cách xác thực, dữ liệu gửi mẫu, mã trả về khi thành công và khi lỗi.

## 3. Hợp đồng theo thẻ

Xếp theo thứ tự thẻ trong [phan-cong-the.md](phan-cong-the.md).

### NM-06 · Một chỗ ghi kho dùng chung

**Trạng thái:** đã giao, 23/12/2026. Phần nội bộ của máy chủ: giao diện không gọi thẳng, chỉ lớp nghiệp vụ của chứng từ gọi.

#### `GhiKho::khoa(int $donVi, iterable $bienThe): Collection`

- **Dùng để:** khóa dòng tồn (theo thứ tự biến thể) và đọc số còn, giá vốn bình quân.
- **Kết quả:** khóa là `bien_the_id`, giá trị là dòng `ton_kho`. Biến thể chưa có dòng tồn thì không có trong kết quả.
- **Cách gọi:** trong giao dịch, ngay sau khi khóa chứng từ và **trước mọi lần đọc thường**. Đọc thường trước rồi mới khóa thì MariaDB báo lỗi 1020 khi nhiều người ghi cùng lúc.

#### `GhiKho::ghi(int $donVi, array $dong, string $loaiChungTu, int $chungTuId, User $nguoi): array`

- **Dùng để:** cộng hoặc trừ tồn của một đơn vị, tính giá vốn bình quân, ghi sổ kho.
- **Quyền và phạm vi:** không tự kiểm. Nơi gọi kiểm quyền, phạm vi đơn vị và trạng thái chứng từ.
- **Tham số:** `$dong` khóa là `bien_the_id`, mỗi dòng `so_luong` (khác 0; dương là nhập, âm là xuất) và `gia_von` (bắt buộc, không âm, khi nhập; bỏ qua khi xuất). Mỗi biến thể một dòng.
- **Kết quả:** `[bien_the_id => giá vốn đã ghi]`, đơn vị đồng. Xuất lấy giá vốn bình quân hiện tại.
- **Lỗi:** `ValidationException`, khóa `dong`: "Không đủ hàng trong kho." hoặc "Số lượng phải khác 0; hàng nhập phải có giá vốn không âm." Một dòng sai thì không dòng nào được ghi. `LogicException` nếu gọi ngoài giao dịch.
- **Dữ liệu trống:** `$dong` rỗng thì không ghi gì, trả `[]`.
- **Ghi vào:** `ton_kho` (tạo dòng nếu chưa có), `bien_dong_kho`; nằm trong giao dịch của nơi gọi. Nơi gọi dùng `DB::transaction(..., 5)`; nút Filament tắt `databaseTransaction(false)` để còn được thử lại.
- **Bấm hai lần hoặc hai người cùng bấm:** tồn đúng như khi làm lần lượt. Chống ghi lặp một chứng từ là việc của nơi gọi (khóa dòng chứng từ, kiểm trạng thái).
- **Nơi gọi:** `XuLyDonHang` (xác nhận giao, giao không thành), `NhapTonDauKy`.
- **Kiểm thử:** `GhiKhoTest`, `GhiKhoCungLucTest` (MariaDB).

### NM-11 · Gửi thư dùng chung

**Trạng thái:** đã giao, 27/12/2026. Phần nội bộ của máy chủ (`App\Modules\Nen\Support\GuiThu`). Mã xác minh số điện thoại (`MaXacMinhSo`) không dùng hàm này vì lỗi gửi phải hiện ra màn hình.

#### `GuiThu::toi(User|string|iterable $nguoiNhan, Notification&ShouldQueue $thu): int`

- **Dùng để:** gửi một thư cho một người, một địa chỉ hoặc danh sách trộn hai loại.
- **Quyền và phạm vi:** không kiểm; nơi gọi chịu trách nhiệm chọn đúng người nhận.
- **Tham số:** `$thu` phải `implements ShouldQueue`. Nếu trong danh sách có địa chỉ thư thì `toMail()` không được đòi tham số kiểu `User`. Số lần thử lại (`tries`, `backoff`) đặt trên lớp thư.
- **Kết quả:** số thư đã đưa vào hàng đợi. Gọi trong giao dịch thì là số thư **sẽ** gửi khi giao dịch xong.
- **Lỗi:** không ném. Hàng đợi hoặc máy chủ thư hỏng thì ghi nhật ký.
- **Dữ liệu trống:** bỏ qua người đã nghỉ (`is_active` = false), địa chỉ trống hoặc sai dạng; không còn ai thì trả 0.
- **Ghi vào:** bảng `jobs`, sau khi giao dịch xong; giao dịch quay lui thì không có thư.
- **Gửi trùng:** một địa chỉ (không phân biệt hoa thường) chỉ nhận một thư **trong một lần gọi**. Chống trùng giữa các lần gọi là việc của nơi gọi (đổi trạng thái có khóa, hoặc bảng `thu_da_gui`).
- **Nơi gọi:** `ThuTinhTrangDon::gui`, `GuiThuTriAn`; sau này WEB-12.
- **Kiểm thử:** `GuiThuTest`.

#### `GuiThu::choCuaHang(int $donVi, string $quyen, Notification&ShouldQueue $thu): int`

- **Dùng để:** gửi cho nhân viên đang làm ở đúng cửa hàng `$donVi` có quyền `$quyen` (ví dụ `XuLyDonHang::QUYEN`); không ai có quyền thì gửi chủ. Cách chọn người giống chuông `XuLyDonHang::baoCuaHang`.
- **Kết quả, lỗi, gửi trùng:** như `toi`.

### NM-07 · Quy tắc duyệt dùng chung

**Trạng thái:** đã giao, 23/12/2026. Phần nội bộ của máy chủ: giao diện không gọi thẳng. Quyền: `Duyet:ChungTu` (vai trò mẫu Quản lý).

#### `QuyTacDuyet::duocDuyet(User $nguoi, OrgUnit $donVi, ?int $nguoiLapId = null): bool`

- **Dùng để:** hỏi một người có được duyệt việc của đơn vị này không. Dùng cho cả ba việc ở `docs/nghiep-vu.md` mục 9.1, kể cả ẩn hiện nút.
- **Quyền và phạm vi:** đang làm việc, và có một phân công vừa có quyền `Duyet:ChungTu` vừa ở đơn vị bao trùm `$donVi`. Xét mọi phân công, không theo đơn vị đang chọn. Chủ doanh nghiệp luôn được.
- **Tham số:** `$nguoiLapId` truyền vào thì người lập không được tự duyệt, trừ chủ. Phiếu kho **phải** truyền.
- **Hiệu năng:** tối đa 4 truy vấn cho một người, không tăng theo số phân công. Đừng gọi lặp trên từng dòng của danh sách.

#### `QuyTacDuyet::kiem(User $nguoi, OrgUnit $donVi, ?int $nguoiLapId = null): void`

- **Lỗi:** `AuthorizationException`: "Bạn không được tự duyệt phiếu mình lập." (người duyệt là người lập) hoặc "Bạn không có quyền duyệt việc của đơn vị này."

#### `QuyTacDuyet::duyetPhieu(string $bang, int $id, User $nguoi, string $trangThaiSau, ?Closure $kemTheo = null, string $cotDonVi = 'don_vi_id'): void`

- **Dùng để:** duyệt một phiếu `phieu_nhap_hang`, `phieu_chuyen_kho` hoặc `phieu_kiem_ke` đang `cho_duyet`.
- **Tham số:** `$bang` và `$cotDonVi` là tên cố định trong mã, không lấy từ yêu cầu gửi lên. `$trangThaiSau` là trạng thái sau khi duyệt (`hoan_thanh`, `dang_chuyen`…). Phiếu chuyển kho phải chọn `tu_don_vi_id` hoặc `den_don_vi_id`.
- **Việc kèm theo:** `$kemTheo` nhận dòng phiếu đã khóa, chạy trong cùng giao dịch. Ghi kho thì gọi `GhiKho` trước mọi lần đọc thường. Giao dịch có thể chạy lại khi vướng khóa, nên không gửi thư hay thông báo bên trong.
- **Ghi vào:** `trang_thai`, `nguoi_duyet_id`, `duyet_luc`, `updated_at`. Cột khác (ví dụ `hoan_thanh_luc`) do `$kemTheo` ghi.
- **Lỗi:** `AuthorizationException` như trên; `ValidationException`, khóa `phieu`: "Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu." (không tồn tại, không còn chờ duyệt, hoặc đơn vị, người lập đã đổi). Lỗi từ `$kemTheo` thì phiếu vẫn chờ duyệt.
- **Bấm hai lần hoặc hai người cùng bấm:** chỉ một lần duyệt có hiệu lực, `$kemTheo` chạy một lần.
- **Nút Filament:** tắt `databaseTransaction(false)` để giao dịch còn được thử lại.
- **Nơi gọi:** `NhapHang::duyet`, `tuChoi` (KHO-03); KHO-06, KHO-11 sẽ gọi.
- **Kiểm thử:** `QuyTacDuyetTest`, `GhiKhoCungLucTest` (MariaDB).

### KHO-08 · Xem sổ kho và đối soát

**Trạng thái:** đã giao đủ, 24/12/2026. Màn hình ở `/admin/so-kho` (`SoKhoResource`). KHO-06, KHO-11 khi có màn hình chứng từ thì thêm loại đó vào `SoKhoResource::duongDanChungTu` và thêm quan hệ ở `BienDongKho`.

**Quyền:** `ViewAny:BienDongKho` (xem danh sách, đối soát), `View:BienDongKho` (xem từng dòng). Vai trò mẫu: Thủ kho, Kế toán, Quản lý (KHO-05); chủ luôn được.

#### `BienDongKho` (bảng `bien_dong_kho`, chỉ đọc)

- **Cột:** `don_vi_id`, `bien_the_id`, `so_luong` (dương nhập, âm xuất), `gia_von`, `ton_sau`, `loai_chung_tu`, `chung_tu_id`, `nguoi_thuc_hien_id` (có thể trống), `created_at` (UTC).
- **Quan hệ:** `donVi`, `bienThe`, `nguoiThucHien`. Nạp sẵn bằng `with` để không N+1.
- **Phạm vi:** danh sách **phải** gọi `BienDongKho::query()->trongPhamVi($user)`. `BienDongKhoPolicy` chỉ kiểm quyền và phạm vi khi mở từng dòng.
- **Chứng từ gốc:** `loai_chung_tu` là `don_hang`, `phieu_kiem_ke`, `phieu_nhap_hang` hoặc `phieu_chuyen_kho`; `chung_tu_id` là id trong bảng đó. Loại chưa có màn hình thì chỉ hiện chữ. Mở chứng từ vẫn phải qua quy tắc phân quyền của chứng từ đó.
- **Lọc theo ngày:** ngày người dùng chọn là giờ Việt Nam, đổi sang UTC trước khi so với `created_at`. Chỉ mục có sẵn: (`don_vi_id`, `bien_the_id`, `created_at`); danh sách phải phân trang.

#### `DoiSoatKho::lech(User $nguoi): Builder`

- **Dùng để:** lấy các cặp đơn vị, biến thể có tồn khác tổng sổ kho, trong phạm vi đơn vị đang làm việc của `$nguoi`. Truyền người đang đăng nhập.
- **Kết quả:** `Builder<TonKho>`; mỗi dòng có `id`, `don_vi_id`, `bien_the_id`, `so_luong` (tồn), `tong_so_kho`. Dùng được `with(['donVi', 'bienThe.sanPham'])`, `where('don_vi_id', …)`, `paginate()`. `id` là số thứ tự để bảng phân biệt dòng, không lưu lại hay đưa lên đường dẫn.
- **Dữ liệu trống:** không lệch thì rỗng; khi đó không hiện cảnh báo.
- **Lỗi:** `AuthorizationException`: "Bạn không có quyền xem sổ kho."
- **Hiệu năng:** một truy vấn nhưng cộng toàn bộ sổ kho trong phạm vi. Gọi một lần khi mở trang, đừng gọi trên từng dòng.
- **Kiểm thử:** `DoiSoatKhoTest`.

### KHO-02 · Phiếu nhập hàng

**Trạng thái:** phần máy chủ đã giao, 23/12/2026. Con 1 làm biểu mẫu (mục 1 phần giao diện, mục 3).

**Quyền:** `ViewAny:`, `View:`, `Create:`, `Update:PhieuNhapHang`. Vai trò mẫu (KHO-05): Thủ kho và Quản lý đủ bốn quyền, Kế toán chỉ xem; chủ luôn được. Không xóa phiếu.

#### `PhieuNhapHang` (chỉ đọc từ giao diện)

- **Cột:** `don_vi_id`, `nha_cung_cap_id`, `trang_thai` (`TRANG_THAI` cho nhãn), `tong_tien` (gồm thuế), `tien_thue`, `ghi_chu`, `nguoi_tao_id`, `nguoi_sua_id`, `nguoi_duyet_id`, `duyet_luc`, `ly_do_tu_choi`, `hoan_thanh_luc`. Tiền hàng chưa thuế = `tong_tien - tien_thue`.
- **Dòng (`chiTiet`):** `bien_the_id`, `so_luong`, `gia_nhap` (**chưa thuế**), `thue_suat`.
- **Phạm vi:** danh sách **phải** gọi `trongPhamVi($user)`; nạp `with(['donVi', 'nhaCungCap', 'nguoiTao'])`; phân trang. Mở từng phiếu qua `PhieuNhapHangPolicy`.
- **Không ghi thẳng:** không có `fillable`. Trang tạo và sửa của Filament phải ghi đè `handleRecordCreation`, `handleRecordUpdate` để gọi `NhapHang::luu`; ô lặp dòng hàng **không** dùng `->relationship()`, tự nạp dữ liệu từ `chiTiet` khi sửa.

#### `NhapHang::luu(User $nguoi, array $duLieu, ?int $id = null): PhieuNhapHang`

- **Dùng để:** tạo bản nháp (`$id` trống) hoặc thay toàn bộ bản nháp.
- **Tham số:** `don_vi_id` (cửa hàng hoặc kho đang hoạt động, trong phạm vi), `nha_cung_cap_id` (đang hợp tác), `ghi_chu` (tối đa 255), `dong` (1–500 dòng): `bien_the_id` (đang bán, mỗi mặt hàng một dòng), `so_luong` (1–1.000.000), `gia_nhap` (0–1.000.000.000, chưa thuế), `thue_suat` (mã trong `SanPham::THUE_SUAT`; bỏ trống thì lấy của sản phẩm).
- **Máy chủ tự tính:** `tien_thue` (làm tròn theo từng nhóm thuế suất; `KCT`, `KKKNT` là 0) và `tong_tien`. Mọi giá trị tiền, trạng thái gửi lên bị bỏ qua.
- **Bấm hai lần:** tạo mới hai lần thì thành hai bản nháp (không đổi tồn); giao diện khóa nút khi đang gửi.

#### `NhapHang::hoanThanh(User $nguoi, int $id): PhieuNhapHang`

- **Dùng để:** nút Hoàn thành. Tổng tiền vượt hạn mức thì chỉ chuyển sang chờ duyệt (xem KHO-03), giao diện báo theo `trang_thai` trả về. Không vượt thì nhận hàng vào kho: tăng tồn, ghi sổ kho (`loai_chung_tu = phieu_nhap_hang`), tính giá vốn bình quân theo giá chưa thuế. Một giao dịch.
- **Bấm hai lần hoặc hai người cùng bấm:** chỉ một lần có hiệu lực.
- **Nút Filament:** tắt `databaseTransaction(false)` để giao dịch còn được thử lại.

#### `NhapHang::tienThue(array $nhom): int`

- **Dùng để:** làm tròn thuế theo từng nhóm thuế suất (`thuế suất => tiền hàng chưa thuế`). `luu` và số xem trước trên màn hình dùng chung. Không kiểm quyền, không ghi gì.

#### Lỗi của cả hai hàm

- `AuthorizationException`: không có quyền, hoặc đơn vị ngoài phạm vi.
- `ValidationException`, khóa theo ô (`don_vi_id`, `nha_cung_cap_id`, `dong`, `dong.<khóa dòng>.<ô>`); khóa `phieu`: "Phiếu đã được xử lý hoặc đã đổi. Xem lại phiếu."
- **Kiểm thử:** `NhapHangTest`, `GhiKhoCungLucTest` (MariaDB).

### KHO-03 · Duyệt phiếu vượt hạn mức

**Trạng thái:** phần máy chủ và nút Duyệt, Từ chối trên trang xem phiếu đã giao, 23/12/2026.

- **Hạn mức:** `purchase_approval_amount` trong Cài đặt (mặc định 20.000.000đ), so với `tong_tien` **gồm thuế**. Bằng hạn mức thì không cần duyệt, vượt 1đ thì cần.
- **Phiếu `cho_duyet`:** chưa đổi tồn, không sửa và không gửi lại được. Người lập không tự rút.
- **Quyền:** `Duyet:ChungTu` có phạm vi bao trùm đơn vị của phiếu (NM-07), không xét đơn vị đang chọn. Người lập và người sửa cuối không tự duyệt, tự từ chối; chủ thì được. Vai trò Quản lý chưa có `View:PhieuNhapHang` (KHO-05) nên chưa mở được phiếu trên giao diện.

#### `NhapHang::duocDuyet(User $nguoi, PhieuNhapHang $phieu): bool`

- **Dùng để:** ẩn hiện hai nút: phiếu đang chờ và người này được duyệt. Chỉ gọi trên trang một phiếu, không gọi từng dòng danh sách.

#### `NhapHang::duyet(User $nguoi, int $id): PhieuNhapHang`

- **Dùng để:** duyệt và nhận hàng vào kho trong một giao dịch; ghi `nguoi_duyet_id`, `duyet_luc`, `hoan_thanh_luc`.

#### `NhapHang::tuChoi(User $nguoi, int $id, string $lyDo): PhieuNhapHang`

- **Dùng để:** đưa phiếu về `ban_nhap`, lưu `ly_do_tu_choi` (bắt buộc, tối đa 255); `nguoi_duyet_id`, `duyet_luc` là người và giờ từ chối. Gửi lại thì ba giá trị này bị xóa.

#### Chung cho `duyet` và `tuChoi`

- **Lỗi:** `AuthorizationException` (không có quyền, khác phạm vi, tự duyệt); `ValidationException`, khóa `ly_do`, `don_vi_id` (đơn vị đã ngừng hoạt động, chỉ khi duyệt) hoặc `phieu` (không còn chờ duyệt).
- **Bấm hai lần hoặc hai người cùng bấm:** chỉ một việc có hiệu lực.
- **Nút Filament:** tắt `databaseTransaction(false)`.
- **Kiểm thử:** `NhapHangTest`, `GhiKhoCungLucTest` (MariaDB).

### KHO-04 · Công nợ và phiếu chi

**Trạng thái:** phần máy chủ, màn hình ghi phiếu chi và trang công nợ đã giao, 24/12/2026.

**Quyền:** `ViewAny:`, `View:`, `Create:PhieuChiNhaCungCap`, **và** đang làm ở đơn vị gốc; chủ luôn được. Vai trò mẫu: Kế toán, Quản lý (KHO-05); phiếu chi và công nợ chỉ mở khi đang làm ở đơn vị gốc. Công nợ và lịch sử chi là số liệu toàn công ty: **chỉ hiện khi `can('viewAny', PhieuChiNhaCungCap::class)`**, kể cả cột trên danh sách nhà cung cấp.

#### Công nợ và lịch sử

- **Công nợ:** `NhaCungCap::query()->kemCongNo()` thêm cột `con_no` (không tăng truy vấn theo số dòng; sắp xếp bằng `orderBy('con_no')`, không ghép tên bảng). Bằng tổng `tong_tien` phiếu nhập `hoan_thanh` trừ tổng phiếu chi; không lưu số dư.
- **Lịch sử:** `$ncc->phieuNhap()->where('trang_thai', 'hoan_thanh')` và `$ncc->phieuChi()`; phân trang cả hai, nạp `nguoiTao`, `donVi` khi hiện.
- **Phiếu chi (`PhieuChiNhaCungCap`):** `so_tien`, `hinh_thuc` (`HINH_THUC` cho nhãn), `chi_luc` (UTC, hiện theo giờ Việt Nam), `ghi_chu`, `nguoi_tao_id`. Không có `fillable`, không sửa được.
- **Xóa:** chỉ chủ (`can('delete', $phieu)`), dùng để bỏ phiếu ghi nhầm; có ghi `activity_log`.

#### `ChiNhaCungCap::ghi(User $nguoi, array $duLieu): PhieuChiNhaCungCap`

- **Dùng để:** ghi một lần trả tiền. Không đụng két hay ca làm (QĐ-05): màn hình ghi rõ "không lấy tiền từ két".
- **Tham số:** `nha_cung_cap_id` (kể cả đã ngừng hợp tác), `so_tien` (số nguyên từ 1, không quá số còn nợ), `hinh_thuc` (`tien_mat`, `chuyen_khoan`), `ngay_chi` (`Y-m-d` theo giờ Việt Nam, không ở tương lai; `DatePicker` mặc định đúng dạng này), `ghi_chu` (tối đa 255).
- **Lỗi:** `AuthorizationException`; `ValidationException`, khóa theo ô. Chi quá nợ và gửi lặp báo ở `so_tien`.
- **Bấm hai lần:** cùng người, nhà cung cấp, số tiền trong 10 giây thì lần sau bị từ chối.
- **Nút Filament:** ghi đè cách tạo để gọi hàm này; tắt `databaseTransaction(false)`.
- **Kiểm thử:** `CongNoTest`, `GhiKhoCungLucTest` (MariaDB).

### KHO-09 · Cửa hàng chọn sản phẩm

**Trạng thái:** đã giao đủ, 24/12/2026. Trang cho quản lý ở `/admin/chon-hang` (`App\Filament\Pages\ChonHang`).

**Quyền:** `ChonHang:SanPham` (vai trò mẫu Quản lý; chủ luôn được). Trang của CON 1 dùng `canAccess()` = `can('chonHang', SanPham::class)`, không cấp thêm quyền trang.

#### Dữ liệu để vẽ trang

- **Cửa hàng được chọn:** `OrgUnit::queryVisibleTo($user)->where('type', OrgUnitType::Store)->where('is_active', true)`.
- **Danh mục:** `ChonSanPham::chonDuoc()` là `Builder<BienThe>` gồm biến thể đang bán của sản phẩm còn kinh doanh; nạp `with('sanPham')`, phân trang, tìm theo tên sản phẩm và mã hàng.
- **Đã có ở cửa hàng:** `TonKho::query()->where('don_vi_id', $donVi)->pluck('bien_the_id')` (hoặc truy vấn con). Hiện là "Đã chọn", không cho bỏ.
- **Không tạo, sửa sản phẩm** trên trang này.

#### `ChonSanPham::handle(User $nguoi, int $donVi, array $bienThe): int`

- **Dùng để:** đưa biến thể vào cửa hàng: tạo dòng `ton_kho` số lượng 0.
- **Quyền và phạm vi:** quyền trên, và cửa hàng nằm trong phạm vi đơn vị đang làm việc của `$nguoi`.
- **Tham số:** `$donVi` là id cửa hàng đang hoạt động; `$bienThe` là danh sách id biến thể, 1–500, không trùng.
- **Kết quả:** số dòng tồn mới tạo (biến thể đã có thì bỏ qua, giữ nguyên số lượng và giá vốn).
- **Lỗi:** `AuthorizationException` (không có quyền, ngoài phạm vi); `ValidationException`, khóa `don_vi_id` ("Chỉ làm được với cửa hàng đang hoạt động.") hoặc `bien_the` (danh sách trống, quá 500, có mặt hàng không còn bán). Một mặt hàng sai thì không dòng nào được tạo.
- **Dữ liệu trống:** `$bienThe` rỗng thì báo lỗi ở `bien_the`.
- **Ghi vào:** `ton_kho`, một giao dịch. Không ghi sổ kho.
- **Bấm hai lần hoặc hai người cùng bấm:** mỗi cặp vẫn một dòng; lần sau trả 0.
- **Nơi gọi:** trang chọn sản phẩm (CON 1).
- **Kiểm thử:** `ChonSanPhamTest`.

#### Đổi ở `NhapTonDauKy::handle`

Từ chối khi cặp đơn vị, biến thể đã có dòng **sổ kho** (trước đây: đã có dòng tồn). Khóa `dong`: "Có biến thể đã có nhập xuất ở đơn vị này, không nhập tồn đầu kỳ được nữa."

### BC-11 · Bảng tổng quan theo vai trò

**Trạng thái:** đã xong cả máy chủ và giao diện, 24/12/2026. Bố cục: `design.md` của hồ sơ `bc-11-bo-cuc-theo-vai-tro`. `BangTongQuan::viecTruoc(User $nguoi): bool` đúng khi người xem cần thấy việc trước, tiền sau.

#### `BangTongQuan::khoi(User $nguoi): array`

- **Dùng để:** biết người đang đăng nhập được xem khối nào. Cách chọn theo quyền: xem `design.md` của hồ sơ `bc-11-so-lieu-theo-vai-tro`.
- **Kết quả:** danh sách mã khối. `BangTongQuan::co(User $nguoi, string $khoi): bool` hỏi một khối.
- **Dữ liệu trống:** không có quyền nào thì `[]`.
- **Kiểm thử:** `TongQuanTest`.

| Mã khối | Hiện ở | Chủ | Quản lý | Kế toán | Thu ngân | Thủ kho |
|---|---|---|---|---|---|---|
| `doanh_thu` (doanh thu, lãi gộp) | `SoLieuTongQuan` | có | có | có | | |
| `don_ban` (số đơn bán) | `SoLieuTongQuan` | có | có | có | | |
| `don_cho` (chờ xác nhận, đang giao) | `SoLieuTongQuan` | có | có | có | có | |
| `cho_duyet` (theo `QuyTacDuyet::QUYEN`, không theo bộ lọc của trang) | `SoLieuTongQuan` | có | có | | | |
| `gia_tri_ton` | `SoLieuTongQuan` | có | có | có | | |
| `theo_chuoi` | `DoanhThuTheoChuoi` | có | | có | | |
| `ban_chay` | `HangBanChay` | có | có | có | | |
| `hang_sap_het` | `HangSapHet` | có | có | có | | có |

#### Điều CON 1 cần giữ

- Mỗi thành phần đã tự chặn ở `canView()`; `SoLieuTongQuan` chỉ trả ô của khối được xem. Đổi bố cục, thứ tự, độ rộng thoải mái, **không** tạo ô số mới ngoài `BangTongQuan`.
- Tách thành nhiều thành phần thì mỗi thành phần phải có `canView()` theo `BangTongQuan::co` và thêm vào `filament-shield.widgets.exclude`.
- Bộ lọc kỳ, đơn vị vẫn chỉ hiện với `View:TongQuan`; thu ngân và thủ kho xem số tại nơi đang làm.

### KHO-11 · Phiếu kiểm kê

**Trạng thái:** đã xong cả máy chủ và giao diện, 24/12/2026. Màn hình: `design.md` của hồ sơ `kho-11-man-hinh-dem`. Bốn quyền nay khai bằng tài nguyên `PhieuKiemKeResource`.

**Quyền:** `ViewAny:`, `View:`, `Create:`, `Update:PhieuKiemKe` (Thủ kho, Quản lý đủ; Kế toán chỉ xem). Duyệt, từ chối: `Duyet:ChungTu` (NM-07).

#### `PhieuKiemKe` (chỉ đọc từ giao diện)

- **Cột:** `don_vi_id`, `loai` (`LOAI` cho nhãn: `kiem_ke`, `ton_dau_ky`), `trang_thai` (`TRANG_THAI`), `ghi_chu`, `nguoi_tao_id`, `nguoi_sua_id`, `nguoi_duyet_id`, `duyet_luc`, `ly_do_tu_choi`, `hoan_thanh_luc`.
- **Dòng (`chiTiet`, nạp `bienThe.sanPham`):** `bien_the_id`, `so_luong_he_thong` (lúc bắt đầu), `so_luong_dem` (trống = chưa đếm), `so_luong_he_thong_luc_dem`; `chenhLech()` trả `null` khi chưa đếm.
- **Danh sách lệch (mục 3):** `$phieu->chiTiet()->lech()`; chưa đếm: `whereNull('so_luong_dem')`.
- **Phạm vi:** danh sách gọi `trongPhamVi($user)`; mở từng phiếu qua `PhieuKiemKePolicy`. Phiếu `ton_dau_ky` chỉ để xem.

#### `KiemKe` (mọi hàm trả `PhieuKiemKe`)

| Hàm | Làm gì | Trạng thái |
|---|---|---|
| `batDau(User $nguoi, int $donVi, ?string $ghiChu = null)` | Tạo phiếu, chép số hệ thống. Cửa hàng hoặc kho đang hoạt động, trong phạm vi; mỗi đơn vị một phiếu đang mở | → `ban_nhap` |
| `ghiSoDem(User $nguoi, int $id, array $dem, ?array $soCu = null)` | Ghi số **tổng**: `$dem` = `[bien_the_id => int|null]`, tối đa 2000 dòng; `null` là bỏ đếm. `$soCu` cùng dạng là số người dùng đang thấy | `ban_nhap` |
| `congSoDem(User $nguoi, int $id, int $bienThe, int $them = 1)` | Cộng `$them` (1 đến 1.000.000) vào số đang có, chưa đếm là 0; tổng không quá 1.000.000. Hàng ngoài phiếu vẫn ghi được | `ban_nhap` |
| `gui(User $nguoi, int $id)` | Không lệch thì hoàn thành, lệch thì chờ duyệt | → `hoan_thanh` hoặc `cho_duyet` |
| `duyet(User $nguoi, int $id)` | Cộng phần chênh lệch vào tồn, ghi sổ kho | `cho_duyet` → `hoan_thanh` |
| `tuChoi(User $nguoi, int $id, string $lyDo)` | Về bản nháp, xóa số đếm của dòng lệch để đếm lại | `cho_duyet` → `ban_nhap` |
| `huy(User $nguoi, int $id)` | Bỏ phiếu nháp | `ban_nhap` → `da_huy` |
| `duocDuyet(User $nguoi, PhieuKiemKe $phieu): bool` | Ẩn hiện nút Duyệt, Từ chối; chỉ gọi trên trang một phiếu | |

- **Quyền:** `batDau` cần `Create`; `ghiSoDem`, `congSoDem`, `gui`, `huy` cần `Update`; đều phải trong phạm vi. Người lập và mọi người từng ghi số đếm (`phieu_kiem_ke.nguoi_dem`) không tự duyệt, tự từ chối (chủ thì được).
- **Lỗi:** `AuthorizationException`; `ValidationException`, khóa `don_vi_id`, `ghi_chu`, `dem`, `ly_do` hoặc `phieu` (không còn đúng trạng thái, chưa đếm gì, hàng thừa chưa có giá vốn, tồn không đủ để trừ). Câu báo hiện thẳng cho người dùng.
- **Bấm hai lần, hai người cùng bấm:** tạo, gửi, duyệt chỉ một lần có hiệu lực. `congSoDem` thì cộng đủ từng lượt (bấm hai lần là cộng hai lần); `ghiSoDem` không truyền `$soCu` thì lần sau đè lần trước.
- **Nút Filament:** `databaseTransaction(false)`.
- **Kiểm thử:** `KiemKeTest`, `GhiKhoCungLucTest` (MariaDB).

#### Điều CON 1 cần giữ khi làm màn hình đếm

- **Quét mã:** gọi `congSoDem` ngay mỗi lượt quét, đừng tự cộng ở giao diện.
- **Gõ số:** gọi `ghiSoDem` chỉ với dòng vừa sửa và **luôn truyền `$soCu`** (số đang hiện trên màn hình). Khóa thiếu trong `$soCu` coi như thấy "chưa đếm". Một dòng lệch thì không dòng nào được ghi; lỗi khóa `dem`, tải lại phiếu.
- **Số hệ thống lúc đếm** lấy lại ở lần ghi cuối của dòng. Chụp 10, quét 5, bán 1, quét tiếp: bán cái chưa quét thì quét thêm 4, lệch 0; bán cái đã quét thì quét thêm 5, lệch thừa 1 (từ chối để đếm lại).
- Đếm lại một dòng mà ra đúng số cũ: gửi `null` rồi gửi số mới.
- Quét mã: tìm `ma_vach` trước, rồi `ma_hang` (như `LapPhieu`). Mặt hàng ngoài phiếu vẫn ghi được (hàng thừa).
- Có màn hình phiếu thì thêm vào `SoKhoResource::duongDanChungTu` và quan hệ ở `BienDongKho` (KHO-08).

### KHO-13 · Tra cứu "còn hàng ở đâu"

**Trạng thái:** đã xong cả máy chủ và giao diện, 24/12/2026. Trang `App\Filament\Pages\ConHang` (`/admin/tra-cuu-con-hang`), thiết kế ở hồ sơ `kho-13-trang-tra-cuu`.

**Quyền:** không có quyền riêng. Tài khoản còn hoạt động và có ít nhất một phân công là dùng được; trang phải mở cho mọi vai trò (đừng để Shield sinh quyền trang).

#### `App\Support\TraCuuConHang`

**`tim(User $nguoi, string $tuKhoa): array`**: khớp đúng `ma_vach`, rồi đúng `ma_hang`, rồi tên sản phẩm chứa từ khóa (tối đa `TOI_DA` = 20). Mỗi phần tử: `bien_the_id`, `ten`, `ma_hang`, `ma_vach`, `ngung_ban`.

**`noiCon(User $nguoi, int $bienTheId): array`**: `['xep_theo' => 'khoang_cach'|'ten', 'cua_hang' => [...]]`. Mỗi cửa hàng: `ten`, `dia_chi`, `dien_thoai` (hai cột này có thể trống), `so_con`, `km` (trống khi thiếu tọa độ, chưa làm tròn), `la_noi_dang_lam`.

- **Phạm vi:** cửa hàng đang hoạt động, còn hàng, của **mọi chuỗi**. Không tính kho. Gọi với người đang đăng nhập, khoảng cách tính từ đơn vị đang làm.
- **Thứ tự:** gần trước; cửa hàng thiếu tọa độ xếp cuối theo tên. `xep_theo = ten` khi nơi đang làm chưa có tọa độ: giao diện nói rõ "xếp theo tên".
- **Lỗi:** `AuthorizationException`: "Chỉ nhân viên đang làm việc mới tra cứu được."; `ValidationException` khóa `tu_khoa` (trống, quá 255 ký tự) hoặc `bien_the_id` ("Mặt hàng không tồn tại.", "Mặt hàng đã ngừng bán."). Câu báo hiện thẳng cho người dùng.
- **Ba câu trả lời cần hiện:** `tim` rỗng là mã lạ; `ngung_ban` thì không gọi `noiCon`; `cua_hang` rỗng là không nơi nào còn. Một kết quả thì gọi `noiCon` luôn, nhiều thì cho chọn.
- **Đừng** tự truy vấn `ton_kho` để thêm cột: đây là ngoại lệ phạm vi, chỉ được trả đúng các trường trên.
- **Kiểm thử:** `TraCuuConHangTest`.

### KHO-06 · Phiếu chuyển kho

**Trạng thái:** đã xong cả máy chủ và giao diện, 24/12/2026. Màn hình `PhieuChuyenKhoResource` (`/admin/phieu-chuyen-kho`), thiết kế ở hồ sơ `kho-06-man-hinh-chuyen-kho`.

**Quyền:** `ViewAny:`, `View:`, `Create:`, `Update:PhieuChuyenKho` (Thủ kho, Quản lý đủ; Kế toán chỉ xem), đi theo tài nguyên `PhieuChuyenKhoResource`. Duyệt, từ chối: `Duyet:ChungTu` (NM-07).

#### `PhieuChuyenKho` (chỉ đọc từ giao diện)

- **Cột:** `tu_don_vi_id`, `den_don_vi_id`, `trang_thai` (`TRANG_THAI`), `ghi_chu`, `nguoi_tao_id`, `nguoi_duyet_id`, `duyet_luc`, `xuat_luc`, `nhan_luc`, `nguoi_nhan_id`.
- **Quan hệ:** `tuDonVi`, `denDonVi`, `nguoiTao`, `nguoiDuyet`, `nguoiNhan`, `chiTiet` (`bien_the_id`, `so_luong`, `gia_von` = 0 cho đến lúc xuất; nạp `bienThe.sanPham`).
- **Phạm vi:** danh sách gọi `trongPhamVi($user)` (nơi gửi **hoặc** nơi nhận); mở từng phiếu qua `PhieuChuyenKhoPolicy`.

#### `ChuyenKho` (mọi hàm trả `PhieuChuyenKho`)

| Hàm | Ai | Trạng thái |
|---|---|---|
| `luu(User $nguoi, array $duLieu, ?int $id = null)` | `Create` (mới) hoặc người lập (sửa); nơi gửi trong phạm vi | → `ban_nhap` |
| `gui(User $nguoi, int $id)` | người lập | `ban_nhap` → `cho_duyet` |
| `duyet(User $nguoi, int $id)` | người duyệt được nơi gửi, không phải người lập (chủ thì được). Trừ tồn nơi gửi, chép giá vốn | `cho_duyet` → `dang_chuyen` |
| `tuChoi(User $nguoi, int $id)` | như `duyet`. Không có lý do | `cho_duyet` → `ban_nhap` |
| `nhan(User $nguoi, int $id)` | `Update` và **nơi nhận** trong phạm vi. Cộng tồn theo giá vốn đã chép | `dang_chuyen` → `da_nhan` |
| `huy(User $nguoi, int $id)` | `Update` và nơi gửi trong phạm vi | `ban_nhap`, `cho_duyet` → `da_huy` |
| `duocDuyet(User $nguoi, PhieuChuyenKho $phieu): bool` | ẩn hiện nút Duyệt, Từ chối; chỉ gọi trên trang một phiếu | |

- **`$duLieu`:** `tu_don_vi_id`, `den_don_vi_id` (cửa hàng hoặc kho đang hoạt động, khác nhau), `ghi_chu` (tối đa 255), `dong` = `[['bien_the_id' => …, 'so_luong' => …]]`, 1–500 dòng, không trùng mặt hàng, số lượng 1 đến 1.000.000.
- **Ô chọn:** nơi gửi lấy `OrgUnit::queryVisibleTo($user)`; nơi nhận lấy mọi cửa hàng, kho đang hoạt động **cùng chuỗi** với nơi gửi (không lọc theo phạm vi người dùng), người bao trùm được chuỗi khác mới thấy thêm.
- **Nút Nhận:** hiện khi `trang_thai = dang_chuyen`, `can('Update:PhieuChuyenKho')` và `canAccessUnit($phieu->denDonVi)`. Đang chuyển thì không có nút Hủy.
- **Giá vốn:** màn hình chuyển kho **không hiện** `chiTiet.gia_von` (không cần cho việc lập, duyệt, nhận; theo mục 1 của tài liệu này). Giá vốn và giá nhập trên phiếu của người khác chỉ trả cho người có quyền `Xem:GiaVon`.
- **Nơi nhận ngừng hoạt động khi đang chuyển:** vẫn nhận được, đừng ẩn nút Nhận.
- **Nhận thiếu:** không có ô "số thực nhận". Ghi rõ trên màn hình: nhận theo phiếu, phần thiếu thì kiểm kê ở nơi nhận.
- **Lỗi:** `AuthorizationException`; `ValidationException`, khóa theo ô (`tu_don_vi_id`, `den_don_vi_id`, `ghi_chu`, `dong…`) hoặc `phieu` (đã xử lý, đã đổi, không đủ hàng để xuất). Câu báo hiện thẳng cho người dùng.
- **Bấm hai lần, hai người cùng bấm:** gửi, duyệt, nhận, hủy chỉ một lần có hiệu lực. Lưu phiếu mới hai lần thì ra hai bản nháp.
- **Người duyệt đang mở màn hình cũ:** người lập có thể đã sửa sau khi bị từ chối; so `updated_at` trước khi gọi `duyet` như màn hình phiếu nhập.
- **Nút Filament:** `databaseTransaction(false)`.
- **Sổ kho:** có màn hình phiếu thì thêm `phieu_chuyen_kho` vào `SoKhoResource::duongDanChungTu` và quan hệ ở `BienDongKho`.
- **Kiểm thử:** `ChuyenKhoTest`, `GhiKhoCungLucTest` (MariaDB).

### ND-01 · Bài viết và trang tĩnh

**Trạng thái:** màn hình `BaiVietResource` (`/admin/bai-viet`) đã có, 24/12/2026, thiết kế ở hồ sơ `nd-01-man-hinh-bai-viet`. Quyền đi theo tài nguyên, không còn khai tạm.

- **Mô hình:** `App\Modules\NoiDung\Models\BaiViet` (bảng `bai_viet`). Ô trên biểu mẫu: `loai` (`BaiViet::LOAI`: `bai_viet`, `trang`), `tieu_de`, `duong_dan`, `noi_dung`, `anh_dai_dien_id`, `trang_thai` (`BaiViet::TRANG_THAI`), `dang_luc`. `nguoi_viet_id` máy chủ tự ghi, đừng đưa vào biểu mẫu. Lưu bằng Filament bình thường, không có lớp nghiệp vụ riêng.
- **Đường dẫn, đăng, ảnh đại diện:** làm y như `SanPhamForm` (tự tạo bằng `Str::slug` khi rời ô tiêu đề, `regex`, `unique(ignoreRecord: true)` tính cả bài trong thùng rác, `DateTimePicker` theo giờ Việt Nam, `chonAnh`). `tieu_de`, `duong_dan` tối đa 255.
- **Trạng thái:** `da_dang` mà để trống `dang_luc` thì máy chủ lấy giờ hiện tại; giờ tương lai là hẹn giờ. Ai sửa được thì đăng được.
- **Quyền** (`BaiVietPolicy`): `ViewAny`, `View` để xem; `Create`, `Update`, `Delete`, `Restore` cần thêm việc đang làm ở đơn vị gốc. Không có xóa hẳn: **không** thêm `ForceDeleteAction`, `ForceDeleteBulkAction`, `RestoreBulkAction`, `DeleteBulkAction`.
- **Thùng rác:** `TrashedFilter`, `DeleteAction`, `RestoreAction`; bỏ `SoftDeletingScope` ở `getRecordRouteBindingEloquentQuery` để mở được bài trong thùng rác.
- **Nội dung:** `RichEditor::make('noi_dung')` lưu HTML. Quá `BaiViet::NOI_DUNG_TOI_DA` byte thì `ValidationException` khóa `noi_dung`.
- **Chèn ảnh:** chỉ chèn ảnh có sẵn trong kho, giữ nguyên đường dẫn của `Anh::getFirstMediaUrl('tep')` (hoặc `thu_nho`) trong `<img src>`. Tắt tải tệp của `RichEditor` (`->fileAttachments(false)`): tệp tải kiểu đó nằm ngoài kho ảnh. Sau khi tắt, thử trên trình duyệt rằng ảnh đã chèn vẫn còn khi mở lại bài rồi lưu (phía máy chủ Filament giữ nguyên `src` của ảnh không có `data-id`; phần trình duyệt tôi chưa thử).
- **Hiện ra trang web** (ND-03, ND-04): `BaiViet::query()->dangHien()` (đã loại nháp, chờ duyệt, chưa đến giờ, thùng rác; tự lọc thêm `loai`), nội dung in bằng `{{ $bai->noiDungHien() }}`. **Không** in `noi_dung` bằng `{!! !!}`. Bộ lọc bỏ `script`, `iframe`, biểu mẫu và thuộc tính sự kiện nên chưa nhúng được video.
- **Quyền sinh tự động:** đừng chạy `shield:generate` đè `BaiVietPolicy`.
- **Kiểm thử:** `BaiVietTest`.

### KHO-10 · Mức tồn tối thiểu

#### `ChonSanPham::datMucToiThieu(User $nguoi, int $donVi, array $muc): int`

- **Dùng để:** đặt `ton_toi_thieu` cho nhiều mặt hàng của một cửa hàng. `$muc` là `[bien_the_id => mức]`, 1–500 dòng, mức là số nguyên 0–1.000.000 (nhận cả chuỗi số; ô trống không nhận, muốn bỏ cảnh báo thì gửi 0).
- **Quyền và phạm vi** (QĐ-07): `can('chonHang', SanPham::class)` (quyền `ChonHang:SanPham`, vai trò mẫu Quản lý; chủ luôn được) và cửa hàng nằm trong phạm vi đơn vị đang làm việc. Không thêm quyền mới.
- **Chỉ cửa hàng** đang hoạt động; kho chưa đặt được.
- **Kết quả:** số dòng đổi mức (gửi lại mức cũ trả 0).
- **Lỗi:** `AuthorizationException`; `ValidationException`, khóa `don_vi_id` hoặc `muc` (trống, quá 500, mức sai, có mặt hàng cửa hàng chưa chọn). Một dòng sai thì không dòng nào đổi.
- **Mặt hàng đặt được:** có dòng `ton_kho` ở cửa hàng, gồm cả hàng đã chọn mà chưa nhập (tồn 0). Chưa chọn thì phải chọn trước (KHO-09).
- **Không đụng** `so_luong`, giá vốn, sổ kho; đơn trừ tồn cùng lúc không bị ghi đè. Không gọi trong giao dịch có đọc trước.
- **Nơi gọi:** trang `App\Filament\Pages\MucTonToiThieu` (`/admin/muc-ton`). Dữ liệu vẽ bảng: cửa hàng như KHO-09; `TonKho::query()->where('don_vi_id', $donVi)->with('bienThe.sanPham')`, phân trang, chỉ gửi những dòng người dùng sửa. Nút Filament: `databaseTransaction(false)`.
- **Ý nghĩa mức 0** (cho mục 3): 0 là không đặt ngưỡng "Sắp hết". Mặt hàng tồn 0 vẫn hiện "Hết hàng" ở bảng tổng quan dù mức là 0, vì `HangSapHet` so `so_luong <= ton_toi_thieu`; đó là đúng ý (hết thì phải biết). Còn hàng và mức 0 thì không bao giờ hiện.
- **Kiểm thử:** `ChonSanPhamTest`, `GhiKhoCungLucTest` (MariaDB).

### ND-02 · Chuyên mục tin tức

**Trạng thái:** màn hình `ChuyenMucResource` (`/admin/chuyen-muc`) và ô chọn chuyên mục ở bài viết đã có, 24/12/2026, hồ sơ `nd-02-chuyen-muc-tin-tuc`.

- **Mô hình:** `App\Models\ChuyenMuc` (bảng `chuyen_muc`): `ten`, `duong_dan` (không trùng), `chuyen_muc_cha_id`, `cha()`, `con()`, nhiều cấp. `ChuyenMuc::luaChon()` trả `[id => "Cha › Con"]`.
- **Quan hệ:** `$baiViet->chuyenMuc()`, `$chuyenMuc->baiViet()` (không gồm thùng rác).
- **Trang theo chuyên mục** (ND-03): `$chuyenMuc->baiViet()->dangHien()->latest('dang_luc')`. Bài ở chuyên mục con chưa tự gộp vào chuyên mục cha.
- **Trang tĩnh** không có chuyên mục.
- **Xóa:** còn chuyên mục con hoặc còn bài thì `delete()` trả `false`; lý do ở `lyDoKhongXoa()`.
- **Kiểm thử:** `ChuyenMucTest`.

### QUAY-01 · Mở ca và đóng ca

**Trạng thái:** màn hình `CaLamCuaToi` (`/admin/ca-lam`) đã có, 24/12/2026, hồ sơ `quay-01-man-hinh-ca-lam`. Màn hình bán (QUAY-02) liên kết tới `CaLamCuaToi::getUrl()` để nhắc mở ca.

- **Lớp:** `App\Modules\BanTaiQuay\Actions\CaLamViec`, mô hình `App\Modules\BanTaiQuay\Models\CaLam` (bảng `ca_lam`, `dong_luc` trống = đang mở).
- **Quyền:** `can(CaLamViec::QUYEN)`, hiện là `XuLy:DonHang` (vai trò mẫu Thu ngân, Quản lý), và đơn vị đang làm việc là **cửa hàng** đang hoạt động. Không thêm quyền, không cần chạy `RoleSeeder`. QUAY-04 sẽ đổi sang quyền bán tại quầy, nên trang dùng hằng `CaLamViec::QUYEN`, đừng viết tên quyền.
- **`mo(User $nguoi, mixed $tienDauCa): CaLam`** — mở ca ở cửa hàng đang làm việc. Tiền là số nguyên 0–1.000.000.000 (nhận chuỗi số; ô trống không nhận). Lỗi: `AuthorizationException`; `ValidationException`, khóa `tien_dau_ca` hoặc `ca` (đang có ca mở, câu báo ghi cửa hàng và giờ mở). Không gọi trong giao dịch đã đọc dữ liệu; nút Filament đặt `databaseTransaction(false)`.
- **`dong(User $nguoi, int $ca): CaLam`** — chỉ lưu giờ đóng, chỉ ca của chính mình; đang làm ở cửa hàng khác vẫn đóng được. Lỗi: `AuthorizationException` (ca người khác hoặc không có); khóa `ca` ("Ca này đã đóng.").
- **`dangMo(User $nguoi): ?CaLam`** — ca đang mở (ở bất kỳ cửa hàng nào), để màn hình chọn hiện nút mở hay nút đóng. Ca mở ở cửa hàng khác thì nói rõ và cho đóng.
- **`caDeBan(User $nguoi): CaLam`** — cho QUAY-03: gọi **đầu tiên** trong giao dịch bán; trả ca đang mở ở đúng cửa hàng đang làm và khóa ca đến hết giao dịch. Chưa mở ca hoặc ca ở cửa hàng khác: khóa `ca`. Màn hình bán (QUAY-02) chỉ cần `dangMo` để nhắc mở ca.
- **Một người một ca đang mở** trên mọi cửa hàng.
- **Quên đóng ca (28/12/2026, hồ sơ `quen-dong-ca`):** `CaLam::quaNgay()` là ca mở trước hôm nay (giờ `Asia/Ho_Chi_Minh`). **`caHomNay(User $nguoi, string $deLam = 'bán tiếp'): CaLam`** = `caDeBan` và từ chối ca đó (khóa `ca`); dùng trước mọi việc thu tiền vào hay chi tiền ra khi bán, trả hàng. `HuyDonTaiQuay` cũng từ chối đơn của ca đó (khóa `don`). Thu hộ và phiếu thu chi không chặn. Chưa có đóng ca hộ.
- **Trang Filament:** thêm vào `pages.exclude` của `config/filament-shield.php` như `ChonHang`, và `canAccess()` dùng quyền trên.
- **Kiểm thử:** `CaLamTest`, `GhiKhoCungLucTest` (MariaDB).

### KHO-07 · Danh sách chờ duyệt

**Trạng thái:** màn hình `PhieuChoDuyet` (`/admin/cho-duyet`) và chuông (`ChoDuyet::bao`) đã có, 24/12/2026, hồ sơ `kho-07-man-hinh-cho-duyet`. Duyệt ở trang phiếu. Chỗ mới nào chuyển phiếu sang chờ duyệt thì gọi `ChoDuyet::bao($phieu)`.

- **`App\Support\ChoDuyet::trang(User $nguoi, int $moiTrang = 20, ?int $trang = null): LengthAwarePaginator`** — phiếu nhập hàng, chuyển kho, kiểm kê đang chờ, cũ nhất trước, tối đa 100 dòng mỗi trang. Khóa mảng là `khoa`; mỗi dòng: `khoa` (`phieu_nhap_hang-12`), `loai`, `ten_loai`, `id`, `noi` (chuyển kho: "nơi gửi → nơi nhận"), `nguoi_lap`, `cho_tu` (`CarbonImmutable` giờ UTC), `tong_tien` (chỉ phiếu nhập, còn lại `null`), `url` (trang một phiếu). Không có giá vốn.
- **`ChoDuyet::dem(User $nguoi): int`** — số phiếu chờ, cho huy hiệu trên trình đơn và ô "Chờ duyệt" ở bảng tổng quan (BC-05).
- **Gồm phiếu nào:** đúng những phiếu `duocDuyet` cho phép (kể cả không tự duyệt phiếu mình lập, sửa, đếm cuối; chủ thì được), trong phạm vi **đơn vị đang làm việc** và vai trò ở đó xem được loại phiếu đó, nên dòng nào cũng mở được. Người có nhiều phân công chuyển đơn vị để xem nơi khác.
- **Duyệt tại chỗ:** mở `url`, các nút Duyệt, Từ chối đã có ở trang phiếu. Nếu làm nút ngay trên danh sách thì gọi `duyet`, `tuChoi` của lớp nghiệp vụ tương ứng, `databaseTransaction(false)`. Phiếu chuyển có nơi đã ngừng hoạt động vẫn hiện: duyệt báo lỗi, từ chối được.
- **Bảng Filament:** `->records(fn (int $page, int $recordsPerPage) => ChoDuyet::trang($nguoi, $recordsPerPage, $page))`. Trang: `canAccess()` = `can(QuyTacDuyet::QUYEN)`, thêm vào `pages.exclude` của `config/filament-shield.php`.

#### Chuông (mục 3, CON 1 gắn)

Gọi **sau khi** hàm nghiệp vụ trả về (giao dịch đã xong) và **chỉ khi** phiếu trả về có `trang_thai === 'cho_duyet'`:

| Loại | Chỗ chuyển sang chờ duyệt | Người nhận |
|---|---|---|
| Nhập hàng | `NhapHang::hoanThanh` (vượt hạn mức) | `app(NhapHang::class)->nguoiNhanBao($phieu)` |
| Chuyển kho | `ChuyenKho::gui` | `app(ChuyenKho::class)->nguoiNhanBao($phieu)` |
| Kiểm kê | `KiemKe::gui` (có chênh lệch) | `app(KiemKe::class)->nguoiNhanBao($phieu)` |

- Người nhận: mọi người có quyền duyệt bao trùm nơi của phiếu (chuyển kho: nơi gửi), trừ người lập, người sửa; không có ai thì báo chủ.
- Gửi như `XuLyDonHang::baoCuaHang` (`sendNow`, bọc `rescue`). Liên kết tới trang phiếu; người nhận đang làm ở đơn vị khác thì phải chuyển đơn vị.
- **Kiểm thử:** `ChoDuyetTest`.

### QUAY-02 · Hàng cho màn hình bán (mục 4)

**Màn hình:** `BanHang` (`/admin/ban-hang`). Giỏ nằm trong bộ đệm (`Cache`), khóa `gio_quay.{mã phiên}.{người}.{cửa hàng}` = `[bien_the_id => so_luong]`, giữ một ngày; QUAY-03 đọc giỏ này rồi gọi `HangTaiQuay::gio` trong giao dịch bán.

`App\Modules\BanTaiQuay\Support\HangTaiQuay`, chỉ đọc. Ba hàm đều lấy theo **cửa hàng đang làm việc** và đòi quyền `CaLamViec::QUYEN` (không đòi ca đang mở; nhắc mở ca bằng `CaLamViec::dangMo`, xem QUAY-01). Không được bán: `AuthorizationException`. Trang cũng thêm vào `pages.exclude` và `canAccess()` = `can(CaLamViec::QUYEN)`.

- **`quet(User $nguoi, string $ma): array{hang, loi}`** — mã vạch trước, rồi mã hàng (tự bỏ khoảng trắng, dấu xuống dòng của máy quét). Được thì `hang` = `bien_the_id, ten, ma_hang, ma_vach, gia, so_con`, `loi` = `null`; không thì `hang` = `null` và `loi` là câu hiện cho thu ngân (không tìm thấy, ngừng bán, cửa hàng chưa chọn bán, hết hàng). **Không ném lỗi**: giỏ giữ nguyên, báo `loi` rồi để ô quét sẵn sàng.
- **`timTen(User $nguoi, string $tuKhoa): list<hang>`** — tối đa 20 mặt hàng bán được có tên chứa từ khóa; gồm cả món `so_con` 0 (hiện "hết hàng", không cho thêm). Từ khóa trống trả danh sách rỗng.
- **`gio(User $nguoi, array $gio): array{dong, tong, hop_le}`** — `$gio` = `[bien_the_id => so_luong]`, tối đa 200 dòng (quá thì `ValidationException` khóa `gio`). Mỗi dòng: `bien_the_id, ten, ma_hang, gia, so_luong, so_con, thanh_tien, loi, con_ban`; `con_ban` = `false` khi ngừng bán, đã xóa hoặc cửa hàng bỏ chọn (màn hình bỏ dòng đó khỏi giỏ). `hop_le` = giỏ có hàng và không dòng nào có `loi`; chỉ khi đó mới cho thu tiền. `so_luong` sai thì trả 0 kèm `loi`; mặt hàng đã xóa thì `gia` = `null`.
- **Giá:** gọi `gio()` sau **mỗi lần** thêm, đổi số lượng, xóa dòng; trình duyệt chỉ giữ mã biến thể và số lượng, hiện đúng `gia`, `thanh_tien`, `tong` máy chủ trả. Không có giá vốn.
- **Tồn âm** (QĐ-09): không cho. Ở đây chỉ báo; QUAY-03 kiểm lại có khóa lúc ghi đơn.
- **Đang bán ở quầy** = sản phẩm và biến thể còn kinh doanh, không cần đăng trang web.
- **Kiểm thử:** `HangTaiQuayTest`.

**Quét hộ bằng điện thoại** (`quay-quet-bang-dien-thoai`):

- **Ghi giỏ:** mọi lần ghi đi qua `App\Modules\BanTaiQuay\Support\GioQuay` (khóa `gio-quay:{khóa giỏ}`). `dat(User, khóa, bien_the_id, callable(int $cu): mixed $so, ?string $nguoiQuet)` trả `array{ok, cau}` với cùng phần kiểm tra của quét tại máy; `bot(khóa, $daBan)` chỉ trừ phần đã bán sau khi thu tiền, giữ món điện thoại vừa thêm. Tên người quét ở `{khóa giỏ}.nguoi_quet` = `[bien_the_id => tên]`.
- **Mã ghép:** `GhepQuet::tao` lưu `quet_ho.{mã 40 ký tự}` (khóa giỏ, cửa hàng, người đứng quầy) 8 giờ, khóa ngược `quet_ho_cua.{khóa giỏ}`; `ngung` xóa cả hai. `GhepQuet::mo(mã, người quét)` ném `AuthorizationException` khi mã không còn, người quét không bán được ở đúng cửa hàng đó (`cuaHangDangLam`), hoặc người đứng quầy hết ca mở ở đó.
- **Màn hình:** `BanHang::batGhep()`, `BanHang::ngungGhep()`; khi có mã thì vẽ QR của `QuetHo::getUrl(['ma' => …])` và tự làm mới 2 giây. `QuetHo` (`/admin/quet-ho?ma=…`, ẩn khỏi menu, `canAccess` = `can(CaLamViec::QUYEN)`): `quet(string $maHang): array{ok, cau}`, không chuyển hướng. Camera ở `resources/js/quet-ho.js` (`BarcodeDetector` có sẵn, không có thì `barcode-detector/ponyfill` với `.wasm` đóng gói cùng trang).
- **Kiểm thử:** `QuetHoTest`.

### ND-03 · Tin tức trên trang web (mục 4: truy vấn)

`App\Modules\NoiDung\Support\TinTuc`, chỉ đọc, chỉ trả bài **tin tức đã đăng, đã đến giờ, không trong thùng rác**. Trang tĩnh không lọt vào.

| Hàm | Trả về |
|---|---|
| `danhSach()` | phân trang 10 bài (`?page=`), mới nhất trước |
| `theoChuyenMuc(string $duongDan)` | `['chuyen_muc' => ChuyenMuc, 'bai' => phân trang]`, **gồm cả bài của chuyên mục con và cháu**, mỗi bài một lần |
| `chiTiet(string $duongDan)` | một `BaiViet` đủ nội dung |
| `moiNhat(int $so = 3)` | bộ sưu tập bài mới nhất cho trang chủ |

- **Không tìm thấy:** `theoChuyenMuc`, `chiTiet` ném `ModelNotFoundException`, Laravel tự trả 404; gọi thẳng trong bộ điều khiển, không bắt lỗi. Trang chuyên mục không có bài thì vẫn 200 với danh sách trống.
- **Danh sách** (`danhSach`, `theoChuyenMuc`, `moiNhat`) chỉ có `id, tieu_de, duong_dan, anh_dai_dien_id, dang_luc`, không có `noi_dung`.
- **Ảnh:** đã nạp sẵn; `$bai->anhDaiDien?->getFirstMediaUrl('tep', 'thu_nho')`, chữ thay thế `$bai->anhDaiDien?->van_ban_thay_the`. Bài có thể không có ảnh.
- **Nội dung:** chỉ in bằng `{{ $bai->noiDungHien() }}` (đã lọc), không in `noi_dung`.
- **Giờ:** `dang_luc` đổi sang giờ cửa hàng khi hiện. Không lưu đệm trang, để bài hẹn giờ tự hiện.
- **Nơi gọi:** `TinTucController` (`/tin-tuc`, `/tin-tuc/chuyen-muc/{duongDan}`, `/tin-tuc/{duongDan}`) và khối "Tin mới" ở trang chủ.
- **Kiểm thử:** `TinTucTest`, `TrangTinTucTest`.

### QUAY-06 · Mã PIN duyệt tại máy (đã bỏ)

Chủ bỏ ngày 25/12/2026. Lớp `MaPin` và khối đặt PIN trong trang Hồ sơ đã gỡ; ba cột cơ sở dữ liệu liên quan đã xóa ngày 28/12/2026. Hủy đơn không gọi `QuyTacDuyet::kiem`. Từ 28/12/2026 giảm giá vượt ngưỡng phải duyệt trước: `DuyetGiamGia::gui`, `duyet` (gọi `QuyTacDuyet::kiem`); `BanTaiQuay::hoanThanh` từ chối ở khóa `giam_gia` khi chưa có lượt duyệt khớp. Xem hồ sơ `nguong-duyet-giam-gia-nop-quy`.


### QUAY-11 · Tra cứu hóa đơn và bảo hành (mục 1, 2 máy chủ, 4)

`App\Support\TraCuuHoaDon::tim(User $nguoi, string $tuKhoa): array{don, con_nua}`, chỉ đọc, **mọi cửa hàng**.

- **Một ô nhập:** số điện thoại khách (chấp nhận khoảng trắng, dấu chấm, `+84`), mã hóa đơn đủ dạng `DH000456` (quét mã vạch), hoặc số sê-ri. Khớp đúng. Ô trống, gõ thiếu hoặc dài quá 100 ký tự: `don` rỗng.
- **Mỗi đơn:** `ma`, `ngay_mua` (`d/m/Y H:i`, giờ Việt Nam), `cua_hang`, `mon`: `ten`, `so_luong`, `da_tra`, `so_seri`, `bao_hanh_den` (`d/m/Y` hoặc `null`), `con_bao_hanh` (`true`, `false`, `null` khi không bảo hành). Hiện "Còn bảo hành đến …" hoặc "Hết hạn".
- **Chỉ đơn đã hoàn thành**, mới nhất trước, tối đa 50; `con_nua = true` thì báo còn đơn cũ hơn. Đơn trả không hiện riêng, số đã trả nằm ở `da_tra` của đơn gốc.
- **Không có** giá, giá vốn, thông tin khách.
- **Quyền:** `TraCuuHoaDon::QUYEN` (`TraCuu:DonHang`), mặc định Quản lý, Thu ngân. Không có thì `AuthorizationException`. Trang: `canAccess()` = `can(TraCuuHoaDon::QUYEN)`, thêm vào `pages.exclude` của `config/filament-shield.php`. Cơ sở dữ liệu đang chạy phải chạy lại `RoleSeeder` để vai trò có quyền.
- **Giao diện:** không hiện gì khi chưa bấm tìm; không có danh sách mặc định.
- **Màn hình:** `/admin/tra-cuu-hoa-don` (`TraCuuBaoHanh`), nhóm "Bán hàng". Từ khóa không lên địa chỉ trang.
- **Kiểm thử:** `TraCuuHoaDonTest`, `TraCuuHoaDonManHinhTest`.

### QUAY-05 · In hóa đơn 80 mm (bước 1 đến 3)

`GET /admin/hoa-don/{ma}?dua=` (tên `hoa-don.in`, `ma` dạng `DH000456`), trả trang HTML để in.

- **Quyền:** `BanTaiQuay:DonHang` hoặc `TraCuu:DonHang`, và đơn thuộc phạm vi đơn vị đang làm; sai thì 403. Chưa đăng nhập thì chuyển hướng.
- **Chỉ đơn tại quầy** `hoan_thanh` hoặc `da_huy`, không phải đơn trả; còn lại 404.
- `dua` là tiền mặt khách đưa; thiếu, sai hoặc ít hơn khoản tiền mặt đã lưu thì bỏ hai dòng tiền đưa, tiền thối.
- **Nút in:** `@include('filament.partials.in-hoa-don', ['ma' => ..., 'nhan' => 'In hóa đơn', 'dua' => ...])`; bỏ `dua` khi in lại.
- **Kiểm thử:** `InHoaDonTest`.

### KH-01 · Khách hàng (mục 1, 4: máy chủ)

**Trạng thái:** đã giao, 24/12/2026. Màn hình (mục 2, 3) ở `/admin/khach-hang` (`KhachHangResource`); kiểm thử `KhachHangManHinhTest`. Bốn quyền đã chuyển sang `resources.manage`.

**Quyền.** `ViewAny`, `View`, `Update`, `Delete:KhachHang`. Quản lý có xem và sửa; xóa chỉ chủ; không ai tạo tay; vai trò khác không có. Cơ sở dữ liệu đang chạy phải chạy lại `RoleSeeder`.

- Bốn quyền đang khai ở `custom_permissions` của `config/filament-shield.php`. **Khi tạo Resource khách hàng thì Resource khai** (thêm vào `resources.manage` với `viewAny`, `view`, `update`, `delete`) **và phải xóa bốn dòng khỏi `custom_permissions`**: mỗi quyền chỉ khai một chỗ. Không để `shield:generate` ghi đè `KhachHangPolicy`.

**Danh sách** (`App\Modules\KhachHang\Models\KhachHang`):

- `getEloquentQuery()` phải gọi `->trongPhamVi($nguoi)`: chủ thấy mọi khách, người khác chỉ thấy khách đã có đơn (mọi trạng thái) trong phạm vi đang làm. Mở thẳng khách ngoài phạm vi ra 404.
- Ô tìm: `->searchable(query: fn ($query, $search) => $query->timSo($search))`. Một phần số điện thoại, nhận khoảng trắng, dấu chấm, `+84`. Người không phải chủ tìm không ra thì hiện `KhachHang::KHONG_THAY`, không nói gì thêm.
- Không có nút tạo.

**Sửa:** `ten`, `so_dien_thoai`, `email`, `dia_chi`, `ghi_chu`.

- `ValidationException` khóa `so_dien_thoai`: sai dạng; trùng khách khác (không nêu tên); khách đã có tài khoản web. Trên biểu mẫu phải bắt rồi ném lại với khóa của ô (`data.so_dien_thoai`) để câu báo hiện đúng chỗ.
- Khi `tai_khoan_id` khác `null` thì khóa ô số điện thoại và ghi lý do.
- Nhật ký thay đổi ghi sẵn ở mô hình (ai, lúc nào, giá trị cũ và mới), cả khi xóa.

**Xóa:** mô hình từ chối (`delete()` trả `false`) khi khách có đơn hoặc dòng sổ điểm, kể cả với chủ. Dùng `DeleteAction::make()->failureNotificationTitle(fn (KhachHang $record) => $record->lyDoKhongXoa())`. Không làm xóa hàng loạt.

**Trang chi tiết:**

- `$khach->diem(): int`: tổng sổ điểm, dùng chung mọi chuỗi. Đơn hoàn thành tự cộng (KH-02).
- `App\Modules\KhachHang\Support\LichSuMua::cua(User $nguoi, KhachHang $khach): array{don, con_nua}`, chỉ đọc, không có quyền xem khách thì `AuthorizationException`. Tối đa 50 đơn, mới nhất trước.
  - Mỗi đơn: `ma`, `ngay` (`d/m/Y H:i`), `cua_hang`, `trong_pham_vi`, `trang_thai` (chữ), `tong_tien`, `mon`: `ten`, `so_luong`, `da_tra`, `so_seri`, `bao_hanh_den`, `con_bao_hanh`, `don_gia`.
  - Đơn ngoài phạm vi: chỉ có khi người xem có `TraCuu:DonHang`, chỉ đơn hoàn thành; `trang_thai`, `tong_tien` là `null` và `mon` **không có** khóa `don_gia`. Hiện dấu gạch, không hiện 0.
  - Không có giá vốn. Đơn trả nằm ở `da_tra` của đơn gốc. Đơn chưa hoàn thành không có bảo hành.

**Kiểm thử:** `KhachHangTest`.

## Máy tìm kiếm (ND-05)

- `/sitemap.xml`: trang chủ, cửa hàng, nhóm hàng có sản phẩm, sản phẩm đang hiện, tin đã đến giờ và chuyên mục có bài. Sinh mỗi lần gọi.
- `/robots.txt`: do Laravel trả (không còn tệp trong `public/`), ghi địa chỉ sơ đồ theo `APP_URL`, không chặn trang nào.
- `ChanLapChiMuc`: mọi đường dẫn ngoài trang chủ, cửa hàng, sản phẩm, tin trả `X-Robots-Tag: noindex`. Trang công khai mới phải thêm vào danh sách trong lớp này.
- `TheSeo`: thẻ mô tả, địa chỉ chuẩn và dữ liệu `Product`. Trang mới truyền `seo` vào `layouts::cua-hang`.
- **Khi triển khai:** cấu hình nginx mẫu của Laravel có khối riêng cho `/robots.txt`; phải cho nó đi qua `index.php`, không thì trả 404.
- **Chưa thử bằng công cụ của Google** (chưa có tên miền). Khi có: đặt `APP_URL` đúng tên miền; dán một trang sản phẩm vào "Rich Results Test"; khai `sitemap.xml` trong Search Console.

### WEB-04 · Chuyển đơn sang cửa hàng khác (mục 1 máy chủ, 2, 3, 4)

**Trạng thái:** đã giao, 24/12/2026. Nút "Chuyển cửa hàng khác" và hộp chọn ở màn hình đơn (`ViewDonHang`); kiểm thử `ChuyenDonManHinhTest`. Lớp `App\Modules\DonTrucTuyen\Actions\XuLyDonHang`.

**Quyền.** Người đang xử lý được đơn (`XuLy:DonHang` và phạm vi trên cửa hàng đang giữ đơn; dùng `can('xuLy', $don)` để hiện nút). Cửa hàng nhận được nằm ngoài phạm vi. Không thêm quyền.

#### `cuaHangNhanDuoc(DonHang $don, User $nguoi): list<{id: int, ten: string, km: float}>`

- Cửa hàng đang nhận đơn trực tuyến, đủ mọi món, dưới bán kính giao trong Cài đặt, trừ cửa hàng hiện tại; gần khách nhất trước. Không trả số lượng tồn.
- Khoảng cách đo từ phường khách chọn; đơn cũ không ghi thì đo từ cửa hàng đang giữ đơn; không có điểm đo thì rỗng.
- **Lỗi:** không có quyền thì `AuthorizationException`. Đơn không còn chờ xác nhận thì danh sách rỗng.
- **Dữ liệu trống:** hiện "Không cửa hàng nào khác còn đủ hàng trong vùng giao." và không cho bấm.

#### `chuyen(DonHang $don, User $nguoi, int $donViMoi): void`

- Kiểm lại mọi điều kiện của danh sách trong lúc giữ khóa đơn và tồn.
- **Lỗi:** `ValidationException` khóa `don_vi_id` (cửa hàng không còn nhận được) hoặc `don` (đơn đã được xử lý, đã chuyển nơi khác); `AuthorizationException`. Lỗi mang khóa `don_vi_id` trên biểu mẫu Filament phải ném lại theo khóa của ô trong hộp.
- **Ghi:** `don_hang.don_vi_id`; nhật ký `chuyen_cua_hang` (ai, cửa hàng cũ, cửa hàng mới). Ghi xong báo chuông cửa hàng mới; báo lỗi không làm hỏng việc chuyển.
- **Sau khi chuyển** người bấm có thể không còn quyền mở đơn: đưa về danh sách đơn kèm thông báo, không tải lại trang chi tiết.
- **Bấm cùng lúc:** xác nhận, hủy hoặc chuyển cùng đơn thì một bên được. Khách tự hủy vẫn được dù đơn vừa chuyển. Nút xác nhận và hủy của nhân viên trên màn hình cũ báo "Đơn đã được chuyển sang cửa hàng khác.".
- **Kiểm thử:** `ChuyenDonTest`, `GhiKhoCungLucTest` (MariaDB).

### ND-06 · Gửi và duyệt đánh giá sản phẩm

**Trạng thái:** đã giao, 24/12/2026; biểu mẫu gửi và màn hình duyệt xong 25/12/2026 (CON 3).

#### Gửi: `App\Modules\NoiDung\Actions\GuiDanhGia::handle(?User $khach, int $sanPham, array $duLieu, string $diaChiMang, string $bay = ''): void`

- `$khach`: `auth()->user()`; `$diaChiMang`: `request()->ip()`; `$bay`: giá trị ô bẫy ẩn (người thật để trống, đặt `tabindex="-1"`, `autocomplete="off"`, ẩn khỏi trình đọc màn hình).
- `$duLieu`: `so_sao` (1–5, bắt buộc), `noi_dung` (chữ thường, ≤1000); khách vãng lai thêm `ho_ten` (≤100), `email` (bắt buộc). Có tài khoản thì tên, email lấy từ tài khoản, gửi kèm cũng bị bỏ qua.
- **Biểu mẫu phải ghi rõ: "Tên của bạn sẽ hiện trên trang web, email thì không."**
- Thành công (kể cả ô bẫy, hoặc khách vãng lai gửi trùng): không lỗi, luôn báo "Đã nhận đánh giá, chờ duyệt.".
- **Lỗi** (`ValidationException`): khóa `so_sao`, `noi_dung`, `ho_ten`, `email` cho từng ô; khóa `danh_gia` cho: gửi quá nhiều lần (20 lần/giờ theo địa chỉ mạng; 5 lần/giờ theo tài khoản hoặc email), đã gửi rồi (chỉ tài khoản), sản phẩm không còn trên trang web.
- Một tài khoản hoặc một email vãng lai chỉ có một đánh giá đang chờ hoặc đã duyệt cho một sản phẩm; bị từ chối thì gửi lại được.
- Hiện lại bằng `{{ }}` (thoát HTML); không bao giờ dùng `{!! !!}`.

#### Duyệt: `App\Modules\NoiDung\Actions\KiemDuyetNoiDung`, mô hình `App\Modules\NoiDung\Models\DanhGia`

- `duyet($nguoi, $danhGia)`, `tuChoi($nguoi, $danhGia)` (cũng là bỏ duyệt, dòng giữ lại), `traLoi($nguoi, $danhGia, string $traLoi)` (chỉ đánh giá đã duyệt, một lần, ≤1000 ký tự). Xóa hẳn: `$danhGia->delete()`.
- **Lỗi:** `ValidationException` khóa `trang_thai` (đã được xử lý) hoặc `tra_loi` (trống, quá dài, đã trả lời, chưa duyệt); `AuthorizationException`. Trên biểu mẫu Filament phải ném lại theo khóa của ô.
- Trạng thái: `DanhGia::TRANG_THAI`. `email` bị giấu khỏi mảng và JSON của mô hình: muốn hiện trong quản trị thì lấy thẳng thuộc tính (`->state(fn (DanhGia $record) => $record->email)`), không đưa vào biểu mẫu.
- Điểm trung bình và số lượt tính lúc đọc; duyệt, từ chối, xóa thì đổi ngay.

**Quyền.** `ViewAny`, `View`, `Update` (duyệt, từ chối, trả lời), `Delete:DanhGia`, đều chỉ có tác dụng khi đang làm ở **đơn vị gốc**. Vai trò mẫu "Quản lý" có `ViewAny`, `View`, `Update`. Khai ở `resources.manage` cho `DanhGiaResource`; không để `shield:generate` ghi đè `DanhGiaPolicy`. Không có nút tạo, nút xóa.

**Màn hình:** `/admin/danh-gia`. Nút trong bảng của Filament bị bỏ qua mà không báo gì khi dòng vừa đổi trạng thái ở máy khác; màn hình khác dùng `KiemDuyetNoiDung` (ND-07) làm theo `DanhGiaResource::thaoTac` và `excludeQueryWhenResolvingRecord()` ở `ListDanhGia`.

**Kiểm thử:** `DanhGiaTest`, `DanhGiaManHinhTest`, `GhiKhoCungLucTest` (MariaDB). 

**Bình luận tin tức (ND-07, 25/12/2026):** cùng cách gửi, duyệt, trả lời như trên. Khác: `GuiBinhLuan::handle(?User, int $baiViet, …)`, không có `so_sao`, `noi_dung` bắt buộc, gửi được nhiều lần, khóa lỗi chung là `binh_luan` (gửi quá nhiều, hoặc không phải tin tức đang hiện). Bốn quyền riêng `*:BinhLuan`; màn hình `/admin/binh-luan` là thẻ thứ hai của màn hình đánh giá. Kiểm thử: `BinhLuanTest`.

### Bài viết trực quan và SEO

`App\Modules\NoiDung\Actions\LuuBaiViet::handle(?BaiViet $bai, array $data, User $nguoi): BaiViet` là nghiệp vụ chung cho tạo/sửa qua Filament. Đầu vào gồm `tieu_de`, `duong_dan`, `loai`, `noi_dung`, `trang_thai`, `dang_luc` (đã đổi từ giờ biểu mẫu về giờ lưu), `anh_dai_dien_id`, `chuyenMuc` và `seo` (`title`, `description`). Hệ thống kiểm quyền tạo/sửa ở máy chủ theo ngữ cảnh đơn vị hiện hành. Chuyên mục chỉ áp dụng cho tin; người viết mới lấy người thao tác và không được sửa bằng dữ liệu gửi lên.

Thành công trả bài đã lưu và ghi bài/chuyên mục/SEO/địa chỉ trong một giao dịch. Lỗi quyền là `AuthorizationException`; lỗi dữ liệu hoặc địa chỉ xung đột là `ValidationException` với khóa trường. Hai trang Filament ánh xạ lỗi thành `data.<tên trường>`. Nút nháp/chờ duyệt/đăng/cập nhật chỉ đặt trạng thái rồi gọi chung thao tác lưu, lỗi trả lại trạng thái biểu mẫu trước đó.

`GET /admin/bai-viet/{baiViet}/xem-truoc`, tên `bai-viet.xem-truoc`, nhận mã số bài, qua `auth`, `SetActiveOrgUnit` và quyền sửa. Thành công `200` với bản đã lưu, `X-Robots-Tag: noindex`, `Cache-Control: private, no-store`; chưa đăng nhập chuyển về đăng nhập; thiếu quyền `403`; không có, thùng rác hoặc trang tĩnh `404`. Không ghi dữ liệu và không vào sơ đồ trang.

`GET /tin-tuc/{duongDan}` giữ phản hồi `200` với tin đang hiện ở địa chỉ hiện hành. Địa chỉ cũ trả `301` thẳng tới địa chỉ hiện hành theo `APP_URL`, chỉ dẫn `no-store`, khi bài vẫn đang công khai. Đích nháp/chờ duyệt/chưa đến giờ/thùng rác/trang tĩnh đều `404`, không gửi địa chỉ mới. Các danh sách và sơ đồ chỉ dùng địa chỉ hiện hành.

Kiểm thử: `BaiVietWordpressTest`, `BaiVietCungLucTest`, cùng các nhóm bài viết, chuyên mục, tin và SEO hiện có. Hướng dẫn và giới hạn tại [Soạn bài viết và SEO](bai-viet.md).

### QUAY-03 · Thu tiền mặt và lưu đơn tại quầy

- **Lớp:** `App\Modules\BanTaiQuay\Actions\BanTaiQuay::hoanThanh(User $thuNgan, array $duLieu): DonHang`, một giao dịch. Cần ca đang mở (`CaLamViec::caDeBan`).
- **Đầu vào:** `gio` (`[bien_the_id => so_luong]`), `tong_da_xem`, `khoan_tra` (`[[hinh_thuc, so_tien], ...]`: `tien_mat` là số khách đưa; `chuyen_khoan`, `the_ngan_hang`, `vi_dien_tu` phải khít; QUAY-09), `nguoi_ban_id`, `so_dien_thoai`, `ten_khach` (bắt buộc khi khách mới), `seri` (`[bien_the_id => [so, ...]]`, mỗi máy bảo hành một số).
- **Từ chối:** `ValidationException` ở khóa `ca`, `gio`, `tien_khach_dua`, `khoan_tra`, `nguoi_ban_id`, `so_dien_thoai`, `ten_khach`, `seri.{bien_the_id}.{thứ tự}`; `AuthorizationException` khi không được bán ở cửa hàng. Không ghi gì.
- **Ghi:** `don_hang` (`tai_quay`, `hoan_thanh`), dòng đơn, sổ kho, `thanh_toan` (`tien_mat`, gắn `ca_lam_id`) qua `App\Modules\ThanhToan\Actions\GhiThanhToan`.
- **Nơi gọi phải tự chặn bấm lặp.** Màn hình `BanHang` (trait `ThuTien`, giao diện `filament/partials/thu-tien`) khóa theo giỏ và xóa giỏ sau khi bán. QUAY-07, 09, 15 và KH-03 gắn thêm vào hai tệp này.
- **Kiểm thử:** `BanTaiQuayTest`, `BanHangManHinhTest`, `GhiKhoCungLucTest`.

### QUAY-15 · Mã QR chuyển khoản

- **Lớp:** `App\Modules\ThanhToan\Support\MaQrChuyenKhoan`, không ghi dữ liệu, không gọi mạng, không tự kiểm quyền.
  - `taiKhoan(): ?array{ngan_hang, so, chu}`: `null` khi chủ chưa đặt đủ. Gọi hàm này trước.
  - `noiDung(int $soTien, string $maDon): string`: chuỗi VietQR. `$maDon` là nội dung chuyển khoản, 1 đến 25 chữ hoa không dấu và số; sai thì `InvalidArgumentException`. Chưa có tài khoản thì `LogicException`.
  - `anh(string $noiDung): string`: ảnh SVG dạng `data:`, đặt thẳng vào `src` của `<img>`.
- **Số tiền phải lấy từ máy chủ.** Có mã không có nghĩa là khách đã trả (QUAY-16).
- **Ở quầy** đơn chưa có mã lúc khách quét, nên nội dung là mã tạm của giỏ (`TQ` và 8 ký tự). Bán xong, mã nằm trong `activity_log` của đơn (`event` = `chuyen_khoan`, `properties.noi_dung`). Trang web đã có đơn thì truyền thẳng `$don->ma()`.
- **Tài khoản** ở `BusinessSettings` (`nhan_tien_ngan_hang`, `nhan_tien_so_tai_khoan`, `nhan_tien_chu_tai_khoan`), chỉ chủ đổi, nhật ký `event` = `doi_tai_khoan_nhan_tien`.
- **Kiểm thử:** `MaQrChuyenKhoanTest`.

### QUAY-16 · Xác nhận tiền đã về

- **Lớp:** `App\Modules\ThanhToan\Actions\DoiChieuTienVe`, nơi duy nhất ghi bảng `tien_ve`, không tự kiểm quyền, không tự hoàn thành đơn.
  - `nhan(int $soTien, string $noiDung, string $maGiaoDich, ?User $nguoi = null): TienVe`: `$nguoi` là người bấm tay, `null` là ngân hàng báo. Mã giao dịch trùng: ngân hàng báo thì trả lại khoản cũ (`wasRecentlyCreated` = `false`), bấm tay thì `ValidationException` ở khóa `ma_giao_dich`.
  - `daVe(string $maThamChieu): int`: tổng chưa gắn đơn của mã `TQ…` hoặc `DH…`.
  - `ganDon(string $maThamChieu, int $phaiVe, int $don): array|int`: gọi trong giao dịch tạo hoặc xác nhận đơn. Trả danh sách `TienVe` đã gắn; tổng không đúng bằng `$phaiVe` thì không gắn gì và trả tổng đang có. Nơi gọi ghi `thanh_toan` bằng `GhiThanhToan::taiQuay(..., $maGiaoDich)`.
- **Ở quầy:** `BanTaiQuay::hoanThanh` nhận thêm `ma_ck` (mã tạm của giỏ, do máy chủ giữ). Đơn có khoản `chuyen_khoan` mà tiền về chưa khớp thì `ValidationException` ở khóa `khoan_tra`.
- **Ngân hàng báo (SePay, chủ chọn 29/12/2026):** `POST /tien-ve/thong-bao`, thân JSON theo mẫu webhook của SePay (`id`, `transferType`, `transferAmount`, `content`, `referenceCode`…). Tiêu đề `X-SePay-Timestamp` (giây Unix, lệch tối đa 5 phút) và `X-SePay-Signature` = `sha256=` + HMAC-SHA256 dạng hex của chuỗi `{thời điểm}.{thân thô}` với `TIEN_VE_KHOA`. Mã giao dịch lưu là `referenceCode` của ngân hàng; rỗng hoặc có ký tự lạ thì dùng `SEPAY{id}`. `transferType` = `out` thì không ghi. Trả `200 {"success": true, "moi": true|false}`; `401` chữ ký sai hoặc quá hạn, `404` chưa đặt khóa, `422` thiếu trường. Tối đa 60 lần mỗi phút.
- **Cài trên SePay:** Tích hợp WebHooks, sự kiện Tiền vào, định dạng JSON, bảo mật HMAC-SHA256 với cùng khóa đặt ở `TIEN_VE_KHOA`.
- **Đọc định kỳ từ API SePay:** lệnh `tien-ve:doc-sepay`, lịch chạy mỗi phút, lớp `App\Modules\ThanhToan\Actions\DocGiaoDichSePay`. Gọi `GET {SEPAY_API_URL}/transactions` với `Authorization: Bearer {SEPAY_API_TOKEN}`, chỉ tiền vào, sắp theo ngày tăng dần, đọc hết các trang; lần đầu đọc một ngày gần nhất, sau đó đọc từ `since_id` lưu ở bộ nhớ đệm khóa `sepay:giao-dich-cuoi`. Mỗi dòng đi qua `DoiChieuTienVe::nhan` với mã `reference_number`, nên giao dịch đã đến qua webhook không ghi lại. Dòng thiếu mã ngân hàng thì bỏ qua và ghi nhật ký, để webhook ghi. SePay lỗi thì lệnh báo lỗi, giữ mốc cũ. Chưa đặt token thì lệnh không gọi SePay.

### WEB-03 · Trả trước bằng QR trên trang web

- `DatHang::handle(..., int $tongDaXem, bool $traQr = false)`: `$traQr` thì đơn ở `cho_tra_tien`, chưa báo cửa hàng. Chưa đặt tài khoản nhận tiền thì `ValidationException` ở khóa `dat_hang`.
- Sự kiện `ThanhToan\Events\TienDaVe(tienVeId)`: phát sau khi ghi khoản tiền có mã `DH…` hoặc `TQ…`.
- `DonTrucTuyen\Actions\ChotDonChoTraTien::chot(int $donHangId)`: đủ tiền nhận trong 15 phút thì sang `cho_xac_nhan`, quá hạn thì `het_han`; đơn trạng thái khác thì không làm gì. Lệnh `don-hang:het-han-qr` chạy mỗi phút.
- `DonHang::scopeTrucTuyenThayDuoc` và quy tắc xem đơn loại `cho_tra_tien`, `het_han`.
- Hoàn tiền: `GhiThanhToan::canHoan(don)` tạo dòng âm `cho_thanh_toan` khi hủy đơn đã trả; `daHoan(khoan, nguoi, maGiaoDich): bool` duyệt một lần. Trang `HoanTien` cần `XuLy:TienVe` ở đơn vị gốc.
- **Kiểm thử:** `TraBangQrTest`.
- **Kiểm thử:** `DoiChieuTienVeTest`.

### KH-03 · Đổi điểm tại quầy (mục 1 máy chủ)

- **Lớp:** `App\Modules\KhachHang\Actions\DoiDiem`.
  - `tru(int $khach, int $soDiem, int $don): int`: ghi dòng âm `doi_diem`, trả số tiền trừ. Gọi ngoài giao dịch thì `LogicException`.
  - `toiDa(int $phaiTra, int $diemCo): int`: số điểm nhiều nhất dùng được, cho màn hình; `tru` cũng kiểm bằng hàm này.
- **Đọc điểm:** `KhachHang::diem()`, có thể âm (KH-05). Màn hình bán chỉ hiện số điểm theo số điện thoại, không mở hồ sơ khách.
- **Thứ tự trong giao dịch bán:** khóa `ton_kho` → ghi `don_hang` có `khach_hang_id`, `tien_hang`, `tien_giam_gia` → `tru()` (khóa `khach_hang`, rồi `lich_su_diem`) → ghi `tien_tru_diem`, `tong_tien` → ghi thanh toán → `DonHoanThanh`. Không khóa tồn sau khi đã gọi `tru()`.
- **Giao dịch phải cho thử lại** (`DB::transaction(..., 5)`): MariaDB báo lỗi cho người đến sau, chạy lại mới thấy số điểm mới.
- **So số tiền trả về với số đang hiện cho thu ngân;** khác nhau (chủ vừa đổi mức) thì từ chối như `tong_da_xem`.
- **Từ chối:** `ValidationException` ở khóa `so_diem`: không dương, quá số điểm có, quá số phải trả, đổi điểm đang tắt, khách không còn, không phải đơn quầy của khách đó, đơn đã đổi điểm.
- **Màn hình:** hộp thu tiền gửi `so_diem` vào `BanTaiQuay::hoanThanh`; `tong_da_xem` là số sau giảm giá và trừ điểm.
- **Kiểm thử:** `DoiDiemTest`, `DungDiemTaiQuayTest`, `GhiKhoCungLucTest` (hai máy cùng đổi).

### Chấm công

- **Lớp:** `App\Modules\Nen\Actions\ChamCong`, mô hình `App\Modules\Nen\Models\ChamCong`.
  - `vao(User $nguoi, ?string $ip)`, `ra(User $nguoi, ?string $ip)`: từ chối bằng `ValidationException` ở khóa `cham_cong`.
  - `dangMo(User $nguoi)`: lượt chưa tan, hoặc rỗng.
  - `sua(User $quanLy, int $luot, CarbonInterface $vao, ?CarbonInterface $ra, string $lyDo)`: giờ quốc tế. Từ chối ở khóa `vao_luc`, `ra_luc`, `ly_do`; ngoài phạm vi hoặc giờ của chính mình thì `AuthorizationException`.
- **Đọc:** `App\Modules\Nen\Support\BangCong::thang(int $nhanVien, string $thang)` trả `luot`, `so_ngay`, `so_phut`; không tự kiểm quyền. Danh sách của quản lý lọc bằng `ChamCong::query()->trongPhamVi($nguoi)`.
- **Quyền:** `ChamCong:Sua` (Quản lý) để xem và sửa công người khác. Chấm công của mình không cần quyền.
- **Kiểm thử:** `ChamCongTest`, `GhiKhoCungLucTest` (hai máy cùng bấm).

### QUAY-08 · Hủy đơn tại quầy trong ca

- **Lớp:** `App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay::huy(User $thuNgan, int $don, string $lyDo): void`. Chỉ người mở ca hủy đơn của ca đó, khi ca còn mở.
- **Từ chối:** `ValidationException` ở `ly_do` hoặc `don`; `AuthorizationException` khi không được bán ở cửa hàng. Không ghi gì.
- **Ghi:** sổ kho cộng lại theo giá vốn đã xuất, xóa `bao_hanh_den`, mỗi khoản đã thu một dòng `thanh_toan` âm cùng hình thức (ghi qua `GhiThanhToan::taiQuay`; tiền trong két chỉ tính `GhiThanhToan::TRONG_KET`), `don_hang` sang `da_huy`. Sau giao dịch gửi chuông qua `ChuongQuay::bao` (dùng chung với giảm giá).
- **Màn hình:** `DonTrongCa` (`/admin/don-trong-ca`).
- **Sự kiện:** phát `App\Modules\DonTrucTuyen\Events\DonDaHuy` trong giao dịch, sau khi đơn đã lưu. `TichDiem::thuHoi` nghe để thu hồi điểm (KH-05, một dòng `huy_don`). Lớp nghe báo lỗi thì đơn không bị hủy.
- **Thẻ sau:** QUAY-10 phải chặn hủy đơn đã trả hàng; QUAY-09 phải hoàn đúng từng hình thức thanh toán.

### QUAY-10 · Đổi và trả hàng

#### `TraHang::xem(User $thuNgan, int $donGoc, array $dong = []): array`

Xem trước, không ghi gì. `$dong` là `[dong_goc_id => số lượng trả]`. Trả `don`, `dong` (mọi dòng của đơn gốc kèm `con` là số còn trả được), `hoan`, `khoan` (`[hình thức, số tiền]`).

#### `TraHang::tra(User $thuNgan, int $donGoc, array $dong, string $lyDo): DonHang`

- Cần ca đang mở tại đúng cửa hàng đã bán; đơn gốc tại quầy, đã hoàn thành, mua không quá 7 ngày (ngày mua cộng 7).
- Đơn trả: `don_goc_id`, tiền và số lượng âm, `ghi_chu` là lý do, `nguoi_ban_id` của đơn gốc. Phát `DonHoanThanh`; `tien_tru_diem` âm là phần điểm phải trả lại (KH-05).
- Hoàn tiền mặt trước, rồi khoản khác theo thứ tự đã thu; mỗi hình thức không quá số đã thu.
- Lỗi theo khóa: `ly_do`, `dong`, `don`, `ca`. Không có quyền bán: `AuthorizationException`.
- `HuyDonTaiQuay::huy` từ chối đơn trả và đơn đã có trả hàng.

### QUAY-12 · Đếm két và xác nhận ca

#### `CaLamViec::dong(User $nguoi, int $ca, mixed $demDuoc, ?string $ghiChu = null): CaLam`

Lưu `tien_mat_du_kien` (đầu ca + khoản `da_thanh_toan` của ca thuộc `GhiThanhToan::TRONG_KET`), `tien_mat_dem_duoc`, `ghi_chu`. Lỗi theo khóa: `tien_mat_dem_duoc`, `ghi_chu`, `ca`; ca của người khác: `AuthorizationException`. `duKien(CaLam): int` để xem trước.

#### `CaLamViec::xacNhan(User $quanLy, int $ca): CaLam`

Theo `QuyTacDuyet` (thu ngân của ca không tự xác nhận, trừ chủ): sai thì `AuthorizationException`. Ca chưa đóng hoặc đã xác nhận: lỗi khóa `ca`. `tien_mat_dem_duoc` trống nghĩa là chưa đếm.

### Đổi ngôn ngữ · Dịch tự động

**Trạng thái:** đã giao, 27/12/2026. Nơi gọi: `resources/js/ngon-ngu.js` (bộ chọn ở cửa hàng, xác thực, tài khoản, Filament).

Hai đường dẫn công khai, không cần đăng nhập, qua lớp kiểm tra `KiemTraYeuCauDich` (thân yêu cầu quá `ngon-ngu.so_byte` = 64 KB thì `413`; mọi phản hồi có `Cache-Control: no-store, private`) và giới hạn `throttle:dich-ngon-ngu` (30 lần/phút mỗi phiên, 120 lần/phút mỗi IP, vượt thì `429`). Xử lý ở `App\Modules\Nen\Support\DichTuDong`.

#### `GET /ngon-ngu` (`ngon-ngu.danh-sach`)

- **Kết quả `200`:** `{"san_sang": bool, "ngon_ngu": [{"ma", "ten", "nhan", "dich_may"}]}`. Liệt kê `vi` (luôn đứng đầu) và các ngôn ngữ trong cấu hình có tệp bảng dịch `lang/giao-dien/<mã>.json`. `dich_may` cho biết bộ dịch có mô hình từ tiếng Việt sang ngôn ngữ đó; `false` thì trang chỉ dịch nhãn theo bảng, đoạn dài giữ tiếng Việt. Ngôn ngữ khai `'dich_may' => false` trong cấu hình (tiếng Lào `lo`) luôn có `dich_may: false`, kể cả khi bộ dịch báo có mô hình. Mất kết nối hoặc địa chỉ không phải nội bộ: vẫn liệt kê ngôn ngữ có bảng, với `dich_may: false`. Tắt cờ hoặc chưa có bảng nào: chỉ có `vi`, `san_sang: false`.

#### `GET /ngon-ngu/bang/{ma}` (`ngon-ngu.bang`)

- **Dùng để:** lấy bảng dịch chữ giao diện soạn sẵn của một ngôn ngữ (quyết định 5 trong `design.md` của `doi-ngon-ngu-dich-tu-dong`). Công khai, không cần đăng nhập; nằm ngoài nhóm `KiemTraYeuCauDich`, chỉ qua `throttle:dich-ngon-ngu`.
- **Tham số:** `ma` là mã trong `config/ngon-ngu.php`, khác `vi`.
- **Kết quả `200`:** `{"ngon_ngu": "<mã>", "bang": {"<chữ tiếng Việt>": "<bản dịch>"}}`; bảng rỗng vẫn là đối tượng `{}`. Có `ETag` (SHA-256 nội dung tệp) và `Cache-Control: max-age=300, public`; gửi lại `If-None-Match` trùng thì nhận `304` không có thân.
- **Lỗi:** `404` khi mã lạ, là `vi` hoặc chưa có tệp bảng. Tệp sai định dạng ném lỗi máy chủ (`500`) để phát hiện khi soạn bảng, không trả bảng hỏng.
- **Dữ liệu:** đọc `config('ngon-ngu.thu_muc_bang')`, mặc định `lang/giao-dien/<mã>.json`; không chứa dữ liệu người dùng.

#### `POST /ngon-ngu/dich` (`ngon-ngu.dich`)

- **Đầu vào:** `ngon_ngu_nguon`, `ngon_ngu` (mã trong `config/ngon-ngu.php`, `zh-Hant` ứng với mã dịch `zt`); `doan`: 1–30 phần tử `{"ma", "noi_dung"}`, `ma` không trùng, chỉ chữ số, `-`, `_`, tối đa 64; `noi_dung` tối đa 1.000 ký tự, tổng 4.000. Cần mã chống giả mạo (`X-CSRF-TOKEN`).
- **Kết quả `200`:** `{"ngon_ngu": "<mã>", "ban_dich": [{"ma", "noi_dung"}]}` cùng thứ tự đầu vào. Nguồn trùng đích, hoặc nguồn hay đích là ngôn ngữ chỉ dịch tay (`lo`), thì trả lại nguyên văn, không gọi bộ dịch, kể cả khi tắt cờ. Bản dịch lưu đệm 1 giờ theo phiên, người dùng và đơn vị đang chọn, không dùng chung giữa các tài khoản.
- **Lỗi:** `419` thiếu mã chống giả mạo; `422` sai đầu vào hoặc ngôn ngữ chưa có mô hình; `429` quá giới hạn hoặc quá 2 lượt dịch cùng lúc (`Retry-After: 5`); `502` bộ dịch trả thiếu hoặc sai bản dịch; `503` tắt cờ, chưa cấu hình địa chỉ nội bộ hoặc mất kết nối. Câu lỗi tiếng Việt, không lộ địa chỉ bộ dịch; không theo chuyển hướng.

### Chọn nước mua hàng (OpenSpec `da-quoc-gia`, thẻ 6)

**Trạng thái:** đã giao, 31/12/2026. Nơi gọi: `resources/views/components/chon-nuoc.blade.php` (biểu mẫu thường trong đầu trang cửa hàng, không cần JavaScript).

#### `POST /quoc-gia` (`quoc-gia.chon`)

- **Lớp kiểm tra yêu cầu:** nhóm `web` (mã chống giả mạo), `throttle:60,1`. Không cần đăng nhập.
- **Đầu vào:** `ma`: mã nước trong `config/quoc-gia.php`.
- **Kết quả:** chuyển hướng về trang trước (không có thì trang chủ), kèm cookie `quoc_gia` (mã hóa như mọi cookie của Laravel, giữ 1 năm). Mã lạ hoặc nước chưa mở (`NuocWeb::danhSach()`: có cửa hàng nhận đơn trực tuyến và có danh sách nơi giao) thì cookie là `VN`. Không trả lỗi kiểm tra.
- **Đọc lại:** `App\Modules\DonTrucTuyen\Support\NuocWeb::ma()` đọc cookie một lần mỗi yêu cầu (kể cả yêu cầu Livewire cập nhật), giá trị lạ hoặc nước chưa mở thành `VN`. `DanhMucWeb`, `LocSanPham`, `NoiGiao`, `TinhPhuong`, `GioHang`, `DatHang` và `SoDienThoai::maNuocDangLam()` (khi người dùng không có đơn vị đang làm) dùng giá trị này.

### BC-12 · Kỳ theo tuần, số bán theo biến thể, giá trị tồn

**Trạng thái:** đã xong, 27/12/2026. Lớp `App\Modules\BaoCao\Support\BaoCaoBanHang`. Các hàm chỉ đọc và **không tự kiểm tra quyền hay phạm vi**: nơi gọi phải lọc đơn vị trước.

- **`KY`:** thêm `tuan-nay` (từ 0 giờ thứ Hai, giờ Việt Nam) và `tuan-truoc`. Mọi bộ lọc dùng chung (bảng tổng quan, xếp hạng cửa hàng, doanh số nhân viên, doanh số của tôi) có cả hai.
- **`banTheoBienThe(Builder $donHoanThanh): Builder`** — cột `bien_the_id`, `da_ban`, `tien_hang`; hàng trả đã trừ. Có thể có dòng `da_ban` bằng 0 hoặc âm, nơi gọi tự bỏ. Không có đơn thì rỗng. KHO-16 gọi: `banTheoBienThe(donHoanThanhTrongKhoang($tu, $den)->where('don_hang.don_vi_id', $cuaHang))`, `$tu`, `$den` là giờ UTC.
- **`giaTriTon(Builder $donVi): array{gia_von, gia_ban}`** — `$donVi` từ `phamVi($user, $loc)->select('org_units.id')`; giá bán là giá hiện tại của biến thể. Không có tồn thì cả hai bằng 0.
- **Kiểm thử:** `TongQuanTest`.

### HD-02 · Hóa đơn điện tử của đơn bán

- **Lập:** nghe `DonHoanThanh` (bỏ qua đơn trả), ghi `hoa_don_dien_tu` trong giao dịch bán, gửi qua hàng đợi sau khi giao dịch xong.
- **Người mua:** `BanTaiQuay::hoanThanh` nhận thêm `nguoi_mua{ten, ma_so_thue, dia_chi, email}` (không bắt buộc); sai dạng thì `ValidationException` khóa `nguoi_mua.*`, không tạo đơn.
- **Gửi:** `LapHoaDon::gui(int $hoaDonId): ?HoaDonDienTu`, gọi lại không ra hóa đơn thứ hai; trả `null` khi nơi khác đang gửi. Lỗi ghi vào cột `loi`.
- **Màn hình:** `/admin/hoa-don-chua-gui`, quyền `XuLy:HoaDon` (Kế toán, Quản lý), theo phạm vi đơn vị. Cơ sở dữ liệu đang chạy phải `migrate` và chạy lại `RoleSeeder`.
- **Kiểm thử:** `HoaDonDienTuTest`.

### HD-03 · Điều chỉnh hóa đơn khi trả, hủy

- **Lập:** đơn trả (`DonHoanThanh`) và đơn hủy (`DonDaHuy`) ghi một dòng `loai = dieu_chinh` (hoặc `thay_the` theo `services.hoa_don_dien_tu.cach_dieu_chinh`), `hoa_don_goc_id` trỏ về gốc. Gốc chưa phát hành thì dòng thành `bo`, gốc gửi phần còn lại hoặc thành `bo`.
- **Màn hình:** `/admin/hoa-don-chua-gui` tên "Hóa đơn điện tử", bộ lọc mặc định "Chưa gửi được".
- **Kiểm thử:** `HoaDonDieuChinhTest`. Chờ kế toán xác nhận cách điều chỉnh.

### Quà năm mới (OpenSpec `tong-ket-nam-2026`, phần 2)

- `moHop(int $hop)` của thành phần `qua-nam-moi` trên `/tong-ket-nam`: chỉ nhận số hộp 1 đến 3; thành công thì ghi một dòng `qua_nam_moi` và phát sự kiện `qua-mo`; từ chối thì lỗi ở khóa `qua`, không ghi gì. Chưa đăng nhập: 403.
- `GioHang::chiTiet()` mỗi dòng thêm `giaQua`, `tien`, `quaHetHan`; `tong` là tổng các `tien`.
- `DatHang::handle()` không đổi tham số; `tongDaXem` là tổng đã tính giá quà.
