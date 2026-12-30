<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\DoiTraHang;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\User;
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
 * Doi, tra hang tai quay (the QUAY-10).
 */
class TraHangTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 33_333]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0, 'thue_suat' => 'KCT']);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 100_000);
    }

    /** @param array<string, mixed> $them */
    private function ban(array $them = []): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, $them + [
            'gio' => [$this->op => 3],
            'tong_da_xem' => 99_999,
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 100_000]],
            'nguoi_ban_id' => $this->thuNgan->id,
        ]);
    }

    private function tra(DonHang $don, int $so): DonHang
    {
        return app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => $so], 'Khách đổi ý');
    }

    private function tienCa(): int
    {
        return (int) DB::table('thanh_toan')->where('hinh_thuc', 'tien_mat')->sum('so_tien');
    }

    private function biTuChoi(callable $viec, string $o): void
    {
        try {
            $viec();
            $this->fail('Phải bị từ chối.');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey($o, $loi->errors(), $loi->getMessage());
        }
    }

    public function test_mua_3_tra_2_thi_khong_tra_them_2_duoc_va_don_da_tra_khong_huy_duoc(): void
    {
        $don = $this->ban();
        $tra = $this->tra($don, 2);

        $this->assertSame([$don->id, -66_666], [(int) $tra->getAttribute('don_goc_id'), (int) $tra->tong_tien]);
        $this->assertSame(-2, (int) $tra->chiTiet()->value('so_luong'));
        $this->assertSame(4, $this->ton('A02', $this->op));
        $this->assertSame(33_333, $this->tienCa());

        $this->biTuChoi(fn () => $this->tra($don, 2), 'dong');
        $this->assertSame([4, 33_333], [$this->ton('A02', $this->op), $this->tienCa()]);

        $huy = app(HuyDonTaiQuay::class);
        $this->biTuChoi(fn () => $huy->huy($this->thuNgan, $don->id, 'Nhầm'), 'don');
        $this->biTuChoi(fn () => $huy->huy($this->thuNgan, $tra->id, 'Nhầm'), 'don');
        $this->biTuChoi(fn () => $this->tra($tra, 1), 'don');

        // Doanh so va doanh thu tru phan tra, so don khong tang.
        $dong = BaoCaoBanHang::theoNguoiBan(BaoCaoBanHang::donHoanThanh([]), User::query()->whereKey($this->thuNgan->id))->firstOrFail();
        $this->assertSame([1, 33_333], [(int) $dong->getAttribute('so_don'), (int) $dong->getAttribute('tien')]);
        $this->assertSame(33_333, BaoCaoBanHang::doanhThuTruocThue(BaoCaoBanHang::donHoanThanh([])));
    }

    public function test_don_giam_gia_tra_tung_mon_thi_tong_hoan_dung_so_da_thu_va_don_huy_thi_khong_tra_duoc(): void
    {
        $don = $this->ban(['giam_gia' => '10000', 'ly_do_giam_gia' => 'Khách quen', 'tong_da_xem' => 89_999]);

        $hoan = [];
        foreach ([1, 1, 1] as $so) {
            $hoan[] = -(int) $this->tra($don, $so)->tong_tien;
        }

        $this->assertSame([29_999, 30_000, 30_000], $hoan);
        $this->assertSame(0, $this->tienCa());
        $this->assertSame(0, (int) DB::table('don_hang')->sum('tien_giam_gia'));
        $this->assertSame(0, BaoCaoBanHang::doanhThuTruocThue(BaoCaoBanHang::donHoanThanh([])));

        $huy = $this->ban();
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $huy->id, 'Nhầm');
        $this->biTuChoi(fn () => $this->tra($huy, 1), 'don');
    }

    public function test_ngay_thu_tam_va_cua_hang_khac_bi_tu_choi(): void
    {
        $don = $this->ban();

        // Qua ngay thi phai dong ca cu, mo ca moi moi tra duoc.
        $sang = function (int $ngay): void {
            app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->whereNull('dong_luc')->value('id'), 0);
            $this->travel($ngay)->days();
            app(CaLamViec::class)->mo($this->thuNgan, 100_000);
        };
        $sang(TraHang::SO_NGAY);
        $this->tra($don, 1);
        $sang(1);
        $this->biTuChoi(fn () => $this->tra($don, 1), 'don');
        $this->travelBack();

        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->whereNull('dong_luc')->value('id'), 0);
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A01'));
        app(CaLamViec::class)->mo($this->thuNgan, 0);
        $this->biTuChoi(fn () => $this->tra($don, 1), 'don');
    }

    public function test_hoan_tien_mat_truoc_khong_qua_so_da_thu_va_tra_het_thi_diem_ve_nhu_cu(): void
    {
        $khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Quen', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'so_diem' => 300, 'ly_do' => 'dieu_chinh', 'created_at' => now(), 'updated_at' => now()]);
        // 99.999 - 30.000 diem = 69.999, tra 20.000 tien mat va 49.999 the.
        $don = $this->ban([
            'tong_da_xem' => 69_999, 'so_diem' => '300', 'so_dien_thoai' => '0912345678',
            'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 20_000], ['hinh_thuc' => 'the_ngan_hang', 'so_tien' => 49_999]],
        ]);

        $tra = $this->tra($don, 1);

        $this->assertSame([-23_333, -10_000], [(int) $tra->tong_tien, (int) $tra->getAttribute('tien_tru_diem')]);
        $khoan = DB::table('thanh_toan')->where('don_hang_id', $tra->id)->orderBy('id')->pluck('so_tien', 'hinh_thuc')->map(fn ($s) => (int) $s)->all();
        $this->assertSame(['tien_mat' => -20_000, 'the_ngan_hang' => -3_333], $khoan);
        Livewire::test(DonTrongCa::class)->assertSee('Đã hoàn: Tiền mặt 20.000 ₫ · Thẻ 3.333 ₫')->assertSee('Đã thu: Tiền mặt 20.000 ₫ · Thẻ 49.999 ₫');

        $this->tra($don, 2);
        $this->assertSame(0, (int) DB::table('thanh_toan')->sum('so_tien'));
        $this->assertSame(-30_000, (int) DB::table('don_hang')->whereNotNull('don_goc_id')->sum('tien_tru_diem'));
        $this->assertSame(300, (int) DB::table('lich_su_diem')->sum('so_diem'));
    }

    public function test_may_bao_hanh_tra_theo_tung_so_se_ri(): void
    {
        DB::table('san_pham')->whereIn('id', DB::table('bien_the')->where('id', $this->may)->select('san_pham_id'))->update(['so_thang_bao_hanh' => 12]);
        DB::table('bien_the')->where('id', $this->may)->update(['gia_ban' => 1_000_000]);
        $don = $this->ban(['gio' => [$this->may => 2], 'tong_da_xem' => 2_000_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 2_000_000]], 'so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách', 'seri' => [$this->may => ['A', 'B']]]);

        $tra = app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->where('so_seri', 'B')->value('id') => 1], 'Lỗi');

        $this->assertSame(['B', null], [$tra->chiTiet()->value('so_seri'), $tra->chiTiet()->value('bao_hanh_den')]);
        $this->assertSame(4, $this->ton('A02', $this->may));
        $this->biTuChoi(fn () => app(TraHang::class)->tra($this->thuNgan, $don->id, [999999 => 1], 'Lỗi'), 'dong');
        $this->biTuChoi(fn () => app(TraHang::class)->tra($this->thuNgan, $don->id, [], 'Lỗi'), 'dong');
    }

    public function test_man_hinh_tim_don_xem_tien_hoan_xac_nhan_va_don_trong_ca(): void
    {
        $don = $this->ban(['so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách']);
        $dong = $don->chiTiet()->value('id');

        Livewire::test(DoiTraHang::class)
            ->set('tuKhoa', '0912345678')->call('tim')->assertSee($don->ma())
            ->call('chon', $don->id)->assertSee('còn trả được 3')
            ->set("so.{$dong}", '4')->assertSee('chỉ còn trả được 3')
            ->set("so.{$dong}", '2')->assertSee('Tiền hoàn: 66.666 ₫')
            ->set('lyDo', 'Khách đổi ý')
            ->callAction('traHang')
            ->assertSee('Trả lại khách: Tiền mặt 66.666 ₫')
            ->assertSee('Đổi hàng: mở giỏ mới');

        Livewire::test(DonTrongCa::class)
            ->assertSee('Đơn trả của '.$don->ma())
            ->assertSee('-66.666 ₫')
            ->assertSee('Đã có trả hàng')
            ->assertDontSee('Hủy đơn');
    }
}
