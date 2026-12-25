<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Thu tien mat tai quay (the QUAY-03).
 */
class BanTaiQuayTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 100_000]);
        DB::table('bien_the')->where('id', $this->may)->update(['gia_ban' => 1_000_000]);
        DB::table('san_pham')->whereIn('id', DB::table('bien_the')->where('id', $this->may)->select('san_pham_id'))->update(['so_thang_bao_hanh' => 12]);
        DB::table('san_pham')->whereIn('id', DB::table('bien_the')->where('id', $this->op)->select('san_pham_id'))->update(['so_thang_bao_hanh' => 0]);
        $this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
    }

    /** @param array<string, mixed> $them */
    private function ban(array $them = []): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, $them + [
            'gio' => [$this->op => 2, $this->may => 1],
            'tong_da_xem' => 1_200_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 1_500_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'so_dien_thoai' => '+84 912 345 678',
            'ten_khach' => 'Khách Thử',
            'seri' => [$this->may => [' SN-9 ']],
        ]);
    }

    public function test_ban_hang_ghi_don_tru_ton_tien_vao_ca_va_bao_hanh(): void
    {
        $ca = app(CaLamViec::class)->mo($this->thuNgan, 0);
        $truoc = [$this->ton('A02', $this->op), $this->ton('A02', $this->may)];
        $soKho = fn (int $bienThe): int => (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $bienThe])->sum('so_luong');
        $soDau = [$soKho($this->op), $soKho($this->may)];

        $don = $this->ban();

        $this->assertSame(['tai_quay', 'hoan_thanh', 1_200_000], [$don->kenh, $don->trang_thai, $don->tong_tien]);
        $dong = DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->orderBy('id')->get();
        $this->assertCount(2, $dong);
        $this->assertSame([null, 'SN-9'], $dong->pluck('so_seri')->all());
        $this->assertNotNull($dong[1]->bao_hanh_den);
        $this->assertGreaterThan(0, (int) $dong[0]->gia_von);
        $this->assertSame([$truoc[0] - 2, $truoc[1] - 1], [$this->ton('A02', $this->op), $this->ton('A02', $this->may)]);
        $this->assertSame([$soDau[0] - 2, $soDau[1] - 1], [$soKho($this->op), $soKho($this->may)]);
        $thu = DB::table('thanh_toan')->where('don_hang_id', $don->id)->sole();
        $this->assertSame([$ca->id, 'tien_mat', 'da_thanh_toan', 1_200_000], [(int) $thu->ca_lam_id, $thu->hinh_thuc, $thu->trang_thai, (int) $thu->so_tien]);
        $this->assertSame('0912345678', DB::table('khach_hang')->where('id', $don->khach_hang_id)->value('so_dien_thoai'));
    }

    public function test_tu_choi_thi_khong_ghi_gi(): void
    {
        $this->assertTuChoi('ca', fn () => $this->ban());
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $ton = $this->ton('A02', $this->op);

        $this->assertTuChoi('gio', fn () => $this->ban(['gio' => []]));
        $this->assertTuChoi('gio', fn () => $this->ban(['gio' => [$this->op => 999], 'tong_da_xem' => 99_900_000]));
        $this->assertTuChoi('gio', fn () => $this->ban(['tong_da_xem' => 1_000_000]));
        $this->assertTuChoi('tien_khach_dua', fn () => $this->ban(['khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 1_199_999]]]));
        $this->assertTuChoi('nguoi_ban_id', fn () => $this->ban(['nguoi_ban_id' => $this->nhanVien('ql.chuoib@example.com')->id]));
        $this->assertTuChoi("seri.{$this->may}.0", fn () => $this->ban(['seri' => []]));
        $this->assertTuChoi('so_dien_thoai', fn () => $this->ban(['so_dien_thoai' => '']));
        $this->assertTuChoi('ten_khach', fn () => $this->ban(['ten_khach' => '']));

        $this->assertSame([0, $ton], [DB::table('don_hang')->where('kenh', 'tai_quay')->count(), $this->ton('A02', $this->op)]);
    }

    public function test_quyen_ban_tai_quay_tach_khoi_quyen_don_truc_tuyen(): void
    {
        $vaiTro = Role::findByName('Thu ngân', 'web');
        $vaiTro->revokePermissionTo('XuLy:DonHang');
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->assertSame($this->thuNgan->id, $this->ban()->nguoi_ban_id);

        $vaiTro->givePermissionTo('XuLy:DonHang')->revokePermissionTo(CaLamViec::QUYEN);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        Livewire::test(BanHang::class)->assertForbidden();
        // Mo thang duong dan bang thu ngan chi co mot cua hang.
        $this->actingAs($this->nhanVien('thungan.a01@example.com'))->get('/admin/ban-hang')->assertForbidden();
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        $this->expectException(AuthorizationException::class);
        $this->ban();
    }

    public function test_nguoi_tu_van_khong_co_quyen_thu_tien_van_la_nguoi_ban_duoc(): void
    {
        $tuVan = User::factory()->create();
        $tuVan->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thủ kho', 'web')->id]);
        app(CaLamViec::class)->mo($this->thuNgan, 0);

        $this->assertSame($tuVan->id, $this->ban(['nguoi_ban_id' => $tuVan->id])->nguoi_ban_id);

        $this->actingAs($this->thuNgan = $tuVan->workAt(OrgUnit::query()->where('code', 'A02')->sole()));
        $this->expectException(AuthorizationException::class);
        $this->ban();
    }

    public function test_giam_gia_dung_nguong_va_vuot_nguong(): void
    {
        // Gio mau 1.200.000d, nguong 10% = 120.000d.
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A02'))->update(['so_luong' => 100]);
        $ca = app(CaLamViec::class)->mo($this->thuNgan, 0);
        $tuVan = $this->nhanVien('thungan.a01@example.com');
        $tuVan->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thủ kho', 'web')->id]);
        $chuong = fn (): int => DB::table('notifications')->count();

        $don = $this->ban(['giam_gia' => '10', 'kieu_giam' => 'phan_tram', 'tong_da_xem' => 1_080_000]);
        $this->assertSame([120_000, 1_080_000, null], [(int) $don->tien_giam_gia, (int) $don->tong_tien, $don->getAttribute('ly_do_giam_gia')]);
        $this->assertSame(1_080_000, (int) DB::table('thanh_toan')->where(['don_hang_id' => $don->id, 'ca_lam_id' => $ca->id])->value('so_tien'));
        $this->assertSame(0, $chuong());

        $hon = ['giam_gia' => '120.001', 'tong_da_xem' => 1_079_999, 'nguoi_ban_id' => $tuVan->id];
        $this->assertTuChoi('ly_do_giam_gia', fn () => $this->ban($hon));
        $this->ban($hon + ['ly_do_giam_gia' => 'Khách quen']);
        $nhan = DB::table('notifications')->pluck('notifiable_id');
        $this->assertSame($nhan->unique()->count(), $chuong());
        $this->assertContains($this->nhanVien('ql.chuoia@example.com')->id, $nhan->all());
        $this->assertNotContains($tuVan->id, $nhan->all());
        $lienKet = json_decode((string) DB::table('notifications')->value('data'), true)['actions'][0]['url'];
        $this->actingAs($this->nhanVien('ql.chuoia@example.com'))->get($lienKet)->assertOk()->assertSee('Tra cứu');
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));

        $het = $this->ban(['giam_gia' => '100', 'kieu_giam' => 'phan_tram', 'tong_da_xem' => 0, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 0]], 'ly_do_giam_gia' => 'Tặng']);
        $this->assertSame(0, (int) $het->tong_tien);

        foreach (['-1', '1200001', '7,5x'] as $sai) {
            $this->assertTuChoi('giam_gia', fn () => $this->ban(['giam_gia' => $sai]));
        }
        $this->assertTuChoi('giam_gia', fn () => $this->ban(['giam_gia' => '7,5', 'kieu_giam' => 'phan_tram']));
        $this->assertSame(3, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
    }

    public function test_gui_chuong_loi_thi_don_van_luu(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('hong'));

        $this->ban(['giam_gia' => '600000', 'tong_da_xem' => 600_000, 'ly_do_giam_gia' => 'Hàng trưng bày']);

        $this->assertSame(1, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
    }

    public function test_lai_gop_chia_giam_gia_tren_don_tai_quay(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        DB::table('san_pham')->update(['thue_suat' => 'KCT']);
        $this->ban(['giam_gia' => '120000', 'tong_da_xem' => 1_080_000]);

        $this->assertSame(1_080_000, BaoCaoBanHang::doanhThuTruocThue(BaoCaoBanHang::donHoanThanh([])->where('don_hang.kenh', 'tai_quay')));
    }

    public function test_hang_khong_bao_hanh_thi_khong_can_khach(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);

        $don = $this->ban(['gio' => [$this->op => 1], 'tong_da_xem' => 100_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => '100000']], 'so_dien_thoai' => '', 'seri' => []]);

        $this->assertNull($don->khach_hang_id);
    }

    private function assertTuChoi(string $o, \Closure $viec): void
    {
        try {
            $viec();
            $this->fail("Phải từ chối ở ô {$o}.");
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors());
        }
    }
}
