<?php

namespace Tests\Feature;

use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\KhachHang\Actions\DoiDiem;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Tests\TestCase;

/**
 * Doi diem thanh tien tai quay, phan may chu (the KH-03). Hai may cung doi: xem GhiKhoCungLucTest.
 */
class DoiDiemTest extends TestCase
{
    // Khong bao giao dich quanh bai thu: can thu viec goi ngoai giao dich.
    use DatabaseMigrations;

    private int $khach;

    private int $thuNgan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->khach = $this->khach('0912345678', 60);
        $this->thuNgan = (int) User::query()->where('email', 'thungan.a01@example.com')->value('id');
    }

    public function test_doi_diem_ghi_dong_am_va_tra_so_tien_tru(): void
    {
        $don = $this->don(200_000);

        $this->assertSame(5_000, $this->tru($this->khach, 50, $don));

        $dong = DB::table('lich_su_diem')->where('ly_do', 'doi_diem')->sole();
        $this->assertSame([-50, $don, $this->thuNgan], [(int) $dong->so_diem, (int) $dong->don_hang_id, (int) $dong->nguoi_tao_id]);
        $this->assertSame(10, $this->diem());

        // Cung don van tich diem duoc: hai ly do khac nhau. Don 195.000d duoc 19 diem.
        DB::table('don_hang')->where('id', $don)->update(['tien_tru_diem' => 5_000, 'tong_tien' => 195_000]);
        DonHoanThanh::dispatch($don);
        $this->assertSame(29, $this->diem());
    }

    public function test_tu_choi_thi_khong_ghi_gi(): void
    {
        $don = $this->don(200_000);
        $khachKhac = $this->khach('0987654321', 100);

        $this->assertTuChoi('lớn hơn 0', $this->khach, 0, $don);
        $this->assertTuChoi('lớn hơn 0', $this->khach, -5, $don);
        $this->assertTuChoi('chỉ còn 60 điểm', $this->khach, 61, $don);
        $this->assertTuChoi('không còn trong hệ thống', 999_999, 10, $don);
        $this->assertTuChoi('của chính khách này', $khachKhac, 10, $don);
        $this->assertTuChoi('của chính khách này', $this->khach, 10, 999_999);
        $this->assertTuChoi('của chính khách này', $this->khach, 10, $this->don(200_000, ['kenh' => 'truc_tuyen']));

        $this->datGiaTri(0);
        $this->assertTuChoi('tắt đổi điểm', $this->khach, 10, $don);

        $this->assertSame(0, DB::table('lich_su_diem')->where('ly_do', 'doi_diem')->count());
    }

    public function test_tien_tru_khong_vuot_so_phai_tra_sau_giam_gia(): void
    {
        // Phai tra 3.050d, 1 diem = 100d: 30 diem; 50d le tra bang tien, khong mat them 1 diem.
        $don = $this->don(5_000, ['tien_giam_gia' => 1_950, 'tong_tien' => 3_050]);

        $this->assertTuChoi('tối đa 30 điểm', $this->khach, 31, $don);
        $this->assertSame(3_000, $this->tru($this->khach, 30, $don));
        $this->assertTuChoi('đã đổi điểm rồi', $this->khach, 1, $don);
    }

    public function test_so_diem_toi_da(): void
    {
        $doi = app(DoiDiem::class);

        $this->assertSame([60, 30, 0, 0, 0], [$doi->toiDa(200_000, 60), $doi->toiDa(3_050, 60), $doi->toiDa(99, 60), $doi->toiDa(200_000, 0), $doi->toiDa(200_000, -20)]);

        $this->datGiaTri(0);
        $this->assertSame(0, app(DoiDiem::class)->toiDa(200_000, 60));
    }

    public function test_goi_ngoai_giao_dich_thi_bao_loi_va_giao_dich_huy_thi_diem_con_nguyen(): void
    {
        $don = $this->don(200_000);

        try {
            app(DoiDiem::class)->tru($this->khach, 10, $don);
            $this->fail('Phải báo lỗi.');
        } catch (LogicException) {
        }

        try {
            DB::transaction(function () use ($don): void {
                app(DoiDiem::class)->tru($this->khach, 10, $don);
                $this->assertSame(50, $this->diem());
                throw new RuntimeException('hong');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(60, $this->diem());
    }

    private function tru(int $khach, int $soDiem, int $don): int
    {
        return DB::transaction(fn (): int => app(DoiDiem::class)->tru($khach, $soDiem, $don), 5);
    }

    private function assertTuChoi(string $chua, int $khach, int $soDiem, int $don): void
    {
        try {
            $this->tru($khach, $soDiem, $don);
            $this->fail("Phải từ chối: {$chua}.");
        } catch (ValidationException $loi) {
            $this->assertStringContainsString($chua, $loi->errors()['so_diem'][0]);
        }
    }

    private function khach(string $so, int $diem): int
    {
        $id = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => $so, 'ten' => 'Khách']);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $id, 'so_diem' => $diem, 'ly_do' => 'dieu_chinh']);

        return $id;
    }

    /** @param  array<string, mixed>  $them */
    private function don(int $tienHang, array $them = []): int
    {
        return DB::table('don_hang')->insertGetId($them + [
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => DB::table('org_units')->where('code', 'A01')->value('id'),
            'khach_hang_id' => $this->khach, 'nguoi_tao_id' => $this->thuNgan, 'tien_hang' => $tienHang, 'tong_tien' => $tienHang,
        ]);
    }

    private function diem(): int
    {
        return KhachHang::query()->findOrFail($this->khach)->diem();
    }

    private function datGiaTri(int $giaTri): void
    {
        app(BusinessSettings::class)->fill(['loyalty_point_value' => $giaTri])->save();
    }
}
