# Thiết kế giám sát truy cập

## Căn cứ và phạm vi

- Kỹ năng `thiet-ke-chuc-nang`, khảo sát bằng `CodeGraph` và đối chiếu mã hiện tại. `docs/nghiep-vu.md`, `openspec/specs/bang-tong-quan/spec.md` và `app/Modules/BaoCao/Filament/Pages/TongQuan.php` xác định trang đầu theo vai trò. Tách trang vì dữ liệu truy cập dùng chung. `tham-khao/README.md` chủ yếu khảo sát bán lẻ nên dùng mẫu điều hướng của `ManageBusinessSettings`.
- `AdminPanelProvider` tự tìm trang trong `app/Modules/Nen/Filament/Pages` (trang mới đặt ở đây), có nhóm Hệ thống và duy trì `Authenticate`, `SetActiveOrgUnit` cho `Livewire`. Dùng `User::isOwner()` ở `canAccess()`, khi đọc và khi ghi. Giữ nguyên `active-unit.switch`. Khách được chuyển đến đăng nhập, nhân viên nhận `403`.
- `bootstrap/app.php` đã có `SecurityHeaders`, `ChanLapChiMuc`, đường dẫn sức khỏe `/up`. Chưa thấy cấu hình máy chủ trung gian tin cậy ở đây. Phải kiểm tra môi trường thật trước khi bật chặn.

## Luồng thao tác

Mở `GET /admin/giam-sat-truy-cap` trong nhóm Hệ thống. Mặc định 24 giờ qua, có thêm một giờ và bảy ngày. Hiện giờ cập nhật và nút Làm mới. Thẻ tổng yêu cầu, số IP riêng biệt, lỗi máy chủ và lượt bị chặn đặt trên biểu đồ theo thời gian. Một IP có thể đại diện nhiều người. Chọn khoảng trên biểu đồ rồi lọc mã phản hồi, phương thức, mẫu đường dẫn hoặc IP. Các khối dùng chung điều kiện và mốc kết thúc, hiển thị theo giờ Việt Nam.

Bảng đường dẫn xếp theo số lượt, lỗi hoặc thời gian trung bình. Chọn một dòng để xem IP liên quan rồi xem từng yêu cầu gần nhất. Tách rõ lượt bị chặn khỏi lỗi phân quyền. Trên điện thoại xếp thẻ hai cột, dùng các thẻ chuyển giữa đường dẫn, IP và lịch sử, đưa chi tiết xuống dưới dòng chọn. Khi tải giữ bộ lọc, khi rỗng cho đặt lại, khi lỗi báo không tải được và cho thử lại.

Từ dòng IP hoặc nhập trực tiếp, hiện địa chỉ, cảnh báo ảnh hưởng người dùng chung mạng, lý do bắt buộc tối đa 255 ký tự và lựa chọn 15 phút, một giờ hoặc 24 giờ. Xác nhận bằng bàn phím, khóa nút khi gửi, đưa tiêu điểm về trường sai. Gỡ theo mã lệnh sau xác nhận. Thành công cập nhật tại chỗ, báo kết quả và giữ bộ lọc. Nếu trạng thái vừa đổi, tải lại dòng và báo cho người thao tác.

## Tiếp nhận và xử lý

- Đặt lớp kiểm tra toàn cục bên trong hai lớp trên, trước khi xử lý nghiệp vụ, bỏ qua `/up`. Dùng IP chuẩn hóa từ `Request::ip()`, quy IPv4 dạng ánh xạ về IPv4. Chỉ tin máy chủ trung gian đã cấu hình và xác minh. Bảo vệ IP hiện tại, địa chỉ vòng lặp và danh sách quản trị cấu hình sẵn. Chỉ nhận một IPv4 hoặc IPv6. Khi chưa xác minh nguồn IP, tắt thao tác chặn.
- Tra lệnh còn hiệu lực mỗi yêu cầu, kể cả `Livewire`. Trả `403` dạng trang hoặc `JSON` theo yêu cầu, không lộ lý do. Lệnh hết hạn ngay khi tới hạn. Nếu kho lệnh lỗi, cho đi tiếp và báo lỗi vận hành. Có cờ cấu hình tắt chặn để phục hồi khi mất quyền truy cập.
- Ghi một lần khi kết thúc yêu cầu với mã phản hồi cuối cùng, kể cả ngoại lệ. Dùng mẫu đường dẫn đã khớp, nhóm riêng yêu cầu chưa khớp và bị chặn trước định tuyến. Không lưu đường dẫn thô, nội dung gửi lên, thông tin xác thực hay dữ liệu phiên. Lỗi ghi không đổi phản hồi. Truy vấn tổng hợp tại cơ sở dữ liệu, phân trang chi tiết. Đo chi phí ghi và truy vấn trước khi bật rộng.

## Dữ liệu và phục hồi

Hai bảng mới dùng khóa chính `id`, thời gian lưu theo giờ quốc tế. Không bổ sung dữ liệu cũ.

1. `luot_truy_cap` gồm `thoi_diem`, `dia_chi_ip`, `phuong_thuc`, `mau_duong_dan`, `ma_phan_hoi`, `thoi_gian_ms`, `bi_chan`. Chỉ mục thời điểm và các cặp IP, mã phản hồi hoặc mẫu đường dẫn với thời điểm. Dọn theo lô sau bảy ngày qua lịch `routes/console.php`.
2. `lenh_chan_ip` gồm `dia_chi_ip`, `ly_do`, `nguoi_chan_id`, `bat_dau`, `het_han`, `nguoi_go_id`, `go_luc`. Khóa ngoại người thao tác tới `users.id`, cho phép rỗng khi xóa người dùng. Chỉ mục IP và hạn, chỉ mục hạn để dọn sau 90 ngày kể từ khi kết thúc. Khóa không trùng trên `ip_dang_chan` chứa IP khi chưa đóng lệnh, rỗng khi đóng. Trong một giao dịch khóa dòng, đóng lệnh cũ đã hết hạn trước khi thêm, từ chối lệnh trùng còn hiệu lực. Gỡ ghi người, thời điểm và giải phóng khóa trong cùng giao dịch. Tra cứu luôn kiểm tra hạn dù chưa dọn.

Tạo bảng theo thứ tự trên, bật ghi trước, kiểm tra lịch và nguồn IP rồi bật chặn. Khi quay lui tắt tính năng và lịch, khôi phục mã, sao lưu lịch sử trước khi bỏ bảng theo thứ tự ngược.

## Khác với bản thiết kế khi triển khai

- Dọn dữ liệu cũ bằng `model:prune` có sẵn của Laravel (mỗi giờ), không viết lệnh riêng.
- Biểu đồ là các cột nút bấm trong `Blade` để chọn khoảng bằng bàn phím, không dùng thư viện biểu đồ.
- Bấm một đường dẫn hoặc IP thì lọc và chuyển sang thẻ kế tiếp, thay cho chi tiết mở dưới dòng chọn.
- Bảng đường dẫn và IP hiện tối đa 50 dòng; phân trang ở danh sách yêu cầu và lịch sử.
- Thêm cờ `GIAM_SAT_GHI` để tắt ghi khi cần quay lui.

## Phê duyệt

Chủ dự án duyệt phiên bản 1 ngày 27/12/2026 trong phiên làm thẻ VH-11 ("Duyệt theo đề xuất"):

- Phạm vi toàn dự án. Chỉ chủ doanh nghiệp được xem, không cấp thêm cho vai trò khác; loại trang khỏi danh sách quyền trang trong `config/filament-shield.php`.
- Lượt truy cập giữ 7 ngày, lịch sử chặn giữ 90 ngày, thời hạn chặn 15 phút, 1 giờ hoặc 24 giờ.
- Chưa biết máy chủ thật có máy chủ trung gian hay không: vẫn ghi lượt truy cập, phần chặn tắt mặc định trong `.env`, chỉ bật sau khi đã khai báo và kiểm tra nguồn IP.
- Được sửa thêm `bootstrap/app.php`, `routes/console.php`, `config/filament-shield.php` và thêm tệp cấu hình mới.
