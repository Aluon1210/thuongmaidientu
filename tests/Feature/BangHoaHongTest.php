<?php

namespace Tests\Feature;

use App\Modules\BaoCao\Filament\Pages\BangHoaHong;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\BaoCao\Support\TongHopHoaHong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/**
 * Bang hoa hong va tep Excel cho ke toan (the BC-09).
 */
class BangHoaHongTest extends TestCase
{
    use RefreshDatabase;

    private OrgUnit $a01;

    private OrgUnit $b01;

    private User $banA;

    private User $banB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-03-15 10:00:00');
        Storage::fake('local');

        [$this->a01, $this->b01] = [OrgUnit::query()->where('code', 'A01')->firstOrFail(), OrgUnit::query()->where('code', 'B01')->firstOrFail()];
        $this->banA = User::query()->where('email', 'ql.a01@example.com')->firstOrFail();
        $this->banB = User::query()->where('email', 'ql.chuoia@example.com')->firstOrFail();
        $this->banA->update(['name' => '=1+1']);

        // Dong hoa_hong dung tay: chi can so, khong can don that.
        // SQLite khong tat duoc khoa ngoai giua giao dich cua RefreshDatabase nen hoan den luc commit.
        DB::getDriverName() === 'sqlite' ? DB::statement('PRAGMA defer_foreign_keys = ON') : Schema::disableForeignKeyConstraints();
        $this->dong($this->banA, $this->a01, 'ban', 900_000, 45_000, '2026-03-02 03:00:00');
        $this->dong($this->banA, $this->a01, 'tra_hang', -450_000, -22_500, '2026-03-05 03:00:00');
        // 23:30 ngay 28/02 gio UTC la 06:30 ngay 01/03 gio Viet Nam.
        $this->dong($this->banB, $this->b01, 'huy_don', -100_000, -5_000, '2026-02-28 23:30:00');
        $this->dong($this->banB, $this->b01, 'ban', 700_000, 35_000, '2026-02-10 03:00:00');
    }

    private function dong(User $nguoi, OrgUnit $donVi, string $loai, int $coSo, int $soTien, string $luc): void
    {
        static $so = 0;
        $so++;
        DB::table('hoa_hong')->insert([
            'don_hang_id' => $so, 'chi_tiet_don_hang_id' => $so, 'loai' => $loai, 'nguoi_ban_id' => $nguoi->id,
            'don_vi_id' => $donVi->id, 'kieu' => 'phan_tram', 'muc' => 500, 'so_luong' => 1, 'co_so' => $coSo,
            'so_tien' => $soTien, 'ghi_nhan_luc' => $luc,
        ]);
    }

    private function dangNhap(string $email): User
    {
        $user = User::query()->where('email', $email)->firstOrFail();
        $this->actingAs($user->workAt(OrgUnit::query()->findOrFail($user->assignments()->orderBy('org_unit_id')->value('org_unit_id'))));

        return $user;
    }

    /** @return list<list<mixed>> */
    private function docTep(): array
    {
        $export = Export::query()->latest('id')->firstOrFail();
        $reader = new Reader;
        $reader->open($export->getFileDisk()->path($export->getFilePath().'.xlsx'));
        $dong = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $dong[] = $row->toArray();
            }
        }
        $reader->close();

        return $dong;
    }

    public function test_tep_co_tong_bang_man_hinh_dong_am_va_ten_khong_thanh_cong_thuc(): void
    {
        $this->dangNhap('ketoan@example.com');

        $trang = Livewire::test(BangHoaHong::class)
            ->assertCanSeeTableRecords(TongHopHoaHong::truyVan('2026-03')->get())
            ->assertCountTableRecords(2)
            ->assertTableColumnSummarySet('doanh_so', 'tong', 350_000)
            ->assertTableColumnSummarySet('tien_hoa_hong', 'tong', 17_500);
        $trang->callAction(TestAction::make(ExportAction::class)->table())->assertNotified('Đã xuất bảng hoa hồng');

        $tep = $this->docTep();
        $this->assertSame(['Nhân viên', 'Cửa hàng', 'Doanh số (₫)', 'Hoa hồng (₫)'], $tep[0]);
        $theoTen = array_column($tep, null, 0);
        // So tam tinh cua BC-10 phai bang dong cua nguoi do trong tep.
        $this->assertSame(22_500, BaoCaoBanHang::hoaHongCaNhanThang($this->banA, CarbonImmutable::now('Asia/Ho_Chi_Minh')));
        $this->assertSame(['=1+1', $this->a01->name, 450_000, 22_500], $theoTen['=1+1']);
        $this->assertSame([$this->banB->name, $this->b01->name, -100_000, -5_000], $theoTen[$this->banB->name]);
        $this->assertSame(['Tổng', '', 350_000, 17_500], $tep[3]);
        $this->assertCount(4, $tep);
    }

    public function test_quan_ly_chi_thay_va_chi_xuat_pham_vi_cua_minh(): void
    {
        $this->dangNhap('ql.a01@example.com');

        Livewire::test(BangHoaHong::class)
            ->assertCountTableRecords(1)
            ->callAction(TestAction::make(ExportAction::class)->table());

        $tep = $this->docTep();
        $this->assertCount(3, $tep);
        $this->assertSame(['Tổng', '', 450_000, 22_500], $tep[2]);
    }

    public function test_thang_khong_co_so_thi_khong_xuat(): void
    {
        $this->dangNhap('ketoan@example.com');

        Livewire::test(BangHoaHong::class)
            ->filterTable('ky', ['thang' => '2025-01'])
            ->assertCountTableRecords(0)
            ->callAction(TestAction::make(ExportAction::class)->table())
            ->assertNotified('Tháng này chưa có hoa hồng để xuất.');

        $this->assertSame(0, Export::query()->count());
    }

    public function test_chi_nguoi_xuat_tai_duoc_tep(): void
    {
        $this->dangNhap('ketoan@example.com');
        Livewire::test(BangHoaHong::class)->callAction(TestAction::make(ExportAction::class)->table());
        $url = route('filament.exports.download', ['export' => Export::query()->firstOrFail(), 'format' => 'xlsx'], absolute: false);

        $this->get($url)->assertOk()->assertDownload('hoa-hong-2026-03.xlsx');
        $this->flushSession();
        $this->dangNhap('ql.a01@example.com');
        $this->get($url)->assertForbidden();
    }

    public function test_khong_co_quyen_khong_vao_duoc(): void
    {
        $this->dangNhap('thukho.a01@example.com');

        $this->get(BangHoaHong::getUrl())->assertForbidden();
        Livewire::test(BangHoaHong::class)->assertForbidden();
    }
}
