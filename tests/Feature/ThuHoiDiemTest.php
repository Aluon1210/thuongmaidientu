<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HuyDonTaiQuay;
use App\Modules\BanTaiQuay\Actions\TraHang;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RuntimeException;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Thu hoi diem khi huy don da thu tien hoac tra hang (the KH-05). Huy cung luc doi diem: xem GhiKhoCungLucTest.
 */
class ThuHoiDiemTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    private User $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 500_000]);
        $this->thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $this->actingAs($this->thuNgan);
        app(CaLamViec::class)->mo($this->thuNgan, 0);
    }

    public function test_huy_don_thi_diem_ve_nhu_truoc_khi_mua_du_chu_da_doi_muc(): void
    {
        $don = $this->ban();
        $khach = KhachHang::query()->findOrFail($don->khach_hang_id);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach->id, 'so_diem' => 7, 'ly_do' => 'dieu_chinh']);
        // Don nay tich 50 va doi 20 diem.
        DB::transaction(fn () => app(DoiDiem::class)->tru($khach->id, 20, $don->id));
        $this->assertSame(37, $khach->diem());
        app(BusinessSettings::class)->fill(['loyalty_amount_per_point' => 1_000, 'loyalty_point_value' => 5])->save();

        $this->huy($don);

        $this->assertSame(7, $khach->diem());
        $dong = DB::table('lich_su_diem')->where('ly_do', 'huy_don')->sole();
        $this->assertSame([-30, $don->id, $this->thuNgan->id], [(int) $dong->so_diem, (int) $dong->don_hang_id, (int) $dong->nguoi_tao_id]);

        // Phat lai su kien, cong bu lai: khong doi gi.
        DonDaHuy::dispatch($don->id);
        DonHoanThanh::dispatch($don->id);
        $this->artisan('diem:cong-bu')->assertSuccessful();
        $this->assertSame(7, $khach->diem());
    }

    public function test_da_tieu_diem_vua_tich_thi_am_hien_ro_va_khong_doi_tiep_duoc(): void
    {
        $don = $this->ban();
        $don2 = $this->ban();
        $khach = KhachHang::query()->findOrFail($don->khach_hang_id);
        DB::transaction(fn () => app(DoiDiem::class)->tru($khach->id, 80, $don2->id));

        $this->huy($don);
        $this->assertSame(-30, $khach->diem());

        try {
            DB::transaction(fn () => app(DoiDiem::class)->tru($khach->id, 1, $this->donVoiKhach($khach->id)));
            $this->fail('Phải từ chối.');
        } catch (ValidationException $loi) {
            $this->assertSame('Khách đang âm 30 điểm nên chưa đổi được.', $loi->getMessage());
        }

        $this->actingAs($this->nhanVien('chu@example.com'))->get(KhachHangResource::getUrl('view', ['record' => $khach]))->assertOk()->assertSeeInOrder(['Điểm', '-30', 'Âm vì khách đã tiêu điểm của đơn bị hủy']);
        $taiKhoan = User::factory()->create();
        $khach->forceFill(['tai_khoan_id' => $taiKhoan->id])->save();
        $this->flushSession();
        $this->actingAs($taiKhoan)->get(route('tai-khoan'))->assertOk()->assertSeeInOrder(['Tổng điểm tích lũy', '-30', 'Điểm đang âm']);
    }

    public function test_don_khong_co_diem_thi_khong_ghi_dong_nao(): void
    {
        $khachLe = $this->ban('');
        $this->huy($khachLe);

        app(BusinessSettings::class)->fill(['loyalty_amount_per_point' => 0])->save();
        $this->huy($this->ban());

        $this->assertSame(0, DB::table('lich_su_diem')->count());
    }

    public function test_thu_hoi_loi_thi_don_khong_bi_huy(): void
    {
        $don = $this->ban();
        Event::listen(DonDaHuy::class, fn () => throw new RuntimeException('hong'));

        try {
            $this->huy($don);
            $this->fail('Phải báo lỗi.');
        } catch (RuntimeException) {
        }

        $this->assertSame(['hoan_thanh', 50], [$don->refresh()->trang_thai, (int) DB::table('lich_su_diem')->sum('so_diem')]);
    }

    public function test_don_truc_tuyen_huy_truoc_khi_hoan_thanh_nen_khong_co_diem_de_thu(): void
    {
        $choXacNhan = $this->donTrucTuyen();
        app(XuLyDonHang::class)->huy($choXacNhan, $this->thuNgan, 'Khách đổi ý');
        $dangGiao = $this->donTrucTuyen();
        app(XuLyDonHang::class)->xacNhan($dangGiao, $this->thuNgan, $this->thuNgan->id);
        $this->assertSame(0, DB::table('lich_su_diem')->count());

        app(XuLyDonHang::class)->hoanThanh($dangGiao->refresh(), $this->thuNgan);
        $this->assertSame(50, (int) DB::table('lich_su_diem')->sum('so_diem'));
        try {
            app(XuLyDonHang::class)->huy($dangGiao->refresh(), $this->thuNgan, 'Khách đổi ý');
            $this->fail('Đơn đã hoàn thành không hủy được.');
        } catch (ValidationException) {
        }
        $this->assertSame(['hoan_thanh', 1], [$dangGiao->refresh()->trang_thai, DB::table('lich_su_diem')->count()]);
    }

    public function test_vi_du_cua_the_tich_50_dung_20_o_don_sau_tra_mot_phan_thi_con_20(): void
    {
        [$don, $khach] = $this->muaLe(5);
        DB::transaction(fn () => app(DoiDiem::class)->tru($khach->id, 20, $this->donVoiKhach($khach->id)));

        $tra = $this->tra($don, 1);

        $this->assertSame([50, -20, -10], $this->soDiem());
        $this->assertSame(20, $khach->diem());
        $dong = DB::table('lich_su_diem')->where('ly_do', 'tra_hang')->sole();
        $this->assertSame([$tra->id, $khach->id, $this->thuNgan->id], [(int) $dong->don_hang_id, (int) $dong->khach_hang_id, (int) $dong->nguoi_tao_id]);
    }

    public function test_vua_dung_vua_tich_tra_tung_mon_doi_muc_giua_chung_thi_diem_ve_nhu_truoc_khi_mua(): void
    {
        [$don, $khach] = $this->muaLe(3, 100);
        $this->assertSame([107, -100, 29], $this->soDiem());

        // Luy ke: 9/33, 19/66, 29/100.
        $lan = [$this->tra($don, 1)];
        app(BusinessSettings::class)->fill(['loyalty_amount_per_point' => 1_000, 'loyalty_point_value' => 5])->save();
        $lan[] = $this->tra($don, 1);
        $this->assertSame([107, -100, 29, 24, 23], $this->soDiem());
        $lan[] = $this->tra($don, 1);

        $this->assertSame([107, -100, 29, 24, 23, 24], $this->soDiem());
        $this->assertSame(107, $khach->diem());

        // Phat lai moi su kien, cong bu lai: khong doi gi.
        foreach ([$don, ...$lan] as $d) {
            DonHoanThanh::dispatch($d->id);
        }
        $this->artisan('diem:cong-bu')->assertSuccessful();
        $this->assertSame([107, -100, 29, 24, 23, 24], $this->soDiem());
    }

    public function test_tra_mot_lan_ca_don_va_tra_mot_phan_roi_tra_het(): void
    {
        [$don, $khach] = $this->muaLe(3);
        $this->tra($don, 3);
        $this->assertSame([30, -30], $this->soDiem());

        [$don2] = $this->muaLe(3);
        $this->tra($don2, 2);
        $this->assertSame(10, $khach->diem());
        $this->tra($don2, 1);
        $this->assertSame(0, $khach->diem());
    }

    public function test_tra_hang_cua_don_khong_khach_hoac_chua_co_diem_thi_khong_ghi_dong_nao(): void
    {
        $this->tra($this->ban(''), 1);
        app(BusinessSettings::class)->fill(['loyalty_amount_per_point' => 0])->save();
        $don = $this->ban();
        app(BusinessSettings::class)->fill(['loyalty_amount_per_point' => 10_000])->save();
        $this->tra($don, 1);

        $this->assertSame([], $this->soDiem());
    }

    public function test_tra_hang_da_tieu_het_diem_thi_am_hien_ro_va_o_dung_diem_khong_cho_dung(): void
    {
        [$don, $khach] = $this->muaLe(5);
        DB::transaction(fn () => app(DoiDiem::class)->tru($khach->id, 50, $this->donVoiKhach($khach->id)));
        $this->tra($don, 5);
        $this->assertSame(-50, $khach->diem());

        $man = Livewire::test(BanHang::class)->call('tang', $this->op)->set('soDienThoai', '0912345678')
            ->assertSee('khách có -50 điểm, đơn này dùng tối đa 0')
            ->set('soDiem', '1')->assertSee('Đơn này chỉ dùng được tối đa 0 điểm.');
        $this->assertSame(0, $man->viewData('truDiem'));
        $man->set('tienKhachDua', '100000')->call('thuTien', 100_000)->assertHasErrors('so_diem');

        $taiKhoan = User::factory()->create();
        $khach->forceFill(['tai_khoan_id' => $taiKhoan->id])->save();
        $this->actingAs($this->nhanVien('chu@example.com'))->get(KhachHangResource::getUrl('view', ['record' => $khach]))->assertOk()->assertSeeInOrder(['Điểm', '-50', 'hàng trả lại']);
        $this->flushSession();
        $this->actingAs($taiKhoan)->get(route('tai-khoan'))->assertOk()->assertSeeInOrder(['Tổng điểm tích lũy', '-50', 'hàng trả lại']);
    }

    public function test_ghi_diem_loi_thi_khong_co_don_tra(): void
    {
        [$don] = $this->muaLe(2);
        Event::listen(DonHoanThanh::class, fn () => throw new RuntimeException('hong'));

        try {
            $this->tra($don, 1);
            $this->fail('Phải báo lỗi.');
        } catch (RuntimeException) {
        }

        $this->assertSame([20], $this->soDiem());
        $this->assertSame(0, DB::table('don_hang')->whereNotNull('don_goc_id')->count());
    }

    /**
     * Mua $so mon gia 100.000d; dung diem thi khach co san 107 diem.
     *
     * @return array{DonHang, KhachHang}
     */
    private function muaLe(int $so, int $diem = 0): array
    {
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 100_000]);
        DB::table('san_pham')->update(['so_thang_bao_hanh' => 0]);
        if ($diem > 0) {
            $khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách Thử']);
            DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'so_diem' => 107, 'ly_do' => 'dieu_chinh']);
        }
        $tien = $so * 100_000 - $diem * 100;
        $don = app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => $so], 'tong_da_xem' => $tien, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => $tien]],
            'nguoi_ban_id' => $this->thuNgan->id, 'so_dien_thoai' => '0912345678', 'ten_khach' => 'Khách Thử', 'so_diem' => $diem ?: '',
        ]);

        return [$don, KhachHang::query()->findOrFail($don->khach_hang_id)];
    }

    private function tra(DonHang $don, int $so): DonHang
    {
        return app(TraHang::class)->tra($this->thuNgan, $don->id, [$don->chiTiet()->value('id') => $so], 'Khách đổi ý');
    }

    /** @return list<int> */
    private function soDiem(): array
    {
        return DB::table('lich_su_diem')->orderBy('id')->pluck('so_diem')->map(intval(...))->values()->all();
    }

    private function ban(string $so = '0912345678'): DonHang
    {
        return app(BanTaiQuay::class)->hoanThanh($this->thuNgan, [
            'gio' => [$this->op => 1], 'tong_da_xem' => 500_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 500_000]],
            'nguoi_ban_id' => $this->thuNgan->id, 'so_dien_thoai' => $so, 'ten_khach' => 'Khách Thử',
        ]);
    }

    private function huy(DonHang $don): void
    {
        app(HuyDonTaiQuay::class)->huy($this->thuNgan, $don->id, 'Bấm nhầm');
    }

    private function donTrucTuyen(): DonHang
    {
        $don = $this->don('A02', [[$this->op, 1]]);
        $don->forceFill(['tong_tien' => 500_000])->save();

        return $don;
    }

    private function donVoiKhach(int $khach): int
    {
        return DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A02'), 'khach_hang_id' => $khach, 'tien_hang' => 100_000, 'tong_tien' => 100_000]);
    }
}
