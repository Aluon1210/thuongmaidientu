<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Nut chuyen don tren man hinh don (the WEB-04). Nghiep vu da kiem o ChuyenDonTest; day kiem man hinh.
 * Don o A02; A01 va B02 du hang va trong vung giao.
 */
class ChuyenDonManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private DonHang $don;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->chuanBiHang();
        foreach (['A01', 'B02'] as $ma) {
            DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $this->op, 'so_luong' => 7, 'gia_von_binh_quan' => 500]);
        }
        $this->don = $this->don('A02', [[$this->op, 2]]);
    }

    public function test_hop_liet_ke_cua_hang_kem_km_khong_co_so_ton(): void
    {
        $this->vao('ql.a01@example.com', 'A02');

        $this->man()->mountAction('chuyen')
            ->assertMountedActionModalSee(['Cửa hàng A01', 'Cửa hàng B02', ' km', 'Cửa hàng nhận sẽ được báo'])
            ->assertMountedActionModalDontSee(['còn 7', 'Còn 7']);
    }

    public function test_khong_co_cua_hang_thi_noi_ro_va_khong_co_nut_chuyen(): void
    {
        DB::table('ton_kho')->whereIn('don_vi_id', [$this->donVi('A01'), $this->donVi('B02')])->delete();
        $this->vao('ql.a01@example.com', 'A02');

        $this->man()->mountAction('chuyen')
            ->assertMountedActionModalSee('Không cửa hàng nào khác còn đủ hàng trong vùng giao.')
            ->assertMountedActionModalDontSee(['Chuyển đơn', 'Cửa hàng nhận'])
            // Ep gui: van khong chuyen.
            ->callMountedAction();
        $this->assertSame($this->donVi('A02'), (int) $this->don->refresh()->don_vi_id);
    }

    public function test_chuyen_xong_mat_quyen_thi_ve_danh_sach(): void
    {
        $this->vao('ql.a01@example.com', 'A02');

        $this->man()->callAction('chuyen', ['don_vi_id' => $this->donVi('A01')])
            ->assertRedirect(DonHangResource::getUrl('index'))
            ->assertNotified('Đã chuyển đơn cho '.$this->don->refresh()->donVi->name.'.');
        $this->assertSame($this->donVi('A01'), (int) $this->don->don_vi_id);
    }

    public function test_chu_chuyen_xong_van_o_lai(): void
    {
        $this->vao('chu@example.com', 'DN');

        $this->man()->callAction('chuyen', ['don_vi_id' => $this->donVi('B02')])
            ->assertNoRedirect()
            ->assertSet('donViDangXem', $this->donVi('B02'))
            ->assertActionVisible('chuyen');
    }

    public function test_cua_hang_vua_het_hang_hoac_gia_tri_sua_tay_thi_bao_o_o_chon(): void
    {
        $this->vao('ql.a01@example.com', 'A02');
        $man = $this->man()->mountAction('chuyen')->setActionData(['don_vi_id' => $this->donVi('A01')]);
        DB::table('ton_kho')->where('don_vi_id', $this->donVi('A01'))->delete();

        $man->callMountedAction()
            ->assertHasActionErrors(['don_vi_id' => ['Cửa hàng này không còn nhận được đơn. Chọn cửa hàng khác.']])
            ->assertActionMounted('chuyen')
            ->assertMountedActionModalDontSee('Cửa hàng A01 -');
        $man->setActionData(['don_vi_id' => $this->donVi('A-KHO')])->callMountedAction()->assertHasActionErrors(['don_vi_id']);
        $this->assertSame($this->donVi('A02'), (int) $this->don->refresh()->don_vi_id);
    }

    public function test_nut_chi_hien_khi_cho_xac_nhan_va_xu_ly_duoc(): void
    {
        $this->vao('ketoan@example.com', 'DN');
        $this->man()->assertActionHidden('chuyen');

        DB::table('don_hang')->where('id', $this->don->id)->update(['trang_thai' => 'dang_giao']);
        $this->vao('ql.a01@example.com', 'A02');
        $this->man()->assertActionHidden('chuyen');
    }

    public function test_don_bi_nguoi_khac_chuyen_thi_bam_xac_nhan_hay_huy_deu_khong_lam_gi(): void
    {
        foreach (['ql.a01@example.com|A02', 'chu@example.com|DN'] as $ai) {
            [$email, $ma] = explode('|', $ai);
            DB::table('don_hang')->where('id', $this->don->id)->update(['don_vi_id' => $this->donVi('A02')]);
            $this->vao($email, $ma);
            // Mot man da mo hop huy, mot man chua mo gi.
            $dangMo = $this->man()->mountAction('huy')->setActionData(['ly_do' => 'Hết người giao']);
            $chuaMo = $this->man();
            DB::table('don_hang')->where('id', $this->don->id)->update(['don_vi_id' => $this->donVi('A01')]);

            // Goi thang nhu trinh duyet (ham thu cua Filament tu bo qua nut khong con dung duoc); thong bao doc mot lan la het.
            $this->assertDaBaoChuyen($dangMo->call('callMountedAction'), $ai);
            $this->assertDaBaoChuyen($chuaMo->call('mountAction', 'xacNhan'), $ai);
            $this->assertSame('cho_xac_nhan', $this->don->refresh()->trang_thai);
        }
    }

    private function assertDaBaoChuyen(Testable $man, string $ai): void
    {
        $man->assertNotified('Đơn đã được chuyển sang cửa hàng khác.')->assertActionNotMounted();
        str_starts_with($ai, 'chu@') ? $man->assertNoRedirect() : $man->assertRedirect(DonHangResource::getUrl('index'));
    }

    private function man(): Testable
    {
        return Livewire::test(ViewDonHang::class, ['record' => $this->don->id]);
    }

    private function vao(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
