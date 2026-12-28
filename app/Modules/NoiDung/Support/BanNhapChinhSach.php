<?php

namespace App\Modules\NoiDung\Support;

/**
 * Ban nhap sau trang tinh (the ND-04). Viet theo quy tac phan mem dang chay; cho trong [CHU HOA] la thong tin chu phai dien.
 * Chu sua o /admin, khong sua o day sau khi da tao (lenh khong ghi de bai da co).
 */
final class BanNhapChinhSach
{
    /** @return array<string, array{tieu_de: string, noi_dung: string}> duong dan => bai, theo thu tu hien o chan trang */
    public static function danhSach(): array
    {
        return [
            'gioi-thieu' => ['tieu_de' => 'Giới thiệu', 'noi_dung' => <<<'HTML'
                <p><strong>[TÊN CÔNG TY]</strong> là doanh nghiệp bán lẻ với các cửa hàng tại [KHU VỰC HOẠT ĐỘNG]. Chúng tôi bán [NHÓM HÀNG CHÍNH].</p>
                <h2>Mua hàng thế nào</h2>
                <ul>
                <li>Mua tại cửa hàng.</li>
                <li>Đặt trên trang web, nhân viên của cửa hàng gần bạn giao tận nơi.</li>
                </ul>
                <h2>Thành viên và điểm thưởng</h2>
                <p>Đơn hoàn thành có số điện thoại của bạn được tích điểm: mỗi 10.000đ được 1 điểm. Khi mua tại quầy, 1 điểm đổi được 100đ. Điểm dùng chung ở mọi chuỗi cửa hàng của chúng tôi.</p>
                <p>Hạng thành viên xét theo tổng tiền mua trong 12 tháng gần nhất:</p>
                <ul>
                <li>Bạc: từ 5.000.000đ.</li>
                <li>Vàng: từ 20.000.000đ.</li>
                <li>Kim cương: từ 50.000.000đ.</li>
                </ul>
                <p>Mức điểm và mốc hạng có thể thay đổi. Trả hàng hoặc hủy đơn thì điểm của đơn đó được điều chỉnh lại.</p>
                <h2>Thông tin doanh nghiệp</h2>
                <ul>
                <li>Tên: [TÊN CÔNG TY]</li>
                <li>Mã số thuế: [MÃ SỐ THUẾ]</li>
                <li>Địa chỉ trụ sở: [ĐỊA CHỈ TRỤ SỞ]</li>
                </ul>
                HTML],
            'lien-he' => ['tieu_de' => 'Liên hệ', 'noi_dung' => <<<'HTML'
                <p>Bạn cần hỏi về đơn hàng, đổi trả, bảo hành hay dữ liệu cá nhân, hãy liên hệ với chúng tôi.</p>
                <ul>
                <li>Doanh nghiệp: [TÊN CÔNG TY]</li>
                <li>Mã số thuế: [MÃ SỐ THUẾ]</li>
                <li>Địa chỉ: [ĐỊA CHỈ TRỤ SỞ]</li>
                <li>Điện thoại: [SỐ ĐIỆN THOẠI]</li>
                <li>Email: [EMAIL LIÊN HỆ]</li>
                <li>Giờ tiếp nhận: [GIỜ TIẾP NHẬN]</li>
                </ul>
                <p>Địa chỉ, số điện thoại và đường đi đến từng cửa hàng có ở trang chủ.</p>
                <p>Khi hỏi về đơn hàng, bạn cho biết mã đơn hoặc số điện thoại mua hàng để được tra nhanh.</p>
                HTML],
            'doi-tra' => ['tieu_de' => 'Chính sách đổi trả', 'noi_dung' => <<<'HTML'
                <h2>Thời hạn và nơi trả hàng</h2>
                <ul>
                <li>Mua tại cửa hàng: trả trong vòng <strong>7 ngày</strong> kể từ ngày mua.</li>
                <li>Đặt trên trang web: trả trong vòng <strong>7 ngày</strong> kể từ ngày giao xong.</li>
                <li>Mang hàng đến <strong>đúng cửa hàng đã bán hoặc đã giao đơn</strong>. Tên cửa hàng có trên hóa đơn, hoặc ở trang đơn hàng trong tài khoản.</li>
                <li>Cửa hàng hoàn tiền tại quầy.</li>
                </ul>
                <h2>Bạn cần mang theo</h2>
                <p>Hàng muốn trả và hóa đơn hoặc số điện thoại mua hàng. Hàng được nhận lại khi: [ĐIỀU KIỆN HÀNG ĐƯỢC TRẢ, ví dụ còn nguyên hộp, đủ phụ kiện].</p>
                <h2>Đổi sang món khác</h2>
                <p>Bạn trả hàng cũ rồi mua món mới.</p>
                <h2>Hoàn tiền đơn đặt trên trang web</h2>
                <ul>
                <li>Đơn trả tiền khi nhận hàng: cửa hàng hoàn tiền mặt.</li>
                <li>Đơn đã chuyển khoản QR trước: bạn chọn nhận tiền mặt tại cửa hàng đã trả hàng, hoặc được chuyển khoản lại. Cả hai cách đều phải được người có thẩm quyền duyệt trước, nên có thể bạn chưa nhận tiền ngay khi trả hàng; thời gian trong [THỜI GIAN HOÀN TIỀN].</li>
                </ul>
                <p>Chúng tôi chưa nhận trả hàng qua người giao. Cần hỏi thêm, liên hệ [SỐ ĐIỆN THOẠI].</p>
                <h2>Điểm thưởng khi trả hàng</h2>
                <p>Điểm đã tích cho món trả lại sẽ bị trừ. Điểm bạn đã dùng cho món đó được trả lại.</p>
                <h2>Bảo hành</h2>
                <p>Thời hạn bảo hành ghi ở trang từng sản phẩm và tính từ ngày mua (đơn giao tận nơi tính từ ngày giao). Bạn có thể tra hạn bảo hành ở bất kỳ cửa hàng nào bằng số điện thoại, mã hóa đơn hoặc số sê-ri.</p>
                HTML],
            'giao-hang' => ['tieu_de' => 'Chính sách giao hàng', 'noi_dung' => <<<'HTML'
                <h2>Đặt hàng</h2>
                <ul>
                <li>Bạn cần đăng nhập và đã xác nhận email.</li>
                <li>Chọn tỉnh, phường nhận hàng, hoặc bấm "Dùng vị trí của tôi".</li>
                <li>Cửa hàng gần nơi nhận nhất có đủ mọi món trong giỏ sẽ giao cả đơn. Chúng tôi không tách đơn.</li>
                <li>Chỉ giao trong bán kính dưới [ban_kinh_giao] tính từ cửa hàng. Ngoài vùng thì trang báo ngay khi bạn chọn nơi nhận.</li>
                </ul>
                <h2>Giao hàng</h2>
                <p>Nhân viên của cửa hàng tự giao đến địa chỉ bạn ghi. Chúng tôi chưa có hình thức đặt trên web rồi đến cửa hàng lấy.</p>
                <p>Thời gian giao dự kiến: [THỜI GIAN GIAO DỰ KIẾN]. Phí giao hàng: [PHÍ GIAO HÀNG, hoặc ghi "không thu phí giao"].</p>
                <h2>Theo dõi và hủy đơn</h2>
                <ul>
                <li>Đơn đi qua các bước: Chờ xác nhận, Đang giao, Đã giao hoặc Giao không thành.</li>
                <li>Bạn xem đơn ở mục "Đơn hàng đã mua" trong tài khoản.</li>
                <li>Bạn tự hủy được đơn khi cửa hàng chưa xác nhận. Sau đó, vui lòng liên hệ cửa hàng.</li>
                <li>Cửa hàng chưa giữ hàng cho đến khi xác nhận đơn. Nếu hết hàng, cửa hàng có thể hủy đơn.</li>
                </ul>
                HTML],
            'thanh-toan' => ['tieu_de' => 'Chính sách thanh toán', 'noi_dung' => <<<'HTML'
                <h2>Tại cửa hàng</h2>
                <p>Tiền mặt, chuyển khoản hoặc mã QR, thẻ, ví điện tử. Một đơn có thể trả bằng nhiều cách.</p>
                <h2>Đặt trên trang web</h2>
                <ul>
                <li><strong>Trả khi nhận hàng:</strong> trả cho nhân viên giao hàng.</li>
                <li><strong>Chuyển khoản QR trước</strong> (khi trang đặt hàng có hiện lựa chọn này): mã QR đúng số tiền của đơn. Bạn có <strong>15 phút</strong> để chuyển. Quá hạn, đơn tự đóng. Trong lúc chờ, hàng chưa được giữ cho bạn.</li>
                </ul>
                <p>Chỉ chuyển vào tài khoản của doanh nghiệp hiện trên mã QR: [TÊN CHỦ TÀI KHOẢN, NGÂN HÀNG]. Không chuyển vào tài khoản cá nhân của nhân viên.</p>
                <h2>Giá và hóa đơn</h2>
                <p>Giá trên trang đã gồm thuế GTGT. Cần hóa đơn điện tử có tên công ty và mã số thuế, hãy báo cửa hàng khi mua.</p>
                <h2>Hoàn tiền</h2>
                <p>Đơn đã chuyển khoản mà bị hủy thì cửa hàng hoàn tiền thủ công, sau khi người có thẩm quyền duyệt. Thời gian hoàn tiền: [THỜI GIAN HOÀN TIỀN].</p>
                <p>Nếu đã chuyển tiền mà đơn đã đóng hoặc không thấy cập nhật, liên hệ [SỐ ĐIỆN THOẠI] và giữ lại biên lai chuyển khoản.</p>
                HTML],
            'bao-ve-du-lieu-ca-nhan' => ['tieu_de' => 'Chính sách bảo vệ dữ liệu cá nhân', 'noi_dung' => <<<'HTML'
                <p>Chính sách này cho bạn biết [TÊN CÔNG TY] thu thập dữ liệu gì, dùng để làm gì, giữ bao lâu và bạn có quyền gì, theo Luật Bảo vệ dữ liệu cá nhân số 91/2025/QH15 và Nghị định 356/2025/NĐ-CP.</p>
                <p>Bên kiểm soát dữ liệu: [TÊN CÔNG TY], mã số thuế [MÃ SỐ THUẾ], địa chỉ [ĐỊA CHỈ TRỤ SỞ].</p>
                <h2>Dữ liệu chúng tôi thu thập</h2>
                <ul>
                <li><strong>Tài khoản:</strong> họ tên, email, mật khẩu (chỉ lưu dạng đã mã hóa một chiều), số điện thoại, địa chỉ.</li>
                <li><strong>Đơn hàng:</strong> tên, số điện thoại, địa chỉ người nhận; vị trí nơi giao (tọa độ); ghi chú; hàng đã mua; số sê-ri hoặc IMEI của hàng bảo hành.</li>
                <li><strong>Hồ sơ khách hàng:</strong> tên, số điện thoại, email, địa chỉ, ngày sinh (nếu bạn cho biết), điểm thưởng, lịch sử mua và ghi chú của cửa hàng.</li>
                <li><strong>Thanh toán:</strong> số tiền, hình thức, mã giao dịch và nội dung chuyển khoản (nội dung này có thể chứa tên người chuyển). Chúng tôi không lưu số thẻ.</li>
                <li><strong>Hóa đơn điện tử:</strong> tên người mua, mã số thuế, địa chỉ, email nếu bạn yêu cầu hóa đơn.</li>
                <li><strong>Đánh giá và bình luận:</strong> tên, email, nội dung bạn gửi. Tên và nội dung hiện công khai sau khi được duyệt.</li>
                <li><strong>Dữ liệu kỹ thuật:</strong> địa chỉ IP, loại trình duyệt của phiên đăng nhập, thời điểm và loại trang được truy cập.</li>
                <li><strong>Cookie:</strong> dùng để giữ đăng nhập, giỏ hàng và bảo vệ biểu mẫu.</li>
                </ul>
                <h2>Mục đích sử dụng</h2>
                <ul>
                <li>Tạo tài khoản, xác nhận email và số điện thoại.</li>
                <li>Nhận, giao đơn hàng, thu và hoàn tiền, xuất hóa đơn.</li>
                <li>Đổi trả, bảo hành, tra cứu hóa đơn.</li>
                <li>Tích điểm, xét hạng thành viên, gửi thư cảm ơn và chúc mừng sinh nhật (bạn ngừng nhận được bằng liên kết cuối thư).</li>
                <li>Giữ an toàn cho trang web, chống lạm dụng.</li>
                </ul>
                <h2>Ai được xem và nhận dữ liệu</h2>
                <ul>
                <li>Nhân viên được phân quyền, theo cửa hàng và công việc của họ.</li>
                <li>Để bảo hành ở mọi cửa hàng, nhân viên có quyền tra cứu hóa đơn tìm được đơn của cửa hàng khác khi nhập đúng số điện thoại, mã hóa đơn hoặc số sê-ri.</li>
                <li>Đơn vị cung cấp dịch vụ cần thiết: máy chủ [ĐƠN VỊ VÀ NƠI ĐẶT MÁY CHỦ], gửi thư [ĐƠN VỊ GỬI THƯ], hóa đơn điện tử [ĐƠN VỊ HÓA ĐƠN ĐIỆN TỬ].</li>
                <li>Phông chữ của trang được tải từ fonts.bunny.net, nên dịch vụ này nhận địa chỉ IP của bạn khi bạn mở trang.</li>
                <li>Cơ quan nhà nước khi pháp luật yêu cầu.</li>
                </ul>
                <p>Chúng tôi không bán dữ liệu cá nhân của bạn.</p>
                <h2>Thời gian lưu giữ</h2>
                <ul>
                <li>Nhật ký truy cập: 7 ngày.</li>
                <li>Danh sách địa chỉ IP bị chặn: 90 ngày.</li>
                <li>Mã xác minh số điện thoại: 5 phút.</li>
                <li>Tài khoản: đến khi bạn xóa.</li>
                <li>Đơn hàng, thanh toán, hóa đơn: [THỜI HẠN LƯU THEO QUY ĐỊNH KẾ TOÁN, THUẾ].</li>
                <li>Hồ sơ khách hàng, điểm, đánh giá, bình luận: [THỜI HẠN LƯU].</li>
                </ul>
                <p>Khi bạn tự xóa tài khoản, đơn hàng, hồ sơ mua hàng và điểm gắn với số điện thoại vẫn được giữ để giao hàng, bảo hành và làm sổ sách. Muốn xóa cả phần này, hãy gửi yêu cầu cho chúng tôi.</p>
                <h2>Rủi ro có thể xảy ra</h2>
                <p>Dù chúng tôi giới hạn quyền truy cập, không hệ thống nào an toàn tuyệt đối: dữ liệu có thể bị lộ do tấn công mạng hoặc do mất mật khẩu. Hãy đặt mật khẩu riêng và báo cho chúng tôi khi thấy dấu hiệu lạ.</p>
                <h2>Quyền của bạn</h2>
                <ul>
                <li>Được biết dữ liệu của mình được xử lý thế nào.</li>
                <li>Đồng ý, không đồng ý hoặc rút lại sự đồng ý.</li>
                <li>Xem, sửa hoặc yêu cầu sửa dữ liệu.</li>
                <li>Yêu cầu cung cấp, xóa, hạn chế xử lý dữ liệu; phản đối việc xử lý.</li>
                <li>Khiếu nại, tố cáo, khởi kiện, yêu cầu bồi thường theo pháp luật.</li>
                <li>Yêu cầu cơ quan, tổ chức có thẩm quyền áp dụng biện pháp bảo vệ dữ liệu của mình.</li>
                </ul>
                <p>Bạn sửa họ tên, email, số điện thoại, địa chỉ và xóa tài khoản ngay trong trang tài khoản. Rút lại đồng ý hoặc xóa dữ liệu cần cho đơn hàng đang giao, bảo hành hay sổ sách có thể khiến chúng tôi không phục vụ tiếp được hoặc phải giữ lại theo quy định.</p>
                <h2>Cách liên hệ</h2>
                <p>Gửi yêu cầu đến [EMAIL BẢO VỆ DỮ LIỆU] hoặc [SỐ ĐIỆN THOẠI], người phụ trách: [HỌ TÊN HOẶC BỘ PHẬN PHỤ TRÁCH]. Chúng tôi trả lời trong thời hạn pháp luật quy định.</p>
                <p>Ngày áp dụng: [NGÀY ÁP DỤNG]. Khi chính sách thay đổi, bản mới được đăng tại trang này.</p>
                HTML],
        ];
    }
}
