## Context

Khảo sát ngày 28/12/2026 (kỹ năng đã gọi: `thiet-ke-chuc-nang`; tra tài liệu `barcode-detector` qua `Context7`):

- Màn "Bán hàng" (`app/Modules/BanTaiQuay/Filament/Pages/BanHang.php`, `/admin/ban-hang`) giữ giỏ trong bộ đệm với khóa `gio_quay.{phiên}.{người}.{cửa hàng}`, dạng `[bien_the_id => số lượng]`. Ghi giỏ là đọc, sửa, ghi lại, chưa có khóa. `ThuTien` đọc giỏ dưới khóa `thu-tien:{khóa giỏ}` khi thu tiền và xóa giỏ sau khi bán.
- Kiểm tra mặt hàng nằm ở `HangTaiQuay::quet` và `HangTaiQuay::gio`, cả hai lấy cửa hàng từ đơn vị đang làm việc của người gọi. Quyền và cửa hàng do `CaLamViec::cuaHangDangLam` kiểm tra (`BanTaiQuay:DonHang`, đơn vị là cửa hàng đang hoạt động).
- Có sẵn: tạo QR bằng `chillerlan/php-qrcode` (`MaQrChuyenKhoan`); quét bằng camera với `BarcodeDetector` ở `resources/views/pages/⚡tai-khoan.blade.php` (ẩn trên iPhone); tự làm mới bằng `wire:poll` ở `thu-tien.blade.php`.
- `barcode-detector` (bản ponyfill) dùng `zxing-wasm`; mặc định tải `.wasm` từ jsDelivr, đổi được bằng `prepareZXingModule({ overrides: { locateFile } })`.

## Goals / Non-Goals

**Goals:** nhân viên cùng cửa hàng quét hàng vào giỏ của quầy bằng điện thoại; không mất món khi hai nơi cùng ghi; không đổi cơ sở dữ liệu.

**Non-Goals:** thu tiền, sửa số lượng hay xóa dòng trên điện thoại; ghi người quét vào đơn đã bán; hoa hồng cho người quét hộ.

## Decisions

1. **Thao tác giỏ dùng chung `GioQuay`.** Chuyển `datSoLuong`, đọc và ghi giỏ từ `BanHang` sang `Support/GioQuay`, nhận khóa giỏ và người gọi. Mọi lần ghi chạy trong `Cache::lock('gio-quay:{khóa}')`. `BanHang` và `QuetHo` cùng gọi `GioQuay::dat`, nên quét ở hai nơi kiểm tra giống nhau. Khi giỏ bị xóa hết thì xóa luôn danh sách tên người quét.
2. **Mã ghép `GhepQuet` lưu trong bộ đệm, không thêm bảng.** `quet_ho.{mã 40 ký tự ngẫu nhiên}` chứa khóa giỏ, cửa hàng, người đứng quầy; sống 8 giờ. Khóa ngược `quet_ho_cua.{khóa giỏ}` giữ mã đang dùng để tải lại trang vẫn thấy QR và để "Ngừng" xóa được. Tạo mã mới thì mã cũ của giỏ đó bị xóa.
3. **Kiểm tra mỗi lần điện thoại gọi máy chủ:** mã còn trong bộ đệm; `cuaHangDangLam(người quét)` thành công và trùng cửa hàng của mã; người đứng quầy còn ca mở (`CaLamViec::dangMo`) ở cửa hàng đó. Sai một điều thì từ chối bằng câu báo, không ghi giỏ.
4. **Tên người quét** lưu ở `{khóa giỏ}.nguoi_quet` dạng `[bien_the_id => tên]`, chỉ để hiện trên máy tính. Dòng do máy tính tự quét không ghi tên.
5. **Máy tính làm mới** bằng `wire:poll.2s` trên màn "Bán hàng" chỉ khi đang có mã ghép.
6. **Trang "Quét hộ"** là trang Filament `quet-ho?ma=…`, ẩn khỏi menu, `canAccess` theo quyền bán tại quầy. Mã nhận lúc `mount` và khóa (`#[Locked]`). Camera dùng `BarcodeDetector` có sẵn của trình duyệt, không có thì dùng `barcode-detector/ponyfill` với `.wasm` đóng gói bằng Vite (`?url`), không tải từ mạng ngoài. Quét trùng một mã trong 1,5 giây chỉ tính một lần, để camera không cộng nhiều lần khi còn chĩa vào hàng. Có ô gõ mã và phím Enter.
7. **Bố cục điện thoại (375px):** trên cùng là dòng "Đang quét cho quầy của … · cửa hàng …", khung camera rộng hết màn, nút "Bật camera"/"Tắt camera" cao ít nhất 44px, dòng báo kết quả (`aria-live`), ô gõ mã, rồi 5 món vừa quét gần nhất.

**Hợp đồng `QuetHo::quet(string $ma)`** (lời gọi Livewire): thành công trả câu "Đã thêm · {tên}: {số} trong giỏ."; lỗi trả "Chưa thêm · {lý do}" hoặc câu báo mã ghép hết hiệu lực hay không được quét cho cửa hàng này. Không chuyển hướng.

## Risks / Trade-offs

- Camera trên điện thoại chỉ mở được qua HTTPS (hoặc `localhost`). Máy chủ thật phải chạy HTTPS.
- Làm mới mỗi 2 giây làm màn máy tính vẽ lại; ô số lượng đang gõ dở có thể bị đặt lại giá trị cũ. Chỉ làm mới khi đang ghép nên ít gặp.
- Thư viện thêm khoảng 1 MB `.wasm`, chỉ tải khi trình duyệt không có sẵn `BarcodeDetector`.

## Open Questions

Không có.

## Ghi nhận duyệt

- 28/12/2026: chủ duyệt thiết kế trong phiên làm việc ("Duyệt, làm đi"), gồm cả việc thêm thư viện cho iPhone.
