<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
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

/**
 * Nhan tien thu ho chua co ca vao ca (the QUAY-13).
 */
class NhanThuHoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    /** Nguoi giao va cung la nguoi mo ca. */
    private User $nguoi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        $this->actingAs($this->nguoi = $this->lamViec('ql.a01@example.com', 'A02'));
    }

    private function giaoXong(): DonHang
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        app(XuLyDonHang::class)->xacNhan($don, $this->nguoi, $this->nguoi->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $this->nguoi);

        return $don;
    }

    private function khoan(DonHang $don): \stdClass
    {
        return DB::table('thanh_toan')->where('don_hang_id', $don->id)->sole();
    }

    private function mo(): CaLam
    {
        return app(CaLamViec::class)->mo($this->nguoi, 1_000_000);
    }

    private function biTuChoi(int $khoan): void
    {
        try {
            app(CaLamViec::class)->nhanThuHo($this->nguoi, $khoan);
            $this->fail('Phải bị từ chối.');
        } catch (ValidationException|AuthorizationException $loi) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_dang_mo_ca_thi_tien_tu_vao_ca_va_khong_hien_trong_danh_sach(): void
    {
        $ca = $this->mo();
        $don = $this->giaoXong();

        $this->assertSame($ca->id, (int) $this->khoan($don)->ca_lam_id);
        $this->assertCount(0, app(CaLamViec::class)->thuHoChuaVaoCa($this->nguoi));
        Livewire::test(CaLamCuaToi::class)->assertDontSee('Tiền thu hộ chưa vào ca');
    }

    public function test_chua_mo_ca_thi_hien_ra_nhan_xong_tien_trong_ket_tang_dung_va_chi_mot_lan(): void
    {
        $don = $this->giaoXong();
        $truoc = $this->khoan($don);
        $this->assertNull($truoc->ca_lam_id);
        $this->biTuChoi((int) $truoc->id);
        Livewire::test(CaLamCuaToi::class)->assertSee($don->ma())->assertSee('rồi mới nhận được')->assertDontSeeHtml('nhanThuHo(');

        $ca = $this->mo();
        $this->travel(1)->hours();
        Livewire::test(CaLamCuaToi::class)
            ->assertSee([$don->ma(), 'Nhận vào ca', TienIch::tien((int) $truoc->so_tien)])
            ->call('nhanThuHo', (int) $truoc->id)
            ->assertNotified('Đã nhận tiền vào ca.')
            ->assertDontSee('Tiền thu hộ chưa vào ca');

        $sau = $this->khoan($don);
        $this->assertSame([$ca->id, $truoc->nguoi_thu_id, $truoc->thanh_toan_luc], [(int) $sau->ca_lam_id, $sau->nguoi_thu_id, $sau->thanh_toan_luc]);
        $this->assertSame(1_000_000 + (int) $truoc->so_tien, app(CaLamViec::class)->duKien($ca));
        $this->biTuChoi((int) $truoc->id);
    }

    public function test_khoan_cua_cua_hang_khac_chua_thu_hoac_khong_phai_thu_ho_bi_tu_choi(): void
    {
        $don = $this->giaoXong();
        $id = (int) $this->khoan($don)->id;
        $this->mo();

        foreach ([['trang_thai' => 'cho_thanh_toan'], ['hinh_thuc' => 'tien_mat']] as $sai) {
            $cu = (array) DB::table('thanh_toan')->find($id);
            DB::table('thanh_toan')->where('id', $id)->update($sai);
            $this->biTuChoi($id);
            DB::table('thanh_toan')->where('id', $id)->update($cu);
        }
        DB::table('don_hang')->where('id', $don->id)->update(['don_vi_id' => $this->donVi('B01')]);
        $this->assertCount(0, app(CaLamViec::class)->thuHoChuaVaoCa($this->nguoi));
        $this->biTuChoi($id);
        $this->assertNull(DB::table('thanh_toan')->where('id', $id)->value('ca_lam_id'));
    }

    public function test_ca_da_dong_thi_khoan_thu_ho_moi_khong_gan_vao_ca_do(): void
    {
        $ca = $this->mo();
        app(CaLamViec::class)->dong($this->nguoi, $ca->id, 1_000_000);

        $this->assertNull($this->khoan($this->giaoXong())->ca_lam_id);
        $this->assertSame(1_000_000, (int) $ca->refresh()->tien_mat_du_kien);
    }
}
