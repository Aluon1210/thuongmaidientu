<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Actions\GuiThuTriAn;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\KhachHang\Notifications\ThuTriAn;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Thu tri an: cam on mua hang tai quay, dat moc diem, sinh nhat, ngung nhan thu.
 */
class ThuTriAnTest extends TestCase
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
        app(CaLamViec::class)->mo($this->nguoi, 0);
        $this->moc('');
        Notification::fake();
    }

    public function test_don_quay_gui_thu_cam_on_khi_khach_co_email(): void
    {
        $this->banTaiQuay();
        Notification::assertNothingSent();

        $khach = KhachHang::query()->sole();
        $khach->forceFill(['email' => 'khach@example.com'])->save();
        $don = $this->banTaiQuay();

        $this->assertSame([ThuTriAn::CAM_ON], $this->daGui('khach@example.com'));
        $thu = $this->thu(ThuTriAn::CAM_ON);
        $this->assertSame([$don->ma(), 105_000, 10, 20], [$thu->chiTiet['ma_don'], $thu->chiTiet['tong_tien'], $thu->chiTiet['diem_cong'], $thu->chiTiet['diem']]);
    }

    public function test_dat_moc_gui_mot_thu_moi_moc_va_thay_thu_cam_on(): void
    {
        $this->banTaiQuay();
        KhachHang::query()->sole()->forceFill(['email' => 'khach@example.com'])->save();
        // Moi don 10 diem. Don thu hai len 20 diem, vuot moc 5 va 10 cung luc: mot thu cho moc 10.
        $this->moc('5, 10, 30');

        $this->banTaiQuay();
        $this->banTaiQuay();
        $this->banTaiQuay();

        $this->assertSame([ThuTriAn::DAT_MOC, ThuTriAn::DAT_MOC, ThuTriAn::CAM_ON], $this->daGui('khach@example.com'));
        $this->assertSame([10, 30], $this->guiLoai(ThuTriAn::DAT_MOC)->map(fn (ThuTriAn $t): int|string => $t->chiTiet['moc'])->all());
        $this->assertSame(3, DB::table('thu_da_gui')->where('loai', 'dat_moc')->count());
    }

    public function test_khach_da_ngung_nhan_hoac_don_truc_tuyen_khong_co_thu_cam_on(): void
    {
        $this->banTaiQuay();
        KhachHang::query()->sole()->forceFill(['email' => 'khach@example.com', 'ngung_nhan_thu_at' => now()])->save();
        $this->moc('1');
        $this->banTaiQuay();

        $don = $this->don('A02', [[$this->op, 1]]);
        app(XuLyDonHang::class)->xacNhan($don, $this->nguoi, $this->nguoi->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $this->nguoi);

        Notification::assertSentOnDemandTimes(ThuTriAn::class, 0);
    }

    public function test_sinh_nhat_gui_mot_lan_moi_nam_va_29_2_gui_ngay_28_2_nam_khong_nhuan(): void
    {
        $tao = fn (string $so, string $sinh, ?string $email = 'a@example.com'): KhachHang => KhachHang::query()->forceCreate([
            'so_dien_thoai' => $so, 'ten' => 'Khách '.$so, 'email' => $email, 'ngay_sinh' => $sinh,
        ]);
        $tao('0900000001', '1990-02-28');
        $tao('0900000002', '2000-02-29');
        $tao('0900000003', '1995-02-28', null);
        $tao('0900000004', '1995-03-01');
        $tuGui = app(GuiThuTriAn::class);
        $hom = CarbonImmutable::create(2027, 2, 28, 8);

        $this->assertSame([2, 0], [$tuGui->sinhNhat($hom), $tuGui->sinhNhat($hom)]);
        $this->assertSame(1, $tuGui->sinhNhat(CarbonImmutable::create(2028, 2, 28, 8)));
        $this->assertSame(1, $tuGui->sinhNhat(CarbonImmutable::create(2028, 2, 29, 8)));
        $this->assertSame([ThuTriAn::SINH_NHAT], array_unique($this->daGui('a@example.com')));
    }

    public function test_ngung_nhan_thu_can_chu_ky_va_phai_bam_nut(): void
    {
        $khach = KhachHang::query()->forceCreate(['so_dien_thoai' => '0900000009', 'ten' => 'Khách', 'email' => 'k@example.com']);
        $lienKet = URL::signedRoute('thu.ngung-nhan', $khach->id);
        auth()->logout();

        $this->get(route('thu.ngung-nhan', $khach->id))->assertForbidden();
        $this->post(route('thu.ngung-nhan', $khach->id))->assertForbidden();
        $this->get($lienKet)->assertOk()->assertSee('Ngừng nhận thư');
        $this->assertNull($khach->refresh()->ngung_nhan_thu_at);

        $this->post($lienKet)->assertOk()->assertSee('Bạn sẽ không nhận');
        $this->assertNotNull($khach->refresh()->ngung_nhan_thu_at);
    }

    public function test_noi_dung_thu_co_lien_ket_ngung_nhan_va_vo_hieu_ky_hieu_trong_ten(): void
    {
        $khach = KhachHang::query()->forceCreate(['so_dien_thoai' => '0900000010', 'ten' => 'An [bấm](http://x.y)', 'email' => 'k@example.com']);

        $thu = (new ThuTriAn($khach->id, ThuTriAn::SINH_NHAT))->toMail();
        $html = (string) $thu->render();

        $this->assertSame('Chúc mừng sinh nhật!', $thu->subject);
        $this->assertStringContainsString('ngung-nhan-thu/'.$khach->id.'?signature=', $html);
        $this->assertStringNotContainsString('href="http://x.y"', $html);
    }

    private function banTaiQuay(): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->nguoi, [
            'gio' => [$this->op => 1], 'tong_da_xem' => 105_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 105_000]],
            'nguoi_ban_id' => $this->nguoi->id, 'so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách Thử',
        ]);
    }

    private function moc(string $moc): void
    {
        app(BusinessSettings::class)->fill(['moc_diem_tri_an' => $moc])->save();
    }

    /** @return list<string> loai thu theo thu tu gui toi dia chi nay */
    private function daGui(string $email): array
    {
        $loai = [];
        foreach (Notification::sentNotifications()[AnonymousNotifiable::class] ?? [] as $theoLop) {
            foreach ($theoLop[ThuTriAn::class] ?? [] as $lan) {
                if ($lan['notifiable']->routes['mail'] === $email) {
                    $loai[] = $lan['notification']->loai;
                }
            }
        }

        return $loai;
    }

    /** @return Collection<int, ThuTriAn> */
    private function guiLoai(string $loai): Collection
    {
        return Notification::sent(new AnonymousNotifiable, ThuTriAn::class)->filter(fn (ThuTriAn $t): bool => $t->loai === $loai)->values();
    }

    private function thu(string $loai): ThuTriAn
    {
        return $this->guiLoai($loai)->sole();
    }
}
