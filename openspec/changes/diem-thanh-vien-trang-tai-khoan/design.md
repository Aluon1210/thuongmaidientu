# Thiết kế điểm thành viên

## Khảo sát và nguồn

Đối chiếu lại ngày 27/12/2026 với mã trên nhánh chính.

- `KhachHang::diem()` tính tổng sổ điểm, `KhachHang::hang()` tính hạng, chi tiêu 12 tháng và số tiền còn thiếu. Đang dùng ở hộp thu tiền và quản trị. Trang khách gọi đúng hai hàm này, không tính lại.
- `TichDiem`, `DoiDiem` ghi sổ điểm với lý do `tich_diem`, `doi_diem`, `huy_don`, `tra_hang`; cấu trúc còn dành `dieu_chinh`.
- `resources/views/components/cot-tai-khoan.blade.php` chỉ hiện điểm khi sổ có dòng.
- `DonCuaKhach::truyVan()` là ranh giới đơn khách được xem.
- Trang Cài đặt bắt mốc hạng Vàng lớn hơn Bạc, Kim cương lớn hơn Vàng, nên không cần nhánh báo ngưỡng không hợp lệ.
- [Chính sách SMember](https://cellphones.com.vn/uu-dai-smember): áp dụng cách tách hạng và điều kiện. Giữ kỳ xét 12 tháng của dự án.
- `tham-khao/README.md` quy định màu nhấn cam đất và tránh đưa ưu đãi chưa có vào trang bán hàng.

## Giao diện và luồng

Cột trái giữ tên, số điện thoại và thêm liên kết Thành viên và điểm; dòng điểm cũ chuyển vào thẻ, để điểm chỉ hiện một nơi. Trang `/tai-khoan` thêm thẻ tóm tắt phía trên biểu mẫu, có liên kết xem chi tiết. Trang mới `/tai-khoan/thanh-vien` gồm thẻ hạng, điểm hiện có, chi tiêu trong kỳ, tiến độ hạng và lịch sử điểm.

Ba chỉ số (hạng, điểm, chi tiêu) dùng lại lưới `.tk-cv`, lịch sử dùng lại bảng `.tk-cong`. Màn hình hẹp xếp dọc, lịch sử dạng danh sách có ngày, lý do và số điểm kèm dấu. Số âm không chỉ phân biệt bằng màu. Bộ lọc có nhãn, thao tác bàn phím được, gửi yêu cầu có trạng thái đang tải và thông báo lỗi kèm nút thử lại.

Chưa liên kết thì hiện Chưa xác minh số điện thoại, điểm và hạng là dấu gạch, nút Xác minh số điện thoại dẫn tới biểu mẫu có điểm neo. Đã liên kết nhưng sổ rỗng thì hiện 0 điểm và Chưa có lịch sử điểm. Không suy ra điểm bằng tiền đã mua. Không hiển thị ưu đãi hoặc nút đổi điểm trên trang web (điểm chỉ đổi tại quầy). Điểm âm thì nêu lý do.

Sau xác minh thành công, thẻ và cột tài khoản phải đọc lại dữ liệu. Nếu đổi liên kết, truy vấn tiếp theo theo liên kết hiện hành.

## Trách nhiệm và hợp đồng

Phần đọc `ThongTinThanhVien` đặt ở `app/Modules/KhachHang/Support`, gọi `KhachHang::diem()` và `KhachHang::hang()`. Thẻ dùng chung `x-the-thanh-vien` cho `/tai-khoan` và trang thành viên.

Đường dẫn mới là `GET /tai-khoan/thanh-vien`, tên `thanh-vien`, cùng lớp kiểm tra `auth` với khu vực tài khoản. Khách chưa đăng nhập được chuyển tới đăng nhập và quay lại. Không yêu cầu quyền quản trị.

Bộ lọc lịch sử nhận loại `tat_ca`, `cong`, `tru` và số trang nguyên dương. Giá trị sai được báo tại bộ lọc hoặc đưa về mặc định. Mỗi trang 20 dòng, thứ tự `created_at` giảm dần rồi `id` giảm dần. Không nhận mã khách từ trình duyệt. Chỉ hiện ngày, số điểm, lý do tiếng Việt và đơn liên quan nếu người hiện tại có quyền xem qua luồng đơn đã mua. Không trả người tạo hoặc thông tin nội bộ. Lỗi dữ liệu hiển thị thông báo thử lại, không giả thành số 0.

Chi tiêu và hạng lấy nguyên từ `KhachHang::hang()`: đơn hoàn thành của khách từ 12 tháng trước đến nay, đơn trả là đơn âm. Tiến độ tới hạng kế là chi tiêu chia mốc hạng kế, chặn trong 0 đến 100%. Hạng cao nhất hiện Đã đạt hạng cao nhất.

## Dữ liệu và triển khai

Không thêm bảng hoặc cột, không bổ sung lịch sử cũ, không ghi điểm trong lượt mở trang. Không có giao dịch ghi mới. Kiểm tra kế hoạch truy vấn trước khi cân nhắc chỉ mục bổ sung trong thay đổi sau. Triển khai phần đọc, trang mới, rồi thẻ dùng chung. Quay lui bằng khôi phục mã và tài nguyên giao diện, không tác động dữ liệu.

## Phê duyệt

Phiên điều phối duyệt thay theo lời chủ ngày 27/12/2026.
