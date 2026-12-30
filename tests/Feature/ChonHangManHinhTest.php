<?php

namespace Tests\Feature;

use App\Filament\Pages\ChonHang;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Trang chon hang cho cua hang: pham vi, quyen, bam hai lan.
 */
class ChonHangManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        DB::table('ton_kho')->delete();
    }

    public function test_quan_ly_dua_hang_vao_cua_hang_minh(): void
    {
        $this->vao('ql.a01@example.com', 'A01');
        [$mot, $hai] = BienThe::query()->orderBy('ma_hang')->limit(2)->get()->all();
        $soDong = DB::table('bien_dong_kho')->count();

        $trang = Livewire::test(ChonHang::class)->assertSet('donVi', $this->donVi('A01'))
            ->assertCanSeeTableRecords([$mot, $hai]);
        $this->chon($trang, [$mot->id, $hai->id])->assertNotified('Đã đưa 2 mặt hàng vào cửa hàng.')
            ->assertTableColumnStateSet('tinh_trang', 'Đã chọn', $mot);

        // Bam lan hai: khong them dong, so luong giu nguyen.
        DB::table('ton_kho')->where('bien_the_id', $mot->id)->update(['so_luong' => 5]);
        $this->chon(Livewire::test(ChonHang::class), [$mot->id, $hai->id]);

        $this->assertSame(
            [[$this->donVi('A01'), $mot->id, 5], [$this->donVi('A01'), $hai->id, 0]],
            DB::table('ton_kho')->orderBy('bien_the_id')->get()->map(fn (object $d): array => [(int) $d->don_vi_id, (int) $d->bien_the_id, (int) $d->so_luong])->all(),
        );
        $this->assertDatabaseCount('bien_dong_kho', $soDong);
    }

    public function test_ngoai_pham_vi_va_khong_co_quyen_thi_khong_ghi(): void
    {
        $bienThe = (int) DB::table('bien_the')->orderBy('ma_hang')->value('id');

        $this->vao('ql.a01@example.com', 'A01');
        $trang = Livewire::test(ChonHang::class)->set('donVi', $this->donVi('B01'))->assertCountTableRecords(0);
        $this->chon($trang, [$bienThe]);
        $this->assertDatabaseCount('ton_kho', 0);

        $this->vao('thukho.a01@example.com', 'A01');
        $this->assertFalse(ChonHang::canAccess());
        $this->get(ChonHang::getUrl())->assertForbidden();
    }

    public function test_nhieu_cua_hang_thi_phai_chon_truoc(): void
    {
        $this->vao('chu@example.com', 'DN');
        $this->get(ChonHang::getUrl())->assertOk()->assertSee('Chọn cửa hàng để xem danh mục');

        Livewire::test(ChonHang::class)->assertSet('donVi', null)->assertCountTableRecords(0)
            ->set('donVi', $this->donVi('B01'))->assertCanSeeTableRecords([BienThe::query()->orderBy('ma_hang')->firstOrFail()]);
    }

    public function test_o_tim_theo_ten_ma_hang_ma_vach_va_chi_hang_chua_ban(): void
    {
        $this->vao('ql.a01@example.com', 'A01');
        [$mot, $hai] = BienThe::query()->with('sanPham')->orderBy('ma_hang')->limit(2)->get()->all();
        SanPham::query()->update(['trang_thai' => 'da_dang', 'dang_luc' => now()->subMinute()]);
        $mot->update(['ma_vach' => '8930000000017']);
        $trang = Livewire::test(ChonHang::class)->assertSee('Thêm nhanh một mặt hàng');
        $tim = fn (string $tu): array => array_keys($trang->instance()->timHang($tu));

        $this->assertContains($mot->id, $tim($mot->sanPham->ten));
        $this->assertContains($mot->id, $tim($mot->ma_hang));
        $this->assertSame([$mot->id], $tim('8930000000017'));
        $this->assertSame([], $tim('%'));

        // Chon la them ngay, o trong lai; chon lai khong them dong.
        $trang->set('themNhanh', $mot->id)->assertSet('themNhanh', null)->assertNotified('Đã đưa 1 mặt hàng vào cửa hàng.')
            ->set('themNhanh', $mot->id)->assertNotified('Các mặt hàng này đã có ở cửa hàng.');
        $this->assertDatabaseCount('ton_kho', 1);
        $this->assertNotContains($mot->id, $tim($mot->ma_hang));

        // Ngung ban, da an, ban nhap, hen gio: khong hien.
        $this->assertContains($hai->id, $tim($hai->ma_hang));
        foreach ([['dang_hoat_dong' => false], ['trang_thai' => 'ban_nhap'], ['dang_luc' => now()->addDay()]] as $doi) {
            $cu = $hai->sanPham->only(array_keys($doi));
            $hai->sanPham->update($doi);
            $this->assertNotContains($hai->id, $tim($hai->ma_hang));
            $hai->sanPham->update($cu);
        }
        $hai->update(['dang_hoat_dong' => false]);
        $this->assertNotContains($hai->id, $tim($hai->ma_hang));
    }

    public function test_o_tim_toi_da_20_dong(): void
    {
        $this->vao('ql.a01@example.com', 'A01');
        SanPham::query()->update(['trang_thai' => 'da_dang', 'dang_luc' => now()->subMinute()]);
        $sanPham = SanPham::query()->firstOrFail();
        foreach (range(1, 25) as $so) {
            $this->datGia($sanPham->bienThe()->create(['ma_hang' => 'TIM-'.$so])->id, 1000);
        }

        $this->assertCount(20, Livewire::test(ChonHang::class)->instance()->timHang('TIM-'));
    }

    public function test_o_tim_ngoai_pham_vi_va_mat_quyen(): void
    {
        SanPham::query()->update(['trang_thai' => 'da_dang', 'dang_luc' => now()->subMinute()]);
        $bienThe = BienThe::query()->orderBy('ma_hang')->firstOrFail();
        $nguoi = $this->vao('ql.a01@example.com', 'A01');

        $trang = Livewire::test(ChonHang::class)->set('donVi', $this->donVi('B01'))->assertDontSee('Thêm nhanh một mặt hàng');
        $this->assertSame([], $trang->instance()->timHang($bienThe->ma_hang));
        $trang->set('themNhanh', $bienThe->id);
        $this->assertDatabaseCount('ton_kho', 0);

        // Mat quyen khi trang dang mo: may chu chan ca lan goi sau.
        $trang = Livewire::test(ChonHang::class);
        $nguoi->roles()->detach();
        $nguoi->unsetRelation('roles')->unsetRelation('permissions');
        $trang->set('themNhanh', $bienThe->id)->assertForbidden();
        $this->assertDatabaseCount('ton_kho', 0);
    }

    public function test_khong_sinh_quyen_trang(): void
    {
        $trang = FilamentShield::getPages() ?? [];
        $this->assertArrayHasKey(XepHangCuaHang::class, $trang);
        $this->assertArrayNotHasKey(ChonHang::class, $trang);
    }

    /** @param  list<int>  $bienThe */
    private function chon(Testable $trang, array $bienThe): Testable
    {
        return $trang->selectTableRecords($bienThe)->callAction(TestAction::make('chon')->table()->bulk());
    }

    private function vao(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
