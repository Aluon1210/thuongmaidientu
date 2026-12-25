<?php

namespace Tests\Feature;

use App\Actions\ChonSanPham;
use App\Actions\NhapTonDauKy;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Support\DoiSoatKho;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class ChonSanPhamTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    /** @var list<int> */
    private array $hang;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        // Cua hang A01 trong tron: chua chon hang, chua co so kho.
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A01'))->delete();
        DB::table('bien_dong_kho')->where('don_vi_id', $this->donVi('A01'))->delete();
        $this->hang = ChonSanPham::chonDuoc()->orderBy('id')->limit(2)->pluck('id')->all();
    }

    private function chon(User $nguoi, string $ma, array $bienThe): int
    {
        return app(ChonSanPham::class)->handle($nguoi, $this->donVi($ma), $bienThe);
    }

    public function test_chon_tao_dong_ton_0_chon_lai_khong_doi_gi(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->actingAs($quanLy);
        $soSanPham = SanPham::query()->count();
        $soSo = DB::table('bien_dong_kho')->count();

        $this->assertSame(2, $this->chon($quanLy, 'A01', [...$this->hang, $this->hang[0]]));
        $this->assertSame([0, 0], DB::table('ton_kho')->where('don_vi_id', $this->donVi('A01'))->pluck('so_luong')->map(fn ($n) => (int) $n)->all());
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->hang[0]])->update(['so_luong' => 5, 'gia_von_binh_quan' => 70]);

        $this->assertSame(0, $this->chon($quanLy, 'A01', $this->hang));
        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->hang[0], 'so_luong' => 5, 'gia_von_binh_quan' => 70]);
        $this->assertSame($soSo, DB::table('bien_dong_kho')->count());
        $this->assertSame($soSanPham, SanPham::query()->count());
        $this->assertFalse($quanLy->can('create', SanPham::class));
    }

    public function test_quan_ly_dat_muc_nhieu_dong_khong_doi_so_luong_va_gia_von(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->chon($quanLy, 'A01', $this->hang);
        [$mot, $hai] = $this->hang;
        $dong = fn (int $bienThe): array => ['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $bienThe];
        DB::table('ton_kho')->where($dong($mot))->update(['so_luong' => 5, 'gia_von_binh_quan' => 70]);

        // O nhap tren man hinh gui chuoi.
        $this->assertSame(2, $this->datMuc($quanLy, 'A01', [$mot => '8', $hai => 2]));
        $this->assertDatabaseHas('ton_kho', $dong($mot) + ['so_luong' => 5, 'gia_von_binh_quan' => 70, 'ton_toi_thieu' => 8]);
        $this->assertDatabaseHas('ton_kho', $dong($hai) + ['so_luong' => 0, 'ton_toi_thieu' => 2]);
        $this->assertSame(0, $this->datMuc($quanLy, 'A01', [$mot => 8]));
        $this->assertSame(1, $this->datMuc($quanLy, 'A01', [$mot => 0]));
    }

    public function test_dat_muc_sai_hoac_ngoai_quyen_thi_khong_dong_nao_doi(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A01');
        $this->chon($quanLy, 'A01', [$this->hang[0]]);
        [$daChon, $chuaChon] = $this->hang;

        foreach ([[$daChon => 3, $chuaChon => 3], [$daChon => -1], [$daChon => '2.5'], [$daChon => ''], [$daChon => 1_000_001], []] as $muc) {
            try {
                $this->datMuc($quanLy, 'A01', $muc);
                $this->fail('Phải bị từ chối: '.json_encode($muc));
            } catch (ValidationException $loi) {
                $this->assertArrayHasKey('muc', $loi->errors());
            }
        }

        foreach ([['thukho.a01@example.com', 'A01', 'A01'], ['ql.a01@example.com', 'A01', 'B01']] as [$email, $lamO, $cho]) {
            try {
                $this->datMuc($this->lamViec($email, $lamO), $cho, [$daChon => 3]);
                $this->fail("{$email} không được đặt mức cho {$cho}.");
            } catch (AuthorizationException) {
            }
        }

        $this->assertSame(0, (int) DB::table('ton_kho')->where('don_vi_id', $this->donVi('A01'))->sum('ton_toi_thieu'));

        $this->expectException(ValidationException::class);
        $this->datMuc($this->lamViec('chu@example.com', 'DN'), 'A-MB', [$daChon => 3]);
    }

    /** @param  array<int, mixed>  $muc */
    private function datMuc(User $nguoi, string $ma, array $muc): int
    {
        return app(ChonSanPham::class)->datMucToiThieu($nguoi, $this->donVi($ma), $muc);
    }

    public function test_dong_ton_0_khong_bi_doi_soat_bao_lech(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $truoc = DoiSoatKho::lech($chu)->count();

        $this->chon($chu, 'A01', $this->hang);

        $this->assertSame($truoc, DoiSoatKho::lech($chu)->count());
    }

    public function test_hop_nhap_ton_o_trang_san_pham_van_hien_hang_da_chon(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);
        $this->chon($chu, 'A01', $this->hang);
        $sanPham = (int) DB::table('bien_the')->where('id', $this->hang[0])->value('san_pham_id');

        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham])
            ->mountAction('nhapTonDauKy')
            ->setActionData(['don_vi_id' => $this->donVi('A01')]);

        $this->assertContains($this->hang[0], array_column($trang->instance()->mountedActions[0]['data']['dong'], 'bien_the_id'));
    }

    public function test_sai_quyen_sai_pham_vi_sai_du_lieu_thi_khong_tao_dong_nao(): void
    {
        $dem = DB::table('ton_kho')->count();
        $ngung = $this->hang[1];
        DB::table('bien_the')->where('id', $ngung)->update(['dang_hoat_dong' => false]);
        $truongHop = [
            ['thukho.a01@example.com', 'A01', 'A01', [$this->hang[0]], AuthorizationException::class],
            ['ql.a01@example.com', 'A01', 'B01', [$this->hang[0]], AuthorizationException::class],
            ['chu@example.com', 'DN', 'A', [$this->hang[0]], ValidationException::class],
            ['chu@example.com', 'DN', 'A01', [], ValidationException::class],
            ['chu@example.com', 'DN', 'A01', [999999], ValidationException::class],
            ['chu@example.com', 'DN', 'A01', [$this->hang[0], $ngung], ValidationException::class],
        ];

        foreach ($truongHop as $i => [$email, $dangLam, $ma, $bienThe, $loi]) {
            try {
                $this->chon($this->lamViec($email, $dangLam), $ma, $bienThe);
                $this->fail("Truong hop $i phai bi tu choi.");
            } catch (AuthorizationException|ValidationException $e) {
                $this->assertInstanceOf($loi, $e, "Truong hop $i");
            }
        }
        $this->assertSame($dem, DB::table('ton_kho')->count());
    }

    public function test_chon_truoc_roi_van_nhap_duoc_ton_dau_ky_mot_lan(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $a01 = OrgUnit::query()->where('code', 'A01')->firstOrFail();
        $dong = [$this->hang[0] => ['so_luong' => 4, 'gia_von' => 100]];
        $this->chon($chu, 'A01', $this->hang);

        app(NhapTonDauKy::class)->handle($a01, $dong, $chu);

        $this->assertSame(0, DoiSoatKho::lech($chu)->where('don_vi_id', $a01->id)->count());
        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $a01->id, 'bien_the_id' => $this->hang[0], 'so_luong' => 4, 'gia_von_binh_quan' => 100]);
        $this->expectException(ValidationException::class);
        app(NhapTonDauKy::class)->handle($a01, $dong, $chu);
    }
}
