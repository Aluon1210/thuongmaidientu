<?php

namespace Tests\Feature;

use App\Modules\KhachHang\Actions\GuiThuTriAn;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\KhachHang\Notifications\ThuTriAn;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\GuiThu;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

/**
 * Ham gui thu dung chung (the NM-11).
 */
class GuiThuTest extends TestCase
{
    use RefreshDatabase;

    public function test_gui_cho_nguoi_hop_le_va_khong_gui_trung(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'a@example.com']);
        $nghi = User::factory()->create(['is_active' => false]);

        $so = GuiThu::toi([$user, $nghi, 'A@Example.com', ' b@example.com ', 'b@example.com', 'sai-dang', ''], $this->thu());

        $this->assertSame(2, $so);
        Notification::assertSentToTimes($user, ThuTriAn::class, 1);
        Notification::assertNotSentTo($nghi, ThuTriAn::class);
        Notification::assertSentOnDemandTimes(ThuTriAn::class, 1);
    }

    public function test_giao_dich_quay_lui_thi_khong_co_thu_con_xong_thi_co(): void
    {
        Notification::fake();

        try {
            DB::transaction(function (): void {
                GuiThu::toi('a@example.com', $this->thu());
                throw new RuntimeException('hong');
            });
        } catch (RuntimeException) {
        }
        Notification::assertNothingSent();

        DB::transaction(function (): void {
            $this->assertSame(1, GuiThu::toi('a@example.com', $this->thu()));
            Notification::assertNothingSent();
        });
        Notification::assertSentOnDemandTimes(ThuTriAn::class, 1);
    }

    public function test_loi_gui_chi_ghi_nhat_ky_viec_chinh_van_xong(): void
    {
        Exceptions::fake();
        config(['queue.default' => 'khong-co']);

        $this->assertSame(0, GuiThu::toi('a@example.com', $this->thu()));
        Exceptions::assertReportedCount(1);

        DB::transaction(function (): void {
            GuiThu::toi('a@example.com', $this->thu());
            User::factory()->create(['email' => 'viec-chinh@example.com']);
        });
        $this->assertDatabaseHas('users', ['email' => 'viec-chinh@example.com']);
        Exceptions::assertReportedCount(2);
    }

    public function test_may_chu_thu_hong_thi_khong_nem_loi(): void
    {
        Exceptions::fake();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $khach = KhachHang::query()->forceCreate(['so_dien_thoai' => '0900000001', 'ten' => 'An', 'email' => 'k@example.com']);

        $this->assertSame(0, GuiThu::toi('k@example.com', new ThuTriAn($khach->id, ThuTriAn::SINH_NHAT)));
        Exceptions::assertReported(TransportException::class);
        Exceptions::assertReportedCount(1);
    }

    public function test_thu_sinh_nhat_gui_hong_thi_lan_sau_gui_lai(): void
    {
        Exceptions::fake();
        KhachHang::query()->forceCreate(['so_dien_thoai' => '0900000001', 'ten' => 'An', 'email' => 'k@example.com', 'ngay_sinh' => '1990-03-01']);
        $hom = CarbonImmutable::create(2027, 3, 1, 8);

        config(['queue.default' => 'khong-co']);
        $this->assertSame(0, app(GuiThuTriAn::class)->sinhNhat($hom));
        $this->assertSame(0, DB::table('thu_da_gui')->count());

        config(['queue.default' => 'sync']);
        Notification::fake();
        $this->assertSame(1, app(GuiThuTriAn::class)->sinhNhat($hom));
    }

    public function test_cho_cua_hang_gui_nguoi_co_quyen_khong_co_ai_thi_gui_chu(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Notification::fake();
        $donVi = fn (string $ma): int => (int) OrgUnit::query()->where('code', $ma)->value('id');
        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail();
        $quanLy = User::query()->where('email', 'ql.a01@example.com')->firstOrFail();

        $this->assertSame(2, GuiThu::choCuaHang($donVi('A01'), 'XuLy:DonHang', $this->thu()));
        Notification::assertSentTo($quanLy, ThuTriAn::class);
        Notification::assertNotSentTo($chu, ThuTriAn::class);
        Notification::assertNotSentTo(User::query()->where('email', 'thukho.a01@example.com')->firstOrFail(), ThuTriAn::class);

        $this->assertSame(1, GuiThu::choCuaHang($donVi('A01'), 'Khong:CoQuyen', $this->thu()));
        Notification::assertSentTo($chu, ThuTriAn::class);
        Notification::assertSentOnDemandTimes(ThuTriAn::class, 0);
        $this->assertSame([], Notification::sentNotifications()[AnonymousNotifiable::class] ?? []);
    }

    private function thu(): ThuTriAn
    {
        return new ThuTriAn(1, ThuTriAn::SINH_NHAT);
    }
}
