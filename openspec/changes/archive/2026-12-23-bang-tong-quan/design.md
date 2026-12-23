# Thiết kế

## Context

- Trang đầu `/admin` là `Filament\Pages\Dashboard` mặc định với `AccountWidget` và `FilamentInfoWidget` (`AdminPanelProvider`). `discoverWidgets` đã trỏ tới `app/Filament/Widgets`, thư mục chưa có. Filament 5.12.7.
- Phạm vi: `OrgUnit::queryVisibleTo` (kể cả tỉnh); danh sách chọn đơn vị: `OrgUnit::treeOptions`.
- `XepHangCuaHang` đã tính kỳ theo giờ Việt Nam và doanh thu đơn hoàn thành.
- `chi_tiet_don_hang.gia_von` được ghi lúc xác nhận giao; `ton_kho` có `gia_von_binh_quan` và `ton_toi_thieu`.
- Nơi ghi số liệu nguồn: `XuLyDonHang`, `DatHang`, `NhapTonDauKy`. Thay đổi này chỉ đọc.

**Nguồn giao diện đã xem:** mục 10 của `docs/nghiep-vu.md`; `tham-khao/giao-dien-mau/quan-tri-chu.html`, `quan-tri-vung.html`, `quan-tri-cua-hang.html` (đọc phần chữ, số liệu minh họa). Áp dụng: thứ tự ô số liệu rồi đến bảng; doanh thu theo chuỗi, bán chạy, sắp hết. Bỏ: chỉ tiêu (chờ chốt), chờ duyệt, chuyển kho, ca làm (chưa có nghiệp vụ), biểu đồ và so kỳ trước (làm sau nếu cần). Kỹ năng đã gọi: `thiet-ke-chuc-nang`.

## Goals / Non-Goals

**Goals:** một trang, một bộ số, đúng phạm vi; khớp với "Xếp hạng cửa hàng".

**Non-Goals:** xem "Ngoài phạm vi" trong đề xuất; lưu sẵn số tổng hợp.

## Decisions

1. **Dùng thành phần có sẵn của Filament:** trang đầu kế thừa `Dashboard` với `HasFiltersForm`; một `StatsOverviewWidget` và ba `TableWidget`. Không viết giao diện riêng.
2. **Một chỗ tính kỳ và đơn hoàn thành** (`app/Support/BaoCaoBanHang.php`), `XepHangCuaHang` và bảng tổng quan cùng dùng, để hai nơi không lệch số.
3. **Một chỗ tính phạm vi, kiểm ở máy chủ.** Danh sách đơn vị = `queryVisibleTo`; nếu chọn đơn vị thì lấy `queryWithin` của nó **giao** với phạm vi. Giá trị lọc từ trình duyệt không được tin: mã ngoài phạm vi cho kết quả rỗng.
4. **Một quyền `View:TongQuan`** khai trong `custom_permissions`; mọi thành phần kiểm tra ở `canView`. Đã cân nhắc quyền riêng từng ô (chủ phải tick nhiều, chưa ai cần).
5. **Lãi gộp = doanh thu − giá vốn, chưa tách thuế GTGT**, và ô số liệu ghi rõ như vậy. Giá bán đã gồm thuế; tách thuế còn phải phân bổ giảm giá và điểm theo từng dòng, và chưa biết giá vốn nhập vào đã gồm thuế hay chưa.
6. **Người có quyền xem tổng quan đều thấy lãi gộp và giá trị tồn**, đúng mục 10 ("mỗi cấp quản lý xem cùng màn hình").
7. **Sắp hết** = `so_luong <= ton_toi_thieu` (mức 0 nghĩa là chỉ báo khi hết). Chưa có màn hình đặt mức tối thiểu nên trước mắt chủ yếu hiện hàng hết. Biến thể ngừng bán không hiện.

## Màn hình

| Phần | Nội dung | Dữ liệu |
|---|---|---|
| Bộ lọc | Kỳ; từ ngày, đến ngày; Đơn vị (cây thụt lề, trống = toàn phạm vi) | `treeOptions` |
| Ô số liệu | Doanh thu (bấm sang xếp hạng), Lãi gộp, Đơn bán, Giá trị tồn, Đơn chờ xác nhận (bấm sang đơn trực tuyến), Đang giao | `don_hang`, `chi_tiet_don_hang`, `ton_kho` |
| Doanh thu theo chuỗi | Chuỗi, số đơn, doanh thu; chỉ hiện khi phạm vi người xem có chuỗi | cộng theo `_lft` |
| Bán chạy | Sản phẩm, biến thể, số lượng, tiền hàng (chưa trừ giảm giá trên đơn) | đơn hoàn thành trong kỳ |
| Hết và sắp hết | Sản phẩm, đơn vị, còn, tối thiểu, tình trạng; phân trang 10 | `ton_kho` |

Màn hình hẹp: ô số liệu xếp dọc, bảng dùng `stackedOnMobile()` như "Đơn trực tuyến". Trạng thái "Hết hàng" và "Sắp hết" ghi bằng chữ, không chỉ bằng màu.

## Risks / Trade-offs

- [Lãi gộp cao hơn thực vì còn thuế GTGT] → ghi rõ trên ô; muốn số sau thuế thì cần kế toán chốt giá vốn gồm thuế hay không.
- [Nhiều truy vấn cộng trên trang đầu] → đã có chỉ mục `(don_vi_id, hoan_thanh_luc)` và `(don_vi_id, bien_the_id)`; quy mô 10–50 cửa hàng chưa cần lưu sẵn.
- [Đơn trả hàng chưa có màn hình tạo] → tính theo quy ước đơn âm (số lượng và tiền âm) của tệp tạo bảng; kiểm thử dựng dữ liệu theo quy ước đó.
- [Cơ sở dữ liệu đang chạy chưa có quyền mới] → chạy `php artisan db:seed --class=RoleSeeder`.

## Migration Plan

Không đổi bảng. Quay lui: bỏ phần mã mới; quyền thừa trong cơ sở dữ liệu vô hại.

## Rà soát và kiểm chứng (23/12/2026)

- **Khảo sát:** máy chủ `CodeGraph` không kết nối được trong phiên này, nên dùng công cụ tìm kiếm thông thường.
- **Tự động:** 205 kiểm thử đạt (chạy thành bốn phần cùng lúc), Pint đạt, PHPStan không lỗi. Đây là đủ các phần của `composer ci:check`, chạy riêng từng lệnh. Kiểm thử mới: `tests/Feature/TongQuanTest.php`. `ProductAdminTest` sửa một chỗ: danh sách quyền riêng của vai trò "Quản lý" nay có thêm `View:TongQuan`.
- **Máy phát triển:** đã chạy `RoleSeeder`; "Quản lý" và "Kế toán" có quyền mới.
- **Trình duyệt** (`http://khoinghiep.test/admin`, Playwright, màn hình rộng 1366 điểm ảnh):

| Tài khoản | Kết quả |
|---|---|
| `chu@example.com`, `ketoan@example.com` | Đủ ô số liệu và ba bảng; doanh thu 22.990.000đ, chuỗi B 0đ. Lọc Chuỗi B, lọc đến ngày 22/12 (thử bằng tài khoản kế toán) ra số đúng; ô "Đơn chờ xác nhận" mở đúng danh sách 2 đơn |
| `ql.chuoia@example.com` | Chỉ chuỗi A; 375 điểm ảnh không bị cuộn ngang |
| `ql.mienbac@example.com` | Chỉ Miền Bắc, A01, A02; không có bảng theo chuỗi; 375 điểm ảnh không bị cuộn ngang |
| `ql.a01@example.com` | Chỉ A01; không có bảng theo chuỗi; 375 điểm ảnh không bị cuộn ngang |
| `thukho.a01@example.com` | Không có ô số liệu, bảng hay bộ lọc |

- **Lỗi tìm thấy khi mở thử, đã sửa:** bộ lọc bị bóp hẹp trên màn hình rộng; danh sách sắp hết không về trang đầu khi đổi bộ lọc.
- **Chưa kiểm trên trình duyệt:** danh sách sắp hết khi có hàng (máy phát triển không có hàng hết), hàng trả, quản lý tỉnh. Ba phần này mới kiểm bằng kiểm thử tự động. Chưa đo tốc độ với dữ liệu lớn.

## Phê duyệt

Ngày 23/12/2026 người yêu cầu đã chọn làm "Bảng tổng quan" trước và xác nhận giám đốc "Chính là chủ". Cùng ngày, sau khi xem tóm tắt thiết kế, người yêu cầu trả lời: "Duyệt. Viết mã đúng hồ sơ; quản lý và kế toán đều thấy lãi gộp". Áp dụng cho đề xuất, đặc tả, thiết kế và danh sách việc.
