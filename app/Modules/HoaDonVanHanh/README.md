# Mô-đun 9: Hóa đơn điện tử và vận hành

Hóa đơn điện tử, sao lưu, giám sát truy cập, báo lỗi cho người trực.

Lớp mới đặt trong `App\Modules\HoaDonVanHanh`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** `hoa_don_dien_tu`

## Ca sử dụng

- [UC-901](../../../docs/ca-su-dung.md#uc-901) Phát hành hóa đơn điện tử (chạy với bản giả lập)
- [UC-902](../../../docs/ca-su-dung.md#uc-902) Điều chỉnh hóa đơn khi trả, hủy (bản giả lập, chờ kế toán xác nhận)
- [UC-903](../../../docs/ca-su-dung.md#uc-903) Sao lưu và khôi phục
- [UC-904](../../../docs/ca-su-dung.md#uc-904) Giám sát truy cập, chặn địa chỉ mạng (chưa làm)
- [UC-905](../../../docs/ca-su-dung.md#uc-905) Báo lỗi cho người trực

## Mã đang chạy thuộc mô-đun này

`Support/DuongTruyenHoaDon` (HD-01, bước 1): cửa duy nhất gọi bên truyền hóa đơn điện tử, ba hàm
`gui`, `tra`, `thayThe`, `dieuChinh`. Kết quả có ba trạng thái (`TrangThaiHoaDon`): thành công, lỗi mạng (gửi
lại được) và bị từ chối (phải sửa dữ liệu trước khi gửi lại). Chọn bản bằng
`config('services.hoa_don_dien_tu.driver')` (khóa đọc từ `.env`, biến `HOA_DON_DIEN_TU_*`), gắn
bằng `singleton` trong `AppServiceProvider::register()`. Bản `Support/DuongTruyenHoaDonGiaLap`
dùng cho phát triển và kiểm thử (driver mặc định `gia_lap`): gửi lại cùng mã đơn trả đúng hóa đơn
cũ, `thayThe` luôn ra số mới kể cả khi dùng lại đúng mã đơn gốc (ca hủy đơn ở UC-902) và tự lặp lại
đúng khi gọi lại cùng một yêu cầu thay thế, mô phỏng được lỗi mạng và bị từ chối qua
`duaVaoLoiMang()`/`duaVaoTuChoi()`, từ chối khởi tạo ở production. Chưa nối đường gửi lên cơ quan
thuế thật (bước 2, 3 chờ QĐ-14).

HD-02: `Listeners/LapHoaDonKhiDonXong` nghe `DonHoanThanh`, `Actions/LapHoaDon` ghi và gửi (`Jobs/GuiHoaDon`), trang
`Filament/Pages/HoaDonChuaGui` (quyền `XuLy:HoaDon`; gửi lại, sửa người mua của hóa đơn lỗi), lệnh `hoa-don:gui-sot` chạy 23:00.

HD-03: cùng lớp nghe nhận thêm đơn trả và `DonDaHuy`, mỗi lần một dòng trỏ về hóa đơn gốc; gốc chưa
phát hành thì gộp vào gốc hoặc bỏ gốc. Cách làm (`dieu_chinh` hay `thay_the`) chọn bằng
`HOA_DON_DIEN_TU_CACH_DIEU_CHINH`, **chờ kế toán xác nhận**.

`Support/BaoNguoiTruc` (VH-04) gửi thư cho `NGUOI_TRUC_EMAIL` khi có lỗi máy chủ, sao lưu hỏng hay
việc hàng đợi hỏng: lỗi giống nhau trong 15 phút chỉ một thư (thư tổng kết số lần lặp gửi sau), thông
điệp đã che, luôn gửi ngay không qua hàng đợi. `Support/KiemNhipHangDoi` chạy mỗi 5 phút, báo khi
`Jobs/GhiNhipHangDoi` không chạy quá 15 phút. Thư sẵn có của `spatie/laravel-backup` đã tắt.

Lịch sao lưu nằm ở `routes/console.php`.
