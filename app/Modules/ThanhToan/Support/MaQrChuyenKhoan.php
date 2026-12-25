<?php

namespace App\Modules\ThanhToan\Support;

use App\Modules\Nen\Settings\BusinessSettings;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use InvalidArgumentException;
use LogicException;

/**
 * Ma QR chuyen khoan vao tai khoan cong ty (the QUAY-15), theo tai lieu VietQR 1.0 cua NAPAS (09/2021).
 * Tu ghep va tu ve, khong goi mang. Chi sinh ma, khong biet khach da tra hay chua.
 */
class MaQrChuyenKhoan
{
    /** Ma ngan hang NAPAS, theo danh sach 18/11/2026. */
    public const NGAN_HANG = [
        '970425' => 'ABBANK', '970416' => 'ACB', '970405' => 'Agribank', '970409' => 'BacABank', '970438' => 'BaoVietBank',
        '970418' => 'BIDV', '970454' => 'BVBank', '546034' => 'CAKE', '422589' => 'CIMB', '970446' => 'Co-opBank',
        '970431' => 'Eximbank', '970408' => 'GPBank', '970437' => 'HDBank', '970442' => 'Hong Leong Bank', '458761' => 'HSBC',
        '970434' => 'Indovina Bank', '970452' => 'KienlongBank', '963369' => 'Liobank', '970449' => 'LPBank', '970422' => 'MB',
        '970414' => 'MBV', '970426' => 'MSB', '970428' => 'Nam A Bank', '970419' => 'NCB', '970448' => 'OCB',
        '970430' => 'PGBank', '970439' => 'Public Bank', '970412' => 'PVcomBank', '970403' => 'Sacombank', '970400' => 'SaigonBank',
        '970429' => 'SCB', '970440' => 'SeABank', '970443' => 'SHB', '970424' => 'Shinhan Bank', '970410' => 'Standard Chartered',
        '970407' => 'Techcombank', '963388' => 'Timo', '970423' => 'TPBank', '546035' => 'Ubank', '970458' => 'UOB',
        '970444' => 'VCBNeo', '970441' => 'VIB', '970427' => 'VietABank', '970433' => 'VietBank', '970436' => 'Vietcombank',
        '970415' => 'VietinBank', '970406' => 'Vikki Bank', '970432' => 'VPBank', '970457' => 'Woori Bank',
    ];

    /** @return array{ngan_hang: string, so: string, chu: string}|null null khi chu chua dat du */
    public static function taiKhoan(): ?array
    {
        $caiDat = app(BusinessSettings::class);
        $ten = self::NGAN_HANG[$caiDat->nhan_tien_ngan_hang ?? ''] ?? null;
        if ($ten === null || blank($caiDat->nhan_tien_so_tai_khoan) || blank($caiDat->nhan_tien_chu_tai_khoan)) {
            return null;
        }

        return ['ngan_hang' => $ten, 'so' => $caiDat->nhan_tien_so_tai_khoan, 'chu' => $caiDat->nhan_tien_chu_tai_khoan];
    }

    /** Chuoi nam trong ma QR. $maDon la noi dung chuyen khoan: chu hoa khong dau va so, toi da 25 ky tu. */
    public static function noiDung(int $soTien, string $maDon): string
    {
        if ($soTien < 1 || $soTien > 9_999_999_999_999 || ! preg_match('/\A[A-Z0-9]{1,25}\z/', $maDon)) {
            throw new InvalidArgumentException('Số tiền hoặc nội dung chuyển khoản không hợp lệ.');
        }
        $taiKhoan = self::taiKhoan() ?? throw new LogicException('Chưa đặt tài khoản nhận tiền.');

        $thuHuong = self::truong('00', (string) app(BusinessSettings::class)->nhan_tien_ngan_hang).self::truong('01', $taiKhoan['so']);
        $chuoi = self::truong('00', '01')
            .self::truong('01', '12')
            .self::truong('38', self::truong('00', 'A000000727').self::truong('01', $thuHuong).self::truong('02', 'QRIBFTTA'))
            .self::truong('53', '704')
            .self::truong('54', (string) $soTien)
            .self::truong('58', 'VN')
            .self::truong('62', self::truong('08', $maDon))
            .'6304';

        return $chuoi.self::maKiem($chuoi);
    }

    /** Anh SVG dang "data:" dat thang vao src cua the img. */
    public static function anh(string $noiDung): string
    {
        return (string) (new QRCode(new QROptions(['eccLevel' => EccLevel::M])))->render($noiDung);
    }

    /** CRC-16, da thuc 1021, gia tri dau FFFF. */
    public static function maKiem(string $chuoi): string
    {
        $crc = 0xFFFF;
        foreach (str_split($chuoi) as $kyTu) {
            $crc ^= ord($kyTu) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000 ? ($crc << 1) ^ 0x1021 : $crc << 1) & 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }

    private static function truong(string $ma, string $giaTri): string
    {
        return $ma.sprintf('%02d', strlen($giaTri)).$giaTri;
    }
}
