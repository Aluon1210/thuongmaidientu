<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/** Ba hop qua cua trang Recap 2026 (OpenSpec tong-ket-nam-2026, dac ta qua-nam-moi). */
class QuaNamMoiTest extends TestCase
{
    use RefreshDatabase;

    private int $bienThe;

    private int $gia;

    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->travelTo(CarbonImmutable::parse('2026-12-31 12:00', 'Asia/Ho_Chi_Minh'));
        $this->caiDat(['qua_nam_moi' => true, 'qua_nam_moi_gia_tu' => 0, 'qua_nam_moi_gia_den' => 999_000_000, 'nhan_don_truc_tuyen' => true]);

        $this->bienThe = (int) DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', 'iphone-17-256gb')->orderBy('bien_the.id')->value('bien_the.id');
        // Gia le de kiem lam tron.
        DB::table('gia_ban_theo_nuoc')->where('bien_the_id', $this->bienThe)->update(['gia_ban' => 119_001]);
        $this->gia = 119_001;
        DB::table('ton_kho')->delete();
        DB::table('ton_kho')->insert(['don_vi_id' => DB::table('org_units')->where('code', 'A02')->value('id'), 'bien_the_id' => $this->bienThe, 'so_luong' => 9, 'gia_von_binh_quan' => 1000]);
        $this->khach = User::factory()->create();
        $this->donXong($this->khach);
    }

    public function test_mo_hop_mot_lan_va_giu_mon(): void
    {
        $this->moHop(1)->assertHasNoErrors()->assertSee('Thêm vào giỏ');
        $this->moHop(1)->assertHasNoErrors();
        $this->assertSame([$this->bienThe], DB::table('qua_nam_moi')->pluck('bien_the_id')->map(fn ($i) => (int) $i)->all());

        // Chi con mot san pham du hang: hop thu hai khong mat luot.
        $this->moHop(2)->assertHasErrors('qua');
        $this->assertSame(1, DB::table('qua_nam_moi')->count());
    }

    public function test_tu_choi_khi_khong_du_dieu_kien_hoac_tat(): void
    {
        $this->moHop(4)->assertHasErrors('qua');

        $moi = User::factory()->create();
        Livewire::actingAs($moi)->test('qua-nam-moi')->assertDontSee('Ba món quà')->call('moHop', 1)->assertHasErrors('qua');

        $this->caiDat(['qua_nam_moi' => false]);
        $this->moHop(1)->assertHasErrors('qua');
        $this->assertSame(0, DB::table('qua_nam_moi')->count());
    }

    public function test_hang_ngoai_khoang_gia_khong_duoc_boc(): void
    {
        $this->caiDat(['qua_nam_moi_gia_den' => 100_000]);
        $this->moHop(1)->assertHasErrors('qua');
    }

    public function test_gio_va_don_tinh_nua_gia_cho_mot_chiec_va_chi_mot_don(): void
    {
        $this->moHop(1);
        $this->caiDat(['qua_nam_moi' => false]);
        $giaQua = 59_501;
        $this->assertSame($giaQua, QuaNamMoi::gia($this->gia));

        $this->actingAs($this->khach);
        session(['gio_hang' => [$this->bienThe => 3]]);
        $this->assertSame($giaQua + 2 * $this->gia, GioHang::chiTiet()['tong']);

        $this->dat()->assertHasNoErrors()->assertRedirect();
        $don = (int) DB::table('don_hang')->where('trang_thai', 'cho_xac_nhan')->value('id');
        $this->assertSame($giaQua + 2 * $this->gia, (int) DB::table('don_hang')->where('id', $don)->value('tong_tien'));
        $dong = DB::table('chi_tiet_don_hang')->where('don_hang_id', $don)->orderBy('id')->get();
        $this->assertSame($giaQua, (int) $dong[0]->don_gia);
        $this->assertStringEndsWith(QuaNamMoi::HAU_TO, $dong[0]->ten_hang);
        $this->assertSame([$this->gia, $this->gia], [(int) $dong[1]->don_gia, (int) $dong[2]->don_gia]);
        $qua = DB::table('qua_nam_moi')->sole();
        $this->assertSame([$don, $this->gia - $giaQua], [(int) $qua->don_hang_id, (int) $qua->tien_giam]);
        $this->assertSame(['mo' => 1, 'dung' => 1, 'giam' => $this->gia - $giaQua], QuaNamMoi::thongKe());

        // Don sau tinh gia thuong; don bi huy thi qua dung lai duoc.
        $this->assertSame([], QuaNamMoi::chuaDung($this->khach));
        DB::table('don_hang')->where('id', $don)->update(['trang_thai' => 'da_huy']);
        $this->assertNotSame([], QuaNamMoi::chuaDung($this->khach));
    }

    public function test_gia_qua_gui_tu_sua_bi_tu_choi_va_het_mua_tinh_gia_thuong(): void
    {
        $this->moHop(1);
        $this->actingAs($this->khach);
        session(['gio_hang' => [$this->bienThe => 1]]);
        $trang = Livewire::test('pages::gio-hang')->assertSee('Quà năm mới');

        // Gio mo trong mua, dat sau khi het han: tong khac nen khong tao don.
        $this->travelTo(CarbonImmutable::parse('2027-02-06 08:00', 'Asia/Ho_Chi_Minh'));
        $this->dien($trang)->call('datHang')->assertHasErrors('dat_hang');
        $this->assertSame(1, DB::table('don_hang')->count());
        $this->assertSame($this->gia, GioHang::chiTiet()['tong']);
        Livewire::test('pages::gio-hang')->assertSee('Quà năm mới đã hết hạn');
    }

    public function test_the_san_pham_chi_phu_qua_cho_chu_qua(): void
    {
        $this->moHop(1);
        $this->actingAs($this->khach)->get(route('cua-hang'))->assertOk()->assertSee('Quà -50%');
        $this->actingAs(User::factory()->create())->get(route('cua-hang'))->assertOk()->assertDontSee('Quà -50%');
    }

    private function moHop(int $hop): Testable
    {
        return Livewire::actingAs($this->khach)->test('qua-nam-moi')->call('moHop', $hop);
    }

    private function dat(): Testable
    {
        return $this->dien(Livewire::actingAs($this->khach)->test('pages::gio-hang'))->call('datHang');
    }

    private function dien(Testable $trang): Testable
    {
        return $trang->set('ten', 'Nguyễn An')->set('so_dien_thoai', '0912345678')->set('dia_chi', '1 Cầu Giấy');
    }

    /** @param  array<string, mixed>  $giaTri */
    private function caiDat(array $giaTri): void
    {
        $caiDat = app(BusinessSettings::class);
        foreach ($giaTri as $ten => $v) {
            $caiDat->{$ten} = $v;
        }
        $caiDat->save();
    }

    private function donXong(User $khach): void
    {
        DB::table('don_hang')->insert(['kenh' => 'truc_tuyen', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => DB::table('org_units')->where('code', 'A02')->value('id'),
            'nguoi_tao_id' => $khach->id, 'tien_hang' => 1000, 'tong_tien' => 1000, 'hoan_thanh_luc' => '2026-12-20 03:00:00', 'created_at' => '2026-12-20 02:00:00', 'updated_at' => '2026-12-20 03:00:00']);
    }
}
