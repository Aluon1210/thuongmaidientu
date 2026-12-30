<?php

namespace Tests\Feature;

use App\Actions\GhiKho;
use App\Models\BienThe;
use App\Models\GiaBanTheoNuoc;
use App\Models\SanPham;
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
 * Loc trong truy van va bo nho dem cua trang khach (the WEB-11).
 */
class DanhMucDemTest extends TestCase
{
    use RefreshDatabase;

    private const IPHONE = 'iphone-17-256gb';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_so_dem_cua_tung_lua_chon_khop_voi_ket_qua_khi_chon_no(): void
    {
        DB::table('danh_gia')->insert(['san_pham_id' => $this->id(self::IPHONE), 'ho_ten' => 'A', 'so_sao' => 5, 'trang_thai' => 'da_duyet']);
        $trang = Livewire::test('pages::cua-hang')->call('chonNhom', 'dien-thoai');
        $dem = $trang->instance()->trang['dem'];
        $loai = [];

        foreach ($trang->instance()->trang['nhomLoc'] as $nl) {
            foreach (array_keys($nl['lua_chon']) as $giaTri) {
                $moi = Livewire::test('pages::cua-hang')->call('chonNhom', 'dien-thoai')->set($nl['bien'], [(string) $giaTri])->instance()->trang;
                $this->assertSame($dem[$nl['khoa']][$giaTri] ?? 0, $moi['tong'], $nl['khoa'].' = '.$giaTri);
                $loai[$nl['bien']] = true;
            }
        }

        $this->assertSame(['kho', 'con', 'gia', 'tt', 'bh', 'sao'], array_keys($loai));
    }

    public function test_cac_cach_sap_xep(): void
    {
        $gia = fn (string $sap): array => array_column(Livewire::test('pages::cua-hang')->set('sap', $sap)->instance()->trang['sanPham'], 'gia');
        $tang = $gia('gia-tang');
        $giam = $gia('gia-giam');
        $km = array_map(fn (array $sp) => $sp['gan']['km'] ?? INF, Livewire::test('pages::cua-hang')->instance()->trang['sanPham']);

        $this->assertSame($this->xep($tang), $tang);
        $this->assertSame(array_reverse($this->xep($giam)), $giam);
        $this->assertSame($this->xep($km), $km);
    }

    public function test_doi_gia_thi_hien_ngay_ke_ca_khi_loc_va_sap_theo_gia(): void
    {
        $trang = fn (): array => Livewire::test('pages::cua-hang')->set('sap', 'gia-tang')->set('den', '1000')->instance()->trang;
        $this->assertSame(0, $trang()['tong']);

        GiaBanTheoNuoc::query()->whereIn('bien_the_id', BienThe::query()->where('san_pham_id', $this->id(self::IPHONE))->pluck('id'))->get()->each->update(['gia_ban' => 1000]);

        $this->assertSame([self::IPHONE, 1000], [$trang()['sanPham'][0]['ma'], $trang()['sanPham'][0]['gia']]);
    }

    public function test_the_san_pham_luon_doc_truc_tiep_du_so_dem_con_dem(): void
    {
        $gia = fn (): array => Livewire::test('pages::cua-hang')->set('q', 'iphone 17 256gb')->instance()->trang['sanPham'][0];
        $this->assertNotNull($gia()['gan']);

        // Ghi thang, khong co gi bao cho bo nho dem.
        DB::table('gia_ban_theo_nuoc')->update(['gia_ban' => 777]);
        DB::table('ton_kho')->update(['so_luong' => 0]);

        $this->assertSame([777, null], [$gia()['gia'], $gia()['gan']]);
    }

    public function test_kho_xuat_het_thi_bo_loc_con_hang_doi_theo(): void
    {
        $con = fn (): int => Livewire::test('pages::cua-hang')->set('kho', ['giao'])->instance()->trang['tong'];
        $truoc = $con();
        $bienThe = DB::table('bien_the')->where('san_pham_id', $this->id(self::IPHONE))->pluck('id');
        $nguoi = User::query()->where('email', 'chu@example.com')->firstOrFail();

        DB::transaction(function () use ($bienThe, $nguoi): void {
            foreach (DB::table('ton_kho')->whereIn('bien_the_id', $bienThe)->where('so_luong', '>', 0)->get() as $dong) {
                app(GhiKho::class)->ghi($dong->don_vi_id, [$dong->bien_the_id => ['so_luong' => -$dong->so_luong]], 'kiem_thu', 1, $nguoi);
            }
        });

        $this->assertSame($truoc - 1, $con());
    }

    public function test_tat_cua_hang_thi_so_dem_doi_theo(): void
    {
        $con = fn (): int => Livewire::test('pages::cua-hang')->set('kho', ['giao'])->instance()->trang['tong'];
        $this->assertGreaterThan(0, $con());

        OrgUnit::query()->where('type', 'store')->get()->each->update(['is_active' => false]);

        $this->assertSame(0, $con());
    }

    public function test_hen_gio_dang_thi_hien_dung_gio_du_dang_dem(): void
    {
        $tong = fn (): int => Livewire::test('pages::cua-hang')->instance()->trang['tong'];
        $truoc = $tong();
        SanPham::query()->findOrFail($this->id(self::IPHONE))->update(['dang_luc' => now()->addMinutes(3)]);
        $this->assertSame($truoc - 1, $tong());

        // Chua het 10 phut song cua dem.
        $this->travel(4)->minutes();

        $this->assertSame($truoc, $tong());
    }

    public function test_tu_tai_toi_bon_muoi_tam_san_pham_roi_cho_bam_nut(): void
    {
        $trang = Livewire::test('pages::cua-hang')->assertSeeHtml('x-intersect.once');

        $trang->call('xemThem')->call('xemThem')->assertSeeHtml('x-intersect.once')
            ->call('xemThem')->assertDontSeeHtml('x-intersect.once')->assertSee('Xem thêm');
        $this->assertCount(48, $trang->instance()->trang['sanPham']);
    }

    /**
     * @param  list<int|float>  $so
     * @return list<int|float>
     */
    private function xep(array $so): array
    {
        sort($so);

        return $so;
    }

    private function id(string $duongDan): int
    {
        return (int) DB::table('san_pham')->where('duong_dan', $duongDan)->value('id');
    }
}
