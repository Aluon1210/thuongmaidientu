<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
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
 * Dung diem tra tien tai quay (the KH-03 buoc 2). Moc mac dinh: 10.000d mot diem tich, 100d mot diem doi.
 */
class DungDiemTaiQuayTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    private int $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 100_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => 'KCT']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Quen', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $this->khach, 'so_diem' => 500, 'ly_do' => 'dieu_chinh', 'created_at' => now(), 'updated_at' => now()]);
    }

    /** @param array<string, mixed> $them */
    private function ban(array $them = []): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, $them + [
            'gio' => [$this->op => 2],
            'tong_da_xem' => 170_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 200_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'so_dien_thoai' => '0912345678',
            'so_diem' => '300',
        ]);
    }

    private function diem(): int
    {
        return (int) DB::table('lich_su_diem')->where('khach_hang_id', $this->khach)->sum('so_diem');
    }

    public function test_giam_gia_va_tru_diem_thi_doanh_thu_lai_gop_tien_ca_dung_va_huy_hoan_dung_so_da_thu(): void
    {
        $don = $this->ban(['giam_gia' => '10000', 'tong_da_xem' => 160_000]);

        $this->assertSame([10_000, 30_000, 160_000], [(int) $don->tien_giam_gia, (int) $don->tien_tru_diem, (int) $don->tong_tien]);
        // Diem tich moi tinh tren so sau tru diem: 500 - 300 + 16.
        $this->assertSame(216, $this->diem());
        $this->assertSame(160_000, (int) DB::table('thanh_toan')->sum('so_tien'));
        $don = BaoCaoBanHang::donHoanThanh([]);
        $this->assertSame(160_000, BaoCaoBanHang::doanhThuTruocThue($don));
        $giaVon = (int) DB::table('chi_tiet_don_hang')->sum(DB::raw('so_luong * gia_von'));
        $this->assertGreaterThan(0, $giaVon);

        app(HuyDonTaiQuay::class)->huy($this->thuNgan, (int) DB::table('don_hang')->max('id'), 'Bấm nhầm');

        $this->assertSame(0, (int) DB::table('thanh_toan')->sum('so_tien'));
        $this->assertSame(-160_000, (int) DB::table('thanh_toan')->min('so_tien'));
        $this->assertSame(0, BaoCaoBanHang::doanhThuTruocThue(BaoCaoBanHang::donHoanThanh([])));
    }

    public function test_tu_choi_thi_khong_ghi_don_va_khong_mat_diem(): void
    {
        foreach ([
            'so_diem' => [['so_diem' => '501'], ['so_diem' => '-1'], ['so_diem' => 'abc'], ['so_dien_thoai' => ''], ['so_dien_thoai' => '0987654321', 'ten_khach' => 'Khách Mới']],
            'gio' => [['tong_da_xem' => 200_000]],
            'tien_khach_dua' => [['khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 169_999]]]],
        ] as $o => $truongHop) {
            foreach ($truongHop as $them) {
                $this->assertTuChoi($o, $them);
            }
        }

        // Chu vua doi muc diem: so thu ngan dang thay khong con dung.
        app(BusinessSettings::class)->fill(['loyalty_point_value' => 200])->save();
        $this->assertTuChoi('gio', []);

        $this->assertSame([0, 500], [DB::table('don_hang')->where('kenh', 'tai_quay')->count(), $this->diem()]);
    }

    public function test_man_hinh_hien_diem_tinh_lai_toi_da_va_thu_dung_so(): void
    {
        $man = Livewire::test(BanHang::class)->call('quet', $this->maCuaOp())->call('quet', $this->maCuaOp())
            ->assertDontSee('Dùng điểm')
            ->set('soDienThoai', '0912 345 678')
            ->assertSee('khách có 500 điểm, đơn này dùng tối đa 500')
            ->set('soDiem', '501')
            ->assertSee('Đơn này chỉ dùng được tối đa 500 điểm.')
            ->set('soDiem', '300')
            ->assertSee('Trừ điểm 30.000 ₫')
            // Doi giam gia thi toi da tinh lai.
            ->set('giamGia', '170000')
            ->assertSee('đơn này dùng tối đa 300')
            ->set('giamGia', '')
            // Doi so dien thoai thi bo diem da go; khach la thi khong hien o diem.
            ->set('soDienThoai', '0987654321')
            ->assertSet('soDiem', '')
            ->assertDontSee('Dùng điểm')
            ->set('soDienThoai', '0912345678')
            ->set('soDiem', '300')
            ->set('tienKhachDua', '200000')
            ->call('thuTien', 170_000);

        $man->assertHasNoErrors()->assertSet('soDiem', '');
        $this->assertSame(170_000, (int) DB::table('don_hang')->where('kenh', 'tai_quay')->value('tong_tien'));
    }

    private function maCuaOp(): string
    {
        $ma = '8930000000017';
        DB::table('bien_the')->where('id', $this->op)->update(['ma_vach' => $ma]);

        return $ma;
    }

    /** @param array<string, mixed> $them */
    private function assertTuChoi(string $o, array $them): void
    {
        try {
            $this->ban($them);
            $this->fail("Phải từ chối ở ô {$o}: ".json_encode($them));
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors(), json_encode($them).$loi->getMessage());
        }
    }
}
