<?php

namespace Tests\Feature;

use App\Filament\Resources\SanPham\Pages\InTem;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * KHO-15: doc nguoc hinh vach tren tem (nhu may quet) theo bang Code 128 cua chuan, khong dung lai bang cua thu vien ve.
 * Khong thay duoc viec in that: do net cua may in va do nhay cua may quet phai thu tren may.
 */
class TemQuetLaiTest extends TestCase
{
    use RefreshDatabase;

    /** Do rong vach/khoang cua gia tri 0..105 (ISO/IEC 15417), 6 so moi ky hieu; ky hieu ket thuc dai 13 modun. */
    private const BANG = '212222 222122 222221 121223 121322 131222 122213 122312 132212 221213 221312 231212 112232 122132 122231 113222 123122 123221 223211 221132 '
        .'221231 213212 223112 312131 311222 321122 321221 312212 322112 322211 212123 212321 232121 111323 131123 131321 112313 132113 132311 211313 '
        .'231113 231311 112133 112331 132131 113123 113321 133121 313121 211331 231131 213113 213311 213131 311123 311321 331121 312113 312311 332111 '
        .'314111 221411 431111 111224 111422 121124 121421 141122 141221 112214 112412 122114 122411 142112 142211 241211 221114 413111 241112 134111 '
        .'111242 121142 121241 114212 124112 124211 411212 421112 421211 212141 214121 412121 111143 111341 131141 114113 114311 411113 411311 113141 '
        .'114131 311141 411131 211412 211214 211232';

    private const KET_THUC = '2331112';

    public function test_moi_tem_quet_lai_ra_dung_ma_va_dung_kho(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::query()->where('email', 'chu@example.com')->firstOrFail()->workAt(OrgUnit::query()->where('code', 'DN')->firstOrFail()));
        $sanPham = SanPham::query()->create(['ten' => 'Áo thun', 'duong_dan' => 'ao-thun', 'ten_thuoc_tinh_1' => 'Màu']);

        // Ngan, chi co so (le va chan), EAN-13, chu xen so, co khoang trang va dau, chu thuong, dai gan het kho.
        $ma = ['A', '7', '42', '12345', '8934563138165', 'AT-01', 'SP001-256-DN', 'ab c_d.e+f', 'SKU123456789', '123456789012345678', 'ABCDEFGHIJKL'];
        foreach ($ma as $i => $m) {
            BienThe::query()->create(['san_pham_id' => $sanPham->id, 'ma_hang' => "H{$i}", 'ma_vach' => $m, 'thuoc_tinh_1' => "Màu {$i}", 'gia_ban' => 1000, 'dang_hoat_dong' => true]);
        }

        $trang = Livewire::test(InTem::class, ['record' => $sanPham->id])->instance();
        $this->assertInstanceOf(InTem::class, $trang);
        $dong = $trang->dong();
        $this->assertSame($ma, array_column($dong, 'ma'));
        $this->assertSame([], array_filter(array_column($dong, 'loi')));

        preg_match_all('#<div class="vach" style="width: ([\d.]+)mm">(.*?)</svg>#s', $trang->taiLieu(), $tem, PREG_SET_ORDER);
        $this->assertCount(count($ma), $tem);

        foreach ($tem as $i => [, $rongMm, $svg]) {
            $this->assertSame(1, preg_match('#viewBox="0 0 ([\d.]+) ([\d.]+)"#', $svg, $khung));
            $moDun = (float) $rongMm / (float) $khung[1];

            $this->assertGreaterThanOrEqual(0.25, $moDun, "Vạch quá mảnh: {$ma[$i]}");
            // Vung trang moi ben it nhat 10 modun va 2,5 mm (tem 50 mm, ma can giua).
            $this->assertGreaterThanOrEqual(max(10 * $moDun, 2.5), (50 - (float) $rongMm) / 2, "Thiếu vùng trắng: {$ma[$i]}");
            // Cao 11 mm, khung nhin cung ti le nen trinh duyet khong co giam be rong vach.
            $this->assertEqualsWithDelta(11.0, (float) $khung[2] * $moDun, 0.01);
            $this->assertSame($ma[$i], $this->giaiMa($svg, (int) $khung[1]), 'Quét lại ra mã khác.');
        }
    }

    /** Dung lai day modun tu cac hinh chu nhat, cat tung ky hieu, kiem so kiem tra roi doi theo bang A/B/C. */
    private function giaiMa(string $svg, int $rong): string
    {
        preg_match_all('#<rect x="([\d.]+)" y="0" width="([\d.]+)"#', $svg, $vach, PREG_SET_ORDER);
        $moDun = str_repeat('0', $rong);
        foreach ($vach as [, $x, $w]) {
            $moDun = substr_replace($moDun, str_repeat('1', (int) $w), (int) $x, (int) $w);
        }
        preg_match_all('/1+|0+/', $moDun, $doan);
        $doRong = implode('', array_map(strlen(...), $doan[0]));

        $this->assertStringEndsWith(self::KET_THUC, $doRong);
        $bang = array_flip(explode(' ', self::BANG));
        $giaTri = array_map(function (string $kyHieu) use ($bang): int {
            $this->assertArrayHasKey($kyHieu, $bang, "Ký hiệu lạ {$kyHieu}");

            return $bang[$kyHieu];
        }, str_split(substr($doRong, 0, -strlen(self::KET_THUC)), 6));

        $kiemTra = array_pop($giaTri);
        $dau = array_shift($giaTri);
        $tong = $dau;
        foreach ($giaTri as $vi => $v) {
            $tong += ($vi + 1) * $v;
        }
        $this->assertSame($kiemTra, $tong % 103, 'Sai số kiểm tra.');

        $bo = [103 => 'A', 104 => 'B', 105 => 'C'][$dau];
        $chu = '';
        $doiMot = false;
        foreach ($giaTri as $v) {
            $dang = $doiMot ? ($bo === 'A' ? 'B' : 'A') : $bo;
            $doiMot = false;
            if ($dang === 'C' && $v < 100) {
                $chu .= sprintf('%02d', $v);
            } elseif ($dang !== 'C' && $v < 96) {
                $chu .= chr($dang === 'A' && $v >= 64 ? $v - 64 : $v + 32);
            } elseif ($v === 98 && $dang !== 'C') {
                $doiMot = true;
            } elseif ($v === 99 && $dang !== 'C') {
                $bo = 'C';
            } elseif ($v === 100 && $dang !== 'B') {
                $bo = 'B';
            } elseif ($v === 101 && $dang !== 'A') {
                $bo = 'A';
            } else {
                $this->fail("Ký hiệu điều khiển không mong đợi {$v}.");
            }
        }

        return $chu;
    }
}
