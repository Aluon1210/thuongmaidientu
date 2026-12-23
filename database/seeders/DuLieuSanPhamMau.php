<?php

namespace Database\Seeders;

use Illuminate\Support\Str;

/**
 * Danh sach nhom hang va san pham mau cho may dev, dung boi DemoSanPhamSeeder va kiem thu.
 */
final class DuLieuSanPhamMau
{
    /** Nhom hang hai cap: duong dan => ten va cac nhom con. */
    public const NHOM = [
        'dien-thoai' => ['ten' => 'Điện thoại', 'con' => ['iphone' => 'iPhone', 'samsung' => 'Samsung', 'xiaomi' => 'Xiaomi', 'oppo' => 'OPPO', 'vivo' => 'vivo']],
        'laptop' => ['ten' => 'Laptop', 'con' => ['macbook' => 'MacBook', 'asus' => 'ASUS', 'lenovo' => 'Lenovo', 'dell' => 'Dell']],
        'may-tinh-bang' => ['ten' => 'Máy tính bảng', 'con' => ['ipad' => 'iPad', 'galaxy-tab' => 'Galaxy Tab', 'xiaomi-pad' => 'Xiaomi Pad']],
        'dong-ho' => ['ten' => 'Đồng hồ', 'con' => ['apple-watch' => 'Apple Watch', 'galaxy-watch' => 'Galaxy Watch', 'garmin' => 'Garmin']],
        'am-thanh' => ['ten' => 'Âm thanh', 'con' => ['tai-nghe-khong-day' => 'Tai nghe không dây', 'tai-nghe-chup-tai' => 'Tai nghe chụp tai', 'loa' => 'Loa bluetooth']],
        'phu-kien' => ['ten' => 'Phụ kiện', 'con' => ['cu-sac' => 'Củ sạc', 'cap-sac' => 'Cáp sạc', 'pin-du-phong' => 'Pin dự phòng', 'op-lung' => 'Ốp lưng']],
        'tap-hoa' => ['ten' => 'Tạp hóa', 'con' => [
            'nuoc-giai-khat' => 'Nước giải khát',
            'sua-va-do-uong' => 'Sữa và đồ uống',
            'mi-gao-thuc-pham-kho' => 'Mì, gạo và thực phẩm khô',
            'banh-keo' => 'Bánh kẹo',
            'gia-vi' => 'Gia vị và dầu ăn',
            'cham-soc-ca-nhan' => 'Chăm sóc cá nhân',
            'giat-xa-gia-dung' => 'Giặt xả và gia dụng',
        ]],
    ];

    /** [ten, nhom con, gia, bao hanh (thang), thang ra mat, thuoc tinh bien the, ton kho "ma:so"]. */
    private const SAN_PHAM = [
        ['iPhone 17 256GB', 'iphone', 22990000, 12, 202509, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Đen', 'Trắng', 'Xanh xô thơm', 'Tím', 'Xanh dương']], 'A02:4 A01:2 B01:3 A11:5'],
        ['iPhone 17 Pro Max 256GB', 'iphone', 34990000, 12, 202509, ['Dung lượng' => ['256GB', '512GB', '1TB'], 'Màu' => ['Cam vũ trụ', 'Bạc', 'Xanh đậm']], 'A01:1 A11:2'],
        ['iPhone Air 256GB', 'iphone', 28990000, 12, 202509, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Đen', 'Trắng', 'Vàng nhạt', 'Xanh da trời']], 'B01:2 A11:1'],
        ['iPhone 16e 128GB', 'iphone', 15990000, 12, 202502, ['Dung lượng' => ['128GB', '256GB'], 'Màu' => ['Đen', 'Trắng']], 'A02:3 A03:2 B02:1 A12:4'],
        ['Samsung Galaxy S26 Ultra 12GB/256GB', 'samsung', 29990000, 12, 202602, ['Dung lượng' => ['256GB', '512GB', '1TB'], 'Màu' => ['Đen', 'Xám', 'Xanh dương', 'Tím']], 'A01:3 A11:2 B01:1'],
        ['Samsung Galaxy Z Fold8 12GB/256GB', 'samsung', 44990000, 12, 202607, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Đen', 'Xanh navy']], 'A11:1'],
        ['Samsung Galaxy A57 5G 8GB/128GB', 'samsung', 9990000, 12, 202603, ['Dung lượng' => ['128GB', '256GB'], 'Màu' => ['Đen', 'Trắng', 'Tím nhạt']], 'A02:6 A03:3 B02:4 A12:5 A01:2'],
        ['Samsung Galaxy A17 4GB/128GB', 'samsung', 4490000, 12, 202508, ['Dung lượng' => ['128GB'], 'Màu' => ['Đen', 'Xanh dương', 'Xám']], 'A01:4 A02:5 A03:2 B01:3 B02:2 A11:6 A12:3'],
        ['Xiaomi Redmi Note 17 4GB/128GB', 'xiaomi', 5290000, 18, 202601, ['Dung lượng' => ['128GB', '256GB'], 'Màu' => ['Đen', 'Xanh lá', 'Tím']], 'A02:5 B01:2 A11:3'],
        ['Xiaomi 17T Pro 12GB/512GB', 'xiaomi', 16990000, 18, 202510, ['Dung lượng' => ['512GB', '1TB'], 'Màu' => ['Đen', 'Xanh dương', 'Bạc']], 'A01:1 B02:1'],
        ['Xiaomi Redmi 15C 4GB/128GB', 'xiaomi', 3290000, 18, 202508, ['Dung lượng' => ['128GB'], 'Màu' => ['Đen', 'Xanh lá']], 'A03:4 A12:3'],
        ['OPPO Reno15 5G 12GB/256GB', 'oppo', 12990000, 12, 202601, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Xanh băng', 'Tím', 'Đen']], 'A02:2 A11:2'],
        ['OPPO A6 Pro 8GB/256GB', 'oppo', 6490000, 12, 202509, ['Dung lượng' => ['256GB'], 'Màu' => ['Đen', 'Hồng']], 'B01:3 A12:2'],
        ['vivo V60 5G 12GB/256GB', 'vivo', 11490000, 12, 202508, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Xám', 'Xanh lá', 'Tím']], ''],
        ['vivo Y29s 8GB/128GB', 'vivo', 4990000, 12, 202506, ['Dung lượng' => ['128GB', '256GB'], 'Màu' => ['Đen', 'Xanh dương']], 'A03:2 B02:2'],

        ['MacBook Air M5 13 inch 16GB/256GB', 'macbook', 26990000, 12, 202603, ['Cấu hình' => ['16GB/256GB', '16GB/512GB', '24GB/512GB'], 'Màu' => ['Bạc', 'Xám', 'Vàng ánh sao', 'Xanh da trời']], 'A01:2 A02:1 A11:2'],
        ['MacBook Pro 14 M5 16GB/512GB', 'macbook', 42990000, 12, 202510, ['Cấu hình' => ['16GB/512GB', '24GB/1TB'], 'Màu' => ['Đen', 'Bạc']], 'A11:1'],
        ['ASUS Vivobook 15 i5 16GB/512GB', 'asus', 15490000, 24, 202504, ['Cấu hình' => ['16GB/512GB'], 'Màu' => ['Bạc']], 'A02:3 A03:2 B01:2 A12:1'],
        ['ASUS ROG Strix G16 RTX 5060 16GB/1TB', 'asus', 39990000, 24, 202505, ['Cấu hình' => ['16GB/1TB', '32GB/1TB'], 'Màu' => ['Xám']], 'A01:1'],
        ['Lenovo IdeaPad Slim 3 R5 16GB/512GB', 'lenovo', 13990000, 24, 202503, ['Cấu hình' => ['16GB/512GB'], 'Màu' => ['Xám', 'Xanh']], 'A02:2 B02:2 A11:3'],
        ['Lenovo Legion 5 R7 RTX 5070 32GB/1TB', 'lenovo', 44990000, 24, 202506, ['Cấu hình' => ['32GB/1TB'], 'Màu' => ['Xám']], ''],
        ['Dell Inspiron 14 i5 16GB/512GB', 'dell', 17990000, 12, 202502, ['Cấu hình' => ['16GB/512GB'], 'Màu' => ['Bạc']], 'A01:2 A12:2'],

        ['iPad Air M4 11 inch Wi-Fi 128GB', 'ipad', 16990000, 12, 202603, ['Dung lượng' => ['128GB', '256GB', '512GB'], 'Màu' => ['Xám', 'Xanh da trời', 'Tím', 'Vàng ánh sao']], 'B01:2'],
        ['iPad 11 inch Wi-Fi 128GB', 'ipad', 9490000, 12, 202503, ['Dung lượng' => ['128GB', '256GB'], 'Màu' => ['Bạc', 'Xanh', 'Hồng', 'Vàng']], 'A02:3 A01:2 A11:4'],
        ['Samsung Galaxy Tab S11 12GB/256GB', 'galaxy-tab', 22990000, 12, 202509, ['Dung lượng' => ['256GB', '512GB'], 'Màu' => ['Xám', 'Bạc']], 'A11:1 A01:1'],
        ['Samsung Galaxy Tab A11 8GB/128GB', 'galaxy-tab', 5990000, 12, 202508, ['Dung lượng' => ['128GB'], 'Màu' => ['Xám', 'Bạc']], 'A02:2 A03:1 B02:2'],
        ['Xiaomi Pad 8 8GB/256GB', 'xiaomi-pad', 9990000, 18, 202510, ['Dung lượng' => ['256GB'], 'Màu' => ['Xám', 'Xanh lá']], 'A01:2 B01:1'],

        ['Apple Watch Series 11 GPS 42mm', 'apple-watch', 10490000, 12, 202509, ['Kích cỡ' => ['42mm', '46mm'], 'Màu' => ['Đen', 'Bạc', 'Hồng']], 'A02:2 A11:3'],
        ['Apple Watch SE 3 GPS 40mm', 'apple-watch', 6490000, 12, 202509, ['Kích cỡ' => ['40mm', '44mm'], 'Màu' => ['Đen', 'Bạc']], 'A01:3 A03:1 B02:2 A12:2'],
        ['Samsung Galaxy Watch8 44mm', 'galaxy-watch', 7490000, 12, 202507, ['Kích cỡ' => ['40mm', '44mm'], 'Màu' => ['Đen', 'Bạc']], 'A02:1 B01:2'],
        ['Garmin Forerunner 265 46mm', 'garmin', 9990000, 12, 202403, ['Kích cỡ' => ['46mm'], 'Màu' => ['Đen', 'Trắng']], 'A01:1'],

        ['Tai nghe chống ồn Sony WH-1000XM6', 'tai-nghe-chup-tai', 8990000, 12, 202505, ['Màu' => ['Đen', 'Bạc']], 'A01:2 A11:1'],
        ['Tai nghe AirPods Pro 3', 'tai-nghe-khong-day', 6790000, 12, 202509, ['Màu' => ['Trắng']], 'A02:5 A01:3 B01:2 A11:4 A12:2'],
        ['Tai nghe Samsung Galaxy Buds4 Pro', 'tai-nghe-khong-day', 4990000, 12, 202607, ['Màu' => ['Đen', 'Trắng']], 'A02:1 B02:2'],
        ['Tai nghe JBL Tune 720BT', 'tai-nghe-chup-tai', 1490000, 12, 202402, ['Màu' => ['Đen', 'Xanh dương', 'Trắng']], 'A03:3 A12:2'],
        ['Loa JBL Flip 7', 'loa', 3490000, 12, 202504, ['Màu' => ['Đen', 'Đỏ', 'Xanh dương']], 'A01:2 A02:2 A11:2'],
        ['Loa Marshall Emberton III', 'loa', 4990000, 12, 202409, ['Màu' => ['Đen', 'Kem']], 'B01:1'],

        ['Sạc nhanh Anker Nano 45W USB-C', 'cu-sac', 550000, 18, 202406, ['Màu' => ['Trắng', 'Đen', 'Xanh']], 'A01:9 A02:12 A03:6 B01:8 B02:5 A11:10 A12:7'],
        ['Củ sạc Apple 20W USB-C', 'cu-sac', 490000, 12, 202301, ['Màu' => ['Trắng']], 'A01:15 A02:10 A03:8 B01:9 B02:6 A11:14 A12:9'],
        ['Cáp sạc Ugreen USB-C sang USB-C 1m', 'cap-sac', 120000, 6, 202402, ['Màu' => ['Đen', 'Trắng']], 'A01:20 A02:25 A03:12 B01:18 B02:10 A11:22 A12:15'],
        ['Pin dự phòng Anker 10.000mAh 22,5W', 'pin-du-phong', 690000, 18, 202405, ['Dung lượng pin' => ['10.000mAh', '20.000mAh'], 'Màu' => ['Đen', 'Trắng']], 'A01:6 A02:8 B01:4 A11:7 A12:3'],
        ['Ốp lưng iPhone 17 trong suốt MagSafe', 'op-lung', 290000, 0, 202509, ['Màu' => ['Trong suốt', 'Đen']], 'A01:10 A02:14 A03:5 B01:7 A11:12 A12:6'],

        ['Coca-Cola lon 320ml', 'nuoc-giai-khat', 11000, 0, 202401, ['Quy cách' => ['Lon 320ml']], 'A01:48 A02:36 A03:24 B01:30 B02:18 A11:42 A12:24'],
        ['Nước suối Lavie 500ml', 'nuoc-giai-khat', 6000, 0, 202401, ['Quy cách' => ['Chai 500ml', 'Thùng 24 chai']], 'A01:60 A02:48 A03:30 B01:36 B02:24 A11:54 A12:30'],
        ['Sữa tươi tiệt trùng TH true MILK 180ml', 'sua-va-do-uong', 9500, 0, 202402, ['Quy cách' => ['Hộp 180ml', 'Lốc 4 hộp']], 'A01:36 A02:30 A03:18 B01:24 B02:18 A11:30 A12:18'],
        ['Cà phê hòa tan G7 3 trong 1', 'sua-va-do-uong', 78000, 0, 202403, ['Quy cách' => ['Hộp 21 gói', 'Hộp 50 gói']], 'A01:12 A02:10 A03:8 B01:9 B02:6 A11:11 A12:7'],
        ['Mì Hảo Hảo tôm chua cay', 'mi-gao-thuc-pham-kho', 4500, 0, 202401, ['Quy cách' => ['Gói 75g', 'Thùng 30 gói']], 'A01:80 A02:65 A03:42 B01:55 B02:35 A11:70 A12:45'],
        ['Gạo ST25 túi 5kg', 'mi-gao-thuc-pham-kho', 165000, 0, 202402, ['Quy cách' => ['Túi 5kg', 'Túi 10kg']], 'A01:14 A02:12 A03:8 B01:10 B02:6 A11:13 A12:8'],
        ['Bánh Oreo socola 133g', 'banh-keo', 23000, 0, 202401, ['Quy cách' => ['Gói 133g', 'Hộp 12 gói']], 'A01:24 A02:20 A03:14 B01:18 B02:12 A11:22 A12:15'],
        ['Kẹo Alpenliebe caramel 90g', 'banh-keo', 18000, 0, 202401, ['Quy cách' => ['Gói 90g', 'Túi 300g']], 'A01:20 A02:16 A03:10 B01:14 B02:8 A11:18 A12:10'],
        ['Dầu ăn Simply đậu nành 1 lít', 'gia-vi', 52000, 0, 202402, ['Quy cách' => ['Chai 1 lít', 'Chai 2 lít']], 'A01:18 A02:15 A03:10 B01:12 B02:8 A11:16 A12:10'],
        ['Nước mắm Nam Ngư 750ml', 'gia-vi', 49000, 0, 202401, ['Quy cách' => ['Chai 750ml', 'Thùng 12 chai']], 'A01:16 A02:14 A03:9 B01:11 B02:7 A11:15 A12:9'],
        ['Dầu gội Clear bạc hà 650g', 'cham-soc-ca-nhan', 119000, 0, 202403, ['Quy cách' => ['Chai 650g', 'Chai 900g']], 'A01:10 A02:9 A03:6 B01:8 B02:5 A11:11 A12:6'],
        ['Kem đánh răng P/S ngừa sâu răng 180g', 'cham-soc-ca-nhan', 42000, 0, 202401, ['Quy cách' => ['Tuýp 180g', 'Lốc 3 tuýp']], 'A01:18 A02:16 A03:10 B01:13 B02:8 A11:17 A12:10'],
        ['Nước giặt OMO Matic cửa trên 3,6kg', 'giat-xa-gia-dung', 185000, 0, 202402, ['Quy cách' => ['Túi 3,6kg', 'Túi 5,2kg']], 'A01:12 A02:10 A03:7 B01:9 B02:6 A11:11 A12:7'],
        ['Giấy vệ sinh Watersilk 10 cuộn', 'giat-xa-gia-dung', 68000, 0, 202401, ['Quy cách' => ['Túi 10 cuộn', 'Túi 20 cuộn']], 'A01:18 A02:15 A03:10 B01:12 B02:8 A11:16 A12:10'],
    ];

    /**
     * @return list<array{ma: string, ten: string, nhom: string, gia: int, bh: int, ra: int, tt: array<string, list<string>>, kho: array<string, int>}>
     */
    public static function sanPham(): array
    {
        return array_values(array_map(function (array $d): array {
            $kho = [];
            foreach (array_filter(explode(' ', $d[6])) as $o) {
                [$ma, $so] = explode(':', $o);
                $kho[$ma] = (int) $so;
            }

            return ['ma' => Str::slug($d[0]), 'ten' => $d[0], 'nhom' => $d[1], 'gia' => $d[2], 'bh' => $d[3], 'ra' => $d[4], 'tt' => $d[5], 'kho' => $kho];
        }, self::SAN_PHAM));
    }
}
