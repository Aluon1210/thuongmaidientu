<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\DatHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Notifications\ThuTinhTrangDon;
use App\Modules\Nen\Filament\Pages\ManageBusinessSettings;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PDOException;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Thu bao tinh trang don va nhac cua hang khi don cho lau (the WEB-06).
 */
class ThuTinhTrangDonTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $khach;

    private User $nguoi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        $this->khach = User::factory()->create(['name' => 'An [bấm](http://xau.example)']);
        $this->nguoi = $this->lamViec('ql.a01@example.com', 'A02');
    }

    public function test_moi_lan_doi_trang_thai_dung_mot_thu(): void
    {
        Notification::fake([ThuTinhTrangDon::class]);

        $don = $this->datHang();
        $this->assertSame(['cho_xac_nhan'], $this->thuDaGui());
        $this->xuLy()->xacNhan($don, $this->nguoi, $this->nguoi->id);
        $this->xuLy()->hoanThanh($don->refresh(), $this->nguoi);
        $this->assertSame(['cho_xac_nhan', 'dang_giao', 'hoan_thanh'], $this->thuDaGui());

        $this->xuLy()->huy($this->donCuaKhach(), $this->nguoi, 'Khách hay bom hàng');
        $this->xuLy()->khachHuy($this->donCuaKhach(), $this->khach);
        $this->assertSame(['da_huy', 'da_huy'], array_slice($this->thuDaGui(), 3));

        Notification::assertSentTimes(ThuTinhTrangDon::class, 5);
    }

    public function test_khong_gui_khi_chuyen_cua_hang_giao_khong_thanh_hoac_khong_co_tai_khoan_dat(): void
    {
        Notification::fake([ThuTinhTrangDon::class]);

        $hong = $this->donCuaKhach();
        $this->xuLy()->xacNhan($hong, $this->nguoi, $this->nguoi->id);
        $this->xuLy()->giaoThatBai($hong->refresh(), $this->nguoi, 'Không gọi được');
        $this->assertSame(['dang_giao'], $this->thuDaGui());

        $this->xuLy()->huy($this->don('A02', [[$this->op, 1]]), $this->nguoi, 'Hết hàng');

        $chu = $this->lamViec('chu@example.com', 'DN');
        $don = $this->donCuaKhach();
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        $this->xuLy()->chuyen($don, $chu, $this->donVi('A01'));

        Notification::assertSentTimes(ThuTinhTrangDon::class, 1);
    }

    public function test_don_tai_quay_khong_gui(): void
    {
        Notification::fake([ThuTinhTrangDon::class]);
        app(CaLamViec::class)->mo($this->nguoi, 0);
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 100_000]);

        $don = app(BanTaiQuay::class)->hoanThanh($this->nguoi, [
            'gio' => [$this->op => 1], 'tong_da_xem' => 100_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 100_000]],
            'nguoi_ban_id' => $this->nguoi->id, 'so_dien_thoai' => '0912345678', 'ten_khach' => 'An',
        ]);
        ThuTinhTrangDon::gui($don->id, 'hoan_thanh');

        Notification::assertNothingSent();
    }

    public function test_giao_dich_bi_huy_thi_khong_co_thu(): void
    {
        $don = $this->donCuaKhach();
        $this->xuLy()->xacNhan($don, $this->nguoi, $this->nguoi->id);
        Notification::fake([ThuTinhTrangDon::class]);
        Event::listen(DonHoanThanh::class, fn () => throw new RuntimeException('hong'));

        try {
            $this->xuLy()->hoanThanh($don->refresh(), $this->nguoi);
            $this->fail('Phải báo lỗi.');
        } catch (RuntimeException $loi) {
            $this->assertSame('hong', $loi->getMessage());
        }

        $this->assertSame('dang_giao', $don->refresh()->trang_thai);
        Notification::assertNothingSent();
    }

    public function test_thu_qua_hang_doi_va_cho_giao_dich_ben_ngoai_xong(): void
    {
        $don = $this->donCuaKhach();
        Notification::fake([ThuTinhTrangDon::class]);
        ThuTinhTrangDon::gui($don->id, 'da_huy');

        Notification::assertSentTo($this->khach, ThuTinhTrangDon::class, fn (ThuTinhTrangDon $thu): bool => $thu instanceof ShouldQueue && $thu->afterCommit === true && $thu->tries === 5);
    }

    public function test_tien_trinh_hang_doi_gui_thu_toi_email_cua_tai_khoan_dat(): void
    {
        config(['queue.default' => 'database']);
        $don = $this->donCuaKhach();
        $this->xuLy()->xacNhan($don, $this->nguoi, $this->nguoi->id);
        $hopThu = app('mailer')->getSymfonyTransport()->messages();
        $this->assertSame([1, 0], [DB::table('jobs')->count(), $hopThu->count()]);

        $this->artisan('queue:work', ['connection' => 'database', '--once' => true])->assertSuccessful();

        $thu = $hopThu->sole()->getOriginalMessage();
        $this->assertSame(['Đang giao đơn '.$don->ma(), $this->khach->email], [$thu->getSubject(), $thu->getTo()[0]->getAddress()]);
        $this->assertSame([0, 0], [DB::table('jobs')->count(), DB::table('failed_jobs')->count()]);
    }

    public function test_giao_dich_phai_thu_lai_van_mot_thu(): void
    {
        $don = $this->donCuaKhach();
        $this->xuLy()->xacNhan($don, $this->nguoi, $this->nguoi->id);
        Notification::fake([ThuTinhTrangDon::class]);
        // Thoat giao dich bao quanh kiem thu de giao dich that tu thu lai; bai sau dung lai co so du lieu trong bo nho.
        DB::commit();
        RefreshDatabaseState::$migrated = false;
        $lan = 0;
        Event::listen(DonHoanThanh::class, function () use (&$lan): void {
            if (++$lan === 1) {
                throw new QueryException('sqlite', 'update', [], new PDOException('database is locked'));
            }
        });

        $this->xuLy()->hoanThanh($don->refresh(), $this->nguoi);

        $this->assertSame([2, 'hoan_thanh'], [$lan, $don->refresh()->trang_thai]);
        Notification::assertSentTimes(ThuTinhTrangDon::class, 1);
    }

    public function test_may_chu_thu_hoac_hang_doi_hong_thi_don_van_xu_ly(): void
    {
        // Hang doi chay ngay trong kiem thu, cong 1 khong co may chu thu nao: loi gui nem thang ra noi goi.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        $don = $this->datHang();
        $this->assertSame('cho_xac_nhan', $don->trang_thai);

        config(['queue.default' => 'khong-co']);
        $this->xuLy()->xacNhan($don, $this->nguoi, $this->nguoi->id);
        $this->assertSame('dang_giao', $don->refresh()->trang_thai);
    }

    public function test_noi_dung_thu_khong_lo_thong_tin_noi_bo_va_khong_chen_duoc_lien_ket(): void
    {
        $don = $this->donCuaKhach();
        DB::table('don_hang')->where('id', $don->id)->update(['ly_do_huy' => 'Khách hay bom hàng', 'ghi_chu' => 'Ghi chú riêng']);
        DB::table('chi_tiet_don_hang')->where('don_hang_id', $don->id)->update(['gia_von' => 98_765]);
        Notification::fake([ThuTinhTrangDon::class]);
        ThuTinhTrangDon::gui($don->id, 'da_huy');

        $thu = Notification::sent($this->khach, ThuTinhTrangDon::class)->sole()->toMail($this->khach);
        $html = (string) $thu->render();

        $this->assertSame('Đã hủy đơn '.$don->ma(), $thu->subject);
        foreach (['Đơn của bạn đã được hủy.', 'Hàng '.$this->op.' × 2', '200.000 ₫', route('don-hang.xem', $don->id)] as $co) {
            $this->assertStringContainsString($co, $html);
        }
        foreach (['bom hàng', 'Ghi chú riêng', '98.765', '98765', 'href="http://xau.example'] as $khong) {
            $this->assertStringNotContainsString($khong, $html);
        }
    }

    public function test_nhac_cua_hang_khi_don_cho_qua_muc_va_khong_nhac_don_dap(): void
    {
        $lau = $this->donCuaKhach();
        DB::table('don_hang')->where('id', $lau->id)->update(['created_at' => now()->subMinutes(61)]);
        $moi = $this->donCuaKhach();
        DB::table('don_hang')->where('id', $moi->id)->update(['created_at' => now()->subMinutes(59)]);
        $giao = $this->donCuaKhach();
        DB::table('don_hang')->where('id', $giao->id)->update(['created_at' => now()->subDay(), 'trang_thai' => 'dang_giao']);

        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('1 don')->assertSuccessful();
        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('0 don')->assertSuccessful();

        $chuong = DB::table('notifications')->sole();
        $this->assertSame($this->nguoi->id, (int) $chuong->notifiable_id);
        $this->assertStringContainsString($lau->ma(), (string) $chuong->data);

        $this->travel(25)->hours();
        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('2 don')->assertSuccessful();
    }

    public function test_don_chuyen_cua_hang_thi_noi_moi_duoc_nhac_va_khong_nhac_lap(): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        $don = $this->don('A02', [[$this->op, 1]]);
        DB::table('don_hang')->where('id', $don->id)->update(['created_at' => now()->subMinutes(61)]);
        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('1 don')->assertSuccessful();

        $this->xuLy()->chuyen($don, $this->nguoi, $this->donVi('A01'));
        DB::table('notifications')->delete();

        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('1 don')->assertSuccessful();
        $noiMoi = OrgUnit::query()->findOrFail($this->donVi('A01'))->name;
        $chuong = DB::table('notifications')->pluck('data');
        $this->assertNotEmpty($chuong);
        foreach ($chuong as $data) {
            $this->assertStringContainsString($noiMoi, json_decode($data, true)['body']);
        }
        $this->assertContains($this->nhanVien('thungan.a01@example.com')->id, DB::table('notifications')->pluck('notifiable_id')->all());

        $this->travel(23)->hours();
        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('0 don')->assertSuccessful();
    }

    public function test_thieu_dong_cai_dat_van_nhac_theo_muc_mac_dinh_va_van_luu_duoc_trang_cai_dat(): void
    {
        DB::table('settings')->where('name', 'phut_nhac_don_cho')->delete();
        $this->app->forgetInstance(BusinessSettings::class);
        $don = $this->donCuaKhach();
        DB::table('don_hang')->where('id', $don->id)->update(['created_at' => now()->subMinutes(61)]);

        $this->artisan('don-hang:nhac-cho')->expectsOutputToContain('1 don')->assertSuccessful();

        $chu = $this->nhanVien('chu@example.com')->workAt(OrgUnit::query()->whereNull('parent_id')->firstOrFail());
        Livewire::actingAs($chu)->test(ManageBusinessSettings::class)
            ->assertSchemaStateSet(['phut_nhac_don_cho' => 60])
            ->fillForm(['phut_nhac_don_cho' => 30])
            ->call('save')->assertHasNoFormErrors();
        $this->assertSame('30', DB::table('settings')->where('name', 'phut_nhac_don_cho')->value('payload'));

        // Tep them dong chay sau khi trang Cai dat da tu tao: khong loi, khong de len muc chu vua dat.
        (require database_path('settings/2026_12_25_100000_them_muc_nhac_don_cho.php'))->up();
        $this->assertSame('30', DB::table('settings')->where('name', 'phut_nhac_don_cho')->value('payload'));
    }

    private function xuLy(): XuLyDonHang
    {
        return app(XuLyDonHang::class);
    }

    /** @return list<string> */
    private function thuDaGui(): array
    {
        return Notification::sent($this->khach, ThuTinhTrangDon::class)->map(fn (ThuTinhTrangDon $thu): string => $thu->trangThai)->values()->all();
    }

    private function donCuaKhach(): DonHang
    {
        $don = $this->don('A02', [[$this->op, 1], [$this->op, 1]]);
        $don->forceFill(['nguoi_tao_id' => $this->khach->id, 'vi_do_giao' => 21.03, 'kinh_do_giao' => 105.79])->save();

        return $don;
    }

    private function datHang(): DonHang
    {
        Cache::flush();
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');

        return DonHang::query()->findOrFail(app(DatHang::class)->handle($this->khach, [$this->op => 1], 21.0309, 105.788,
            ['ten' => 'Khách', 'so_dien_thoai' => '0912345678', 'dia_chi' => '1 Phố Huế'], $gia));
    }
}
