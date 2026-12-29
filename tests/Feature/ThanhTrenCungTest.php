<?php

namespace Tests\Feature;

use App\Filament\Resources\SanPham\SanPhamResource;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** VH-18: tren dien thoai chon don vi nam o thanh ben, chon ngon ngu nam trong menu tai khoan. */
class ThanhTrenCungTest extends TestCase
{
    use RefreshDatabase;

    public function test_chon_don_vi_co_o_thanh_ben_va_nhan_la_tieng_viet(): void
    {
        config(['ngon-ngu.bat' => true]);
        $this->withoutVite();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->actingAs(User::where('email', 'chu@example.com')->firstOrFail());

        $this->get('/admin')->assertOk()
            ->assertSeeInOrder(['dv-thanh-ben', 'fi-sidebar-nav-groups'], false)
            ->assertSee('nn--tai-khoan', false);

        $this->assertSame('Sản phẩm', SanPhamResource::getTitleCasePluralModelLabel());
        $this->assertSame(
            'Thông báo, 2 thông báo chưa đọc',
            trans_choice('filament-panels::layout.actions.open_database_notifications.label_with_unread_count', 2, ['count' => 2]),
        );
    }
}
