<?php

namespace Tests\Feature;

use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Dau trang gon va so dien thoai ho tro o chan trang (the WEB-20).
 */
class DauChanTrangTest extends TestCase
{
    use RefreshDatabase;

    public function test_nut_ngon_ngu_va_sang_toi_nam_o_chan_trang(): void
    {
        config(['ngon-ngu.bat' => true]);

        $html = (string) $this->get(route('home'))->assertOk()->getContent();
        $dau = strstr(strstr($html, '<header class="dau-trang">'), '</header>', true);
        $chan = strstr($html, '<footer class="chan-trang">');

        foreach (['data-ngon-ngu', 'data-giao-dien'] as $nut) {
            $this->assertStringNotContainsString($nut, $dau);
            $this->assertStringContainsString($nut, $chan);
        }
    }

    public function test_so_ho_tro_chi_hien_khi_da_dien(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail()
            ->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());

        $this->get(route('home'))->assertOk()->assertDontSee('chan-trang__ho-tro');

        $trang = Livewire::actingAs($chu)->test(ManageBusinessSettings::class);
        $trang->fillForm(['so_dien_thoai_ho_tro' => 'goi toi nhe'])->call('save')->assertHasFormErrors(['so_dien_thoai_ho_tro']);
        $trang->fillForm(['so_dien_thoai_ho_tro' => '1900 0000'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('1900 0000', app(BusinessSettings::class)->refresh()->so_dien_thoai_ho_tro);
        $this->get(route('home'))->assertSee('href="tel:19000000">1900 0000</a>', false);
    }
}
