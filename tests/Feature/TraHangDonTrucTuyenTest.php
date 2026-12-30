<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\DoiTraHang;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BanTaiQuay\Support\SoQuy;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\HoaDonVanHanh\Models\HoaDonDienTu;
use App\Modules\Nen\Models\User;
use App\Modules\ThanhToan\Actions\GhiThanhToan;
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
 * Tra hang cua don dat tren trang web da giao xong, tai quay cua cua hang da giao.
 */
class TraHangDonTrucTuyenTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->actingAs($this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02'));
        app(CaLamViec::class)->mo($this->thuNgan, 500_000);
    }

    /** Don web 3 cai op, 300.000d, giao tu A02. */
    private function donDaGiao(bool $qr = false, ?DonHang $don = null): DonHang
    {
        $don ??= $this->don('A02', [[$this->op, 3]]);
        if ($qr) {
            DB::table('thanh_toan')->where('don_hang_id', $don->id)->delete();
            app(GhiThanhToan::class)->chuyenKhoanWeb($don->id, 300_000, 'QR'.$don->id);
        }
        $xuLy = app(XuLyDonHang::class);
        $xuLy->xacNhan($don, $this->thuNgan, $this->thuNgan->id);
        $xuLy->hoanThanh($don->refresh(), $this->thuNgan);

        return $don->refresh();
    }

    private function tra(DonHang $don, int $so, string $hoanBang = 'chuyen_khoan'): DonHang
    {
        return app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => $so], 'Khách đổi ý', $hoanBang);
    }

    private function tienCa(): int
    {
        return app(CaLamViec::class)->duKien(app(CaLamViec::class)->dangMo($this->thuNgan));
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

    public function test_don_tra_khi_nhan_hoan_tien_mat_tra_nhieu_lan_va_keo_theo_ton_diem_hoa_don_so_quy(): void
    {
        $don = $this->donDaGiao();
        $diemTruoc = (int) DB::table('lich_su_diem')->sum('so_diem');
        $this->assertGreaterThan(0, $diemTruoc);
        $tienTruoc = $this->tienCa();

        $tra = $this->tra($don, 2);

        $this->assertSame(['tai_quay', -200_000], [$tra->kenh, (int) $tra->tong_tien]);
        $this->assertSame(4, $this->ton('A02', $this->op));
        $this->assertSame($tienTruoc - 200_000, $this->tienCa());
        $this->assertSame(['tien_mat' => -200_000], DB::table('thanh_toan')->where('don_hang_id', $tra->id)->pluck('so_tien', 'hinh_thuc')->map(fn ($s) => (int) $s)->all());
        $soQuy = app(SoQuy::class)->ngay($this->donVi('A02'), now('Asia/Ho_Chi_Minh')->toDateString());
        $this->assertSame(200_000, $soQuy['chi']);

        $this->biTuChoi(fn () => $this->tra($don, 2), 'dong');
        $this->tra($don, 1);
        $this->biTuChoi(fn () => $this->tra($don, 1), 'dong');

        $this->assertSame([5, $tienTruoc - 300_000], [$this->ton('A02', $this->op), $this->tienCa()]);
        $this->assertSame(0, (int) DB::table('lich_su_diem')->sum('so_diem'));
        $goc = HoaDonDienTu::query()->where(['don_hang_id' => $don->id, 'loai' => 'goc'])->firstOrFail();
        $this->assertSame(2, HoaDonDienTu::query()->where('hoa_don_goc_id', $goc->id)->count());
        // Don web khong co nguoi ban nen khong co hoa hong de tru.
        $this->assertSame(0, DB::table('hoa_hong')->count());
    }

    public function test_don_thu_ho_chua_vao_ca_khong_hoan_tien_mat_nhan_vao_ca_roi_thi_hoan_duoc(): void
    {
        // Giao xong luc nguoi giao khong mo ca nen tien thu ho chua vao ca nao.
        app(CaLamViec::class)->dong($this->thuNgan, (int) DB::table('ca_lam')->value('id'), 500_000);
        $don = $this->donDaGiao();
        app(CaLamViec::class)->mo($this->thuNgan, 500_000);
        $khoan = DB::table('thanh_toan')->where('don_hang_id', $don->id)->sole();
        $this->assertSame(['da_thanh_toan', null], [$khoan->trang_thai, $khoan->ca_lam_id]);
        [$tienTruoc, $tonTruoc] = [$this->tienCa(), $this->ton('A02', $this->op)];

        $this->biTuChoi(fn () => $this->tra($don, 1), 'don');
        Livewire::test(DoiTraHang::class)->set('tuKhoa', '0912345678')->call('tim')->call('chon', $don->id)
            ->set('so.'.$don->chiTiet()->value('id'), '1')->assertSee('nhận tiền thu hộ vào ca trước');
        $this->assertSame([$tienTruoc, $tonTruoc], [$this->tienCa(), $this->ton('A02', $this->op)]);
        $this->assertSame(0, DB::table('don_hang')->where('don_goc_id', $don->id)->count());

        app(CaLamViec::class)->nhanThuHo($this->thuNgan, (int) $khoan->id);
        $this->tra($don, 1);
        $this->assertSame([$tienTruoc + 300_000 - 100_000, $tonTruoc + 1], [$this->tienCa(), $this->ton('A02', $this->op)]);
    }

    public function test_don_qr_chuyen_khoan_cho_duyet_hoac_tien_mat_va_khong_hoan_qua_so_da_thu(): void
    {
        $don = $this->donDaGiao(qr: true);
        $tienTruoc = $this->tienCa();

        $tra = $this->tra($don, 1);

        $this->assertSame($tienTruoc, $this->tienCa());
        $khoan = DB::table('thanh_toan')->where('don_hang_id', $tra->id)->sole();
        $this->assertSame(['chuyen_khoan', 'cho_thanh_toan', -100_000], [$khoan->hinh_thuc, $khoan->trang_thai, (int) $khoan->so_tien]);
        $this->assertSame('0912345678', $tra->getAttribute('so_dien_thoai_nhan'));
        Livewire::test(DonTrongCa::class)->assertSee('Chuyển khoản 100.000 ₫ (chờ duyệt)');
        $this->assertTrue(app(GhiThanhToan::class)->daHoan((int) $khoan->id, $this->thuNgan, 'HOAN1'));

        $this->biTuChoi(fn () => $this->tra($don, 1, 'vi_dien_tu'), 'don');
        $mat = $this->tra($don, 2, 'tien_mat');
        // Tien mat cung cho duyet: ket chua doi, chua co trong so quy.
        $this->assertSame($tienTruoc, $this->tienCa());
        $khoanMat = DB::table('thanh_toan')->where('don_hang_id', $mat->id)->sole();
        $this->assertSame(['tien_mat', 'cho_thanh_toan', -200_000], [$khoanMat->hinh_thuc, $khoanMat->trang_thai, (int) $khoanMat->so_tien]);
        $this->assertSame(0, app(SoQuy::class)->ngay($this->donVi('A02'), now('Asia/Ho_Chi_Minh')->toDateString())['chi']);
        $this->assertSame(0, (int) DB::table('thanh_toan')->sum('so_tien'));
    }

    public function test_qua_7_ngay_tinh_tu_luc_giao_sai_cua_hang_va_chua_giao_xong_bi_tu_choi(): void
    {
        $chua = $this->don('A02', [[$this->op, 1]]);
        $this->biTuChoi(fn () => $this->tra($chua, 1), 'don');
        app(XuLyDonHang::class)->xacNhan($chua, $this->thuNgan, $this->thuNgan->id);
        $this->biTuChoi(fn () => $this->tra($chua, 1), 'don');

        $don = $this->donDaGiao();
        DB::table('don_hang')->where('id', $don->id)->update(['created_at' => now()->subDays(30)]);
        // Qua ngay thi phai dong ca cu, mo ca moi moi tra duoc (quen-dong-ca).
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

    public function test_don_da_chuyen_cua_hang_thi_tra_o_cua_hang_da_giao(): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 5]);
        $don = $this->don('B01', [[$this->op, 3]]);
        DB::table('don_hang')->where('id', $don->id)->update(['don_vi_id' => $this->donVi('A02')]);

        $don = $this->donDaGiao(don: $don->refresh());
        $this->tra($don, 1);

        $this->assertSame([3, 5], [$this->ton('A02', $this->op), $this->ton('B01', $this->op)]);
    }

    public function test_man_hinh_tra_don_web_theo_so_dien_thoai_va_khach_thay_don_da_tra(): void
    {
        $don = $this->donDaGiao(qr: true);
        $dong = $don->chiTiet()->value('id');
        $khach = User::factory()->create();
        DB::table('don_hang')->where('id', $don->id)->update(['nguoi_tao_id' => $khach->id]);

        Livewire::test(DoiTraHang::class)
            ->set('tuKhoa', '0912345678')->call('tim')->assertSee($don->ma())->assertSee('đã chuyển khoản trước')
            ->call('chon', $don->id)->assertSee('Hoàn tiền bằng')
            ->set("so.{$dong}", '1')->assertSee('Tiền hoàn: 100.000 ₫')
            ->set('lyDo', 'Khách đổi ý')
            ->callAction('traHang')
            ->assertSee('Chờ người duyệt chuyển khoản lại khách');

        $this->actingAs($khach);
        $this->get(route('don-hang'))->assertOk()->assertSee('Đã trả một phần');
        $this->get(route('don-hang.xem', $don->id))->assertOk()->assertSee('Đã trả một phần')->assertSee('Đã trả 1')->assertSee('sẽ chuyển khoản lại bạn');
    }
}
