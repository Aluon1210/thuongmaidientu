<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Filament\Pages\QuetHo;
use App\Modules\BanTaiQuay\Support\GhepQuet;
use App\Modules\BanTaiQuay\Support\GioQuay;
use App\Modules\BanTaiQuay\Support\HangTaiQuay;
use App\Modules\Nen\Models\Role;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Quet ho bang dien thoai qua ma ghep noi (quay-quet-bang-dien-thoai).
 * Quay: Lan (thu ngan A02). Nguoi quet ho: Thu Ngan A01, duoc phan cong them o A02.
 */
class QuetHoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const MA = '8930000000017';

    private const QUAY = 'ql.a01@example.com';

    private const HO = 'thungan.a01@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => self::MA]);
        $this->datGia($this->op, 120_000);
        $this->nhanVien(self::HO)->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /** @return array{0: Testable<BanHang>, 1: string} trang quay da bat ghep va ma ghep */
    private function quayBatGhep(): array
    {
        $this->actingAs($this->lamViec(self::QUAY, 'A02'));
        app(CaLamViec::class)->mo($this->nhanVien(self::QUAY), 0);
        $quay = Livewire::test(BanHang::class)->assertSee('Quét bằng điện thoại')->call('batGhep')->assertSee('Ngừng quét bằng điện thoại');
        $ma = GhepQuet::dangDung($this->khoa());
        $this->assertNotNull($ma);

        return [$quay, $ma];
    }

    /** @return Testable<Component> */
    private function dienThoai(string $ma, string $email = self::HO, string $cuaHang = 'A02'): Testable
    {
        $this->actingAs($this->lamViec($email, $cuaHang));

        return Livewire::withQueryParams(['ma' => $ma])->test(QuetHo::class);
    }

    private function khoa(): string
    {
        return 'gio_quay.'.session()->getId().'.'.$this->nhanVien(self::QUAY)->id.'.'.$this->donVi('A02');
    }

    public function test_nhan_vien_cung_cua_hang_quet_ho_thi_hang_vao_gio_quay_kem_ten(): void
    {
        [$quay, $ma] = $this->quayBatGhep();

        $this->dienThoai($ma)->assertSee('Đang quét cho quầy của')
            ->call('quet', self::MA)->assertReturned(fn (array $kq): bool => $kq['ok'] && str_contains($kq['cau'], 'Đã thêm'))
            ->call('quet', self::MA)->assertSee('2 trong giỏ');

        $this->assertSame([$this->op => 2], Cache::get($this->khoa()));

        $this->actingAs($this->lamViec(self::QUAY, 'A02'));
        $quay->call('$refresh')->assertSee('240.000 ₫')->assertSee('Thu Ngân A01')->assertSee('quét bằng điện thoại');
    }

    public function test_khac_cua_hang_khong_quyen_ma_ngung_hoac_dong_ca_deu_bi_tu_choi(): void
    {
        [$quay, $ma] = $this->quayBatGhep();

        $this->dienThoai($ma, self::HO, 'A01')->assertSee('Chuyển sang cửa hàng đó')
            ->call('quet', self::MA)->assertReturned(fn (array $kq): bool => ! $kq['ok']);

        $this->actingAs($this->lamViec('thukho.a01@example.com', 'A01'));
        Livewire::withQueryParams(['ma' => $ma])->test(QuetHo::class)->assertForbidden();

        $this->dienThoai('sai-ma')->assertSee('hết hiệu lực');

        $this->actingAs($this->lamViec(self::QUAY, 'A02'));
        $quay->call('ngungGhep')->assertSee('Quét bằng điện thoại')->assertDontSee('Ngừng quét');
        $this->dienThoai($ma)->call('quet', self::MA)->assertSee('hết hiệu lực');

        $this->assertSame([], Cache::get($this->khoa(), []));
    }

    public function test_quay_dong_ca_thi_ma_ghep_het_hieu_luc(): void
    {
        [, $ma] = $this->quayBatGhep();
        DB::table('ca_lam')->update(['dong_luc' => now()]);

        $this->dienThoai($ma)->assertSee('hết hiệu lực')->call('quet', self::MA);

        $this->assertSame([], Cache::get($this->khoa(), []));
    }

    public function test_ma_la_hoac_gio_day_thi_bao_chua_them(): void
    {
        [, $ma] = $this->quayBatGhep();
        $dt = $this->dienThoai($ma);

        $dt->call('quet', 'KHONG-CO')->assertSee('Không tìm thấy mã');

        Cache::put($this->khoa(), array_fill_keys(range(900_001, 900_000 + HangTaiQuay::TOI_DA_DONG), 1));
        $dt->call('quet', self::MA)->assertSee('tối đa');
        $this->assertArrayNotHasKey($this->op, Cache::get($this->khoa()));
    }

    public function test_thu_tien_chi_tru_phan_da_ban_giu_mon_vua_quet_ho(): void
    {
        $khoa = 'gio_quay.thu';
        Cache::put($khoa, [1 => 2, 2 => 1]);
        Cache::put($khoa.'.nguoi_quet', [2 => 'Minh']);

        // Trong luc thu tien gio [1 => 2], dien thoai them mon 3 va them mot cai mon 1.
        GioQuay::sua($khoa, fn (array $g): array => array_replace($g, [3 => 1, 1 => 3]));
        GioQuay::bot($khoa, [1 => 2, 2 => 1]);

        $this->assertSame([1 => 1, 3 => 1], Cache::get($khoa));

        GioQuay::bot($khoa, [1 => 1, 3 => 1]);
        $this->assertSame([], Cache::get($khoa));
        $this->assertSame([], GioQuay::nguoiQuet($khoa));
    }
}
