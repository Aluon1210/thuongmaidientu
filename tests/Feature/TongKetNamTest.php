<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TongKetNam;
use App\Modules\Nen\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Trang "Recap 2026" (OpenSpec tong-ket-nam-2026): mua mo cua, ba trang thai sau rem va so lieu tong ket. Gio trong ten bien
 * va tham so la gio Viet Nam.
 */
class TongKetNamTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $khach;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->luc('2026-12-31 20:00');
        $this->khach = $this->khachDaXacMinh('0912345678');
    }

    /** @return array<string, array{string, bool}> */
    public static function mocMua(): array
    {
        return [
            'truoc ngay mo mot phut' => ['2026-12-30 23:59', false],
            'dung nua dem ngay mo' => ['2026-12-31 00:00', true],
            'phut cuoi cua ngay cuoi' => ['2027-02-05 23:59', true],
            'qua ngay cuoi' => ['2027-02-06 00:00', false],
        ];
    }

    #[DataProvider('mocMua')]
    public function test_chi_mo_trong_mua_va_menu_theo_mua(string $luc, bool $mo): void
    {
        $this->luc($luc);

        $this->assertSame($mo, TongKetNam::dangMo());
        $this->get('/tong-ket-nam')->assertStatus($mo ? 200 : 404);
        $trangChu = $this->get('/')->assertOk();
        $mo ? $trangChu->assertSee('Recap 2026')->assertSee(route('tong-ket-nam')) : $trangChu->assertDontSee('Recap 2026');
        $this->assertSame('05/02/2027', TongKetNam::ngayCuoi());
    }

    public function test_ba_trang_thai_sau_rem(): void
    {
        $this->get(route('tong-ket-nam'))->assertOk()
            ->assertSee('Đăng nhập để xem')->assertDontSee('id="so-lieu"', false)->assertDontSee('Năm món đắt nhất');

        $this->actingAs($this->khach)->get(route('tong-ket-nam'))->assertOk()
            ->assertSee('Chưa có món nào để kể')->assertSee(route('tai-khoan'))->assertDontSee('id="so-lieu"', false)->assertDontSee('Đăng nhập để xem');

        $this->mua('2026-03-02 10:00', [[$this->op, 1, 250_000]]);
        $this->get(route('tong-ket-nam'))->assertOk()
            ->assertSee('Năm món đắt nhất')->assertSee('id="so-lieu"', false)->assertDontSee('Chưa có món nào để kể')
            ->assertSee('Cảm ơn bạn đã đồng hành cùng Cherry suốt năm 2026.');
    }

    public function test_dang_nhap_tu_trang_recap_thi_quay_lai_dung_cho(): void
    {
        $dich = route('tong-ket-nam', ['rem' => 'mo']);

        Livewire::test('pages::tong-ket-nam')->call('dangNhap')->assertRedirect(route('login'));
        $this->assertSame($dich, session('url.intended'));
        $this->post(route('login'), ['email' => $this->khach->email, 'password' => 'password'])->assertRedirect($dich);
        $this->get($dich)->assertOk()->assertSee('Chưa có món nào để kể');
    }

    public function test_dem_dung_don_mon_tien_va_thang_cua_tung_nam(): void
    {
        $this->mua('2025-12-31 23:59', [[$this->op, 2, 100_000]]);
        $this->mua('2026-01-01 00:00', [[$this->may, 1, 9_000_000], [$this->op, 1, 120_000]]);
        $this->mua('2026-06-15 09:00', [[$this->op, 3, 130_000]]);
        $this->mua('2026-12-31 23:59', [[$this->may, 1, 8_000_000]]);
        // Khong tinh: qua nua dem giao thua, dang giao, da huy.
        $this->mua('2027-01-01 00:00', [[$this->may, 1, 7_000_000]]);
        $this->mua('2026-07-01 09:00', [[$this->may, 1, 7_000_000]], ['trang_thai' => 'dang_giao', 'hoan_thanh_luc' => null]);
        $this->mua('2026-07-02 09:00', [[$this->may, 1, 7_000_000]], ['trang_thai' => 'da_huy', 'hoan_thanh_luc' => null]);
        $this->luc('2027-01-05 10:00');

        [$nay, $truoc, $tatCa] = $this->ky();

        $this->assertSame([2026, 3, 2, 17_510_000], [$nay['nam'], $nay['don'], $nay['mon'], $nay['tong']]);
        $this->assertSame([1 => 9_120_000, 6 => 390_000, 12 => 8_000_000], array_filter(array_combine(range(1, 12), $nay['thang'])));
        $this->assertSame([2025, 1, 1, 200_000], [$truoc['nam'], $truoc['don'], $truoc['mon'], $truoc['tong']]);
        $this->assertSame([12 => 200_000], array_filter(array_combine(range(1, 12), $truoc['thang'])));
        $this->assertSame([0, 4, 2, 17_710_000], [$tatCa['nam'], $tatCa['don'], $tatCa['mon'], $tatCa['tong']]);
        $this->assertSame(['31/12/2025', '01/01/2026', '01/01/2026', '15/06/2026', '31/12/2026'], array_column($tatCa['dong'], 'ngay'));
        // Bon cau chuyen: mua nhieu nhat, don lon nhat.
        $this->assertSame(4, $nay['nhieu']['sl']);
        $this->assertSame(['ngay' => '01/01/2026', 'tien' => 9_120_000], $nay['lon']);
    }

    public function test_hang_tra_tru_vao_thang_da_mua_ke_ca_khi_tra_sang_nam_sau(): void
    {
        $motPhan = $this->mua('2026-11-20 10:00', [[$this->op, 3, 200_000], [$this->may, 1, 5_000_000]]);
        $this->tra($motPhan, '2026-12-05 10:00', [$this->op => 2]);
        $traHet = $this->mua('2026-08-08 10:00', [[$this->may, 1, 6_000_000]]);
        $this->tra($traHet, '2027-01-02 10:00', [$this->may => 1]);
        $this->luc('2027-01-05 10:00');

        [$ky] = $this->ky();

        $this->assertCount(1, $this->ky());
        $this->assertSame([1, 2, 5_200_000], [$ky['don'], $ky['mon'], $ky['tong']]);
        $this->assertSame([11 => 5_200_000], array_filter(array_combine(range(1, 12), $ky['thang'])));
        $this->assertSame([[1, 200_000], [1, 5_000_000]], array_map(fn (array $m): array => [$m['sl'], $m['tien']], $ky['dong']));
    }

    public function test_tra_hang_that_o_quay_cung_tru_dung(): void
    {
        $this->luc('2026-10-10 10:00');
        $this->datGia($this->op, 1_000_000);
        $thuNgan = $this->lamViec('thungan.a01@example.com', 'A01');
        DB::table('ton_kho')->updateOrInsert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op], ['so_luong' => 20, 'gia_von_binh_quan' => 500]);
        app(CaLamViec::class)->mo($thuNgan, 1_000_000);
        $don = app(BanTaiQuay::class)->hoanThanh($thuNgan, [
            'gio' => [$this->op => 3], 'tong_da_xem' => 3_000_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 3_000_000]],
            'nguoi_ban_id' => $thuNgan->id, 'so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách',
        ]);
        app(TraHang::class)->tra($thuNgan, $don->id, [$don->chiTiet()->value('id') => 1], 'Đổi ý');

        [$ky] = $this->ky();

        $this->assertSame([1, 1, 2_000_000, 2], [$ky['don'], $ky['mon'], $ky['tong'], $ky['dong'][0]['sl']]);
        // Don nhan vien lap o quay la cua khach, khong phai cua nhan vien.
        $this->assertNull(TongKetNam::cua($thuNgan));
    }

    public function test_don_co_giam_gia_chia_theo_so_thuc_tra(): void
    {
        // 3 dong 100.000 + 100.000 + 100.000, giam con 200.000: tong cac dong van dung 200.000.
        $sp = DB::table('bien_the')->whereNotIn('id', [$this->op, $this->may])->orderBy('id')->limit(2)->pluck('id');
        $this->mua('2026-05-05 10:00', [[$this->op, 1, 100_000], [(int) $sp[0], 1, 100_000], [(int) $sp[1], 1, 100_000]], ['tien_giam_gia' => 100_000, 'tong_tien' => 200_000]);
        // Doi diem het: con 0 dong nhung van la mon da mua.
        $this->mua('2026-06-06 10:00', [[$this->op, 1, 100_000]], ['tong_tien' => 0]);

        [$ky] = $this->ky();

        $this->assertSame([200_000, 200_000], [$ky['tong'], array_sum(array_column($ky['dong'], 'tien'))]);
        $this->assertSame([66_667, 66_666, 66_667, 0], array_column($ky['dong'], 'tien'));
        $this->assertSame(2, $ky['don']);
    }

    public function test_mon_dat_nhat_moi_san_pham_mot_lan_cung_gia_thi_mua_sau_dung_truoc(): void
    {
        $sp = DB::table('bien_the')->whereNotIn('san_pham_id', DB::table('bien_the')->whereIn('id', [$this->op, $this->may])->select('san_pham_id'))
            ->groupBy('san_pham_id')->selectRaw('min(id) as id')->orderBy('id')->limit(12)->pluck('id')->map(fn (mixed $id): int => (int) $id);
        $this->mua('2026-02-01 10:00', [[$this->op, 1, 700_000], [$this->may, 1, 900_000]]);
        $this->mua('2026-03-01 10:00', [[$this->op, 2, 900_000]]);
        foreach ($sp as $i => $id) {
            $this->mua('2026-04-01 10:00', [[$id, 1, 100_000 + $i]]);
        }

        [$ky] = $this->ky();

        $this->assertSame([14, TongKetNam::TOI_DA_DAT], [$ky['mon'], count($ky['dat'])]);
        $this->assertSame([[900_000, 3, '01/03/2026'], [900_000, 1, '01/02/2026'], [100_011, 1, '01/04/2026']],
            array_map(fn (array $m): array => [$m['gia'], $m['sl'], $m['ngay']], array_slice($ky['dat'], 0, 3)));
    }

    public function test_mua_rat_nhieu_thi_day_phoi_co_gioi_han_nhung_cac_con_so_van_du(): void
    {
        foreach (range(1, 65) as $i) {
            $this->mua('2026-09-01 10:00', [[$this->op, 1, 10_000 + $i]]);
        }

        [$ky] = $this->ky();

        $this->assertSame([65, 60, 5], [$ky['don'], count($ky['dong']), $ky['conNua']]);
        $this->assertSame(65 * 10_000 + 65 * 66 / 2, $ky['tong']);
        $this->assertSame([10_006, 10_065], [$ky['dong'][0]['gia'], $ky['dong'][59]['gia']]);
    }

    public function test_chi_mua_nam_truoc_thi_mo_nam_do(): void
    {
        $this->mua('2025-05-05 10:00', [[$this->op, 1, 300_000]]);

        $this->assertSame([2025], array_column($this->ky(), 'nam'));
        $this->actingAs($this->khach)->get(route('tong-ket-nam'))->assertOk()->assertSee('Năm món đắt nhất')->assertDontSee('data-nam', false);
    }

    public function test_moi_khach_chi_thay_don_cua_minh_va_don_quay_can_xac_minh_so(): void
    {
        $khac = $this->khachDaXacMinh('0987654321');
        $this->mua('2026-03-03 10:00', [[$this->op, 1, 111_000]]);
        $this->mua('2026-03-04 10:00', [[$this->may, 1, 222_000]], [], $khac);

        $this->assertSame([111_000], array_column($this->ky(), 'tong'));
        $this->assertSame([222_000], array_column($this->ky($khac), 'tong'));

        // Tai khoan chua xac minh so thi chua thay don mua o quay; xac minh roi thi thay.
        $moi = User::factory()->create();
        DB::table('khach_hang')->where('so_dien_thoai', '0987654321')->update(['tai_khoan_id' => null]);
        $this->assertNull(TongKetNam::cua($moi));
        DB::table('khach_hang')->where('so_dien_thoai', '0987654321')->update(['tai_khoan_id' => $moi->id]);
        $this->assertSame([222_000], array_column($this->ky($moi), 'tong'));
    }

    public function test_don_o_nuoc_nao_chi_hien_khi_xem_nuoc_do(): void
    {
        // Mo trang web cho Lao: co cua hang nhan don va co danh sach tinh, huyen.
        DB::table('org_units')->where('code', 'L01')->update(['nhan_don_truc_tuyen' => true]);
        $tep = tempnam(sys_get_temp_dir(), 'tinh-huyen-lao').'.php';
        file_put_contents($tep, "<?php return [9001 => ['Thủ đô Viêng Chăn', [900001 => ['Huyện Thử Một', 17.97, 102.61]]]];");
        $this->beforeApplicationDestroyed(fn () => @unlink($tep));
        config(['quoc-gia.LA.noi_giao.tep' => $tep]);
        $this->mua('2026-03-03 10:00', [[$this->op, 1, 111_000]]);
        $this->mua('2026-04-04 10:00', [[$this->op, 1, 90_000]], ['don_vi_id' => $this->donVi('L01')]);
        $this->assertSame([111_000], array_column($this->ky(), 'tong'));

        request()->cookies->set(NuocWeb::COOKIE, 'LA');
        request()->attributes->remove(NuocWeb::COOKIE);
        $this->assertSame([90_000], array_column($this->ky(), 'tong'));
        $this->assertNull(TongKetNam::cua($this->khach)['diem'] ?? null);

        $trang = $this->actingAs($this->khach)->withCookie(NuocWeb::COOKIE, 'LA')->get(route('tong-ket-nam'))->assertOk();
        $this->assertSame(['₭', 90_000], [$this->soLieuTrongTrang($trang->getContent())['kyHieu'], $this->soLieuTrongTrang($trang->getContent())['ky'][0]['tong']]);
    }

    public function test_trang_khong_lo_gia_von_ten_nhan_vien_va_ten_hang_la_khong_pha_trang(): void
    {
        $nhanVien = $this->nhanVien('thungan.a01@example.com');
        $don = $this->mua('2026-03-03 10:00', [[$this->op, 1, 111_000]], ['nguoi_tao_id' => $nhanVien->id]);
        DB::table('chi_tiet_don_hang')->where('don_hang_id', $don)->update(['gia_von' => 98_765, 'ten_hang' => 'Ốp </script><script>alert(1)</script> & "viền"']);

        $trang = $this->actingAs($this->khach)->get(route('tong-ket-nam'))->assertOk()
            ->assertDontSee('98765')->assertDontSee($nhanVien->name)->assertDontSee('<script>alert(1)', false);
        $this->assertSame('Ốp </script><script>alert(1)</script> & "viền"', $this->soLieuTrongTrang($trang->getContent())['ky'][0]['dong'][0]['ten']);
    }

    public function test_diem_thanh_vien_va_nhom_hang_mua_nhieu_nhat(): void
    {
        $don = $this->mua('2026-03-03 10:00', [[$this->op, 1, 250_000], [$this->may, 1, 750_000]]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => DB::table('khach_hang')->where('tai_khoan_id', $this->khach->id)->value('id'), 'don_hang_id' => $don, 'so_diem' => 10, 'ly_do' => 'tich_diem', 'created_at' => now()]);

        $tongKet = TongKetNam::cua($this->khach);

        $this->assertSame(10, $tongKet['diem']['so'] ?? null);
        $this->assertGreaterThan(0, $tongKet['diem']['tien'] ?? 0);
        $this->assertSame([75, false], [$tongKet['ky'][0]['nhom']['phanTram'] ?? null, $tongKet['ky'][0]['nhom']['motMinh'] ?? null]);
    }

    private function luc(string $gioVietNam): void
    {
        $this->travelTo(CarbonImmutable::parse($gioVietNam, 'Asia/Ho_Chi_Minh'));
    }

    private function khachDaXacMinh(string $so): User
    {
        $khach = User::factory()->create();
        DB::table('khach_hang')->insert(['ten' => $khach->name, 'so_dien_thoai' => $so, 'tai_khoan_id' => $khach->id, 'created_at' => now(), 'updated_at' => now()]);

        return $khach;
    }

    /**
     * Don mua tai quay A01 cua khach, hoan thanh luc $luc.
     *
     * @param  list<array{int, int, int}>  $mon  [bien the, so luong, don gia]
     * @param  array<string, mixed>  $them
     */
    private function mua(string $luc, array $mon, array $them = [], ?User $khach = null): int
    {
        $at = CarbonImmutable::parse($luc, 'Asia/Ho_Chi_Minh')->utc();
        $tong = array_sum(array_map(fn (array $m): int => $m[1] * $m[2], $mon));
        $don = DB::table('don_hang')->insertGetId($them + [
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A01'),
            'khach_hang_id' => DB::table('khach_hang')->where('tai_khoan_id', ($khach ?? $this->khach)->id)->value('id'),
            'tien_hang' => $tong, 'tong_tien' => $tong, 'hoan_thanh_luc' => $at, 'created_at' => $at, 'updated_at' => $at,
        ]);
        foreach ($mon as [$bienThe, $soLuong, $gia]) {
            DB::table('chi_tiet_don_hang')->insert(['don_hang_id' => $don, 'bien_the_id' => $bienThe, 'ten_hang' => 'Hàng '.$bienThe,
                'so_luong' => $soLuong, 'don_gia' => $gia, 'gia_von' => 1, 'thue_suat' => '10']);
        }

        return $don;
    }

    /**
     * Don tra: so luong va tien am, moi dong tro ve dong da ban (nhu TraHang ghi).
     *
     * @param  array<int, int>  $tra  bien the => so luong tra
     */
    private function tra(int $donGoc, string $luc, array $tra): void
    {
        $at = CarbonImmutable::parse($luc, 'Asia/Ho_Chi_Minh')->utc();
        $goc = DB::table('chi_tiet_don_hang')->where('don_hang_id', $donGoc)->whereIn('bien_the_id', array_keys($tra))->get();
        $tien = -(int) $goc->sum(fn (\stdClass $d): int => $d->don_gia * $tra[$d->bien_the_id]);
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A01'), 'don_goc_id' => $donGoc,
            'khach_hang_id' => DB::table('don_hang')->where('id', $donGoc)->value('khach_hang_id'),
            'tien_hang' => $tien, 'tong_tien' => $tien, 'hoan_thanh_luc' => $at, 'created_at' => $at, 'updated_at' => $at,
        ]);
        foreach ($goc as $d) {
            DB::table('chi_tiet_don_hang')->insert(['don_hang_id' => $don, 'bien_the_id' => $d->bien_the_id, 'dong_goc_id' => $d->id, 'ten_hang' => $d->ten_hang,
                'so_luong' => -$tra[$d->bien_the_id], 'don_gia' => $d->don_gia, 'gia_von' => 1, 'thue_suat' => '10']);
        }
    }

    /** @return list<array<string, mixed>> */
    private function ky(?User $khach = null): array
    {
        return TongKetNam::cua($khach ?? $this->khach)['ky'] ?? [];
    }

    /** @return array<string, mixed> */
    private function soLieuTrongTrang(string $trang): array
    {
        $this->assertSame(1, preg_match('#<script type="application/json" id="so-lieu">(.*?)</script>#s', $trang, $m));

        return json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
