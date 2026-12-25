<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Modules\NoiDung\Filament\Resources\ChuyenMuc\Pages\ManageChuyenMuc;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChuyenMucTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function lamO(string $email, string $ma): void
    {
        $this->actingAs(User::query()->where('email', $email)->sole()->workAt(OrgUnit::query()->where('code', $ma)->sole()));
    }

    private function muc(string $duongDan, ?ChuyenMuc $cha = null): ChuyenMuc
    {
        return ChuyenMuc::query()->create(['ten' => ucfirst($duongDan), 'duong_dan' => $duongDan, 'chuyen_muc_cha_id' => $cha?->id]);
    }

    public function test_tao_cha_con_nhieu_cap_va_khong_thanh_vong(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $cha = $this->muc('tin');
        $con = $this->muc('khuyen-mai', $cha);

        Livewire::test(ManageChuyenMuc::class)
            ->callAction(CreateAction::class, ['ten' => 'Tết nguyên đán', 'duong_dan' => 'tet', 'chuyen_muc_cha_id' => $con->id])
            ->assertHasNoFormErrors();

        $chau = ChuyenMuc::query()->where('duong_dan', 'tet')->sole();
        $this->assertSame('Tin › Khuyen-mai › Tết nguyên đán', ChuyenMuc::luaChon()[$chau->id]);
        $this->assertSame([], array_intersect(array_keys(ChuyenMuc::luaChon($cha->id)), [$cha->id, $con->id, $chau->id]));

        foreach ([$cha->id, $chau->id] as $chaMoi) {
            Livewire::test(ManageChuyenMuc::class)
                ->callAction(TestAction::make(EditAction::class)->table($cha), ['chuyen_muc_cha_id' => $chaMoi])
                ->assertHasFormErrors(['chuyen_muc_cha_id']);
        }

        $this->assertNull($cha->refresh()->chuyen_muc_cha_id);
    }

    public function test_con_chuyen_muc_con_hoac_con_bai_thi_khong_xoa_va_bao_ly_do(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $cha = $this->muc('tin');
        $con = $this->muc('khuyen-mai', $cha);
        $bai = BaiViet::query()->create(['tieu_de' => 'Tin', 'duong_dan' => 'tin']);
        $con->baiViet()->attach($bai);
        $bai->delete();

        $trang = Livewire::test(ManageChuyenMuc::class);

        $trang->callAction(TestAction::make(DeleteAction::class)->table($cha))
            ->assertNotified('Không xóa được. Chuyên mục còn chuyên mục con.');
        $trang->callAction(TestAction::make(DeleteAction::class)->table($con))
            ->assertNotified('Không xóa được. Chuyên mục còn 1 bài viết (tính cả bài trong thùng rác).');
        $this->assertSame(2, ChuyenMuc::query()->count());

        $con->baiViet()->detach();
        $trang->callAction(TestAction::make(DeleteAction::class)->table($con));
        $this->assertSame(['tin'], ChuyenMuc::query()->pluck('duong_dan')->all());
    }

    public function test_bai_viet_nhieu_chuyen_muc_va_trang_tinh_khong_co(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $cha = $this->muc('tin');
        $con = $this->muc('khuyen-mai', $cha);

        Livewire::test(CreateBaiViet::class)
            ->fillForm(['tieu_de' => 'Giảm giá', 'chuyenMuc' => [$cha->id, $con->id]])
            ->call('create')
            ->assertHasNoFormErrors();

        $bai = BaiViet::query()->sole();
        $this->assertEqualsCanonicalizing([$cha->id, $con->id], $bai->chuyenMuc()->pluck('chuyen_muc.id')->all());

        Livewire::test(EditBaiViet::class, ['record' => $bai->id])
            ->fillForm(['loai' => 'trang'])
            ->assertFormFieldHidden('chuyenMuc')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, $bai->chuyenMuc()->count());
    }

    public function test_quyen(): void
    {
        $this->lamO('ql.a01@example.com', 'A01');

        Livewire::test(ManageChuyenMuc::class)->assertForbidden();
    }
}
