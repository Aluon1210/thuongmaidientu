<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DuLieuMauBanHangSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Kich ban van hanh mau (change bo-sung-anh-va-du-lieu-mau). */
class DuLieuMauBanHangTest extends TestCase
{
    use RefreshDatabase;

    private const BANG = ['san_pham', 'bien_the', 'users', 'khach_hang', 'model_has_roles', 'nha_cung_cap', 'anh', 'media', 'phieu_nhap_hang',
        'phieu_chuyen_kho', 'don_hang', 'thanh_toan', 'ca_lam', 'phieu_bao_hanh', 'bien_dong_kho', 'activity_log'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
        config(['du-lieu-mau.mat_khau' => 'mat-khau-thu']);
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_tao_du_kich_ban_va_chay_lai_khong_tao_trung(): void
    {
        $this->seed(DuLieuMauBanHangSeeder::class);

        $this->assertSame(200, DB::table('san_pham')->where('duong_dan', 'like', 'mau-%')->whereNotNull('anh_dai_dien_id')->count());
        $this->assertSame(100, DB::table('khach_hang')->join('users', 'users.id', '=', 'khach_hang.tai_khoan_id')->where('users.email', 'like', 'user%@example.test')->count());
        $this->assertSame(['ban_nhap' => 2, 'cho_duyet' => 3, 'hoan_thanh' => 15], $this->dem('phieu_nhap_hang'));
        $this->assertSame(25, DB::table('phieu_chuyen_kho')->count());
        $this->assertSame(30, DB::table('phieu_bao_hanh')->count());
        $this->assertSame([6, 6, 8, 10], collect($this->dem('phieu_bao_hanh'))->sort()->values()->all());
        $this->assertSame(320, DB::table('don_hang')->count());
        $mua = DB::table('don_hang')->whereNull('don_goc_id')->selectRaw('trang_thai, count(*) as so')->groupBy('trang_thai')->pluck('so', 'trang_thai');
        $this->assertSame([15, 15, 40, 60, 170], $mua->sort()->values()->all());

        // Ton khop so kho o tung don vi va bien the, khong am.
        $so = DB::table('bien_dong_kho')->selectRaw('don_vi_id, bien_the_id, sum(so_luong) as tong')->groupBy('don_vi_id', 'bien_the_id')->get()
            ->mapWithKeys(fn (object $d): array => [$d->don_vi_id.'-'.$d->bien_the_id => (int) $d->tong])->sortKeys();
        $ton = DB::table('ton_kho')->get()->mapWithKeys(fn (object $d): array => [$d->don_vi_id.'-'.$d->bien_the_id => (int) $d->so_luong])->sortKeys();
        $this->assertSame($so->all(), $ton->all());
        $this->assertGreaterThanOrEqual(0, $ton->min());
        $this->assertSame(0, DB::table('don_hang')->where('created_at', '>', now())->count());

        $khach = User::query()->where('email', 'user1@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('mat-khau-thu', $khach->password));
        $this->assertSame(0, $khach->assignments()->count());
        $this->actingAs($khach)->get('/admin')->assertForbidden();
        $this->assertStringNotContainsString('mat-khau-thu', (string) Storage::disk('local')->get('du-lieu-mau/ban-ke.json'));

        // Chay lai giu nguyen thay doi cua nguoi dung va khong them dong nao.
        $khach->forceFill(['password' => 'da-doi-roi'])->save();
        $truoc = $this->soDong();
        $this->seed(DuLieuMauBanHangSeeder::class);
        $this->assertSame($truoc, $this->soDong());
        $this->assertTrue(Hash::check('da-doi-roi', $khach->refresh()->password));
    }

    public function test_trung_email_thi_dung_truoc_khi_ghi(): void
    {
        $cu = User::factory()->create(['email' => 'user7@example.test']);
        $truoc = $this->soDong();
        $this->assertBiTuChoi('Trùng email');
        $this->assertSame($truoc, $this->soDong());
        $this->assertSame($cu->password, $cu->refresh()->password);
    }

    public function test_may_chu_that_hoac_thieu_mat_khau_thi_tu_choi(): void
    {
        $truoc = $this->soDong();
        config(['du-lieu-mau.mat_khau' => null]);
        $this->assertBiTuChoi('DU_LIEU_MAU_MAT_KHAU');
        config(['du-lieu-mau.mat_khau' => 'mat-khau-thu']);
        $this->app['env'] = 'production';
        $this->assertBiTuChoi('máy phát triển');
        $this->assertSame($truoc, $this->soDong());
    }

    private function assertBiTuChoi(string $loi): void
    {
        try {
            app(DuLieuMauBanHangSeeder::class)->setContainer($this->app)->__invoke();
            $this->fail('Phải từ chối.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($loi, $e->getMessage());
        }
    }

    /** @return array<string, int> */
    private function dem(string $bang): array
    {
        return DB::table($bang)->selectRaw('trang_thai, count(*) as so')->groupBy('trang_thai')->orderBy('trang_thai')->pluck('so', 'trang_thai')->all();
    }

    /** @return array<string, int> */
    private function soDong(): array
    {
        return collect(self::BANG)->mapWithKeys(fn (string $b): array => [$b => DB::table($b)->count()])->all();
    }
}
