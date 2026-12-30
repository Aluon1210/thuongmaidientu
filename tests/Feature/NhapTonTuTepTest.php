<?php

namespace Tests\Feature;

use App\Models\SanPham;
use App\Modules\Kho\Actions\NhapTonTuTep;
use App\Modules\Kho\Filament\Pages\NhapTonDauKyTuTep;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

/**
 * Nhap ton dau ky tu tep cho bien the da co (thay doi OpenSpec nhap-ton-dau-ky-tu-tep).
 */
class NhapTonTuTepTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tep = [];

    /** @var array<string, int> id bien the theo ma hang */
    private array $id = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $sp = SanPham::query()->create(['ten' => 'Cốc', 'duong_dan' => 'coc', 'thue_suat' => '10']);
        foreach (['C-1' => '0893001', 'C-2' => null] as $ma => $vach) {
            $this->id[$ma] = $sp->bienThe()->create(['ma_hang' => $ma, 'ma_vach' => $vach, 'thuoc_tinh_1' => $ma])->id;
            $this->datGia($this->id[$ma], 1000);
        }
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->tep);
        parent::tearDown();
    }

    public function test_tep_dung_ghi_ton_bang_so_kho_va_nhap_lan_hai_bi_tu_choi(): void
    {
        $ql = $this->nguoi('ql.a01@example.com');
        // Nhan ca ma vach va ma hang khac hoa thuong; dong ton 0 do chon hang khong chan.
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01')->id, 'bien_the_id' => $this->id['C-2'], 'so_luong' => 0, 'gia_von_binh_quan' => 0]);
        $tep = $this->viet([['0893001', 5, 700], ['c-2', 3, 0]]);

        $this->assertSame(2, app(NhapTonTuTep::class)->ghi($tep, $this->donVi('A01'), $ql));
        $this->assertEquals([$this->id['C-1'] => 5, $this->id['C-2'] => 3], DB::table('ton_kho')->pluck('so_luong', 'bien_the_id')->all());
        $this->assertSame(8, (int) DB::table('bien_dong_kho')->sum('so_luong'));

        $this->assertBiTuChoi($tep, $ql, 'Dòng 2: Mặt hàng đã có tồn');
        $this->assertSame(8, (int) DB::table('ton_kho')->sum('so_luong'));
    }

    public function test_dong_sai_bao_dung_dong_va_khong_ghi_gi(): void
    {
        $chu = $this->nguoi('chu@example.com');
        $tep = $this->viet([['C-1', 5, 700], ['KHONG-CO', 1, 1], ['C-2', -2, 1], ['0893001', 1, 1], ['C-2', 1, ''], ['', 1, 1]]);

        $loi = app(NhapTonTuTep::class)->doc($tep, $this->donVi('A01'))['loi'];
        $this->assertSame([3, 4, 5, 6, 7], array_keys($loi));
        $this->assertStringContainsString('Trùng mặt hàng với dòng 2', $loi[5][0]);
        $this->assertBiTuChoi($tep, $chu, 'Dòng 3:');
        $this->assertSame(0, DB::table('ton_kho')->count());
        $this->assertArrayHasKey(0, app(NhapTonTuTep::class)->doc(__FILE__, null)['loi']);
    }

    public function test_hang_da_co_bien_dong_thi_ca_tep_khong_ghi(): void
    {
        $chu = $this->nguoi('chu@example.com');
        app(NhapTonTuTep::class)->ghi($this->viet([['C-2', 1, 1]]), $this->donVi('A01'), $chu);
        // Ban het: ton 0 nhung da co nhap xuat.
        DB::table('ton_kho')->update(['so_luong' => 0]);

        $this->assertBiTuChoi($this->viet([['C-1', 5, 700], ['C-2', 2, 1]]), $chu, 'Dòng 3: Mặt hàng đã có tồn');
        $this->assertSame(1, DB::table('bien_dong_kho')->count());
    }

    public function test_quyen_va_pham_vi(): void
    {
        $tep = $this->viet([['C-1', 5, 700]]);
        foreach (['thukho.a01@example.com', 'thungan.a01@example.com', 'ketoan@example.com'] as $email) {
            $this->assertBiChan($tep, $this->nguoi($email), 'A01');
            $this->assertSame([], app(NhapTonTuTep::class)->noiNhap($this->nguoi($email)));
        }
        $this->assertBiChan($tep, $this->nguoi('ql.a01@example.com'), 'A02');
        $this->assertBiChan($tep, $this->nguoi('ql.chuoib@example.com'), 'A01');
        $this->assertSame(0, DB::table('ton_kho')->count());

        $this->assertSame(1, app(NhapTonTuTep::class)->ghi($tep, $this->donVi('A01'), $this->nguoi('ql.chuoia@example.com')));
    }

    public function test_trang_xem_truoc_roi_moi_ghi(): void
    {
        $this->lamViec('thukho.a01@example.com', 'A01');
        $this->get('/admin/nhap-ton-dau-ky')->assertForbidden();

        $this->lamViec('ql.a01@example.com', 'A01');
        $tai = fn (string $tep): UploadedFile => UploadedFile::fake()->createWithContent('ton.xlsx', (string) file_get_contents($tep));

        Livewire::test(NhapTonDauKyTuTep::class)
            ->set('tep', $tai($this->viet([['KHONG-CO', 1, 1]])))
            ->assertSee('Có 1 dòng sai')
            ->assertSeeHtml('disabled="disabled"')
            ->set('tep', $tai($this->viet([['C-1', 5, 700]])))
            ->assertSee('Chọn nơi nhập tồn.')
            ->set('donViId', $this->donVi('A01')->id)
            ->assertSee('1 dòng, tổng số lượng 5, tổng giá trị 3.500 đ')
            ->assertDontSeeHtml('disabled="disabled"')
            ->call('nhap')
            ->assertNotified('Đã ghi tồn đầu kỳ cho 1 mặt hàng.')
            ->call('taiMau')
            ->assertFileDownloaded('mau-nhap-ton-dau-ky.xlsx');

        $this->assertSame(5, (int) DB::table('ton_kho')->sum('so_luong'));
    }

    /** @param  list<array{string, int|string, int|string}>  $dong */
    private function viet(array $dong): string
    {
        $duongDan = $this->tep[] = (string) tempnam(sys_get_temp_dir(), 'ton');
        $viet = new Writer;
        $viet->openToFile($duongDan);
        $viet->addRow(Row::fromValues(array_values(NhapTonTuTep::COT)));
        foreach ($dong as $d) {
            $viet->addRow(Row::fromValues($d));
        }
        $viet->close();

        return $duongDan;
    }

    private function assertBiTuChoi(string $tep, User $nguoi, string $cau): void
    {
        try {
            app(NhapTonTuTep::class)->ghi($tep, $this->donVi('A01'), $nguoi);
            $this->fail('Phải bị từ chối.');
        } catch (ValidationException $loi) {
            $this->assertStringStartsWith($cau, $loi->getMessage());
        }
    }

    private function assertBiChan(string $tep, User $nguoi, string $maDonVi): void
    {
        try {
            app(NhapTonTuTep::class)->ghi($tep, $this->donVi($maDonVi), $nguoi);
            $this->fail('Phải bị chặn.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function donVi(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    private function nguoi(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function lamViec(string $email, string $maDonVi): void
    {
        $nguoi = $this->nguoi($email);
        $nguoi->workAt($this->donVi($maDonVi));
        $this->actingAs($nguoi);
    }
}
