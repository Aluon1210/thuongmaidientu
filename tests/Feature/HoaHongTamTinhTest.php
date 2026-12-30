<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Pages\DoanhSoCuaToi;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * BC-10: hoa hong tam tinh thang nay tren trang "Doanh so cua toi". Du lieu dong hoa_hong dung tay,
 * cach tinh da kiem o TinhHoaHongTest.
 */
class HoaHongTamTinhTest extends TestCase
{
    use RefreshDatabase;

    private User $toi;

    private User $khac;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        // 01/12/2026 00:30 gio Viet Nam: ranh gioi thang khac voi ranh gioi theo UTC.
        $this->travelTo('2026-12-23 05:00:00');
        $this->toi = User::query()->where('email', 'thungan.a01@example.com')->firstOrFail();
        $this->khac = User::query()->where('email', 'ql.a01@example.com')->firstOrFail();
        $this->actingAs($this->toi->workAt(OrgUnit::query()->where('code', 'A01')->firstOrFail()));
    }

    private function dong(User $nguoi, int $soTien, string $luc, string $loai = 'ban', string $maDonVi = 'A01'): void
    {
        $donVi = OrgUnit::query()->where('code', $maDonVi)->value('id');
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $donVi, 'nguoi_ban_id' => $nguoi->id,
            'tien_hang' => 0, 'tong_tien' => 0, 'hoan_thanh_luc' => $luc,
        ]);
        $chiTiet = DB::table('chi_tiet_don_hang')->insertGetId([
            'don_hang_id' => $don, 'bien_the_id' => DB::table('bien_the')->value('id'),
            'ten_hang' => 'Ốp', 'so_luong' => 1, 'don_gia' => 0, 'gia_von' => 0, 'thue_suat' => 'KCT',
        ]);
        DB::table('hoa_hong')->insert([
            'don_hang_id' => $don, 'chi_tiet_don_hang_id' => $chiTiet, 'loai' => $loai, 'nguoi_ban_id' => $nguoi->id,
            'don_vi_id' => $donVi, 'kieu' => 'so_tien', 'muc' => 0, 'so_luong' => 1, 'co_so' => 0,
            'so_tien' => $soTien, 'ghi_nhan_luc' => $luc,
        ]);
    }

    public function test_cong_dong_cua_minh_trong_thang_gom_dong_am_va_moi_cua_hang(): void
    {
        $this->dong($this->toi, 100_000, '2026-12-10 03:00:00');
        $this->dong($this->toi, 50_000, '2026-11-30 17:30:00', maDonVi: 'A02'); // 01/12 gio VN
        $this->dong($this->toi, -30_000, '2026-12-11 03:00:00', 'tra_hang');
        $this->dong($this->toi, -20_000, '2026-12-12 03:00:00', 'huy_don');
        $this->dong($this->toi, 777_000, '2026-11-30 16:30:00'); // con thang 11 gio VN
        $this->dong($this->toi, 888_000, '2026-12-31 17:00:00'); // thang 1 gio VN
        $this->dong($this->khac, 999_000, '2026-12-10 03:00:00');

        Livewire::test(DoanhSoCuaToi::class)->assertOk()
            ->assertSeeHtml('Hoa hồng tạm tính tháng này: <b>100.000 ₫</b>')
            ->assertSee('Có thể giảm khi khách trả hàng')
            ->assertDontSee('999.000 ₫');
    }

    public function test_khong_co_dong_nao_thi_hien_0_va_tham_so_tren_duong_dan_khong_doi_nguoi(): void
    {
        $this->dong($this->khac, 999_000, '2026-12-10 03:00:00');

        $this->get(DoanhSoCuaToi::getUrl().'?user='.$this->khac->id.'&nguoi_ban_id='.$this->khac->id)->assertOk()
            ->assertSee('Hoa hồng tạm tính tháng này: <b>0 ₫</b>', false)
            ->assertDontSee('999.000 ₫');
    }
}
