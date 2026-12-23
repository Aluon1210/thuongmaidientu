## Why

`XuLyDonHang` và `NhapTonDauKy` mỗi nơi tự ghi `ton_kho` và `bien_dong_kho`. Phiếu nhập, chuyển kho, kiểm kê và bán tại quầy sắp làm sẽ chép lại lần nữa, chỉ một chỗ quên khóa hoặc quên ghi sổ là tồn sai.

## What Changes

- Thêm `App\Actions\GhiKho`: chỗ duy nhất đổi số lượng tồn, lo khóa dòng tồn, chặn tồn âm, tính giá vốn bình quân và ghi sổ kho.
- `XuLyDonHang` và `NhapTonDauKy` chuyển sang dùng `GhiKho`, giữ nguyên hành vi và câu báo.
- Hai người cùng nhập tồn đầu kỳ: người sau nhận câu báo tiếng Việt thay vì lỗi hệ thống.
- Kiểm thử ghi cùng lúc trên MariaDB, chạy trên cơ sở dữ liệu riêng `khoinghiep_kiem_thu`.
- Bộ kiểm thử từ chối chạy trên cơ sở dữ liệu dùng chung.

**Tác nhân:** người xử lý đơn trực tuyến và người nhập tồn đầu kỳ (không đổi cách dùng). **Tiêu chí nghiệm thu:** phần khóa, ghi sổ, tính giá vốn chỉ còn ở một chỗ; kiểm thử cũ đạt mà không sửa; tồn bằng tổng sổ kho; ghi cùng lúc không âm và không nhân đôi.

**Ngoài phạm vi:** phiếu nhập, chuyển kho, kiểm kê, giao diện, đổi cấu trúc bảng, quyết định QĐ-09.

## Năng lực bị đổi

- `kho`: thêm yêu cầu về chỗ ghi kho duy nhất và ghi cùng lúc.

## Ảnh hưởng

`app/Actions/`, `EditSanPham` (tắt giao dịch bọc ngoài của Filament cho nút nhập tồn để được thử lại), `tests/`. Không có tệp thay đổi cơ sở dữ liệu, không thêm thư viện.
