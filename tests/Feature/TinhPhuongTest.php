<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\TinhPhuong;
use Tests\TestCase;

class TinhPhuongTest extends TestCase
{
    public function test_du_34_tinh_3321_phuong_va_toa_do_nam_trong_viet_nam(): void
    {
        $this->assertCount(34, TinhPhuong::tinh());
        $ma = [];
        foreach (array_keys(TinhPhuong::tinh()) as $tinh) {
            foreach (TinhPhuong::phuong($tinh) as $maPhuong => $ten) {
                $phuong = TinhPhuong::tim($maPhuong);
                $dung = $ten !== '' && $phuong !== null && $phuong['ma_tinh'] === $tinh
                    && $phuong['vi_do'] > 8 && $phuong['vi_do'] < 23.5 && $phuong['kinh_do'] > 102 && $phuong['kinh_do'] < 115;
                $this->assertTrue($dung, "Phuong $maPhuong $ten sai du lieu");
                $ma[] = $maPhuong;
            }
        }
        $this->assertCount(3321, array_unique($ma));
    }

    public function test_tim_phuong_theo_ma(): void
    {
        $maTinh = array_search('Hà Nội', TinhPhuong::tinh(), true);
        $this->assertIsInt($maTinh);
        $ma = array_search('Phường Cầu Giấy', TinhPhuong::phuong($maTinh), true);
        $this->assertIsInt($ma);

        $this->assertSame(
            ['ma' => $ma, 'ten' => 'Phường Cầu Giấy', 'ma_tinh' => $maTinh, 'tinh' => 'Hà Nội', 'vi_do' => 21.0309, 'kinh_do' => 105.788],
            TinhPhuong::tim($ma),
        );
        $this->assertNull(TinhPhuong::tim(0));
        $this->assertSame([], TinhPhuong::phuong(0));
    }

    public function test_tim_phuong_gan_nhat_theo_toa_do(): void
    {
        $this->assertSame('Phường Cầu Giấy', TinhPhuong::ganNhat(21.0312, 105.7885)['ten'] ?? null);
        $this->assertSame('Phường Hải Châu', TinhPhuong::ganNhat(16.0760, 108.2175)['ten'] ?? null);
        $this->assertSame('Phường Sài Gòn', TinhPhuong::ganNhat(10.7800, 106.7035)['ten'] ?? null);
    }

    public function test_toa_do_ngoai_viet_nam_hoac_hong_thi_khong_co_phuong(): void
    {
        $this->assertNull(TinhPhuong::ganNhat(1.3521, 103.8198));
        $this->assertNull(TinhPhuong::ganNhat(0, 0));
        $this->assertNull(TinhPhuong::ganNhat(NAN, 105.8));
        $this->assertNull(TinhPhuong::ganNhat(21.0, INF));
    }
}
