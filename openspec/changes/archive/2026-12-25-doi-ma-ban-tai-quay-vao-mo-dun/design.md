## Khảo sát

Máy chủ `codegraph` không kết nối được nên dùng tìm kiếm văn bản và phân tích tĩnh. Ba nhánh của CON 1, 2, 3 không có gì riêng so với `main` và không có tệp sửa dở, nên lúc này dời không gây xung đột với họ.

### Tệp dời

| Từ `app/` | Tới `app/Modules/BanTaiQuay/` | Phải thêm `use` vì không còn chung thư mục |
|---|---|---|
| `Actions/CaLamViec.php` | `Actions/` | `XuLyDonHang` |
| `Support/HangTaiQuay.php` | `Support/` | `DanhMucWeb` |
| `Models/CaLam.php` | `Models/` | `OrgUnit`, `User` |
| `Filament/Pages/BanHang.php` | `Filament/Pages/` | không |
| `Filament/Pages/CaLamCuaToi.php` | `Filament/Pages/` | không |
| `Filament/Pages/TraCuuBaoHanh.php` | `Filament/Pages/` | không |

### Nơi gọi phải sửa

- `app/Providers/AppServiceProvider.php`: `CaLam` trong `morphMap`.
- `app/Providers/Filament/AdminPanelProvider.php`: thêm một dòng khai báo.
- `config/filament-shield.php`: ba dòng `use`. Sót thì công cụ phân quyền sinh thêm quyền trang thừa.
- `resources/views/filament/pages/ban-hang.blade.php`: liên kết sang "Ca làm". Phân tích tĩnh không soi tệp này.
- Kiểm thử: `ghi-cung-luc.php`, `BanHangManHinhTest`, `CaLamManHinhTest`, `CaLamTest`, `HangTaiQuayTest`, `TraCuuHoaDonManHinhTest`.
- Tài liệu: tên đầy đủ của lớp trong `docs/api-contract.md` (dòng 405, 444), `docs/phan-he.md`, README của mô-đun.

## Quyết định

1. **`TraCuuHoaDon` ở lại `app/Support`.** Nó đọc đơn của cả quầy lẫn trang web, và hồ sơ khách (`LichSuMua`) cũng gọi nó. Để trong quầy thì phần khách hàng phải phụ thuộc vào quầy. Nó thuộc phần lõi đơn hàng và dời cùng `DonTrucTuyen`. Khung ban đầu xếp nhầm vào quầy, đã sửa README.
2. **Khai báo rõ từng mô-đun, không dùng dấu `*`.** Thêm `discoverPages(in: app_path('Modules/BanTaiQuay/Filament/Pages'), for: 'App\Modules\BanTaiQuay\Filament\Pages')`. Đã thử dấu `*`: trên Windows, Filament ghép sai tên lớp, cả ba trang biến mất.
3. **Không để lại lớp thay thế ở chỗ cũ.** Mọi nơi gọi đều nằm trong kho mã nên sửa hết trong một lần.
4. **Giao diện Blade và kiểm thử ở nguyên chỗ**, theo quy tắc 4 của `app/Modules/README.md`.
5. **Dùng `git mv`** để giữ lịch sử từng tệp, lưu một phiên bản riêng chỉ gồm việc dời.

## Quyền, dữ liệu, tương thích

- **Quyền:** ba trang dùng quyền có sẵn qua hằng `QUYEN`, không theo tên lớp. `CaLam` chưa có `Policy`.
- **Dữ liệu:** nhật ký lưu tên ngắn `ca_lam` nhờ `morphMap`, không lưu tên lớp. Không cần đổi dữ liệu.
- **Địa chỉ:** cả ba trang đã khai `$slug` nên không phụ thuộc tên lớp.
- **Giỏ đang mở:** khóa bộ đệm không chứa tên lớp nên giỏ còn nguyên. Trang quầy đang mở lúc cập nhật cần tải lại một lần, vì tên thành phần Livewire đổi theo lớp.
- **Bộ đệm:** sau khi cập nhật chạy `composer dump-autoload`; nếu máy có dùng bộ đệm của Filament hoặc Laravel thì chạy thêm `php artisan optimize:clear`.

## Đã thử trên bản sao tạm (25/12/2026)

Dời đủ 6 tệp trên một bản sao ngoài kho mã, cơ sở dữ liệu SQLite trong bộ nhớ:

- Ba trang giữ địa chỉ; số đường dẫn trước và sau đều là 130.
- 38 kiểm thử của quầy, tra cứu, khách hàng và bảng tổng quan đạt. Phân tích tĩnh toàn bộ mã không lỗi.
- Chưa thử: toàn bộ kiểm thử sau khi dời, kiểm thử tranh chấp trên MariaDB, bấm thử trên trình duyệt.

## Rủi ro và cách phục hồi

| Rủi ro | Cách giữ |
|---|---|
| Trang biến mất vì khai báo sai | So số đường dẫn trước và sau; kiểm thử mở thẳng địa chỉ sẵn có đòi mã 403 chứ không phải 404 |
| `AdminPanelProvider` đang có một dòng sửa dở của việc bài viết | Chỉ thêm dòng của mình; khi lưu phiên bản chỉ chọn đúng dòng đó. Tốt nhất chờ việc bài viết lưu trước |
| Thẻ QUAY khác bắt đầu giữa chừng | Dời xong mới giao QUAY-03; ba con đưa nhánh lên `main` mới trước khi làm tiếp |
| NM-08, NM-09 cũng chạm các tệp này | Không làm cùng lúc. Dời trước vì nhỏ hơn |

Phục hồi: hoàn tác một phiên bản duy nhất, không có dữ liệu phải sửa.

## Phê duyệt

- Yêu cầu: chủ nhắn "Lập thiết kế" ngày 25/12/2026.
- **Duyệt để viết mã:** chủ nhắn "Duyệt thiết kế" ngày 25/12/2026, trả lời câu hỏi có duyệt để dời mã quầy ngay khi phần bài viết đã lưu phiên bản hay không. Duyệt toàn bộ nội dung tệp này.
