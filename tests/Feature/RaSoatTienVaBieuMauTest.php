<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Support\GioHang;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Models\TienVe;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Ra soat bao mat truoc khi chay that (the VH-05), phan tien va mat cong khai: cac diem chua co kiem thu khac.
 */
class RaSoatTienVaBieuMauTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
    }

    /**
     * Gui nhu SePay; $chuKy null la khong gui tieu de chu ky.
     *
     * @return TestResponse<Response>
     */
    private function bao(string $than, ?string $chuKy, ?int $luc = null): TestResponse
    {
        $may = ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', 'HTTP_X_SEPAY_TIMESTAMP' => (string) ($luc ?? time())];
        if ($chuKy !== null) {
            $may['HTTP_X_SEPAY_SIGNATURE'] = $chuKy;
        }

        return $this->call('POST', '/tien-ve/thong-bao', [], [], [], $may, $than);
    }

    private function ky(string $than, ?int $luc = null): string
    {
        return 'sha256='.hash_hmac('sha256', ($luc ?? time()).'.'.$than, 'khoa-thu');
    }

    /** @param  array<string, mixed>  $doi */
    private function than(array $doi = []): string
    {
        return (string) json_encode($doi + [
            'id' => 92704, 'gateway' => 'BIDV', 'transactionDate' => '2026-12-29 11:08:33', 'accountNumber' => '0000000000',
            'subAccount' => '', 'code' => null, 'content' => 'DH000001', 'transferType' => 'in', 'description' => '',
            'transferAmount' => 1000, 'accumulated' => 0, 'referenceCode' => 'FT0001',
        ]);
    }

    public function test_bao_tien_gia_hoac_bi_sua_khong_ghi_duoc(): void
    {
        config(['services.tien_ve.khoa' => 'khoa-thu']);
        $than = $this->than();
        $sua = $this->than(['transferAmount' => 9_000_000]);

        $this->bao($than, null)->assertStatus(401);
        // Chu ky cua than khac (sua so tien), chu ky cat ngan, thieu tien to va chu ky kieu cu chi ky than.
        $this->bao($sua, $this->ky($than))->assertStatus(401);
        $this->bao($than, substr($this->ky($than), 0, 32))->assertStatus(401);
        $this->bao($than, hash_hmac('sha256', time().'.'.$than, 'khoa-thu'))->assertStatus(401);
        $this->bao($than, 'sha256='.hash_hmac('sha256', $than, 'khoa-thu'))->assertStatus(401);
        // Gui lai yeu cau cu qua 5 phut, du chu ky dung voi thoi diem cu.
        $cu = time() - 301;
        $this->bao($than, $this->ky($than, $cu), $cu)->assertStatus(401);
        $this->assertSame(0, TienVe::query()->count());

        // Chu ky dung nhung du lieu sai.
        foreach ([['transferAmount' => 0], ['transferAmount' => -5000], ['transferAmount' => 10 ** 13], ['transferAmount' => '1.5'], ['id' => null], ['transferType' => 'x']] as $sai) {
            $xau = $this->than($sai);
            $this->bao($xau, $this->ky($xau))->assertStatus(422);
        }
        $this->assertSame(0, TienVe::query()->count());

        $this->get('/tien-ve/thong-bao')->assertStatus(405);
    }

    public function test_tien_ra_khong_ghi_va_thieu_ma_ngan_hang_thi_dung_id_sepay(): void
    {
        config(['services.tien_ve.khoa' => 'khoa-thu']);
        $ra = $this->than(['transferType' => 'out']);
        $this->bao($ra, $this->ky($ra))->assertOk()->assertJson(['success' => true, 'moi' => false]);
        $this->assertSame(0, TienVe::query()->count());

        foreach (['', 'MÃ CÓ DẤU'] as $i => $maLa) {
            $than = $this->than(['id' => 500 + $i, 'referenceCode' => $maLa]);
            $this->bao($than, $this->ky($than))->assertOk()->assertJson(['moi' => true]);
        }
        $this->assertSame(['SEPAY500', 'SEPAY501'], TienVe::query()->orderBy('id')->pluck('ma_giao_dich')->all());
    }

    public function test_phat_lai_va_doi_so_tien_cung_ma_khong_doi_khoan_da_ghi(): void
    {
        config(['services.tien_ve.khoa' => 'khoa-thu']);
        $than = $this->than(['content' => 'x']);
        $khac = $this->than(['content' => 'x', 'transferAmount' => 9000, 'referenceCode' => ' ft 0001 ']);

        $this->bao($than, $this->ky($than))->assertStatus(200);
        $this->bao($than, $this->ky($than))->assertStatus(200);
        $this->bao($khac, $this->ky($khac))->assertStatus(200);
        $this->assertSame([1000], TienVe::query()->pluck('so_tien')->all());
    }

    public function test_bao_tien_bi_gioi_han_so_lan(): void
    {
        config(['services.tien_ve.khoa' => 'khoa-thu']);
        for ($i = 0; $i < 60; $i++) {
            $this->bao('{}', 'sai')->assertStatus(401);
        }
        $this->bao('{}', 'sai')->assertStatus(429);
    }

    public function test_trinh_duyet_khong_sua_duoc_tong_tien_ma_don_va_so_luong_gio(): void
    {
        $this->assertNull(GioHang::them($this->op));
        GioHang::dat($this->op, 100_000);
        $this->assertSame([$this->op => GioHang::TOI_DA_MOI_MON], GioHang::lay());
        GioHang::dat($this->op, -3);
        $this->assertSame([], GioHang::lay());

        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test('pages::gio-hang')->set('tongDaXem', 1);
    }

    public function test_ban_tai_quay_tu_choi_so_am_va_hinh_thuc_la(): void
    {
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($thuNgan);
        app(CaLamViec::class)->mo($thuNgan, 0);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        $dung = [
            'gio' => [$this->op => 1],
            'tong_da_xem' => $gia,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $gia]],
            'nguoi_ban_id' => $thuNgan->id,
        ];

        foreach ([
            ['gio' => [$this->op => -1]],
            ['gio' => [$this->op => '1.5']],
            ['giam_gia' => '-1000'],
            ['giam_gia' => '101', 'kieu_giam' => 'phan_tram'],
            ['giam_gia' => (string) ($gia + 1)],
            ['so_diem' => '-10'],
            ['tong_da_xem' => 1],
            ['khoan_tra' => [['hinh_thuc' => 'thu_ho', 'so_tien' => $gia]]],
            ['khoan_tra' => [['hinh_thuc' => 'the_ngan_hang', 'so_tien' => '-'.$gia]]],
            // Chuyen khoan ma tien chua ve.
            ['khoan_tra' => [['hinh_thuc' => 'chuyen_khoan', 'so_tien' => $gia]], 'ma_ck' => 'TQZZZZZZZZ'],
        ] as $sai) {
            try {
                app()->call([app(BanTaiQuay::class), 'hoanThanh'], ['thuNgan' => $thuNgan, 'duLieu' => array_replace($dung, $sai)]);
                $this->fail('Phải bị từ chối: '.json_encode($sai));
            } catch (ValidationException) {
                $this->assertSame(0, DB::table('don_hang')->count());
            }
        }

        // Du lieu goc hop le, de chac moi truong hop tren bi tu choi vi dung cho da sua.
        app(BanTaiQuay::class)->hoanThanh($thuNgan, $dung);
        $this->assertSame(1, DB::table('don_hang')->count());
    }

    public function test_dat_don_bi_chan_khi_qua_tran_theo_tai_khoan_va_so_dien_thoai(): void
    {
        [$khach, $dat] = $this->chuanBiDat();

        for ($i = 0; $i < 5; $i++) {
            $dat($khach, '0900000000');
        }

        // Cung tai khoan doi so, hoac tai khoan khac dung lai so: deu bi chan.
        foreach ([[$khach, '0900000001'], [User::factory()->create(), '0900000000']] as [$ai, $so]) {
            try {
                $dat($ai, $so);
                $this->fail('Phải bị chặn');
            } catch (ValidationException $e) {
                $this->assertMatchesRegularExpression('/thử lại sau (9|10) phút/u', $e->errors()['dat_hang'][0]);
            }
        }
        $this->assertSame(5, DB::table('don_hang')->count());

        $this->travel(10)->minutes();
        $dat($khach, '0900000000');
        $this->assertSame(6, DB::table('don_hang')->count());
    }

    public function test_dat_don_bi_chan_khi_qua_tran_theo_dia_chi_mang(): void
    {
        config(['gioi-han.dat_don_ip.so_lan' => 2]);
        [, $dat] = $this->chuanBiDat();

        $dat(User::factory()->create(), '0900000001');
        $dat(User::factory()->create(), '0900000002');
        $this->expectException(ValidationException::class);
        $dat(User::factory()->create(), '0900000003');
    }

    public function test_dang_ky_bi_gioi_han_so_tai_khoan_moi(): void
    {
        $gui = function (int $i): TestResponse {
            auth()->logout();

            return $this->post(route('register.store'), [
                'name' => 'Khach', 'email' => "khach{$i}@example.com", 'so_dien_thoai' => '0900000000', 'dia_chi' => 'x',
                'password' => 'password', 'password_confirmation' => 'password',
            ]);
        };

        // Gui sai khong mat luot.
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('register.store'), [])->assertSessionHasErrors('email');
        }
        for ($i = 0; $i < 5; $i++) {
            $gui($i)->assertSessionHasNoErrors();
        }
        $gui(5)->assertSessionHasErrors(['email' => 'Đã có nhiều tài khoản được tạo từ mạng này. Thử lại sau 60 phút.']);
        $this->assertDatabaseMissing('users', ['email' => 'khach5@example.com']);
    }

    public function test_qua_trung_gian_tin_cay_moi_khach_duoc_dem_rieng(): void
    {
        config(['gioi-han.dang_ky_ip.so_lan' => 1, 'trustedproxy.proxies' => '10.0.0.0/8']);

        $this->dangKyTu('10.0.0.1', '203.0.113.1', 1)->assertSessionHasNoErrors();
        $this->dangKyTu('10.0.0.1', '203.0.113.2', 2)->assertSessionHasNoErrors();
        // Khach tu chen them dia chi vao dau chuoi van bi tinh theo dia chi trung gian noi vao cuoi.
        $this->dangKyTu('10.0.0.1', '198.51.100.9, 203.0.113.1', 3)->assertSessionHasErrors('email');
    }

    public function test_chua_khai_bao_trung_gian_thi_gia_mao_x_forwarded_for_khong_lach_duoc_tran(): void
    {
        config(['gioi-han.dang_ky_ip.so_lan' => 1, 'trustedproxy.proxies' => null]);

        $this->dangKyTu('10.0.0.1', '203.0.113.1', 1)->assertSessionHasNoErrors();
        $this->dangKyTu('10.0.0.1', '203.0.113.2', 2)->assertSessionHasErrors('email');
    }

    private function dangKyTu(string $noiGoi, string $chuyenTiep, int $i): TestResponse
    {
        auth()->logout();

        return $this->withServerVariables(['REMOTE_ADDR' => $noiGoi])->withHeader('X-Forwarded-For', $chuyenTiep)
            ->post(route('register.store'), [
                'name' => 'Khach', 'email' => "khach{$i}@example.com", 'so_dien_thoai' => '0900000000', 'dia_chi' => 'x',
                'password' => 'password', 'password_confirmation' => 'password',
            ]);
    }

    /** @return array{User, \Closure(User, string): int} */
    private function chuanBiDat(): array
    {
        DB::table('ton_kho')->update(['so_luong' => 100]);
        $cua = DB::table('org_units')->where('code', 'A02')->first(['latitude', 'longitude']);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        return [User::factory()->create(), function (User $khach, string $so) use ($cua, $gia): int {
            $this->travel(11)->seconds();

            return app(DatHang::class)->handle($khach, [$this->op => 1], (float) $cua->latitude, (float) $cua->longitude,
                ['ten' => 'A', 'so_dien_thoai' => $so, 'dia_chi' => 'x'], $gia);
        }];
    }
}
