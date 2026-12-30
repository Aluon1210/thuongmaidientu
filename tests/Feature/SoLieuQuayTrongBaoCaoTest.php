<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\HangBanChay;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * QUAY-14: dung mot ngay voi don that (ban, don truc tuyen, tra, huy qua ham that, khong chen thang
 * vao bang), roi so doanh thu/lai gop/so don/hang ban chay giua bang tong quan va xep hang cua hang
 * voi so tinh tay. Khong sua ma neu khong lech (BaoCaoBanHang::donHoanThanh khong loc kenh nen don
 * quay tu vao).
 */
class SoLieuQuayTrongBaoCaoTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        // KCT va khong bao hanh: bo qua thue va se-ri, chi con phep tinh tien hang/giam gia/gia von.
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => 'KCT']);
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 33_333]);
        DB::table('bien_the')->where('id', $this->may)->update(['gia_ban' => 50_000]);
        // chuanBiHang() chi de 5 ton moi noi; ngay dung trong bai nay ban toi 9 don vi op o A02.
        DB::table('ton_kho')->where(['don_vi_id' => $this->unit('A02')->id, 'bien_the_id' => $this->op])->update(['so_luong' => 50]);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 100_000);
    }

    public function test_doanh_thu_lai_gop_so_don_hang_ban_chay_khop_so_tinh_tay_hai_man_hinh(): void
    {
        // Don 1 (quay): 3 op, giam 10%. 3*33.333=99.999; giam = intdiv(99.999*10, 100) = 9.999;
        // phai tra = 90.000.
        $don1 = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 3],
            'giam_gia' => '10', 'kieu_giam' => 'phan_tram',
            'tong_da_xem' => 90_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 90_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);

        // Don 2 (quay): 4 op, khong giam; tra lai 1 don vi (don tra am, mot phan).
        $don2 = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 4],
            'tong_da_xem' => 133_332,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 133_332]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
        $tra = app(TraHang::class)->tra($this->thuNgan, $don2->id, [$don2->chiTiet()->value('id') => 1], 'Khách đổi ý');

        // Don 3 (truc tuyen, hoan thanh): 2 op cung gia, cung khong thue, de cong chung mot bien the.
        $donTrucTuyen = $this->donTrucTuyenHoanThanh(2 * 33_333, [[$this->op, 2]]);

        // Don 4 (quay): ban roi huy trong cung ca, khong duoc tinh o dau ca.
        $don4 = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 2],
            'tong_da_xem' => 66_666,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 66_666]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don4->id, 'Khách đổi ý trước khi rời quầy');

        // Tinh tay tu chinh cac don vua tao qua ham that (khong doan so): doanh thu la tong tong_tien
        // cua don hoan_thanh (ca quay lan truc tuyen, tra la don am), lai gop tru gia von tung dong.
        // Moi don mot dong hang nen ty le chia giam gia luon la 1, khong phu thuoc cach SQLite/MariaDB
        // chia so thap phan (xem test_ty_le_chia_giam_gia_nhieu_dong_khong_lech_tren_mariadb ben duoi).
        $doanhThu = $don1->tong_tien + $don2->tong_tien + $tra->tong_tien + $donTrucTuyen->tong_tien;
        $this->assertSame(256_665, $doanhThu);

        $giaVon = 8 * 500; // op: 3+4-1+2=8 don vi, gia von binh quan 500/don vi
        $this->assertSame(4_000, $giaVon);
        $laiGop = $doanhThu - $giaVon; // khong thue (KCT) nen doanh thu truoc thue = doanh thu
        $this->assertSame(252_665, $laiGop);

        // Lan (QL A01, thu ngan A02) chi co quyen xem bao cao o vai tro Quan ly tai A01, khong o A02
        // (vai tro doi theo don vi dang lam); xem bao cao bang Quan ly Mien Bac, pham vi gom A02.
        $this->actingAs($this->lamViec('ql.mienbac@example.com', 'A-MB'));

        $trang = Livewire::test(SoLieuTongQuan::class, ['pageFilters' => []])->assertOk();
        $this->assertSoLieu($trang, 'Doanh thu', number_format($doanhThu, 0, ',', '.').' ₫');
        $this->assertSoLieu($trang, 'Lãi gộp', number_format($laiGop, 0, ',', '.').' ₫');
        $this->assertSoLieu($trang, 'Đơn bán', '3');

        // Cung ky, cung pham vi: xep hang cua hang phai ra dung doanh thu va so don nhu bang tong quan.
        Livewire::test(XepHangCuaHang::class)
            ->assertTableColumnStateSet('doanh_thu', $doanhThu, $this->unit('A02'))
            ->assertTableColumnStateSet('so_don', 3, $this->unit('A02'));

        // Hang ban chay: dung tong so luong (ca am cua don tra), tien hang chua tru giam gia. Quan ly
        // khu vuc khong co khoi nay (chi so sanh cua hang) nen xem bang chu doanh nghiep.
        $this->actingAs($this->lamViec('chu@example.com', 'DN'));
        Livewire::test(HangBanChay::class)
            ->assertTableColumnStateSet('da_ban', 8, $this->op)
            ->assertTableColumnStateSet('tien_hang', 33_333 * 8, $this->op);
    }

    /**
     * Mot don giam gia chia cho hai dong hang khac nhau: ty le chia (giam_gia*don_gia*so_luong/tien_hang)
     * la phep chia so thuc trong SQL, tren SQLite hai so nguyen chia nhau lam tron xuong (het du); chi
     * dung duoc tren MariaDB, noi may chu that su chay. Phat hien khi dung so tinh tay o day: 3 op +
     * 1 may = 149.999 tien hang, giam 10% = 14.999, phai tra 135.000 dung bang doanh_thu_truoc_thue
     * (khong lech, khong sua BaoCaoBanHang).
     */
    public function test_ty_le_chia_giam_gia_nhieu_dong_khong_lech_tren_mariadb(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: phép chia số thực của BaoCaoBanHang::doanhThuTruocThue không có trên SQLite.');
        }

        $don = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 3, $this->may => 1],
            'giam_gia' => '10', 'kieu_giam' => 'phan_tram',
            'tong_da_xem' => 135_000,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 135_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);

        $this->assertSame(135_000, $don->tong_tien);
        $goc = BaoCaoBanHang::donHoanThanh([])->where('don_hang.id', $don->id);
        $this->assertSame(135_000, BaoCaoBanHang::doanhThuTruocThue($goc));
    }

    private function assertSoLieu(Testable $trang, string $nhan, string $giaTri): void
    {
        $o = (fn (): array => $this->getStats())->call($trang->instance());
        $thucTe = array_combine(
            array_map(fn ($stat) => $stat->getLabel(), $o),
            array_map(fn ($stat) => $stat->getValue(), $o),
        );
        $this->assertSame($giaTri, $thucTe[$nhan] ?? null, "Ô \"{$nhan}\"");
    }

    /** @param list<array{int, int}> $dong [bien the, so luong] */
    private function donTrucTuyenHoanThanh(int $tong, array $dong): DonHang
    {
        $don = $this->don('A02', $dong);
        DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->update(['don_gia' => 33_333, 'thue_suat' => 'KCT']);
        DB::table('don_hang')->where('id', $don->id)->update(['tien_hang' => $tong, 'tong_tien' => $tong]);
        $don->refresh();

        $xuLy = app(XuLyDonHang::class);
        $xuLy->xacNhan($don, $this->thuNgan, $this->thuNgan->id);
        $xuLy->hoanThanh($don, $this->thuNgan);

        return $don->refresh();
    }

    private function unit(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->firstOrFail();
    }
}
