<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages\ViewDonHang;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PDOException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Hai nguoi xac nhan hai don co cung mon: MariaDB bao loi 1020 cho nguoi sau.
 * Dung DatabaseMigrations vi RefreshDatabase boc san mot giao dich, khi do Laravel khong thu lai.
 */
class XacNhanDonCungLucTest extends TestCase
{
    use DatabaseMigrations, TaoDonTrucTuyen;

    public function test_nguoi_xac_nhan_sau_duoc_thu_lai_thay_vi_gap_loi(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $don = $this->don('A02', [[$this->op, 2]]);
        $nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($nguoi);
        // Khoi dong panel nhu trang that: Filament boc moi nut trong mot giao dich.
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::bootCurrentPanel();

        $soLanLoi = 0;
        DB::listen(function (QueryExecuted $cau) use (&$soLanLoi): void {
            if ($soLanLoi === 0 && preg_match('/^update [`"]ton_kho[`"]/', $cau->sql) === 1) {
                $soLanLoi++;
                throw new PDOException("Record has changed since last read in table 'ton_kho'");
            }
        });

        Livewire::test(ViewDonHang::class, ['record' => $don->id])
            ->callAction('xacNhan', ['nguoi_giao_id' => $nguoi->id])
            ->assertNotified('Đã chuyển sang đang giao.');

        $this->assertSame([1, 3], [$soLanLoi, $this->ton('A02', $this->op)]);
        $this->assertSame(1, DB::table('bien_dong_kho')->where(['loai_chung_tu' => 'don_hang', 'chung_tu_id' => $don->id])->count());
    }
}
