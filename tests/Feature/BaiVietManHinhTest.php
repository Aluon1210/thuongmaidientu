<?php

namespace Tests\Feature;

use App\Models\Anh;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\ListBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Man hinh bai viet. Quyen, loc HTML va chan xoa anh da co o BaiVietTest.
 */
class BaiVietManHinhTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function lamO(string $email, string $ma): void
    {
        $this->actingAs(User::query()->where('email', $email)->sole()->workAt(OrgUnit::query()->where('code', $ma)->sole()));
    }

    private function bai(array $them = []): BaiViet
    {
        return BaiViet::query()->create($them + ['tieu_de' => 'Tin cu', 'duong_dan' => 'tin-cu']);
    }

    public function test_soan_hen_gio_va_duong_dan_khong_trung(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $this->travelTo('2026-12-24 03:00:00');

        Livewire::test(CreateBaiViet::class)
            ->fillForm(['tieu_de' => 'Khai trương cửa hàng', 'trang_thai' => 'da_dang', 'dang_luc' => '2026-12-24 10:05'])
            ->call('create')
            ->assertHasNoFormErrors();

        $bai = BaiViet::query()->sole();
        $this->assertSame('khai-truong-cua-hang', $bai->duong_dan);
        // 10:05 gio Viet Nam = 03:05 UTC: chua den gio thi chua hien.
        $this->assertSame(0, BaiViet::query()->dangHien()->count());
        Livewire::test(ListBaiViet::class)->assertSee('Hẹn giờ');
        $this->travelTo('2026-12-24 03:06:00');
        $this->assertSame(1, BaiViet::query()->dangHien()->count());

        $bai->delete();
        Livewire::test(CreateBaiViet::class)
            ->fillForm(['tieu_de' => 'Khai trương cửa hàng'])
            ->call('create')
            ->assertHasFormErrors(['duong_dan']);
    }

    public function test_khung_soan_giu_nguyen_cho_thay_the(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $noiDung = '<p>Giao dưới [ban_kinh_giao] tính từ cửa hàng.</p>';
        $bai = $this->bai(['loai' => 'trang', 'noi_dung' => $noiDung]);

        Livewire::test(EditBaiViet::class, ['record' => $bai->id])
            ->fillForm(['tieu_de' => 'Doi ten'])->call('save')->assertHasNoFormErrors();

        $this->assertSame($noiDung, $bai->refresh()->noi_dung);
    }

    public function test_thung_rac_va_khoi_phuc(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $bai = $this->bai();

        Livewire::test(EditBaiViet::class, ['record' => $bai->id])->callAction('delete');
        $this->assertSoftDeleted($bai);
        Livewire::test(ListBaiViet::class)->assertCanNotSeeTableRecords([$bai])
            ->filterTable('trashed', false)->assertCanSeeTableRecords([$bai]);

        Livewire::test(EditBaiViet::class, ['record' => $bai->id])->assertActionDoesNotExist('forceDelete')->callAction('restore');
        $this->assertNotSoftDeleted($bai);
    }

    public function test_chen_anh_tu_kho_va_luu_lai_khong_mat_anh(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $anh = Anh::taoTuTep((string) UploadedFile::fake()->image('a.png', 600, 600)->store('tai-len', 'local'));
        $src = $anh->getFirstMediaUrl('tep');
        $bai = $this->bai(['noi_dung' => '<p>Truoc</p><img src="'.$src.'" alt="a">']);

        Livewire::test(EditBaiViet::class, ['record' => $bai->id])
            ->callAction(TestAction::make('anhKho')->schemaComponent('noi_dung'), ['anh_id' => $anh->id])
            ->assertHasNoActionErrors()
            ->assertDispatched('run-rich-editor-commands')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertStringContainsString('src="'.$src.'"', (string) $bai->refresh()->noi_dung);
        $this->assertTrue($anh->dangDung());
    }

    public function test_khong_co_quyen_thi_khong_mo_duoc(): void
    {
        $this->lamO('thungan.a01@example.com', 'A01');

        Livewire::test(ListBaiViet::class)->assertForbidden();
        Livewire::test(CreateBaiViet::class)->assertForbidden();
    }
}
