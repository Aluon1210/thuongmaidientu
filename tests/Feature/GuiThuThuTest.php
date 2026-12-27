<?php

namespace Tests\Feature;

use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Notifications\ThuKiemTra;
use App\Modules\Nen\Support\GuiThu;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * Nut "Gui thu thu" o trang Cai dat (the WEB-06).
 */
class GuiThuThuTest extends TestCase
{
    use RefreshDatabase;

    private User $chu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->chu = User::query()->where('email', 'chu@example.com')->firstOrFail()
            ->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
    }

    public function test_gui_ngay_toi_dia_chi_dien_san_hoac_go_vao(): void
    {
        config(['mail.default' => 'smtp', 'queue.default' => 'khong-co']);
        Notification::fake();

        Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class)
            ->mountAction('guiThuThu')
            ->assertActionDataSet(['email' => 'chu@example.com'])
            ->setActionData(['email' => 'thu@example.com'])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Đã gửi thư thử tới thu@example.com');

        Notification::assertSentOnDemand(ThuKiemTra::class, fn ($thu, $kenh, AnonymousNotifiable $ai): bool => $ai->routes['mail'] === 'thu@example.com');
    }

    public function test_may_chu_thu_loi_thi_bao_tieng_viet_khong_lo_mat_khau(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp']);
        Mail::shouldReceive('mailer')->andThrow(new TransportException('Failed to authenticate on SMTP server with username "bi-mat"'));

        Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class)
            ->callAction('guiThuThu', ['email' => 'thu@example.com'])
            ->assertNotified('Chưa gửi được thư')
            ->assertDontSee('bi-mat');

        Exceptions::assertReported(TransportException::class);
    }

    public function test_khong_noi_duoc_may_chu_that_su(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class)
            ->callAction('guiThuThu', ['email' => 'thu@example.com'])
            ->assertNotified('Chưa gửi được thư');

        Exceptions::assertReported(TransportException::class);
    }

    public function test_toi_da_nam_lan_trong_muoi_phut(): void
    {
        config(['mail.default' => 'smtp']);
        Notification::fake();
        $trang = Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class);

        foreach (range(1, 6) as $lan) {
            $trang->callAction('guiThuThu', ['email' => 'thu@example.com']);
        }
        Notification::assertSentOnDemandTimes(ThuKiemTra::class, 5);

        $this->travel(11)->minutes();
        $trang->callAction('guiThuThu', ['email' => 'thu@example.com']);
        Notification::assertSentOnDemandTimes(ThuKiemTra::class, 6);
    }

    public function test_khong_co_quyen_thi_may_chu_chan(): void
    {
        Notification::fake();

        Livewire::actingAs(User::factory()->create())->test(ManageBusinessSettings::class)->assertForbidden();

        // Mat quyen sau khi da mo trang: goi thang phia may chu cung khong gui.
        $trang = Livewire::actingAs($this->chu)->test(ManageBusinessSettings::class);
        $this->actingAs(User::factory()->create());
        $trang->call('mountAction', 'guiThuThu')->call('callMountedAction');

        Notification::assertNothingSent();
    }

    public function test_moi_thu_dung_chung_nguoi_gui_trong_cau_hinh(): void
    {
        config(['mail.from' => ['address' => 'gui@example.com', 'name' => 'Cửa hàng A']]);
        Mail::purge('array');

        GuiThu::thu('thu@example.com');

        $tu = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getFrom()[0];
        $this->assertSame(['gui@example.com', 'Cửa hàng A'], [$tu->getAddress(), $tu->getName()]);
    }
}
