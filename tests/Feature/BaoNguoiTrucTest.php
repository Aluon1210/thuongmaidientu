<?php

namespace Tests\Feature;

use App\Modules\HoaDonVanHanh\Jobs\GhiNhipHangDoi;
use App\Modules\HoaDonVanHanh\Notifications\CanhBaoNguoiTruc;
use App\Modules\HoaDonVanHanh\Support\KiemNhipHangDoi;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Tests\TestCase;

/** Thu bao su co cho nguoi truc (the VH-04). */
class BaoNguoiTrucTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.nguoi_truc.email' => 'truc@example.com, truc2@example.com']);
        Notification::fake();
    }

    public function test_ba_su_co_ra_ba_thu_cho_tung_nguoi_truc(): void
    {
        Route::get('/loi-thu', fn () => throw new RuntimeException('hong may chu'));
        $this->get('/loi-thu')->assertStatus(500);
        Event::dispatch(new UnhealthyBackupWasFound('local', 'khoinghiep', collect([['check' => 'MaximumAgeInDays', 'message' => 'qua cu']])));
        rescue(fn () => dispatch_sync(new ViecHongThu), report: false);

        $this->assertSame(['Lỗi máy chủ: RuntimeException', 'Bản sao lưu không đạt kiểm tra', 'Việc hàng đợi hỏng: ViecHongThu'],
            array_values(array_unique($this->tieuDe())));
        Notification::assertSentOnDemandTimes(CanhBaoNguoiTruc::class, 6);
    }

    public function test_loi_lap_100_lan_chi_gui_mot_thu_va_mot_thu_tong_ket(): void
    {
        for ($i = 0; $i < 100; $i++) {
            report(new RuntimeException('lap'));
        }
        Notification::assertSentOnDemandTimes(CanhBaoNguoiTruc::class, 2);

        $this->travel(16)->minutes();
        Queue::fake();
        KiemNhipHangDoi::chay();

        Notification::assertSentOnDemandTimes(CanhBaoNguoiTruc::class, 4);
        Notification::assertSentOnDemand(CanhBaoNguoiTruc::class, fn (CanhBaoNguoiTruc $t) => str_contains(implode($t->dong), 'lặp thêm 99 lần'));
    }

    public function test_thu_khong_mang_du_lieu_nhay_cam(): void
    {
        report(new RuntimeException("password=Bimat123 mật khẩu: Kin456 CCCD 079 203 001 234, the 4111111111111111 'gia-tri-rieng' an@example.com (SQL: select Bimat789)\nBimat000"));

        Notification::assertSentOnDemand(CanhBaoNguoiTruc::class, function (CanhBaoNguoiTruc $t): bool {
            $thu = $t->toMail()->render()->toHtml();
            foreach (['Bimat', 'Kin456', '079', '001 234', '4111', 'gia-tri-rieng', 'an@example'] as $cam) {
                $this->assertStringNotContainsString($cam, implode($t->dong), $cam);
                $this->assertStringNotContainsString($cam, $thu, $cam);
            }

            return true;
        });
    }

    public function test_bo_qua_404_403_va_loi_kiem_du_lieu(): void
    {
        report(new ModelNotFoundException);
        report(ValidationException::withMessages(['a' => 'sai']));
        $this->get('/khong-co-trang-nay')->assertNotFound();
        Route::get('/cam-thu', fn () => abort(403));
        $this->get('/cam-thu')->assertForbidden();

        Notification::assertNothingSent();
    }

    public function test_hang_doi_dung_thi_bao(): void
    {
        Queue::fake();
        KiemNhipHangDoi::chay();
        Notification::assertNothingSent();
        Queue::assertPushed(GhiNhipHangDoi::class);

        $this->travel(20)->minutes();
        KiemNhipHangDoi::chay();

        $this->assertSame(['Hàng đợi dừng'], array_values(array_unique($this->tieuDe())));
    }

    public function test_may_chu_thu_hong_khong_gay_vong_lap(): void
    {
        Notification::swap(app()->make(ChannelManager::class));
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);

        report(new RuntimeException('hong'));

        $this->addToAssertionCount(1);
    }

    /** @return list<string> */
    private function tieuDe(): array
    {
        $tieuDe = [];
        Notification::assertSentOnDemand(CanhBaoNguoiTruc::class, function (CanhBaoNguoiTruc $t) use (&$tieuDe): bool {
            $tieuDe[] = $t->tieuDe;

            return true;
        });

        return $tieuDe;
    }
}

class ViecHongThu implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        throw new RuntimeException('viec hong');
    }
}
