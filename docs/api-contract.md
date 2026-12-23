# Hợp đồng giữa phần máy chủ và giao diện

**Trạng thái:** khung, chưa có hợp đồng của thẻ nào. Con 2 bổ sung theo từng thẻ, trước khi giao phần của mình cho con 1 hoặc con 3. Riêng KH-04 và ND-07 do con 1 ghi, vì con 1 làm trước. Phân công ở [phan-cong-the.md](phan-cong-the.md).

Phần lớn giao diện (Filament, Livewire) gọi thẳng lớp PHP, không qua đường dẫn. Vì vậy hợp đồng thường là **một hàm**: tham số, kết quả, lỗi, quyền. Chỉ ghi đường dẫn khi có nơi bên ngoài gọi vào, ví dụ nhà cung cấp QR báo tiền.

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

### NM-07 · Quy tắc duyệt dùng chung

**Trạng thái:** đã giao, 23/12/2026. Phần nội bộ của máy chủ: giao diện không gọi thẳng. Quyền: `Duyet:ChungTu` (vai trò mẫu Quản lý).

#### `QuyTacDuyet::duocDuyet(User $nguoi, OrgUnit $donVi, ?int $nguoiLapId = null): bool`

- **Dùng để:** hỏi một người có được duyệt việc của đơn vị này không. Dùng cho cả năm việc ở `docs/nghiep-vu.md` mục 9.1, kể cả ẩn hiện nút và kiểm người nhập PIN.
- **Quyền và phạm vi:** đang làm việc, và có một phân công vừa có quyền `Duyet:ChungTu` vừa ở đơn vị bao trùm `$donVi`. Xét mọi phân công, không theo đơn vị đang chọn. Chủ doanh nghiệp luôn được.
- **Tham số:** `$nguoiLapId` truyền vào thì người lập không được tự duyệt, trừ chủ. Phiếu kho **phải** truyền. Giảm giá, hủy đơn tại quầy chờ quyết định QĐ-11.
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
- **Nơi gọi:** chưa có; KHO-03, KHO-06, KHO-11, QUAY-06 sẽ gọi.
- **Kiểm thử:** `QuyTacDuyetTest`, `GhiKhoCungLucTest` (MariaDB).
