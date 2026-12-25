# Mô-đun 9: Hóa đơn điện tử và vận hành

Hóa đơn điện tử, sao lưu, giám sát truy cập, báo lỗi cho người trực.

Lớp mới đặt trong `App\Modules\HoaDonVanHanh`. Cách dùng chung cho mọi mô-đun: [README](../README.md).

**Bảng được ghi:** chưa có, thẻ đầu tiên cần lưu dữ liệu sẽ tạo.

## Ca sử dụng

- [UC-901](../../../docs/ca-su-dung.md#uc-901) Phát hành hóa đơn điện tử (chưa làm)
- [UC-902](../../../docs/ca-su-dung.md#uc-902) Điều chỉnh hóa đơn khi trả, hủy (chưa làm)
- [UC-903](../../../docs/ca-su-dung.md#uc-903) Sao lưu và khôi phục
- [UC-904](../../../docs/ca-su-dung.md#uc-904) Giám sát truy cập, chặn địa chỉ mạng (chưa làm)
- [UC-905](../../../docs/ca-su-dung.md#uc-905) Báo lỗi cho người trực (chưa làm)

## Mã đang chạy thuộc mô-đun này

`Support/DuongTruyenHoaDon` (HD-01, bước 1): cửa duy nhất gọi bên truyền hóa đơn điện tử, ba hàm
`gui`, `tra`, `thaySo`. Chọn bản bằng `config('services.hoa_don_dien_tu.driver')` (khóa đọc từ
`.env`, biến `HOA_DON_DIEN_TU_*`), gắn trong `AppServiceProvider::register()`. Bản
`Support/DuongTruyenHoaDonGiaLap` dùng cho phát triển và kiểm thử (driver mặc định `gia_lap`): gửi
lại cùng mã đơn trả đúng hóa đơn cũ, mô phỏng được lỗi mạng và bị từ chối qua
`duaVaoLoiMang()`/`duaVaoTuChoi()`, từ chối khởi tạo ở production. Chưa nối đường gửi lên cơ quan
thuế thật (bước 2, 3 chờ QĐ-14) và chưa gọi tới từ nơi bán hàng (HD-02, HD-03).

Lịch sao lưu nằm ở `routes/console.php`.
