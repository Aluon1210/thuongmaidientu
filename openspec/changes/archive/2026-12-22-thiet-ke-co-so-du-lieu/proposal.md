# Đề xuất

## Why

Giai đoạn 1 đã có cây tổ chức, nhân viên và phân quyền. Các giai đoạn 2–5 (sản phẩm, kho, bán tại quầy, trang web) cần chung một nền dữ liệu. Chủ doanh nghiệp muốn chốt và tạo cơ sở dữ liệu bằng các tệp thay đổi cơ sở dữ liệu trước, chưa viết lớp dữ liệu, giao diện hay nghiệp vụ, để thấy cả bức tranh dữ liệu và tránh phải sửa bảng qua lại giữa các giai đoạn.

## What Changes

- Thêm bảng **danh mục sản phẩm**: nhóm hàng, sản phẩm, biến thể (tối đa 2 thuộc tính như màu và kích cỡ), mã hàng, mã vạch, một giá bán chung, thời hạn bảo hành (tháng) và thuế suất GTGT của sản phẩm.
- Thêm bảng **kho**: tồn kho theo từng cửa hàng, kho và biến thể (kèm giá vốn bình quân và mức tồn tối thiểu), sổ kho ghi mọi lần tăng giảm.
- Thêm bảng **nhập hàng và công nợ**: nhà cung cấp, phiếu nhập, phiếu trả tiền nhà cung cấp.
- Thêm bảng **chuyển kho và kiểm kê**, có trạng thái chờ duyệt và người duyệt.
- Thêm bảng **khách hàng và tích điểm**: khách nhận diện bằng số điện thoại, sổ điểm.
- Thêm bảng **bán hàng**: ca làm và chốt két, đơn bán tại quầy và trực tuyến (kể cả đơn trả hàng), dòng đơn, thanh toán (kể cả mã QR tự xác nhận và thu hộ).
- **Bảo hành và hóa đơn điện tử về sau:** dòng đơn lưu hạn bảo hành, số sê-ri hoặc IMEI và thuế suất lúc bán; có chỉ mục để nhân viên tra đơn theo số điện thoại khách, mã hóa đơn hoặc số sê-ri ở mọi cửa hàng.
- Thêm cột **mã PIN duyệt** (đã băm) cho người dùng, để quản lý duyệt ngay trên máy bán hàng.
- Tên bảng, tên cột và mã lưu trữ của các bảng mới đặt bằng tiếng Việt không dấu.
- Không đổi bảng hiện có nào khác. Không phá vỡ tương thích: mọi bảng đều mới, chưa có dữ liệu.

**Tác nhân:** chủ doanh nghiệp duyệt thiết kế. Người dùng sau này của các bảng là văn phòng (tạo sản phẩm), quản lý và thủ kho (phiếu kho), thu ngân và nhân viên bán hàng (đơn, ca), khách hàng (đơn trực tuyến).

**Phạm vi:** chỉ các tệp thay đổi cơ sở dữ liệu và kiểm thử ràng buộc dữ liệu. Chưa có lớp dữ liệu, trang quản trị Filament, quy tắc phân quyền hay nghiệp vụ; các giai đoạn sau làm những phần đó trên các bảng này.

**Ngoài phạm vi:** chỉ tiêu và hoa hồng (đang chờ chốt 11 câu hỏi), bảng hóa đơn điện tử (giai đoạn 6), phiếu tiếp nhận bảo hành, theo dõi số sê-ri trong kho, khuyến mãi, lô và hạn dùng, trả hàng cho nhà cung cấp, thu chi tiền mặt trong ca, nhiều mức giá.

**Tiêu chí nghiệm thu:**

1. `php artisan migrate:fresh --seed` chạy thành công trên MariaDB; `php artisan migrate:rollback` gỡ hết các bảng mới rồi chạy lại được.
2. Toàn bộ kiểm thử hiện có vẫn đạt trên SQLite.
3. Kiểm thử ràng buộc chứng minh cơ sở dữ liệu từ chối: mã hàng trùng, mã vạch trùng, hai dòng tồn cho cùng đơn vị và biến thể, số điện thoại khách trùng, mã giao dịch thanh toán trùng; và chặn xóa đơn vị, biến thể hoặc người dùng đã có chứng từ.
4. Mỗi chứng từ cần duyệt (phiếu nhập, chuyển kho, kiểm kê, giảm giá vượt ngưỡng, hủy đơn đã thu tiền) có chỗ lưu người duyệt và thời điểm duyệt.
5. Dòng đơn có chỗ lưu hạn bảo hành, số sê-ri và thuế suất; có chỉ mục để tra đơn theo khách (số điện thoại) và theo số sê-ri.

## Năng lực

### Năng lực mới

- `danh-muc-san-pham`: dùng chung toàn doanh nghiệp: nhóm hàng, sản phẩm, biến thể, mã hàng, mã vạch, giá bán, thời hạn bảo hành, thuế suất GTGT.
- `kho`: tồn kho theo đơn vị, giá vốn bình quân, sổ kho, nhà cung cấp và công nợ, phiếu nhập, chuyển kho, kiểm kê và việc duyệt các phiếu đó.
- `ban-hang`: đơn bán tại quầy và trực tuyến, đơn trả hàng, thanh toán, ca và chốt két, giao hàng do cửa hàng tự giao, duyệt bằng mã PIN, hạn bảo hành và số sê-ri trên dòng đơn, tra cứu đơn để bảo hành và xuất hóa đơn.
- `khach-hang-than-thiet`: khách nhận diện bằng số điện thoại, liên kết tài khoản trang web, sổ điểm tích và đổi.

Tên năng lực cũng là tên thư mục đặc tả, nên viết không dấu, nối bằng gạch ngang.

### Năng lực thay đổi

(Không có. Đặc tả `architecture-first` chỉ được dịch sang tiếng Việt, không đổi yêu cầu.)

## Ảnh hưởng

- **Mã mới:** 4 tệp thay đổi cơ sở dữ liệu trong `database/migrations/`, một tệp kiểm thử ràng buộc trong `tests/Feature/`.
- **Tài liệu mới:** `docs/co-so-du-lieu.md` gồm sơ đồ quan hệ các bảng, quy ước đặt tên và các bước thêm bảng mới, để sau này nâng cấp và xử lý sự cố chỉ cần tra một nơi.
- **Bảng hiện có:** thêm cột `ma_pin` vào `users`. Các bảng mới có khóa ngoại tới `org_units` và `users`.
- **Đặt tên:** bảng, cột và mã lưu trữ (trạng thái, kênh, hình thức) của bảng mới bằng tiếng Việt không dấu, ví dụ `phieu_nhap_hang`, `nguoi_duyet_id`, `cho_duyet`. Các lớp dữ liệu ở giai đoạn sau phải khai báo tên bảng và tên khóa ngoại vì Laravel mặc định đoán tên tiếng Anh (mục 12 của thiết kế).
- **Nơi gọi bị ảnh hưởng về sau:** `OrgUnit::canBeDeleted()` và việc xóa người dùng ở trang Nhân viên. Khóa ngoại kiểu chặn xóa sẽ báo lỗi cơ sở dữ liệu nếu xóa đơn vị hoặc người đã có chứng từ. Hiện chưa có dữ liệu nên chưa ảnh hưởng; giai đoạn có lớp dữ liệu phải mở rộng các điều kiện chặn xóa này.
- **Thư viện:** không thêm thư viện. Ảnh sản phẩm dùng bảng `media` có sẵn của `spatie/laravel-medialibrary`.
- **Triển khai:** chưa có máy chủ chạy thật, nên các tệp thay đổi cơ sở dữ liệu còn sửa được trước khi lên máy chủ.
