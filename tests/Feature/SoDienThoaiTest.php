<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BaoHanh\Actions\XuLyBaoHanh;
use App\Modules\KhachHang\Filament\Resources\KhachHang\Pages\ListKhachHang;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * So dien thoai nhieu nuoc (OpenSpec da-quoc-gia, dac ta so-dien-thoai).
 */
class SoDienThoaiTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private const LAO = '+8562055551234';

    public function test_chuan_hoa_va_kiem_tra_theo_nuoc(): void
    {
        foreach ([
            ['0912.345.678', 'VN', '0912345678'],
            ['+84 912 345 678', 'VN', '0912345678'],
            ['84912345678', 'VN', '0912345678'],
            ['+84 912 345 678', 'LA', '0912345678'],
            ['(020) 5555-1234', 'LA', self::LAO],
            ['+856 20 5555 1234', 'LA', self::LAO],
            ['+856 20 5555 1234', 'VN', self::LAO],
            [self::LAO, 'VN', self::LAO],
        ] as [$go, $nuoc, $luu]) {
            $this->assertTrue(SoDienThoai::hopLe($go, $nuoc), "{$go} {$nuoc}");
            $this->assertSame($luu, SoDienThoai::chuanHoa($go, $nuoc), "{$go} {$nuoc}");
        }

        foreach ([['020 555 123', 'LA'], ['+856 20 555 123', 'VN'], ['0912345678', 'LA'], ['020 5555 1234', 'VN'], ['091234567', 'VN'], ['', 'VN'], ['', 'LA'], ['abc', 'LA']] as [$go, $nuoc]) {
            $this->assertFalse(SoDienThoai::hopLe($go, $nuoc), "{$go} {$nuoc}");
        }

        $this->assertStringContainsString('020 xxxx xxxx', SoDienThoai::baoLoi('020 555 123', 'LA'));
        $this->assertStringContainsString('020 xxxx xxxx', SoDienThoai::baoLoi('+856 20 555 123', 'VN'));
        $this->assertStringContainsString('10 chữ số', SoDienThoai::baoLoi('123', 'VN'));
    }

    public function test_hien_theo_nuoc_nguoi_xem(): void
    {
        $this->assertSame('+856 20 5555 1234', SoDienThoai::hien(self::LAO, 'VN'));
        $this->assertSame('020 5555 1234', SoDienThoai::hien(self::LAO, 'LA'));
        $this->assertSame('0912345678', SoDienThoai::hien('0912345678', 'VN'));
        $this->assertSame('+84 912 345 678', SoDienThoai::hien('0912345678', 'LA'));
        // So cu khong dung dang va o trong giu nguyen.
        $this->assertSame('1900 0000', SoDienThoai::hien('1900 0000', 'LA'));
        $this->assertNull(SoDienThoai::hien(null, 'VN'));
        // Dang hien go lai van ra dung so da luu.
        foreach (['VN', 'LA'] as $nuoc) {
            foreach ([self::LAO, '0912345678'] as $so) {
                $this->assertSame($so, SoDienThoai::chuanHoa((string) SoDienThoai::hien($so, $nuoc), $nuoc));
            }
        }
    }

    public function test_khach_hai_nuoc_cung_chu_so_khong_trung_va_tim_theo_mot_phan_so(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $vn = KhachHang::query()->create(['ten' => 'Khách Việt', 'so_dien_thoai' => '0205555123']);
        $lao = KhachHang::query()->create(['ten' => 'Khách Lào', 'so_dien_thoai' => '+856 20 5555 1234']);
        $laoCungSo = KhachHang::query()->create(['ten' => 'Khách Lào 2', 'so_dien_thoai' => '+856 20 5555 1230']);
        $this->assertSame(self::LAO, $lao->so_dien_thoai);

        $tim = fn (string $tu): array => KhachHang::query()->timSo($tu)->orderBy('id')->pluck('id')->all();
        $this->assertSame([$vn->id, $lao->id, $laoCungSo->id], $tim('5555 12'));
        $this->assertSame([$lao->id], $tim('5555 1234'));
        $this->assertSame([$lao->id], $tim('020 5555 1234'));
        // So Viet Nam 0205555123 cung chua doan go nay nen cung ra.
        $this->assertSame([$vn->id, $lao->id, $laoCungSo->id], $tim('020 5555 123'));
        $this->assertSame([$lao->id], $tim('+856 20 5555 1234'));

        try {
            KhachHang::query()->create(['ten' => 'Trùng', 'so_dien_thoai' => '+856 (20) 5555.1234']);
            $this->fail('Phải từ chối số Lào đã có.');
        } catch (ValidationException $loi) {
            $this->assertStringContainsString('đã thuộc', $loi->errors()['so_dien_thoai'][0]);
        }

        // Nguoi Viet thay so Lao kem dau so tren danh sach quan tri.
        $this->actingAs($this->lamViec('chu@example.com', 'DN'));
        Livewire::test(ListKhachHang::class)->assertSee('+856 20 5555 1234')
            ->searchTable('020 5555 1234')->assertCanSeeTableRecords([$lao])->assertCanNotSeeTableRecords([$vn, $laoCungSo]);
    }

    public function test_quay_o_lao_nhan_so_trong_nuoc(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->datGia($this->op, 100_000);
        $this->datGia($this->op, 100_000, 'LA');
        DB::table('san_pham')->whereIn('id', DB::table('bien_the')->where('id', $this->op)->select('san_pham_id'))->update(['so_thang_bao_hanh' => 0]);
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('L01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        $thuNgan = User::factory()->create();
        $thuNgan->syncAssignments([['org_unit_id' => $this->donVi('L01'), 'role_id' => Role::findByName('Quản lý')->id]], $this->lamViec('chu@example.com', 'DN'));
        $this->actingAs($thuNgan->workAt(OrgUnit::query()->where('code', 'L01')->sole()));
        app(CaLamViec::class)->mo($thuNgan, 0);
        $ban = fn (string $so) => app(BanTaiQuay::class)->hoanThanh($thuNgan, [
            'gio' => [$this->op => 1], 'tong_da_xem' => 100_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 100_000]],
            'nguoi_ban_id' => $thuNgan->id, 'so_dien_thoai' => $so, 'ten_khach' => 'Khách Lào',
        ]);

        try {
            $ban('0912345678');
            $this->fail('Số trong nước Việt Nam không phải số Lào.');
        } catch (ValidationException $loi) {
            $this->assertStringContainsString('020 xxxx xxxx', $loi->errors()['so_dien_thoai'][0]);
        }
        $don = $ban('020 5555 1234');
        $this->assertSame(self::LAO, DB::table('khach_hang')->where('id', $don->khach_hang_id)->value('so_dien_thoai'));
        // Khach Viet Nam mua o Lao go kem +84; lan sau cua khach Lao khong tao ho so moi.
        $this->assertNotSame($don->khach_hang_id, $ban('+84 912 345 678')->khach_hang_id);
        $this->assertSame($don->khach_hang_id, $ban('+856 20 5555 1234')->khach_hang_id);
    }

    public function test_dang_ky_tai_khoan_bang_so_lao(): void
    {
        $gui = fn (string $so, string $email) => $this->post(route('register.store'), [
            'name' => 'Khách Lào', 'email' => $email, 'so_dien_thoai' => $so, 'dia_chi' => 'Viêng Chăn',
            'password' => 'Mat-khau-rat-dai-123', 'password_confirmation' => 'Mat-khau-rat-dai-123',
        ]);

        $gui('+856 20 555 123', 'a@example.com')->assertSessionHasErrors(['so_dien_thoai' => config('quoc-gia.LA.bao_loi_so')]);
        $gui('', 'a@example.com')->assertSessionHasErrors('so_dien_thoai');
        $gui('+856 20 5555 1234', 'b@example.com')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'b@example.com', 'so_dien_thoai' => self::LAO]);
    }

    public function test_tiep_nhan_bao_hanh_kiem_so_theo_nuoc_cua_cua_hang(): void
    {
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $chu = $this->lamViec('chu@example.com', 'DN');
        $this->actingAs($chu);

        foreach (['L01' => 'LA', 'A01' => 'VN'] as $ma => $nuoc) {
            try {
                app(XuLyBaoHanh::class)->tiepNhan($chu, ['don_vi_id' => $this->donVi($ma), 'so_dien_thoai_lien_he' => '123']);
                $this->fail('Phải từ chối.');
            } catch (ValidationException $loi) {
                $this->assertSame(config("quoc-gia.{$nuoc}.bao_loi_so"), $loi->errors()['so_dien_thoai_lien_he'][0], $ma);
            }
        }
        foreach (['L01' => '020 5555 1234', 'A01' => '+856 20 5555 1234'] as $ma => $so) {
            try {
                app(XuLyBaoHanh::class)->tiepNhan($chu, ['don_vi_id' => $this->donVi($ma), 'so_dien_thoai_lien_he' => $so]);
                $this->fail('Thiếu các ô khác.');
            } catch (ValidationException $loi) {
                $this->assertArrayNotHasKey('so_dien_thoai_lien_he', $loi->errors(), $ma);
            }
        }
    }
}
