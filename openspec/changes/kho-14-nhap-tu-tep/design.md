# Thiết kế

## Khảo sát

- `NhapTonDauKy` ghi phiếu kiểm kê, tồn và sổ kho trong một giao dịch, tự chặn đơn vị không giữ tồn: dùng nguyên, gọi trong giao dịch ngoài.
- Quy tắc kiểm của `SanPhamForm` nằm trong khai báo biểu mẫu, lớp nghiệp vụ không được gọi ngược màn hình (`RanhGioiPhanHeTest`): chép lại giới hạn (độ dài, khoảng giá trị) vào `NhapTuTep`; mức thuế suất lấy từ `SanPham::THUE_SUAT` nên không lệch.
- `SanPhamPolicy::create` và `::nhapTonDauKy` là quyền đã có.

## Trình nhập của Filament: không dùng

`ImportAction` xử lý theo lô trong hàng đợi, mỗi dòng một điểm lưu riêng; dòng sai bị ghi vào danh sách lỗi còn dòng đúng vẫn được ghi (`vendor/filament/actions/src/Imports/Jobs/ImportCsv.php`), và chỉ đọc CSV. Không đạt điều kiện "sai một dòng thì không ghi dòng nào". Đọc tệp bằng `openspout` đã có.

## Quyết định

- Vị trí: `App\Modules\SanPham\Actions\NhapTuTep` và trang `App\Modules\SanPham\Filament\Pages\NhapSanPhamTuTep` (đăng ký qua `SanPhamResource::getPages`). Tồn vẫn chỉ đổi qua `NhapTonDauKy` → `GhiKho`.
- Chỉ nhận `.xlsx`, tối đa 2000 dòng, 5 MB. CSV bỏ qua vì dấu phân cách và bảng mã tùy máy.
- Mỗi dòng là một biến thể. Các dòng cùng nhóm hàng và tên (không phân biệt hoa thường) gộp thành một sản phẩm; thuế suất, bảo hành, tên thuộc tính trong nhóm dòng phải giống nhau.
- Thêm hai cột "Tên thuộc tính" ngoài hai cột giá trị: không có tên thì biểu mẫu sản phẩm không giữ giá trị.
- Nhóm hàng phải có sẵn, ghi "Tên" hoặc "Cha › Con"; để trống được.
- Mã hàng, mã vạch không trùng trong tệp và trong hệ thống, không phân biệt hoa thường.
- Số phải là số nguyên không dấu phân cách; thuế suất nhận 0, 5, 8, 10 (cả dạng phần trăm của Excel), KCT, KKKNT.
- Một tệp nhập tồn vào một cửa hàng hoặc kho đang hoạt động, chọn trên trang. "Giá vốn chưa thuế" bắt buộc khi số lượng lớn hơn 0.

## Hợp đồng

- `doc(string $duongDan): array{dong: list, loi: array<int, list<string>>}`: khóa của `loi` là số dòng trong tệp (dòng tiêu đề là 1; khóa 0 là lỗi cả tệp). Không ghi gì.
- `ghi(string $duongDan, ?OrgUnit $donVi, User $nguoi): int` số sản phẩm: kiểm quyền, trong một giao dịch đọc lại tệp và kiểm lại, tạo sản phẩm, biến thể, gọi `NhapTonDauKy`. Lỗi thì `ValidationException` hoặc `AuthorizationException`, không ghi gì. Trùng mã do người khác vừa ghi: ràng buộc không trùng của cơ sở dữ liệu làm quay lui.

## Giao diện

Theo mẫu trang In tem (thành phần `x-filament`, bảng cuộn ngang trên điện thoại). Không gọi kỹ năng thiết kế giao diện riêng: trang chỉ gồm chọn đơn vị, chọn tệp, bảng và hai nút.

## Duyệt

Phiên điều phối duyệt thay theo lời chủ ngày 28/12/2026 (nội dung: đề xuất, thiết kế, đặc tả, danh sách việc này; tham chiếu: lời giao việc KHO-14).
