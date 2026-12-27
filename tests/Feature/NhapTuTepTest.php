<?php

namespace Tests\Feature;

use App\Models\BienThe;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\SanPham\Actions\NhapTuTep;
use App\Modules\SanPham\Filament\Pages\NhapSanPhamTuTep;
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
 * Nhap san pham va ton dau ky tu tep (thay doi OpenSpec kho-14-nhap-tu-tep).
 */
class NhapTuTepTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<string> */
    private array $tep = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $cha = NhomHang::query()->create(['ten' => 'Áo', 'duong_dan' => 'ao']);
        NhomHang::query()->create(['ten' => 'Áo thun', 'duong_dan' => 'ao-thun', 'nhom_cha_id' => $cha->id]);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), $this->tep);
        parent::tearDown();
    }

    public function test_100_san_pham_nhap_du_ton_bang_so_kho_va_nhap_lai_bi_tu_choi(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $tep = $this->viet(array_map(fn (int $i): array => $this->dong($i), range(1, 100)));

        $this->assertSame(100, app(NhapTuTep::class)->ghi($tep, $this->donVi('A01'), $chu));

        $this->assertSame(100, SanPham::query()->where('trang_thai', 'ban_nhap')->count());
        $this->assertSame(100, BienThe::query()->count());
        $this->assertSame(array_sum(range(1, 100)), (int) DB::table('ton_kho')->sum('so_luong'));
        $soKho = DB::table('bien_dong_kho')->groupBy('bien_the_id')->selectRaw('bien_the_id, sum(so_luong) as tong')->pluck('tong', 'bien_the_id')->map(intval(...))->all();
        $this->assertEquals(DB::table('ton_kho')->pluck('so_luong', 'bien_the_id')->map(intval(...))->all(), $soKho);

        $lai = app(NhapTuTep::class)->doc($tep);
        $this->assertCount(100, $lai['loi']);
        $this->assertStringContainsString('đã có trong hệ thống', $lai['loi'][2][0]);
        try {
            app(NhapTuTep::class)->ghi($tep, $this->donVi('A01'), $chu);
            $this->fail('Nhập lại cùng tệp phải bị từ chối.');
        } catch (ValidationException) {
            $this->assertSame(100, SanPham::query()->count());
        }
    }

    public function test_mot_dong_sai_thi_khong_them_gi_va_chi_dung_dong(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $dong = array_map(fn (int $i): array => $this->dong($i), range(1, 5));
        $dong[3]['thue_suat'] = '7';
        // Dong trong giua tep khong lam lech so dong.
        array_splice($dong, 1, 0, [array_fill_keys(array_keys(NhapTuTep::COT), '')]);
        $tep = $this->viet($dong);

        $this->assertSame([6], array_keys(app(NhapTuTep::class)->doc($tep)['loi']));
        try {
            app(NhapTuTep::class)->ghi($tep, $this->donVi('A01'), $chu);
            $this->fail('Tệp sai phải bị từ chối.');
        } catch (ValidationException $loi) {
            $this->assertStringStartsWith('Dòng 6:', $loi->getMessage());
        }
        $this->assertSame(0, SanPham::query()->count());
        $this->assertSame(0, DB::table('ton_kho')->count());
    }

    public function test_gop_bien_the_nhan_thue_phan_tram_va_bao_loi_theo_dong(): void
    {
        $chu = $this->lamViec('chu@example.com', 'DN');
        $hai = [
            $this->dong(1, ['nhom' => 'Áo › Áo thun', 'ten' => 'Áo trơn', 'ten_tt1' => 'Màu', 'tt1' => 'Đỏ', 'ma_vach' => 8930000000001, 'thue_suat' => 0.08]),
            $this->dong(2, ['nhom' => 'Áo › Áo thun', 'ten' => 'Áo trơn', 'ten_tt1' => 'Màu', 'tt1' => 'Đen', 'thue_suat' => '8%', 'so_luong' => '']),
        ];

        $this->assertSame(1, app(NhapTuTep::class)->ghi($this->viet($hai), $this->donVi('A01'), $chu));
        $sp = SanPham::query()->firstOrFail();
        $this->assertSame(['ao-tron', '8', 2], [$sp->duong_dan, $sp->thue_suat, $sp->bienThe()->count()]);
        $this->assertSame('8930000000001', $sp->bienThe()->where('ma_hang', 'SP-1')->value('ma_vach'));

        $loi = app(NhapTuTep::class)->doc($this->viet([
            $this->dong(3),
            $this->dong(4, ['ma_hang' => 'sp-3']),
            $this->dong(5, ['ma_hang' => 'sp-1']),
            $this->dong(6, ['nhom' => 'Không có']),
            $this->dong(7, ['gia_ban' => '1.000', 'gia_von' => '']),
            $this->dong(8, ['ten' => 'Sản phẩm 3']),
        ]))['loi'];
        $this->assertSame([3, 4, 5, 6, 7], array_keys($loi));

        $this->assertArrayHasKey(0, app(NhapTuTep::class)->doc(__FILE__)['loi']);
    }

    public function test_quyen(): void
    {
        $tepCoTon = $this->viet([$this->dong(1)]);

        $thuNgan = $this->lamViec('thungan.a01@example.com', 'A01');
        $this->get('/admin/san-pham/nhap-tu-tep')->assertForbidden();
        $this->assertBiChan(fn () => app(NhapTuTep::class)->ghi($tepCoTon, $this->donVi('A01'), $thuNgan));

        $thuKho = $this->lamViec('thukho.a01@example.com', 'A01');
        $this->assertBiChan(fn () => app(NhapTuTep::class)->ghi($tepCoTon, $this->donVi('A01'), $thuKho));
        $this->assertSame(0, SanPham::query()->count());
        $this->assertSame(1, app(NhapTuTep::class)->ghi($this->viet([$this->dong(2, ['so_luong' => ''])]), null, $thuKho));
    }

    public function test_trang_xem_truoc_roi_moi_nhap(): void
    {
        $this->lamViec('chu@example.com', 'DN');
        $sai = $this->viet([$this->dong(1, ['gia_ban' => ''])]);
        $dung = $this->viet([$this->dong(1)]);
        $tai = fn (string $tep): UploadedFile => UploadedFile::fake()->createWithContent('hang.xlsx', (string) file_get_contents($tep));

        Livewire::test(NhapSanPhamTuTep::class)
            ->set('tep', $tai($sai))
            ->assertSee('Có 1 dòng sai')
            ->assertSee('Thiếu giá bán.')
            ->assertSeeHtml('disabled="disabled"')
            ->set('tep', $tai($dung))
            ->assertSee('Chọn nơi nhập tồn.')
            ->set('donViId', $this->donVi('A01')->id)
            ->assertDontSeeHtml('disabled="disabled"')
            ->call('nhap')
            ->assertNotified('Đã nhập 1 sản phẩm.')
            ->call('taiMau')
            ->assertFileDownloaded('mau-nhap-san-pham.xlsx');

        $this->assertSame(1, SanPham::query()->count());
    }

    /**
     * @param  array<string, mixed>  $doi
     * @return array<string, mixed>
     */
    private function dong(int $i, array $doi = []): array
    {
        return array_replace(array_fill_keys(array_keys(NhapTuTep::COT), ''), [
            'ten' => "Sản phẩm {$i}", 'ma_hang' => "SP-{$i}", 'gia_ban' => 1000, 'thue_suat' => '10', 'so_luong' => $i, 'gia_von' => 500,
        ], $doi);
    }

    /** @param  list<array<string, mixed>>  $dong */
    private function viet(array $dong): string
    {
        $duongDan = $this->tep[] = (string) tempnam(sys_get_temp_dir(), 'kho14');
        $viet = new Writer;
        $viet->openToFile($duongDan);
        $viet->addRow(Row::fromValues(array_values(NhapTuTep::COT)));
        foreach ($dong as $d) {
            $viet->addRow(Row::fromValues(array_values($d)));
        }
        $viet->close();

        return $duongDan;
    }

    private function assertBiChan(callable $goi): void
    {
        try {
            $goi();
            $this->fail('Phải bị chặn.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }
    }

    private function donVi(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }

    private function lamViec(string $email, string $maDonVi): User
    {
        $nguoi = User::query()->where('email', $email)->firstOrFail();
        $nguoi->workAt($this->donVi($maDonVi));
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
