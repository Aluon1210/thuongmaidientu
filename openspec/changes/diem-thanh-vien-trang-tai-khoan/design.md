# Thiết kế điểm thành viên

## Khảo sát và nguồn

Đã dùng kỹ năng `thiet-ke-chuc-nang`, `CodeGraph`, đọc mã hiện hành và truy vấn cơ sở dữ liệu cục bộ. Chưa mở phiên đăng nhập thành viên tại các trang tham khảo.

- `resources/views/components/cot-tai-khoan.blade.php` lấy khách theo `tai_khoan_id`, chỉ hiện điểm khi `count(*) > 0`. Dùng trên các trang tài khoản và đơn hàng.
- `resources/views/pages/⚡tai-khoan.blade.php` có biểu mẫu xác minh. `XacMinhSoDienThoai` chỉ liên kết sau mã đúng. `TinNhan` hiện ghi mã vào nhật ký trên máy phát triển, chưa có nhà cung cấp gửi thật.
- `KhachHang::diem()` tính tổng sổ điểm. `BusinessSettings` có tỷ lệ tích, đổi và ba ngưỡng hạng. Tìm kiếm trong mã ứng dụng chưa thấy thao tác ghi sổ điểm hoặc tính hạng.
- `BaoCaoBanHang` mô tả đơn trả là đơn âm có `don_goc_id`. `DonHang` có `tong_tien`, `hoan_thanh_luc` và phạm vi khách thông qua `DonCuaKhach`. Phải đối chiếu phần này khi triển khai liên kết xem đơn.
- `TaiKhoanKhachTest` hiện kiểm thử ẩn điểm khi chưa có và hiện 1.500 khi có dữ liệu. Đây là kỳ vọng cần đổi sau duyệt.
- Tại thời điểm khảo sát, toàn bộ bảng sổ điểm có 0 dòng. Tài khoản được phản ánh không có khách liên kết và không có khách trùng số điện thoại.
- [Chính sách SMember](https://cellphones.com.vn/uu-dai-smember) đã mở được, có thẻ hạng, điều kiện thăng cấp, ưu đãi và lời mời đăng nhập. Áp dụng cách tách hạng và điều kiện. Giữ kỳ xét hạng 12 tháng của dự án, không lấy ngưỡng hoặc kỳ xét của trang tham khảo.
- [Hướng dẫn Quà Tặng VIP](https://www.thegioididong.com/game-app/huong-dan-tu-a-z-cach-dang-nhap-tich-va-su-dung-diem-1425525) xuất hiện trong kết quả tìm kiếm chính thức về tích và dùng điểm. Mở trang trực tiếp bằng công cụ gặp lỗi, vì vậy chưa xác nhận bố cục tài khoản hiện hành. Chỉ dùng hướng tổ chức điểm gắn giao dịch.
- `tham-khao/README.md` quy định màu nhấn cam đất và tránh đưa ưu đãi chưa có vào trang bán hàng.

## Giao diện và luồng

Cột trái giữ tên, số điện thoại và thêm liên kết Thành viên và điểm. Trang `/tai-khoan` thêm thẻ tóm tắt phía trên biểu mẫu, có liên kết xem chi tiết. Trang mới `/tai-khoan/thanh-vien` gồm thẻ hạng, điểm hiện có, chi tiêu trong kỳ, tiến độ hạng và lịch sử điểm.

Máy tính dùng hai cột chỉ số, lịch sử dạng bảng. Màn hình hẹp xếp dọc, lịch sử dạng danh sách có ngày, lý do và số điểm kèm dấu. Số âm không chỉ phân biệt bằng màu. Bộ lọc có nhãn, thao tác bàn phím được, gửi yêu cầu có trạng thái đang tải và thông báo lỗi kèm nút thử lại.

Chưa liên kết thì hiện Chưa xác minh số điện thoại, điểm và hạng là dấu gạch, nút Xác minh số điện thoại dẫn tới biểu mẫu có điểm neo. Đã liên kết nhưng sổ rỗng thì hiện 0 điểm và Chưa có lịch sử điểm. Không suy ra điểm bằng tiền đã mua. Không hiển thị ưu đãi hoặc nút đổi điểm khi chưa có nghiệp vụ hỗ trợ.

Sau xác minh thành công, thẻ và cột tài khoản phải đọc lại dữ liệu. Nếu đổi liên kết, truy vấn tiếp theo theo liên kết hiện hành.

## Trách nhiệm và hợp đồng

Bổ sung phần đọc dữ liệu `ThongTinThanhVien` trong `app/Support`. Giao diện gọi phần này với người đang đăng nhập. Dùng lại `KhachHang::diem()`, tránh viết phép tính số dư thứ hai trong `Blade`.

Đường dẫn mới là `GET /tai-khoan/thanh-vien`, tên `thanh-vien`, cùng lớp kiểm tra `auth` với khu vực tài khoản. Khách chưa đăng nhập được chuyển tới đăng nhập và quay lại. Không yêu cầu quyền quản trị.

Bộ lọc lịch sử nhận loại `tat_ca`, `cong`, `tru` và số trang nguyên dương. Giá trị sai được báo tại bộ lọc hoặc đưa về mặc định. Mỗi trang 20 dòng, thứ tự `created_at` giảm dần rồi `id` giảm dần. Không nhận mã khách từ trình duyệt. Chỉ hiện ngày, số điểm, lý do tiếng Việt và đơn liên quan nếu người hiện tại có quyền xem qua luồng đơn đã mua. Không trả người tạo hoặc thông tin nội bộ. Lỗi dữ liệu hiển thị thông báo thử lại, không giả thành số 0.

Chi tiêu là tổng `tong_tien` có dấu của đơn hoàn thành thuộc đúng khách liên kết trong khoảng từ thời điểm hiện tại trừ 12 tháng đến hiện tại, theo `hoan_thanh_luc`. Đơn trả âm được cộng đại số một lần. Không cộng đơn chưa hoàn thành. Dùng giờ Việt Nam để hiển thị kỳ, chuyển về múi giờ lưu dữ liệu khi truy vấn. Hạng cao nhất thỏa ngưỡng trong `BusinessSettings`; dưới Bạc là Thành viên. Chi tiêu âm không bị sửa dữ liệu, nhưng tiến độ hiển thị tối thiểu 0%. Hạng cao nhất hiện Đã đạt hạng cao nhất. Ngưỡng cấu hình không hợp lệ thì báo chưa có thông tin xếp hạng, tránh chia cho 0.

## Dữ liệu và triển khai

Không thêm bảng hoặc cột, không bổ sung lịch sử cũ, không ghi điểm trong lượt mở trang. Không có giao dịch ghi mới. Kiểm tra kế hoạch truy vấn trước khi cân nhắc chỉ mục bổ sung trong thay đổi sau. Triển khai phần đọc, trang mới, rồi thẻ dùng chung. Quay lui bằng khôi phục mã và tài nguyên giao diện, không tác động dữ liệu.

## Phê duyệt

Phiên bản 1 đang chờ người yêu cầu duyệt ở bước 6 theo `openspec/specs/architecture-first/spec.md`. Cần xác nhận phạm vi màn hình tra cứu điểm và hạng trước. Chưa có phê duyệt và chưa sửa mã ứng dụng.
