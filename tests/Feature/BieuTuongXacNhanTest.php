<?php

namespace Tests\Feature;

use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bieu tuong xac nhan cua co quan quan ly o chan trang (the WEB-02).
 */
class BieuTuongXacNhanTest extends TestCase
{
    use RefreshDatabase;

    private User $chu;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->chu = User::query()->where('email', 'chu@example.com')->firstOrFail()
            ->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
    }

    public function test_chua_dien_du_thi_chan_trang_khong_hien(): void
    {
        $this->get('/')->assertOk()->assertDontSee('chan-trang__xac-nhan');

        app(BusinessSettings::class)->fill(['xac_nhan_lien_ket' => 'https://example.com/xac-nhan'])->save();

        $this->get('/')->assertDontSee('chan-trang__xac-nhan');
    }

    public function test_chu_dien_du_thi_hien_dung_lien_ket_mo_tab_moi(): void
    {
        Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class)
            ->fillForm([
                'xac_nhan_lien_ket' => 'https://example.com/xac-nhan',
                'xac_nhan_anh' => UploadedFile::fake()->image('dau.png', 160, 60),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $anh = app(BusinessSettings::class)->refresh()->xac_nhan_anh;
        Storage::disk('public')->assertExists($anh);

        $this->get('/')
            ->assertSee('href="https://example.com/xac-nhan" target="_blank" rel="noopener noreferrer"', false)
            ->assertSee(Storage::disk('public')->url($anh), false)
            ->assertSee('alt="Biểu tượng xác nhận của cơ quan quản lý', false);
    }

    public function test_lien_ket_sai_hoac_thieu_anh_thi_khong_luu(): void
    {
        Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class)
            ->fillForm(['xac_nhan_lien_ket' => 'javascript://alert(1)'])
            ->call('save')
            ->assertHasFormErrors(['xac_nhan_lien_ket', 'xac_nhan_anh']);
    }

    public function test_khong_co_quyen_cai_dat_thi_khong_vao_duoc(): void
    {
        $nguoiKhac = User::factory()->create();

        Livewire::actingAs($nguoiKhac)->test(ManageBusinessSettings::class)->assertForbidden();
    }
}
