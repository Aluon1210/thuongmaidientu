<?php

namespace Tests;

use App\Models\GiaBanTheoNuoc;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Fortify\Features;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    // Cong tac nhan don mac dinh tat; phan lon kiem thu can trang web dang nhan don.
    protected bool $batNhanDon = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->batNhanDon && Schema::hasTable('settings')) {
            DB::table('settings')->where('name', 'nhan_don_truc_tuyen')->update(['payload' => 'true']);
        }
    }

    // Kiem thu xoa sach bang truoc khi chay: khong bao gio duoc tro vao co so du lieu dung chung.
    public function createApplication()
    {
        $app = parent::createApplication();
        $ten = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if ($ten !== ':memory:' && ! str_ends_with($ten, '_kiem_thu')) {
            throw new RuntimeException("Kiểm thử chỉ chạy trên :memory: hoặc cơ sở dữ liệu *_kiem_thu, không chạy trên {$ten}.");
        }

        return $app;
    }

    /** Dat gia ban cua bien the o mot nuoc (mac dinh Viet Nam). */
    protected function datGia(int $bienThe, int $gia, string $nuoc = 'VN'): void
    {
        DB::table('gia_ban_theo_nuoc')->updateOrInsert(
            ['bien_the_id' => $bienThe, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc($nuoc)],
            ['gia_ban' => $gia],
        );
    }

    protected function giaCua(int $bienThe, string $nuoc = 'VN'): int
    {
        return (int) DB::table('gia_ban_theo_nuoc')->where('bien_the_id', $bienThe)->where('quoc_gia_id', GiaBanTheoNuoc::idNuoc($nuoc))->value('gia_ban');
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
