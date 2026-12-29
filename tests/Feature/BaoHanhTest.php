<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\CreatePhieuBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\ListPhieuBaoHanh;
use App\Modules\BaoHanh\Filament\Resources\Pages\ViewPhieuBaoHanh;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\BaoHanh\Policies\PhieuBaoHanhPolicy;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

class BaoHanhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $quanLy;

    private User $kyThuat;

    private DonHang $daBan;

    private XuLyBaoHanh $baoHanh;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->quanLy = User::factory()->create();
        $this->quanLy->syncAssignments([['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Quản lý')->id]], $chu);
        $this->quanLy->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        $this->actingAs($this->quanLy);
        $this->kyThuat = User::factory()->create();
        $this->kyThuat->syncAssignments([['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Kỹ thuật viên')->id]], $this->quanLy);
        app(CaLamViec::class)->mo($this->quanLy, 500000);
        $this->daBan = $this->don('A02', [[$this->may, 1], [$this->op, 1]]);
        app(XuLyDonHang::class)->xacNhan($this->daBan, $this->quanLy, $this->quanLy->id);
        $seri = [$this->daBan->chiTiet()->where('bien_the_id', $this->may)->value('id') => 'BH-SN-001'];
        app(XuLyDonHang::class)->hoanThanh($this->daBan->refresh(), $this->quanLy, $seri);
        $this->baoHanh = app(XuLyBaoHanh::class);
    }

    private function duLieu(): array
    {
        return ['tu_khoa' => $this->daBan->ma(), 'chi_tiet_don_hang_id' => $this->daBan->chiTiet()->where('bien_the_id', $this->may)->value('id'),
            'don_vi_id' => $this->donVi('A02'), 'ten_nguoi_giao' => 'Nguyễn Văn An', 'so_dien_thoai_lien_he' => '0912345678',
            'mo_ta_loi' => 'Máy không lên nguồn', 'tinh_trang_tiep_nhan' => 'Vỏ nguyên vẹn', 'ghi_chu_noi_bo' => 'Nội bộ bí mật'];
    }

    private function tuChoi(callable $viec): void
    {
        try {
            $viec();
            $this->fail('Phải từ chối thao tác.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_vong_doi_khong_thay_doi_kho_tien_va_co_lich_su(): void
    {
        $ton = DB::table('ton_kho')->sum('so_luong');
        $tien = DB::table('thanh_toan')->sum('so_tien');
        $p = $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu());
        $this->tuChoi(fn () => $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu()));
        $this->tuChoi(fn () => $this->baoHanh->batDau($this->quanLy, $p->id));
        $this->baoHanh->phanCong($this->quanLy, $p->id, $this->kyThuat->id);
        $this->kyThuat->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        $this->baoHanh->batDau($this->kyThuat, $p->id);
        $this->tuChoi(fn () => $this->baoHanh->batDau($this->kyThuat, $p->id));
        $this->baoHanh->choTra($this->kyThuat, $p->id, 'Đã kiểm tra, máy hoạt động ổn định.');
        $this->quanLy->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        $this->baoHanh->traMay($this->quanLy, $p->id, 'Nguyễn Văn An');
        $this->tuChoi(fn () => $this->baoHanh->traMay($this->quanLy, $p->id, 'Nguyễn Văn An'));
        $this->assertSame('da_tra', $p->refresh()->trang_thai);
        $this->assertSame($ton, DB::table('ton_kho')->sum('so_luong'));
        $this->assertSame($tien, DB::table('thanh_toan')->sum('so_tien'));
        $this->assertSame(5, DB::table('activity_log')->where('log_name', 'bao_hanh')->count());
        $this->assertFalse($p->delete());
        $this->assertNotSame($p->id, $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu())->id);
    }

    public function test_tu_choi_het_han_sai_chung_tu_sai_seri_va_dong_da_tra(): void
    {
        $this->tuChoi(fn () => $this->baoHanh->tiepNhan($this->quanLy, array_replace($this->duLieu(), ['so_seri' => 'SAI'])));
        $this->tuChoi(fn () => $this->baoHanh->tiepNhan($this->quanLy, array_replace($this->duLieu(), ['tu_khoa' => 'DH999999'])));
        DB::table('chi_tiet_don_hang')->where('id', $this->duLieu()['chi_tiet_don_hang_id'])->update(['bao_hanh_den' => now()->subDay()->toDateString()]);
        $this->tuChoi(fn () => $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu()));
        DB::table('chi_tiet_don_hang')->where('id', $this->duLieu()['chi_tiet_don_hang_id'])->update(['bao_hanh_den' => now()->addYear()->toDateString()]);
        app(TraHang::class)->tra($this->quanLy, $this->daBan->id, [$this->duLieu()['chi_tiet_don_hang_id'] => 1], 'Đổi ý');
        $this->tuChoi(fn () => $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu()));
        $this->assertSame(0, PhieuBaoHanh::query()->count());
    }

    public function test_chan_tra_may_dang_giu_nhung_van_tra_mon_khac(): void
    {
        $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu());
        $this->tuChoi(fn () => app(TraHang::class)->tra($this->quanLy, $this->daBan->id, [$this->duLieu()['chi_tiet_don_hang_id'] => 1], 'Trả máy'));
        $op = $this->daBan->chiTiet()->where('bien_the_id', $this->op)->value('id');
        $this->assertSame(-100000, app(TraHang::class)->tra($this->quanLy, $this->daBan->id, [$op => 1], 'Trả ốp')->tong_tien);
    }

    public function test_ky_thuat_chi_thay_phieu_duoc_giao_va_khong_tu_phan_cong(): void
    {
        $p = $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu());
        $this->actingAs($this->kyThuat->workAt(OrgUnit::query()->findOrFail($this->donVi('A02'))));
        $this->assertFalse(app(PhieuBaoHanhPolicy::class)->view($this->kyThuat, $p));
        Livewire::test(ListPhieuBaoHanh::class)->assertCanNotSeeTableRecords([$p]);
        Livewire::test(ViewPhieuBaoHanh::class, ['record' => $p->id])->assertNotFound();
        $this->quanLy->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        $this->baoHanh->phanCong($this->quanLy, $p->id, $this->kyThuat->id);
        $this->kyThuat->workAt(OrgUnit::query()->findOrFail($this->donVi('A02')));
        Livewire::test(ListPhieuBaoHanh::class)->assertCanSeeTableRecords([$p]);
        $this->expectException(AuthorizationException::class);
        $this->baoHanh->phanCong($this->kyThuat, $p->id, $this->kyThuat->id);
    }

    public function test_quan_ly_cua_hang_khac_khong_thay_phieu(): void
    {
        $p = $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu());
        $this->actingAs($khac = $this->lamViec('ql.a01@example.com', 'A01'));
        Livewire::test(ListPhieuBaoHanh::class)->assertCanNotSeeTableRecords([$p]);
        Livewire::test(ViewPhieuBaoHanh::class, ['record' => $p->id])->assertNotFound();
        $this->expectException(AuthorizationException::class);
        $this->baoHanh->phanCong($khac, $p->id, $this->kyThuat->id);
    }

    public function test_man_hinh_tiep_nhan_va_khach_chi_thay_thong_tin_cong_khai(): void
    {
        Livewire::withQueryParams(['hoa_don' => $this->daBan->ma()])->test(CreatePhieuBaoHanh::class)->assertSchemaStateSet(['tu_khoa' => $this->daBan->ma()]);
        Livewire::withQueryParams(['hoa_don' => 'xyz'])->test(CreatePhieuBaoHanh::class)->assertSchemaStateSet(['tu_khoa' => null]);
        Livewire::test(CreatePhieuBaoHanh::class)->fillForm($this->duLieu())->call('create')->assertHasNoFormErrors();
        $p = PhieuBaoHanh::query()->sole();
        Livewire::test(ViewPhieuBaoHanh::class, ['record' => $p->id])->assertSee('Nội bộ bí mật');
        $khach = User::factory()->create();
        DB::table('khach_hang')->where('id', $this->daBan->khach_hang_id)->update(['tai_khoan_id' => $khach->id]);
        $this->actingAs($khach->workAt(null));
        $this->get('/tai-khoan/don-hang/'.$this->daBan->id)->assertOk()->assertSee($p->ma())->assertDontSee('Nội bộ bí mật');
        $this->actingAs(User::factory()->create());
        $this->get('/tai-khoan/don-hang/'.$this->daBan->id)->assertNotFound();
    }

    public function test_khoa_ngoai_chan_xoa_dong_da_nhan_bao_hanh(): void
    {
        $p = $this->baoHanh->tiepNhan($this->quanLy, $this->duLieu());
        $this->expectException(QueryException::class);
        DB::table('chi_tiet_don_hang')->where('id', $p->chi_tiet_don_hang_id)->delete();
    }
}
