<?php

namespace Database\Seeders;

use Illuminate\Support\Str;

final class DanhMucVanHanhMau
{
    /** @return list<array{nhom: string, cha: string, ten_nhom: string, anh: string, gia: int, bh: int, mau: string}> */
    public static function loai(): array
    {
        $d = [
            ['dien-thoai-mau', 'dien-thoai', 'Điện thoại phổ thông và thông minh', 'dien-thoai', 3500000, 12, 'phổ thông phím lớn|gập nhỏ gọn|chống nước du lịch|màn hình lớn|pin bền đi xa|chụp ảnh chân dung|hai SIM công việc|chuyên chơi game|tối giản học tập|dành cho người cao tuổi'],
            ['may-tinh-mau', 'laptop', 'Máy tính xách tay đa dụng', 'may-tinh', 9500000, 12, 'học tập 14 inch|văn phòng 15 inch|đồ họa 16 inch|siêu nhẹ du lịch|gập xoay cảm ứng|lập trình hiệu năng cao|chơi game tản nhiệt kép|doanh nghiệp bảo mật|biên tập video|cơ bản cho học sinh'],
            ['may-tinh-bang-mau', 'may-tinh-bang', 'Máy tính bảng đa dụng', 'may-tinh-bang', 2900000, 12, 'đọc sách 8 inch|học trực tuyến 10 inch|vẽ với bút cảm ứng|giải trí màn hình lớn|làm việc kèm bàn phím|trẻ em chống va đập|du lịch có định vị|ghi chú sinh viên|xem phim âm thanh nổi|chụp tài liệu'],
            ['dong-ho-mau', 'dong-ho', 'Đồng hồ đa dụng', 'dong-ho', 690000, 12, 'thể thao chạy bộ|theo dõi giấc ngủ|trẻ em định vị|bơi lội chống nước|công sở mặt tròn|leo núi định hướng|đi bộ hằng ngày|thời trang mặt vuông|pin dài ngày|luyện tập trong nhà'],
            ['tai-nghe-mau', 'am-thanh', 'Tai nghe đa dụng', 'tai-nghe', 290000, 6, 'chụp tai học trực tuyến|chống ồn văn phòng|chơi game có micro|không dây du lịch|nghe nhạc phòng thu|gấp gọn đi học|đệm vải thoáng|cho trẻ em giới hạn âm|đàm thoại công việc|âm thanh nổi xem phim'],
            ['loa-mau', 'am-thanh', 'Loa đa dụng', 'loa', 390000, 6, 'cầm tay dã ngoại|để bàn công sở|chống nước ngoài trời|mini treo balô|âm thanh nổi gia đình|nghe sách nói|pin dài ngày|kèm micro hội họp|đa hướng phòng khách|nhỏ gọn cho phòng ngủ'],
            ['cu-sac-mau', 'phu-kien', 'Củ sạc đa dụng', 'sac', 190000, 6, 'một cổng 20W|hai cổng 35W|ba cổng 65W|du lịch chân gập|máy tính 100W|nhỏ gọn 30W|đa thiết bị 120W|sạc chậm ban đêm|chống nóng 45W|hai cổng cân bằng'],
            ['pin-du-phong-mau', 'phu-kien', 'Pin dự phòng đa dụng', 'pin-du-phong', 290000, 6, 'mỏng nhẹ 5000mAh|du lịch 10000mAh|dung lượng lớn 20000mAh|hai cổng đi học|cắm trực tiếp điện thoại|sạc máy tính 65W|kèm dây rút|gắn nam châm|có chân đế|dã ngoại chống va đập'],
            ['nuoc-uong-mau', 'tap-hoa', 'Đồ uống mẫu', 'nuoc-uong', 12000, 0, 'nước khoáng 500ml|nước cam 330ml|trà đào 450ml|trà chanh 450ml|nước táo 300ml|nước dừa 330ml|nước chanh dây 300ml|trà xanh 500ml|nước vải 330ml|nước bưởi 300ml'],
            ['gao-mau', 'tap-hoa', 'Gạo và ngũ cốc mẫu', 'gao', 65000, 0, 'gạo thơm 2kg|gạo lứt 1kg|gạo nếp 2kg|gạo dẻo 5kg|gạo tám 3kg|gạo hạt dài 5kg|gạo hữu cơ 2kg|ngũ cốc nguyên hạt 1kg|yến mạch cán 500g|đậu xanh bóc vỏ 1kg'],
            ['man-hinh', 'thiet-bi-may-tinh', 'Màn hình', 'man-hinh', 1800000, 12, 'văn phòng 22 inch|học tập 24 inch|đồ họa 27 inch|siêu rộng 29 inch|chơi game 165Hz|di động 15 inch|cảm ứng 21 inch|4K biên tập ảnh|cong giải trí 32 inch|xoay dọc lập trình'],
            ['ban-phim', 'thiet-bi-may-tinh', 'Bàn phím', 'ban-phim', 250000, 6, 'văn phòng yên tĩnh|cơ gọn 68 phím|đầy đủ bàn số|không dây đa thiết bị|gấp gọn du lịch|chống tràn học sinh|công thái học|chơi game có dây|siêu mỏng máy tính bảng|bàn số rời kế toán'],
            ['chuot', 'thiet-bi-may-tinh', 'Chuột máy tính', 'chuot', 150000, 6, 'không dây văn phòng|công thái học đứng|chơi game có dây|mini du lịch|im lặng học tập|bi lăn thiết kế|đa thiết bị|sạc lại USB-C|hai chế độ kết nối|độ nhạy cao đồ họa'],
            ['thiet-bi-mang', 'thiet-bi-may-tinh', 'Thiết bị mạng', 'thiet-bi-mang', 450000, 12, 'bộ phát hai băng tần|bộ phát du lịch|bộ mở rộng sóng|bộ phát gia đình bốn anten|bộ phát văn phòng|bộ chia mạng 5 cổng|bộ chia mạng 8 cổng|bộ phát mạng lưới|bộ thu sóng để bàn|bộ phát nhỏ gọn căn hộ'],
            ['am-dun-nuoc', 'gia-dung', 'Ấm đun nước', 'am-dun', 250000, 6, 'inox 1.5 lít|thủy tinh 1.8 lít|giữ nhiệt 1.7 lít|du lịch 0.6 lít|cổ ngỗng pha cà phê|hai lớp chống nóng|đế xoay 360 độ|gốm trang trí|lọc trà tích hợp|đun nhanh gia đình'],
            ['noi-com-dien', 'gia-dung', 'Nồi cơm điện', 'noi-com', 650000, 12, 'mini 0.8 lít|gia đình 1.8 lít|điện tử hẹn giờ|cao tần 1.5 lít|nắp rời 2 lít|cơm cháy lòng dày|nấu cháo đa năng|hai người 1 lít|hấp rau kèm xửng|dung tích lớn 3 lít'],
            ['quat-dien', 'gia-dung', 'Quạt điện', 'quat', 350000, 6, 'để bàn 30cm|đứng phòng khách|treo tường|hộp an toàn trẻ em|sạc tích điện|kẹp bàn học|tháp tiết kiệm chỗ|mini cầm tay|đảo trần|điều khiển từ xa'],
            ['hop-bao-quan', 'gia-dung', 'Hộp bảo quản', 'hop', 45000, 0, 'thủy tinh 370ml|thủy tinh 640ml|cơm trưa hai ngăn|đựng ngũ cốc 1 lít|chân không cà phê|trữ đông vuông|gia vị nắp kín|rau củ thoát nước|tròn mang đi|bộ ba hộp xếp chồng'],
            ['so-tay', 'van-phong-pham', 'Sổ tay', 'so-tay', 35000, 0, 'kẻ ngang A5|chấm bi sáng tạo|kế hoạch tuần|bìa cứng nhật ký|lò xo học tập|bỏ túi A6|vẽ giấy dày|ghi chép công việc|công thức nấu ăn|nhật ký du lịch'],
            ['but-viet', 'van-phong-pham', 'Bút viết', 'but', 15000, 0, 'bi xanh 0.5mm|gel đen 0.7mm|máy luyện chữ|chì bấm 0.5mm|dạ quang pastel|lông viết bảng|ký thân kim loại|gel xóa được|chì gỗ học sinh|bi bốn màu'],
        ];

        return array_values(array_map(fn (array $a): array => array_combine(['nhom', 'cha', 'ten_nhom', 'anh', 'gia', 'bh', 'mau'], $a), $d));
    }

    /** @return list<array{ten: string, duong_dan: string, nhom: string, cha: string, ten_nhom: string, anh: string, gia: int, bh: int, ma_hang: string, ma_vach: string}> */
    public static function sanPham(): array
    {
        $kq = [];
        foreach (self::loai() as $loai) {
            foreach (explode('|', $loai['mau']) as $i => $mau) {
                $n = count($kq) + 1;
                $ten = $loai['ten_nhom'].' '.$mau;
                $kq[] = ['ten' => $ten, 'duong_dan' => 'mau-'.Str::slug($ten), 'nhom' => $loai['nhom'], 'cha' => $loai['cha'],
                    'ten_nhom' => $loai['ten_nhom'], 'anh' => $loai['anh'], 'gia' => $loai['gia'] + $i * max(1000, intdiv($loai['gia'], 12)),
                    'bh' => $loai['bh'], 'ma_hang' => sprintf('MAU-%04d', $n), 'ma_vach' => sprintf('MAU2026%06d', $n)];
            }
        }

        return $kq;
    }

    public static function hoTen(int $n): string
    {
        $ho = ['Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Vũ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ'];
        $ten = ['Minh Anh', 'Thanh Bình', 'Ngọc Chi', 'Quang Dũng', 'Thu Hà', 'Gia Hân', 'Trung Kiên', 'Khánh Linh', 'Hoàng Nam', 'Hải Yến'];

        return $ho[intdiv($n - 1, 10) % 10].' '.$ten[($n - 1) % 10];
    }
}
