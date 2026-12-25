<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Tich diem khi don hoan thanh (the KH-02).
 */
class TichDiemTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $nguoi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 105_000]);
        $this->nguoi = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->nguoi);
    }

    public function test_don_quay_105_000_duoc_10_diem_va_khach_le_thi_bo_qua(): void
    {
        app(CaLamViec::class)->mo($this->nguoi, 0);

        $don = $this->banTaiQuay('0912345678');
        $this->banTaiQuay('');

        $dong = DB::table('lich_su_diem')->sole();
        $this->assertSame([$don->id, $don->khach_hang_id, 10, 'tich_diem'], [(int) $dong->don_hang_id, (int) $dong->khach_hang_id, (int) $dong->so_diem, $dong->ly_do]);
    }

    public function test_don_truc_tuyen_105_000_duoc_10_diem_va_hoan_thanh_hai_lan_chi_cong_mot_lan(): void
    {
        $don = $this->donDangGiao();
        $this->assertSame(0, DB::table('lich_su_diem')->count());

        app(XuLyDonHang::class)->hoanThanh($don, $this->nguoi);
        $this->assertSame(10, $this->diem($don));

        try {
            app(XuLyDonHang::class)->hoanThanh($don->refresh(), $this->nguoi);
            $this->fail('Phải từ chối đơn đã hoàn thành.');
        } catch (ValidationException) {
        }
        DonHoanThanh::dispatch($don->id);

        $this->assertSame([10, 1], [$this->diem($don), DB::table('lich_su_diem')->count()]);
    }

    public function test_giao_dich_bi_huy_thi_khong_co_diem_o_ca_hai_kenh(): void
    {
        app(CaLamViec::class)->mo($this->nguoi, 0);
        $don = $this->donDangGiao();
        // Lop nghe sau TichDiem bao loi: diem da ghi phai mat cung don.
        $daCong = 0;
        Event::listen(DonHoanThanh::class, function () use (&$daCong): void {
            $daCong += DB::table('lich_su_diem')->count();
            throw new RuntimeException('hong');
        });

        foreach ([fn () => $this->banTaiQuay('0912345678'), fn () => app(XuLyDonHang::class)->hoanThanh($don, $this->nguoi)] as $viec) {
            try {
                $viec();
                $this->fail('Phải báo lỗi.');
            } catch (RuntimeException $loi) {
                $this->assertSame('hong', $loi->getMessage());
            }
        }

        $this->assertSame([2, 0, 0], [$daCong, DB::table('lich_su_diem')->count(), DB::table('don_hang')->where('trang_thai', 'hoan_thanh')->count()]);
    }

    public function test_muc_doc_tu_cai_dat_va_bang_0_thi_khong_cong(): void
    {
        $don = $this->donHoanThanhCu(105_000);

        $this->datMuc(0);
        DonHoanThanh::dispatch($don->id);
        $this->assertSame(0, DB::table('lich_su_diem')->count());

        $this->datMuc(50_000);
        DonHoanThanh::dispatch($don->id);
        $this->assertSame(2, $this->diem($don));
    }

    public function test_lenh_cong_bu_chay_hai_lan_ra_cung_so_diem(): void
    {
        $don = $this->donHoanThanhCu(105_000);
        $this->donHoanThanhCu(20_000);
        // Khong duoc tich: chua toi 1 diem, khong co khach, chua hoan thanh, don tra hang.
        $this->donHoanThanhCu(9_999);
        $this->donHoanThanhCu(500_000, ['khach_hang_id' => null]);
        $this->donHoanThanhCu(500_000, ['trang_thai' => 'da_huy']);
        $this->donHoanThanhCu(-105_000, ['don_goc_id' => $don->id]);

        $this->artisan('diem:cong-bu')->expectsOutputToContain('2 don')->assertSuccessful();
        $this->assertSame(12, $this->diem($don));

        $this->artisan('diem:cong-bu')->expectsOutputToContain('0 don')->assertSuccessful();
        $this->assertSame([12, 2], [$this->diem($don), DB::table('lich_su_diem')->count()]);
    }

    public function test_co_so_du_lieu_chan_hai_dong_cung_don_cung_ly_do(): void
    {
        $don = $this->donHoanThanhCu(105_000);
        $dong = ['khach_hang_id' => $don->khach_hang_id, 'so_diem' => 1];
        // Dieu chinh tay khong gan don thi ghi bao nhieu dong cung duoc.
        DB::table('lich_su_diem')->insert([$dong + ['ly_do' => 'dieu_chinh'], $dong + ['ly_do' => 'dieu_chinh']]);
        DB::table('lich_su_diem')->insert($dong + ['don_hang_id' => $don->id, 'ly_do' => 'tich_diem']);

        $this->expectException(UniqueConstraintViolationException::class);
        DB::table('lich_su_diem')->insert($dong + ['don_hang_id' => $don->id, 'ly_do' => 'tich_diem']);
    }

    private function banTaiQuay(string $so): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->nguoi, [
            'gio' => [$this->op => 1], 'tong_da_xem' => 105_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 105_000]],
            'nguoi_ban_id' => $this->nguoi->id, 'so_dien_thoai' => $so, 'ten_khach' => 'Khách Thử',
        ]);
    }

    private function donDangGiao(): DonHang
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $don->forceFill(['tong_tien' => 105_000])->save();
        app(XuLyDonHang::class)->xacNhan($don, $this->nguoi, $this->nguoi->id);

        return $don->refresh();
    }

    /** @param  array<string, mixed>  $them */
    private function donHoanThanhCu(int $tong, array $them = []): DonHang
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $don->forceFill($them + ['trang_thai' => 'hoan_thanh', 'tong_tien' => $tong, 'hoan_thanh_luc' => now()])->save();

        return $don;
    }

    private function datMuc(int $muc): void
    {
        $caiDat = app(BusinessSettings::class);
        $caiDat->loyalty_amount_per_point = $muc;
        $caiDat->save();
    }

    private function diem(DonHang $don): int
    {
        return KhachHang::query()->findOrFail($don->khach_hang_id)->diem();
    }
}
