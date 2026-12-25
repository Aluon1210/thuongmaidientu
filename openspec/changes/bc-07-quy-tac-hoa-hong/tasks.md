# Tasks

## 1. Dữ liệu

- [ ] 1.1 Tệp thay đổi cơ sở dữ liệu `quy_tac_hoa_hong`: cột như thiết kế, ràng buộc đúng một trong hai đối tượng (nhánh SQLite riêng vì không `ALTER TABLE` thêm được ràng buộc), chỉ mục không trùng theo đối tượng và ngày áp dụng. **KHÔNG chạy trên cơ sở dữ liệu `khoinghiep`**; kiểm bằng `php artisan test --filter=DatabaseSchemaTest` và cơ sở dữ liệu tạm.
- [ ] 1.2 Cập nhật `docs/co-so-du-lieu.md`: thêm mục bảng `quy_tac_hoa_hong`, ghi rõ quy ước lưu `muc` theo kiểu.

## 2. Máy chủ: đặt và tra cứu mức

- [ ] 2.1 `App\Modules\BaoCao\Models\QuyTacHoaHong` (Eloquent) cùng enum `KieuHoaHong`, DTO `MucHoaHong` ở `Support`.
- [ ] 2.2 `QuyTacHoaHong::dat()`: chỉ Chủ đặt được (`isOwner()`), đúng một trong hai đối tượng, giới hạn mức theo kiểu (0–10000 phần vạn cho phần trăm, không âm cho số tiền); kiểm thử người không phải Chủ gọi thẳng bị từ chối, sai giới hạn mức bị từ chối, đặt hai lần trùng đối tượng và ngày bị cơ sở dữ liệu chặn.
- [ ] 2.3 `QuyTacHoaHong::mucCho()`: chọn theo thứ tự sản phẩm → nhóm gần nhất → nhóm cha dần lên, lấy quy tắc mới nhất có ngày áp dụng không sau ngày hỏi; nạp một lần vào kho nhớ tiến trình, không dồn truy vấn theo từng sản phẩm; kiểm thử bốn trường hợp: sản phẩm thắng nhóm, nhóm con thắng nhóm cha, không có quy tắc thì 0, quy tắc tương lai chưa có hiệu lực hôm nay (đổi mức khi tháng đang chạy không đổi số đã tính).
- [ ] 2.4 `QuyTacHoaHong::hienHanhVaSapToi()` cho màn hình xem mức đang áp dụng và mức sắp tới.

## 3. Giao diện: đặt quy tắc

- [ ] 3.1 Trang Filament `DatQuyTacHoaHong` (đã gọi `thiet-ke-chuc-nang` từ lúc khảo sát theo AGENTS.md): chọn nhóm hàng hoặc sản phẩm, kiểu, mức, ngày áp dụng; bảng mức đang áp dụng và sắp tới. `canAccess()` chỉ Chủ.
- [ ] 3.2 Kiểm thử Livewire: Chủ đặt quy tắc hợp lệ, người không phải Chủ mở thẳng trang bị chặn (`canAccess()` và gọi hành động đặt).
- [ ] 3.3 Thử màn hình ở 375px và máy tính; ghi lại đã thử trong báo cáo.

## 4. Tài liệu và dọn

- [ ] 4.1 Cập nhật UC-806 trong `docs/ca-su-dung.md` (trạng thái "Đã có", vào từ đúng đường dẫn màn hình), chạy `php scripts/cap-nhat-html-ca-su-dung.php`.
- [ ] 4.2 Cập nhật "Bảng được ghi" và mục mã trong `app/Modules/BaoCao/README.md`.
- [ ] 4.3 Chạy `composer ci:check` (Pint, PHPStan, PHPUnit các tệp đã viết), lưu bằng chứng trước khi báo cáo.

## Workflow follow-up

- Sau khi CON TỔNG duyệt và hợp nhất, chạy `openspec archive bc-07-quy-tac-hoa-hong` rồi `openspec validate --all --strict`.
