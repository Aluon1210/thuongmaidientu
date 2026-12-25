<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\GuiDanhGia;
use App\Modules\NoiDung\Actions\KiemDuyetNoiDung;
use App\Modules\NoiDung\Models\DanhGia;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Gui, chan rac, duyet va tra loi danh gia san pham (the ND-06).
 */
class DanhGiaTest extends TestCase
{
    use RefreshDatabase;

    private const MA = 'iphone-17-256gb';

    private const EMAIL = 'bi.mat@example.com';

    private int $sanPham;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->sanPham = (int) DB::table('san_pham')->where('duong_dan', self::MA)->value('id');
        DB::table('danh_gia')->delete();
    }

    public function test_gui_luon_cho_duyet_va_khong_nhan_truong_cua_may_chu(): void
    {
        $this->gui(null, ['so_sao' => '4', 'noi_dung' => '  Dùng tốt  ', 'ho_ten' => 'Khách Lẻ', 'email' => ' Bi.Mat@Example.com ', 'trang_thai' => 'da_duyet', 'tai_khoan_id' => 1]);

        $this->assertSame(['cho_duyet', null, 4, 'Dùng tốt', self::EMAIL], array_values((array) DB::table('danh_gia')->first(['trang_thai', 'tai_khoan_id', 'so_sao', 'noi_dung', 'email'])));

        $khach = User::factory()->create(['name' => 'Tên Tài Khoản']);
        $this->gui($khach, ['so_sao' => 5, 'ho_ten' => 'Giả mạo', 'email' => 'gia@example.com']);
        $this->assertDatabaseHas('danh_gia', ['tai_khoan_id' => $khach->id, 'ho_ten' => 'Tên Tài Khoản', 'email' => $khach->email]);
    }

    public function test_tu_choi_du_lieu_sai_va_san_pham_khong_hien(): void
    {
        $dung = ['so_sao' => 5, 'ho_ten' => 'A', 'email' => self::EMAIL];
        foreach ([['so_sao' => 0], ['so_sao' => 6], ['so_sao' => '4.5'], ['noi_dung' => str_repeat('a', 1001)], ['ho_ten' => ' '], ['email' => 'khong-phai'], ['ho_ten' => ['mang']]] as $sai) {
            $this->assertArrayHasKey(array_key_first($sai), $this->loi(fn () => $this->gui(null, $sai + $dung)), (string) json_encode($sai));
        }

        DB::table('san_pham')->where('id', $this->sanPham)->update(['trang_thai' => 'ban_nhap']);
        $this->assertArrayHasKey('danh_gia', $this->loi(fn () => $this->gui(null, $dung)));
        $this->assertSame(0, DB::table('danh_gia')->count());
    }

    public function test_moi_nguoi_mot_danh_gia_va_email_cua_tai_khoan_khong_bi_nguoi_la_chan(): void
    {
        $khach = User::factory()->create(['email' => self::EMAIL]);
        // Nguoi la go email cua khach: khong chan duoc khach.
        $this->gui(null, ['so_sao' => 1, 'ho_ten' => 'Lạ', 'email' => self::EMAIL]);
        $this->gui($khach, ['so_sao' => 5]);
        $this->assertArrayHasKey('danh_gia', $this->loi(fn () => $this->gui($khach, ['so_sao' => 4])));

        // Vang lai trung email: nhu da nhan nhung khong luu them.
        $this->gui(null, ['so_sao' => 3, 'ho_ten' => 'Lạ', 'email' => strtoupper(self::EMAIL)]);
        $this->assertSame(2, DB::table('danh_gia')->count());

        // Bi tu choi thi gui lai duoc.
        DB::table('danh_gia')->update(['trang_thai' => 'tu_choi']);
        $this->gui($khach, ['so_sao' => 4]);
        $this->assertSame(3, DB::table('danh_gia')->count());
    }

    public function test_o_bay_va_gioi_han_so_lan(): void
    {
        app(GuiDanhGia::class)->handle(null, $this->sanPham, ['so_sao' => 5, 'ho_ten' => 'May', 'email' => self::EMAIL], '10.0.0.1', 'http://rac');
        $this->assertSame(0, DB::table('danh_gia')->count());

        // Cung email: 5 lan moi gio.
        foreach (range(1, 5) as $i) {
            $this->gui(null, ['so_sao' => 5, 'ho_ten' => 'A', 'email' => self::EMAIL], '10.0.0.2');
        }
        $this->assertStringContainsString('quá nhiều lần', $this->loi(fn () => $this->gui(null, ['so_sao' => 5, 'ho_ten' => 'A', 'email' => self::EMAIL], '10.0.0.3'))['danh_gia'][0]);

        // Cung dia chi mang: 20 lan moi gio (5 lan o tren tinh vao dia chi nay).
        foreach (range(1, 15) as $i) {
            $this->gui(null, ['so_sao' => 5, 'ho_ten' => 'A', 'email' => "khach{$i}@example.com"], '10.0.0.2');
        }
        $this->assertArrayHasKey('danh_gia', $this->loi(fn () => $this->gui(null, ['so_sao' => 5, 'ho_ten' => 'A', 'email' => 'moi@example.com'], '10.0.0.2')));
    }

    public function test_chi_chu_hoac_nguoi_duoc_cap_quyen_o_don_vi_goc(): void
    {
        $danhGia = $this->mot();
        // Moi lan doi nguoi la doi don vi dang lam, nen kiem tung nguoi ngay sau lamViec.
        $khongDuoc = function (string $email, string $ma) use ($danhGia): void {
            $cong = Gate::forUser($this->lamViec($email, $ma));
            $this->assertFalse($cong->allows('viewAny', DanhGia::class), $email);
            $this->assertFalse($cong->allows('view', $danhGia), $email);
            $this->assertFalse($cong->allows('update', $danhGia), $email);
        };
        $khongDuoc('ketoan@example.com', 'DN');
        $khongDuoc('ql.a01@example.com', 'A01');
        try {
            app(KiemDuyetNoiDung::class)->duyet($this->lamViec('ql.a01@example.com', 'A01'), $danhGia);
            $this->fail('Quan ly cua hang khong duoc duyet.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        // Duoc cap quyen nhung dang lam o cua hang thi van khong duoc.
        foreach (['Kế toán', 'Quản lý'] as $vaiTro) {
            foreach (['ViewAny', 'View', 'Update'] as $viec) {
                Role::findByName($vaiTro, 'web')->givePermissionTo(Permission::findOrCreate("{$viec}:DanhGia", 'web'));
            }
        }
        $khongDuoc('ql.a01@example.com', 'A01');
        $keToan = $this->lamViec('ketoan@example.com', 'DN');
        $this->assertTrue(Gate::forUser($keToan)->allows('view', $danhGia));
        app(KiemDuyetNoiDung::class)->duyet($keToan, $danhGia);
        $this->assertSame('da_duyet', $danhGia->trang_thai);
    }

    public function test_duyet_bo_duyet_xoa_doi_diem_ngay_va_tra_loi_mot_lan(): void
    {
        $danhGia = $this->mot();
        $chu = $this->lamViec('chu@example.com', 'DN');
        $kd = app(KiemDuyetNoiDung::class);
        $diem = fn (): array => array_values(array_intersect_key(
            DanhMucWeb::sanPham([$this->sanPham], DanhMucWeb::khung()['cuaHang'])[0], ['sao' => 0, 'dg' => 0]));
        $soLanDem = 0;
        $dem = function () use (&$soLanDem): int {
            return DanhMucWeb::nho('thu-danh-gia', function () use (&$soLanDem): int {
                return ++$soLanDem;
            });
        };

        $this->assertSame([0.0, 0], $diem());
        $this->assertSame(1, $dem());
        $this->assertStringContainsString('đã duyệt', $this->loi(fn () => $kd->traLoi($chu, $danhGia, 'Sớm'))['tra_loi'][0]);

        $kd->duyet($chu, $danhGia);
        $this->assertSame([4.0, 1], $diem());
        $this->assertSame(2, $dem());
        $this->assertArrayHasKey('trang_thai', $this->loi(fn () => $kd->duyet($chu, $danhGia)));

        $kd->traLoi($chu, $danhGia, ' Cảm ơn bạn. ');
        $this->assertSame('Cảm ơn bạn.', $danhGia->tra_loi);
        $this->assertStringContainsString('đã được trả lời', $this->loi(fn () => $kd->traLoi($chu, $danhGia, 'Lần hai'))['tra_loi'][0]);
        $this->assertArrayHasKey('tra_loi', $this->loi(fn () => $kd->traLoi($chu, $danhGia, '  ')));

        $kd->tuChoi($chu, $danhGia);
        $this->assertSame([0.0, 0], $diem());
        $this->assertSame(3, $dem());

        $kd->duyet($chu, $danhGia);
        $this->assertSame(4, $dem());
        $this->actingAs($chu);
        $danhGia->delete();
        $this->assertSame([0.0, 0], $diem());
        $this->assertSame(5, $dem());
    }

    public function test_email_khong_lo_ra_trang_web_du_lieu_va_nhat_ky(): void
    {
        $khach = User::factory()->create(['email' => 'tai.khoan@example.com', 'name' => 'Người Có Tài Khoản']);
        $this->gui(null, ['so_sao' => 4, 'noi_dung' => '<script>alert(1)</script>', 'ho_ten' => 'Khách Lẻ', 'email' => self::EMAIL]);
        $this->gui($khach, ['so_sao' => 5]);
        $chu = $this->lamViec('chu@example.com', 'DN');
        foreach (DanhGia::query()->get() as $mot) {
            app(KiemDuyetNoiDung::class)->duyet($chu, $mot);
            app(KiemDuyetNoiDung::class)->traLoi($chu, $mot, 'Cảm ơn.');
        }
        $this->actingAs($chu);
        DanhGia::query()->firstOrFail()->delete();
        auth()->logout();

        $trang = (string) $this->get(route('san-pham', self::MA))->assertOk()->assertSee('Người Có Tài Khoản')->assertDontSee('<script>alert', false)->getContent();
        $nhatKy = (string) json_encode(Activity::query()->where('subject_type', 'danh_gia')->get());

        $this->assertStringContainsString('aggregateRating', $trang);
        $this->assertSame(1, Activity::query()->where(['subject_type' => 'danh_gia', 'event' => 'deleted'])->count());
        foreach ([self::EMAIL, 'tai.khoan@example.com'] as $email) {
            $this->assertStringNotContainsString($email, $trang);
            $this->assertStringNotContainsString($email, $nhatKy);
            $this->assertStringNotContainsString($email, (string) json_encode(DanhGia::query()->get()));
        }
    }

    /** @param  array<string, mixed>  $duLieu */
    private function gui(?User $khach, array $duLieu, string $ip = '10.0.0.9'): void
    {
        app(GuiDanhGia::class)->handle($khach, $this->sanPham, $duLieu, $ip);
    }

    private function mot(): DanhGia
    {
        $this->gui(null, ['so_sao' => 4, 'ho_ten' => 'Khách Lẻ', 'email' => self::EMAIL]);

        return DanhGia::query()->firstOrFail();
    }

    private function lamViec(string $email, string $ma): User
    {
        return User::query()->where('email', $email)->firstOrFail()->workAt(OrgUnit::query()->where('code', $ma)->firstOrFail());
    }

    /** @return array<string, array<int, string>> */
    private function loi(callable $viec): array
    {
        try {
            $viec();
        } catch (ValidationException $loi) {
            return $loi->errors();
        }
        $this->fail('Phai tu choi.');
    }
}
