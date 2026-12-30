<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BanTaiQuay\Support\CongViecCuaToi;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Tra mot don tai quay bang nhieu cach (the QUAY-09).
 */
class TraNhieuCachTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const MA = '8930000000017';

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => self::MA]);
        $this->datGia($this->op, 500_000);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
    }

    /** @param list<array{string, mixed}> $khoan */
    private function ban(array $khoan, array $them = []): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, $them + [
            'gio' => [$this->op => 1],
            'tong_da_xem' => 500_000,
            'khoan_tra' => array_map(fn (array $k): array => ['hinh_thuc' => $k[0], 'so_tien' => $k[1]], $khoan),
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    /** @return list<array{string, int}> */
    private function dong(int $don): array
    {
        return DB::table('thanh_toan')->where('don_hang_id', $don)->orderBy('id')->get()
            ->map(fn ($k): array => [$k->hinh_thuc, (int) $k->so_tien])->all();
    }

    private function trongKet(): int
    {
        return CongViecCuaToi::cua($this->thuNgan)['ca']['da_thu'];
    }

    public function test_tien_mat_va_the_thi_ket_chi_tang_phan_tien_mat_va_huy_hoan_dung_hinh_thuc(): void
    {
        $don = $this->ban([['tien_mat', 200_000], ['the_ngan_hang', 300_000]]);

        $this->assertSame([['tien_mat', 200_000], ['the_ngan_hang', 300_000]], $this->dong($don->id));
        $this->assertSame(200_000, $this->trongKet());
        Livewire::test(DonTrongCa::class)->assertSee('Tiền mặt 200.000 ₫ · Thẻ 300.000 ₫');

        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Bấm nhầm');

        $this->assertSame([['tien_mat', 200_000], ['the_ngan_hang', 300_000], ['tien_mat', -200_000], ['the_ngan_hang', -300_000]], $this->dong($don->id));
        $this->assertSame(0, $this->trongKet());
    }

    public function test_tien_mat_du_thi_chi_ghi_phan_phai_tra(): void
    {
        $this->assertSame([['tien_mat', 100_000], ['vi_dien_tu', 400_000]], $this->dong($this->ban([['tien_mat', '200.000'], ['vi_dien_tu', 400_000]])->id));
        app(DoiChieuTienVe::class)->nhan(500_000, 'TQAAAAAAAA', 'FT0001');
        $this->assertSame([['chuyen_khoan', 500_000]], $this->dong($this->ban([['tien_mat', ''], ['chuyen_khoan', 500_000]], ['ma_ck' => 'TQAAAAAAAA'])->id));
        $this->assertSame(100_000, $this->trongKet());
    }

    public function test_lech_mot_dong_hoac_khoan_sai_thi_tu_choi_va_khong_ghi_gi(): void
    {
        foreach ([
            'tien_khach_dua' => [
                [['tien_mat', 199_999], ['the_ngan_hang', 300_000]],
                [['the_ngan_hang', 499_999]],
                [['tien_mat', 1], ['the_ngan_hang', 500_000]],
                [['tien_mat', 'abc']],
                [],
            ],
            'khoan_tra' => [
                [['the_ngan_hang', 500_001]],
                [['tien_mat', 500_000], ['the_ngan_hang', 0]],
                [['tien_mat', 200_000], ['the_ngan_hang', -1]],
                [['thu_ho', 500_000]],
            ],
        ] as $o => $truongHop) {
            foreach ($truongHop as $khoan) {
                try {
                    $this->ban($khoan);
                    $this->fail('Phải từ chối: '.json_encode($khoan));
                } catch (ValidationException $loi) {
                    $this->assertArrayHasKey($o, $loi->errors(), json_encode($khoan).$loi->getMessage());
                }
            }
        }

        $this->assertSame(0, DB::table('don_hang')->where('kenh', 'tai_quay')->count() + DB::table('thanh_toan')->count());
    }

    public function test_don_khong_dong_van_nam_trong_ca_va_huy_duoc(): void
    {
        // Don 0 dong can giam 100%: nang muc duyet de khong phai qua buoc duyet.
        app(BusinessSettings::class)->fill(['discount_approval_percent' => 100, 'giam_gia_can_duyet' => 1_000_000_000])->save();

        $don = $this->ban([['tien_mat', '']], ['giam_gia' => '100', 'kieu_giam' => 'phan_tram', 'tong_da_xem' => 0, 'ly_do_giam_gia' => 'Tặng']);

        $this->assertSame([['tien_mat', 0]], $this->dong($don->id));
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Bấm nhầm');
        $this->assertSame('da_huy', $don->refresh()->trang_thai);
        $this->assertSame(0, $this->trongKet());
    }

    public function test_man_hinh_them_bo_dong_va_thu_hai_khoan(): void
    {
        $man = Livewire::test(BanHang::class)->call('quet', self::MA)
            ->assertSee('Còn thiếu')
            ->call('themKhoan')->call('themKhoan')->call('themKhoan')->call('themKhoan')
            ->assertCount('khoanKhac', 3)
            ->call('boKhoan', 2)->call('boKhoan', 1)
            ->assertCount('khoanKhac', 1)
            ->set('khoanKhac.0.hinh_thuc', 'the_ngan_hang')
            ->set('khoanKhac.0.so_tien', '300.000')
            ->set('tienKhachDua', '100000')
            ->call('thuTien', 500_000)
            ->assertHasErrors('tien_khach_dua')
            ->assertSee('Còn thiếu 100.000 ₫.')
            ->set('tienKhachDua', '250000')
            ->call('thuTien', 500_000);

        $man->assertHasNoErrors()->assertCount('khoanKhac', 0)->assertSee('Thẻ, ví, chuyển khoản 300.000 ₫')->assertSee('Tiền thối 50.000 ₫')->assertSee('In hóa đơn');
        $this->assertSame([['tien_mat', 200_000], ['the_ngan_hang', 300_000]], $this->dong((int) DB::table('don_hang')->max('id')));
    }
}
