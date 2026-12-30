<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class HuyDonTaiQuayTest extends TestCase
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
        $this->actingAs($this->thuNgan);
    }

    private function ban(int $giam = 0): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 2, $this->may => 1],
            'tong_da_xem' => 1_200_000 - $giam,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 1_500_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
            'giam_gia' => $giam,
            'ly_do_giam_gia' => 'Khách quen',
            'so_dien_thoai' => '0912345678',
            'ten_khach' => 'Khách Thử',
            'seri' => [$this->may => ['SN-9']],
        ]);
    }

    private function huy(int $don, string $lyDo = 'Bấm nhầm'): void
    {
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don, $lyDo);
    }

    /** @return array<int, mixed> ton, tien trong ca, doanh thu truoc thue */
    private function so(): array
    {
        return [
            $this->ton('A02', $this->op),
            $this->ton('A02', $this->may),
            (int) DB::table('thanh_toan')->whereNotNull('ca_lam_id')->sum('so_tien'),
            BaoCaoBanHang::doanhThuTruocThue(BaoCaoBanHang::donHoanThanh([])),
        ];
    }

    public function test_huy_thi_ton_tien_doanh_thu_ve_nhu_truoc_va_bao_quan_ly(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $truoc = $this->so();
        $don = $this->ban(120_000);
        DB::table('notifications')->delete();

        $this->huy($don->id);

        $this->assertSame($truoc, $this->so());
        $this->assertSame(-1_080_000, (int) DB::table('thanh_toan')->where('don_hang_id', $don->id)->min('so_tien'));
        $don->refresh();
        $this->assertSame(['da_huy', 'Bấm nhầm', $this->thuNgan->id], [$don->trang_thai, $don->ly_do_huy, (int) $don->nguoi_huy_id]);
        $this->assertNotNull($don->huy_luc);
        $this->assertSame(0, DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->whereNotNull('bao_hanh_den')->count());
        $this->assertSame(1, DB::table('chi_tiet_don_hang')->where(['don_hang_id' => $don->id, 'so_seri' => 'SN-9'])->count());

        $nhan = DB::table('notifications')->pluck('notifiable_id');
        $this->assertSame($nhan->unique()->count(), $nhan->count());
        $this->assertContains($this->nhanVien('ql.chuoia@example.com')->id, $nhan->all());
        $this->assertStringContainsString('Bấm nhầm', (string) json_decode((string) DB::table('notifications')->value('data'), true)['body']);

        $this->assertTuChoi('don', 'đã hủy', fn () => $this->huy($don->id));
        $this->assertSame($truoc, $this->so());
    }

    public function test_tu_choi_thi_khong_doi_gi(): void
    {
        $ca = app(CaLamViec::class)->mo($this->thuNgan, 0);
        $don = $this->ban();
        $sau = $this->so();

        $this->assertTuChoi('ly_do', 'lý do', fn () => $this->huy($don->id, '  '));
        $this->assertTuChoi('don', 'Không tìm thấy', fn () => $this->huy($this->don('A02', [[$this->op, 1]])->id));

        // Cung cua hang, ca cua nguoi khac.
        $nguoiKhac = $this->nhanVien('thungan.a01@example.com');
        $nguoiKhac->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => DB::table('roles')->where('name', 'Thu ngân')->value('id')]);
        $this->actingAs($this->thuNgan = $this->lamViec('thungan.a01@example.com', 'A02'));
        $this->assertTuChoi('don', 'người khác', fn () => $this->huy($don->id));

        // Cua hang khac.
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A01'));
        $this->assertTuChoi('don', 'Không tìm thấy', fn () => $this->huy($don->id));

        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->dong($this->thuNgan, $ca->id, 0);
        $this->assertTuChoi('don', 'Trả hàng', fn () => $this->huy($don->id));

        $this->assertSame([$sau, 'hoan_thanh'], [$this->so(), $don->refresh()->trang_thai]);
    }

    public function test_khong_co_quyen_ban_thi_khong_huy_duoc(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $don = $this->ban();
        DB::table('role_has_permissions')->where('permission_id', DB::table('permissions')->where('name', CaLamViec::QUYEN)->value('id'))->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));

        $this->expectException(AuthorizationException::class);
        $this->huy($don->id);
    }

    public function test_chuong_loi_thi_don_van_huy(): void
    {
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $don = $this->ban();
        Notification::shouldReceive('sendNow')->once()->andThrow(new RuntimeException('hong'));

        $this->huy($don->id);

        $this->assertSame('da_huy', $don->refresh()->trang_thai);
    }

    public function test_man_hinh_liet_ke_don_cua_ca_va_huy_qua_hop_ly_do(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $don = $this->ban();

        Livewire::test(DonTrongCa::class)
            ->assertSee($don->ma())->assertSee('1.200.000 ₫')
            ->callAction('huyDon', ['ly_do' => ''], ['don' => $don->id])->assertHasActionErrors(['ly_do'])
            // Hop ly do con mo sau loi: dien lai roi bam tiep.
            ->setActionData(['ly_do' => 'Khách đổi ý'])->callMountedAction()->assertHasNoActionErrors()
            ->assertSee('Đã hủy · Khách đổi ý');

        $this->assertSame('da_huy', $don->refresh()->trang_thai);

        $thuKho = User::factory()->create();
        $thuKho->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => DB::table('roles')->where('name', 'Thủ kho')->value('id')]);
        $this->actingAs($thuKho);
        $this->get('/admin/don-trong-ca')->assertForbidden();
    }

    private function assertTuChoi(string $o, string $cau, callable $viec): void
    {
        try {
            $viec();
            $this->fail("Phải từ chối ở {$o}.");
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($cau, $loi->errors()[$o][0] ?? implode(' ', array_merge(...array_values($loi->errors()))));
        }
    }
}
