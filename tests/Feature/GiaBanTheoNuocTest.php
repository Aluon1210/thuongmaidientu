<?php

namespace Tests\Feature;

use App\Filament\Resources\SanPham\Pages\CreateSanPham;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/** Gia ban theo nuoc (OpenSpec da-quoc-gia, the 3). */
class GiaBanTheoNuocTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_doc_gia_theo_tung_nuoc_va_null_khi_chua_ban(): void
    {
        $bienThe = BienThe::query()->orderByDesc('id')->firstOrFail();
        $this->datGia($bienThe->id, 150_000);

        $this->assertSame(150_000, $bienThe->giaTai());
        $this->assertSame(150_000, $bienThe->giaTai($this->donVi('A01')));
        $this->assertSame(150_000, $bienThe->giaTai($this->donVi('B01')));
        $this->assertNull($bienThe->giaTai('LA'));

        $this->datGia($bienThe->id, 125_000, 'LA');
        $this->assertSame(125_000, $bienThe->giaTai($this->donVi('L01')));
        $this->assertSame(150_000, $bienThe->giaTai());
    }

    public function test_quay_o_lao_quet_mon_chua_co_gia_thi_bao_va_khong_them(): void
    {
        $coGia = BienThe::query()->where('ma_hang', 'SP001-01')->firstOrFail();
        $chuaGia = BienThe::query()->where('ma_hang', 'SP001-01')->firstOrFail()->replicate(['ma_hang', 'ma_vach']);
        $chuaGia->ma_hang = 'CHUA-GIA-LAO';
        $chuaGia->save();
        $this->datGia($chuaGia->id, 100_000);
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('L01')->id, 'bien_the_id' => $chuaGia->id, 'so_luong' => 3]);
        User::query()->where('email', 'thungan.a01@example.com')->firstOrFail()->assignments()
            ->create(['org_unit_id' => $this->donVi('L01')->id, 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $this->actAs('thungan.a01@example.com', 'L01');

        $trang = Livewire::test(BanHang::class)->call('quet', 'CHUA-GIA-LAO');
        $this->assertFalse($trang->get('ketQua')['ok']);
        $this->assertStringContainsString('chưa có giá ở Lào', $trang->get('ketQua')['cau']);
        $trang->call('chon', $chuaGia->id);
        $this->assertStringContainsString('chưa có giá ở Lào', $trang->get('ketQua')['cau']);
        $trang->assertViewHas('gio', fn (array $gio): bool => $gio['dong'] === []);

        $trang->call('quet', 'SP001-01')->assertViewHas('gio', fn (array $gio): bool => $gio['tong'] === $coGia->giaTai('LA'));
    }

    public function test_gia_tri_ton_theo_gia_ban_cua_nuoc_noi_giu_hang(): void
    {
        $bienThe = BienThe::query()->where('ma_hang', 'SP001-01')->firstOrFail();
        $so = (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('L01')->id, 'bien_the_id' => $bienThe->id])->value('so_luong');
        $tong = (int) DB::table('ton_kho')->where('don_vi_id', $this->donVi('L01')->id)->get()
            ->sum(fn (object $d): int => $d->so_luong * $this->giaCua($d->bien_the_id, 'LA'));

        $this->assertGreaterThan(0, $so);
        $this->assertSame($tong, BaoCaoBanHang::giaTriTon(OrgUnit::queryWithin($this->donVi('L01'))->select('id'))['gia_ban']);
    }

    public function test_chu_dat_va_bo_gia_lao_gia_am_bi_tu_choi(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $sanPham = BienThe::query()->where('ma_hang', 'SP001-01')->firstOrFail()->sanPham;
        $bienThe = $sanPham->bienThe()->orderBy('id')->firstOrFail();
        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham->id]);
        $o = 'data.bienThe.record-'.$bienThe->id;
        $trang->assertSet("{$o}.gia_VN", $bienThe->giaTai())->assertSet("{$o}.gia_LA", $bienThe->giaTai('LA'));

        $trang->set("{$o}.gia_LA", -1)->call('save')->assertHasFormErrors(["bienThe.record-{$bienThe->id}.gia_LA"]);
        $trang->set("{$o}.gia_LA", 77_000)->set("{$o}.gia_VN", 99_000)->call('save')->assertHasNoFormErrors();
        $this->assertSame([99_000, 77_000], [$bienThe->giaTai(), $bienThe->giaTai('LA')]);
        $this->assertDatabaseHas('activity_log', ['subject_type' => 'gia_ban_theo_nuoc', 'event' => 'updated']);

        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->set("{$o}.gia_LA", '')->call('save')->assertHasNoFormErrors();
        $this->assertNull($bienThe->giaTai('LA'));

        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->set("{$o}.gia_VN", '')->call('save')
            ->assertHasFormErrors(["bienThe.record-{$bienThe->id}.gia_VN" => 'required']);
    }

    public function test_nguoi_khong_phai_chu_khong_dat_duoc_gia_nuoc_khac(): void
    {
        $this->actAs('thukho.a01@example.com', 'A01');

        Livewire::test(CreateSanPham::class)->fillForm([
            'ten' => 'Ốp mới', 'duong_dan' => 'op-moi', 'bienThe' => [['ma_hang' => 'OP-MOI', 'gia_VN' => 50_000, 'gia_LA' => 1]],
        ])->call('create')->assertHasNoFormErrors();

        $bienThe = SanPham::query()->where('duong_dan', 'op-moi')->firstOrFail()->bienThe()->firstOrFail();
        $this->assertSame(50_000, $bienThe->giaTai());
        $this->assertNull($bienThe->giaTai('LA'));
    }

    public function test_nguoi_co_quyen_sua_san_pham_nhung_khong_phai_chu_khong_sua_duoc_gia(): void
    {
        $nguoi = User::query()->where('email', 'thukho.a01@example.com')->firstOrFail();
        $this->actAs('thukho.a01@example.com', 'A01');
        $sanPham = BienThe::query()->where('ma_hang', 'SP001-01')->firstOrFail()->sanPham;
        $bienThe = $sanPham->bienThe()->orderBy('id')->firstOrFail();
        $gia = $bienThe->giaTai();
        $nguoi->assignments()->delete();
        $nguoi->assignments()->create(['org_unit_id' => $this->donVi('DN')->id, 'role_id' => Role::findByName('Thủ kho', 'web')->id]);
        Permission::findOrCreate('Update:SanPham', 'web');
        Role::findByName('Thủ kho', 'web')->givePermissionTo('Update:SanPham');
        $this->actAs('thukho.a01@example.com', 'DN');

        $o = 'data.bienThe.record-'.$bienThe->id;
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->set("{$o}.gia_VN", 1)->set("{$o}.gia_LA", 1)->call('save')->assertHasNoFormErrors();

        $this->assertSame($gia, $bienThe->giaTai());
        $this->assertNotSame(1, $bienThe->giaTai('LA'));
    }

    private function donVi(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }

    private function actAs(string $email, string $code): void
    {
        $this->actingAs(User::query()->where('email', $email)->firstOrFail()->workAt($this->donVi($code)));
    }
}
