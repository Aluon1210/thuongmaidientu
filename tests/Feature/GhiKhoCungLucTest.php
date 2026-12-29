<?php

namespace Tests\Feature;

use App\Modules\BanTaiQuay\Actions\BanTaiQuay;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\DonTrucTuyen\Actions\XuLyDonHang;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Nhieu tien trinh ghi cung mot dong ton. Chi chay tren MariaDB:
 * $env:DB_CONNECTION='mariadb'; $env:DB_DATABASE='khoinghiep_kiem_thu'; php artisan test --filter=CungLuc
 */
class GhiKhoCungLucTest extends TestCase
{
    use DatabaseMigrations, TaoDonTrucTuyen, TaoPhieuNhapHang;

    protected function setUp(): void
    {
        if (getenv('DB_CONNECTION') !== 'mariadb') {
            $this->markTestSkipped('Cần MariaDB: khóa dòng và lỗi ghi cùng lúc không có trên SQLite.');
        }

        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        $this->chuanBiHang();
        DB::table('bien_dong_kho')->delete();
    }

    /**
     * Giu khoa dong ton (hoac dong $khoa) cho den khi moi tien trinh deu dang cho, roi tha ra cho chung tranh nhau.
     *
     * @param  list<list<int|string>>  $viec
     * @param  array{string, array<string, int>}|null  $khoa  [bang, dieu kien]
     * @return list<string> ket qua cua tung tien trinh
     */
    private function chayCungLuc(string $ma, int $bienThe, array $viec, ?array $khoa = null): array
    {
        $moiTruong = ['DB_CONNECTION' => 'mariadb', 'DB_DATABASE' => DB::connection()->getDatabaseName()];

        DB::beginTransaction();
        [$bang, $dieuKien] = $khoa ?? ['ton_kho', ['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe]];
        DB::table($bang)->where($dieuKien)->lockForUpdate()->get();

        $tienTrinh = array_map(fn (array $thamSo) => Process::env($moiTruong)->timeout(90)
            ->start([PHP_BINARY, base_path('tests/Concerns/ghi-cung-luc.php'), ...array_map(strval(...), $thamSo)]), $viec);

        foreach ($tienTrinh as $mot) {
            $mot->waitUntil(fn (string $loai, string $ra): bool => str_contains($ra, 'san-sang'));
        }
        sleep(2);
        foreach ($tienTrinh as $mot) {
            $this->assertTrue($mot->running(), 'Tiến trình phải đang chờ khóa: '.$mot->output());
        }
        DB::rollBack();

        return array_map(fn ($mot): string => trim(str_replace('san-sang', '', $mot->wait()->output())), $tienTrinh);
    }

    private function assertTonKhopSoKho(string $ma, int $bienThe, int $tonDau): void
    {
        $tong = (int) DB::table('bien_dong_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->sum('so_luong');

        $this->assertSame($tonDau + $tong, $this->ton($ma, $bienThe));
    }

    public function test_hai_nguoi_cung_tu_choi_mot_don_thi_chi_mot_lan_co_tac_dung(): void
    {
        DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_von_binh_quan' => 500]);
        $don = $this->don('A02', [[$this->op, 1]]);
        $viec = ['tu-choi', $don->id, $this->nhanVien('chu@example.com')->id, $this->donVi('A02')];

        $ketQua = $this->chayCungLuc('A02', $this->op, [$viec, $viec]);

        sort($ketQua);
        $this->assertStringContainsString('đã được chuyển', $ketQua[0]);
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame([$this->donVi('A01'), 'cho_xac_nhan'], [(int) $don->refresh()->don_vi_id, $don->trang_thai]);
        $this->assertCount(1, XuLyDonHang::lanTuChoi($don));
    }

    public function test_hai_may_cung_ban_cai_cuoi_thi_mot_may_bi_tu_choi(): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 1]);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        // Nguoi thu thu hai: chi nguoi co phan cong tai cua hang moi ban duoc.
        $this->nhanVien('thungan.a01@example.com')->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $viec = [];
        foreach (['ql.a01@example.com', 'thungan.a01@example.com'] as $email) {
            app(CaLamViec::class)->mo($this->lamViec($email, 'A02'), 0);
            $viec[] = ['ban-quay', $this->donVi('A02'), $this->nhanVien($email)->id, $this->op, $gia, $this->nhanVien('ql.a01@example.com')->id];
        }

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);

        $this->assertSame(1, DB::table('don_hang')->where('kenh', 'tai_quay')->count(), implode(' | ', $ketQua));
        $this->assertSame(0, $this->ton('A02', $this->op));
    }

    public function test_quay_va_don_web_cung_lay_cai_cuoi_thi_chi_mot_ben_duoc(): void
    {
        // Chi A02 ban kinh giao con hang.
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 1]);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        app(CaLamViec::class)->mo($this->lamViec('ql.a01@example.com', 'A02'), 0);
        $quanLy = $this->nhanVien('ql.a01@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [
            ['dat-hang', $this->donVi('A02'), User::factory()->create()->id, $this->op, $gia],
            ['dat-hang', $this->donVi('A02'), User::factory()->create()->id, $this->op, $gia],
            ['ban-quay', $this->donVi('A02'), $quanLy, $this->op, $gia, $quanLy],
        ]);

        // Hoac quay ban (ton 0, khong don cho) hoac mot don web giu (ton 1).
        $cho = DB::table('don_hang')->where('trang_thai', 'cho_xac_nhan')->count();
        $this->assertSame(1, $cho + DB::table('don_hang')->where('kenh', 'tai_quay')->count(), implode(' | ', $ketQua));
        $this->assertSame($cho, $this->ton('A02', $this->op), implode(' | ', $ketQua));
    }

    public function test_chuyen_kho_va_don_web_cung_lay_cai_cuoi_thi_chi_mot_ben_duoc(): void
    {
        DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->update(['so_luong' => 1]);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = DB::table('phieu_chuyen_kho')->insertGetId(['tu_don_vi_id' => $this->donVi('A02'), 'den_don_vi_id' => $this->donVi('A01'), 'trang_thai' => 'cho_duyet', 'nguoi_tao_id' => $chu, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('chi_tiet_phieu_chuyen_kho')->insert(['phieu_chuyen_kho_id' => $phieu, 'bien_the_id' => $this->op, 'so_luong' => 1]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [
            ['dat-hang', $this->donVi('A02'), User::factory()->create()->id, $this->op, $gia],
            ['duyet-chuyen', $phieu, $chu],
        ]);

        // Hoac phieu xuat (ton 0, khong don cho) hoac don web giu (ton 1, phieu con cho duyet).
        $cho = DB::table('don_hang')->where('trang_thai', 'cho_xac_nhan')->count();
        $this->assertSame($cho, $this->ton('A02', $this->op), implode(' | ', $ketQua));
        $this->assertSame($cho === 1 ? 'cho_duyet' : 'dang_chuyen', DB::table('phieu_chuyen_kho')->where('id', $phieu)->value('trang_thai'), implode(' | ', $ketQua));
    }

    public function test_hai_may_cung_huy_mot_don_quay_chi_nhap_lai_mot_lan(): void
    {
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        app(CaLamViec::class)->mo($thuNgan, 0);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        $don = app(BanTaiQuay::class)->hoanThanh($thuNgan, ['gio' => [$this->op => 2], 'tong_da_xem' => 2 * $gia, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 2 * $gia]], 'nguoi_ban_id' => $thuNgan->id])->id;
        $viec = array_fill(0, 2, ['huy-quay', $don, $thuNgan->id, $this->donVi('A02')]);

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Đơn này đã hủy', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(5, $this->ton('A02', $this->op));
        $this->assertSame(0, (int) DB::table('thanh_toan')->where('don_hang_id', $don)->sum('so_tien'));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_dong_ca_cung_luc_voi_ban_thi_don_nam_trong_so_du_kien_hoac_bi_tu_choi(): void
    {
        $this->themTon('A02');
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $ca = app(CaLamViec::class)->mo($thuNgan, 1000)->id;
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        $viec = [['ban-quay', $this->donVi('A02'), $thuNgan->id, $this->op, $gia, $thuNgan->id], ['dong-ca', $ca, $thuNgan->id, 0]];

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec, ['ca_lam', ['id' => $ca]]);

        $this->assertSame('xong', $ketQua[1], implode("\n", $ketQua));
        // Don vao truoc thi phai nam trong so du kien; dong truoc thi don bi tu choi.
        $thu = (int) DB::table('thanh_toan')->where('ca_lam_id', $ca)->sum('so_tien');
        $this->assertSame($ketQua[0] === 'xong' ? $gia : 0, $thu);
        $this->assertSame(1000 + $thu, (int) DB::table('ca_lam')->where('id', $ca)->value('tien_mat_du_kien'));
    }

    public function test_ca_dang_dong_thi_tien_thu_ho_moi_khong_lot_khoi_so_du_kien(): void
    {
        $this->themTon('A02');
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $ca = app(CaLamViec::class)->mo($thuNgan, 1000)->id;
        $don = $this->don('A02', [[$this->op, 1]]);
        app(XuLyDonHang::class)->xacNhan($don, $thuNgan, $thuNgan->id);
        $viec = [['dong-ca', $ca, $thuNgan->id, 0], ['giao-xong', $don->id, $thuNgan->id]];

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec, ['ca_lam', ['id' => $ca]]);

        $this->assertSame(['xong', 'xong'], $ketQua, implode("\n", $ketQua));
        // Giao xong truoc thi tien nam trong so du kien; dong truoc thi khoan khong duoc gan vao ca.
        $thu = (int) DB::table('thanh_toan')->where('ca_lam_id', $ca)->sum('so_tien');
        $this->assertSame(1000 + $thu, (int) DB::table('ca_lam')->where('id', $ca)->value('tien_mat_du_kien'));
    }

    public function test_hai_thu_ngan_cung_nhan_mot_khoan_thu_ho_chi_mot_nguoi_duoc(): void
    {
        $this->themTon('A02');
        $this->nhanVien('thungan.a01@example.com')->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $nguoiGiao = $this->lamViec('ql.a01@example.com', 'A02');
        $don = $this->don('A02', [[$this->op, 1]]);
        app(XuLyDonHang::class)->xacNhan($don, $nguoiGiao, $nguoiGiao->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $nguoiGiao);
        $khoan = (int) DB::table('thanh_toan')->where('don_hang_id', $don->id)->value('id');
        $viec = [];
        foreach (['ql.a01@example.com', 'thungan.a01@example.com'] as $email) {
            app(CaLamViec::class)->mo($this->lamViec($email, 'A02'), 0);
            $viec[] = ['nhan-thu-ho', $khoan, $this->nhanVien($email)->id, $this->donVi('A02')];
        }

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec, ['thanh_toan', ['id' => $khoan]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Không nhận được khoản này', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
    }

    public function test_hai_quan_ly_cung_xac_nhan_mot_ca_chi_mot_nguoi_duoc(): void
    {
        $thuNgan = $this->lamViec('thungan.a01@example.com', 'A01');
        $ca = app(CaLamViec::class)->mo($thuNgan, 0)->id;
        app(CaLamViec::class)->dong($thuNgan, $ca, 0);
        $viec = array_map(fn (string $email): array => ['xac-nhan-ca', $ca, $this->nhanVien($email)->id], ['ql.a01@example.com', 'ql.mienbac@example.com']);

        $ketQua = $this->chayCungLuc('A01', $this->op, $viec, ['ca_lam', ['id' => $ca]]);
        sort($ketQua);

        $this->assertSame(['tu-choi: Ca này đã được xác nhận.', 'xong'], $ketQua, implode("\n", $ketQua));
    }

    public function test_hai_thu_ngan_cung_tra_mot_don_thi_khong_tra_qua_so_da_mua(): void
    {
        $this->themTon('A02');
        $this->nhanVien('thungan.a01@example.com')->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $gia = (int) DB::table('bien_the')->where('id', $this->op)->value('gia_ban');
        foreach (['ql.a01@example.com', 'thungan.a01@example.com'] as $email) {
            app(CaLamViec::class)->mo($this->lamViec($email, 'A02'), 0);
        }
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        $don = app(BanTaiQuay::class)->hoanThanh($thuNgan, ['gio' => [$this->op => 3], 'tong_da_xem' => 3 * $gia, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 3 * $gia]], 'nguoi_ban_id' => $thuNgan->id]);
        $dong = (int) $don->chiTiet()->value('id');
        $viec = array_map(fn (string $email): array => ['tra-quay', $don->id, $this->nhanVien($email)->id, $this->donVi('A02'), $dong, 2], ['ql.a01@example.com', 'thungan.a01@example.com']);

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: ', $ketQua[0], implode("\n", $ketQua));
        $this->assertStringContainsString('chỉ còn trả được 1', $ketQua[0]);
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(4, $this->ton('A02', $this->op));
        $this->assertSame($gia, (int) DB::table('thanh_toan')->sum('so_tien'));
    }

    public function test_hai_thu_ngan_cung_dung_diem_cua_mot_khach_thi_mot_don_bi_tu_choi(): void
    {
        // Hai mon khac nhau nen khong cho nhau o khoa ton, chi gap nhau o khach.
        $this->themTon('A02');
        DB::table('ton_kho')->updateOrInsert(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may], ['so_luong' => 5, 'gia_von_binh_quan' => 500]);
        // Gia duoi moc tich diem: don vao truoc khong cong them diem cho don sau.
        DB::table('bien_the')->whereIn('id', [$this->op, $this->may])->update(['gia_ban' => 9_000]);
        $khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'so_diem' => 60, 'ly_do' => 'dieu_chinh', 'created_at' => now(), 'updated_at' => now()]);
        $this->nhanVien('thungan.a01@example.com')->assignments()->create(['org_unit_id' => $this->donVi('A02'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $viec = [];
        foreach (['ql.a01@example.com' => $this->op, 'thungan.a01@example.com' => $this->may] as $email => $mon) {
            app(CaLamViec::class)->mo($this->lamViec($email, 'A02'), 0);
            $phaiTra = 9_000 - 50 * 100;
            $viec[] = ['ban-quay', $this->donVi('A02'), $this->nhanVien($email)->id, $mon, $phaiTra, $this->nhanVien('ql.a01@example.com')->id, 50];
        }

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec, ['khach_hang', ['id' => $khach]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Khách chỉ còn', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, DB::table('don_hang')->where('kenh', 'tai_quay')->count());
        $this->assertSame(1, DB::table('lich_su_diem')->where(['khach_hang_id' => $khach, 'ly_do' => 'doi_diem'])->count());
    }

    public function test_tam_don_cung_lay_mot_mon_con_nam_cai(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        $viec = array_map(fn (): array => ['xac-nhan', $this->don('A02', [[$this->op, 1]])->id, $nguoi], range(1, 8));

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 5, 'tu-choi' => 3], $dem, implode("\n", $ketQua));
        $this->assertSame(0, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_dat_muc_toi_thieu_trong_luc_don_dang_tru_ton_khong_mat_so_nao(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        $chu = $this->nhanVien('chu@example.com')->id;
        $viec = array_map(fn (): array => ['xac-nhan', $this->don('A02', [[$this->op, 1]])->id, $nguoi], range(1, 3));
        $viec[] = ['dat-muc', $this->donVi('A02'), $chu, $this->op];

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);

        $this->assertSame(['xong', 'xong', 'xong', 'xong'], $ketQua, implode("\n", $ketQua));
        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op, 'so_luong' => 2, 'ton_toi_thieu' => 3]);
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_mot_nguoi_mo_ca_tren_nhieu_may_cung_luc_chi_duoc_mot_ca(): void
    {
        // ql.a01 ban duoc o ca A01 lan A02.
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        $viec = array_map(fn (string $ma): array => ['mo-ca', $this->donVi($ma), $nguoi], ['A01', 'A01', 'A02', 'A02']);

        $ketQua = $this->chayCungLuc('A01', $this->op, $viec, ['users', ['id' => $nguoi]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 1, 'tu-choi' => 3], $dem, implode("\n", $ketQua));
        $this->assertSame(1, DB::table('ca_lam')->where('thu_ngan_id', $nguoi)->whereNull('dong_luc')->count());
    }

    public function test_bam_xac_nhan_hai_lan_chi_tru_ton_mot_lan(): void
    {
        $don = $this->don('A02', [[$this->op, 2]])->id;
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [['xac-nhan', $don, $nguoi], ['xac-nhan', $don, $nguoi]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Đơn đã được xử lý', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(3, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_khach_huy_va_cua_hang_xac_nhan_cung_luc_thi_mot_ben_duoc(): void
    {
        $don = $this->don('A02', [[$this->op, 2]])->id;
        $khach = User::factory()->create()->id;
        DB::table('don_hang')->where('id', $don)->update(['nguoi_tao_id' => $khach]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [['xac-nhan', $don, $this->nhanVien('ql.a01@example.com')->id], ['khach-huy', $don, $khach]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 1, 'tu-choi' => 1], $dem, implode("\n", $ketQua));
        $trangThai = DB::table('don_hang')->where('id', $don)->value('trang_thai');
        $this->assertSame($trangThai === 'da_huy' ? 5 : 3, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_chuyen_don_dung_luc_cua_hang_cu_xac_nhan_thi_mot_ben_duoc(): void
    {
        $don = $this->don('A02', [[$this->op, 2]])->id;
        $this->themTon('A01');
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        $chu = $this->nhanVien('chu@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [['xac-nhan', $don, $nguoi], ['chuyen', $don, $chu, $this->donVi('A01')]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 1, 'tu-choi' => 1], $dem, implode("\n", $ketQua));
        $daChuyen = (int) DB::table('don_hang')->where('id', $don)->value('don_vi_id') === $this->donVi('A01');
        $this->assertSame($daChuyen ? 5 : 3, $this->ton('A02', $this->op));
        $this->assertSame(5, $this->ton('A01', $this->op));
    }

    public function test_hai_nguoi_cung_chuyen_va_khach_huy_cung_luc(): void
    {
        $this->themTon('A01');
        $this->themTon('B02');
        $chu = $this->nhanVien('chu@example.com')->id;
        $don = $this->don('A02', [[$this->op, 1]])->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [['chuyen', $don, $chu, $this->donVi('A01')], ['chuyen', $don, $chu, $this->donVi('B02')]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Đơn đã được chuyển', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);

        $don = $this->don('A02', [[$this->op, 1]])->id;
        $khach = User::factory()->create()->id;
        DB::table('don_hang')->where('id', $don)->update(['nguoi_tao_id' => $khach]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [['chuyen', $don, $chu, $this->donVi('A01')], ['khach-huy', $don, $khach]]);

        // Khach luon huy duoc; chuyen kip truoc hay bi tu choi deu duoc.
        $this->assertSame('xong', $ketQua[1], implode("\n", $ketQua));
        $this->assertStringNotContainsString('loi:', $ketQua[0]);
        $this->assertSame('da_huy', DB::table('don_hang')->where('id', $don)->value('trang_thai'));
    }

    public function test_hai_don_chuyen_nguoc_chieu_cung_luc_khong_khoa_cheo(): void
    {
        $this->themTon('A01');
        $chu = $this->nhanVien('chu@example.com')->id;
        $xuong = $this->don('A02', [[$this->op, 1]])->id;
        $len = $this->don('A01', [[$this->op, 1]])->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, [['chuyen', $xuong, $chu, $this->donVi('A01')], ['chuyen', $len, $chu, $this->donVi('A02')]]);

        $this->assertSame(['xong', 'xong'], $ketQua, implode("\n", $ketQua));
    }

    public function test_danh_gia_gui_hai_lan_va_tra_loi_hai_lan_cung_luc_chi_mot_lan_duoc(): void
    {
        $sanPham = (int) DB::table('san_pham')->where('duong_dan', 'iphone-17-256gb')->value('id');
        $khach = User::factory()->create()->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, array_fill(0, 2, ['gui-danh-gia', $sanPham, $khach]), ['san_pham', ['id' => $sanPham]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Bạn đã gửi', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, DB::table('danh_gia')->where('tai_khoan_id', $khach)->count());

        $danhGia = (int) DB::table('danh_gia')->where('tai_khoan_id', $khach)->value('id');
        DB::table('danh_gia')->where('id', $danhGia)->update(['trang_thai' => 'da_duyet']);
        $chu = $this->nhanVien('chu@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->op, array_fill(0, 2, ['tra-loi', $danhGia, $chu]), ['danh_gia', ['id' => $danhGia]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Nội dung này đã được trả lời', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
    }

    public function test_hai_may_cung_doi_50_diem_cua_khach_co_60_thi_mot_may_duoc(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;
        // Don lap san: hai may cung cho khoa dong khach. Lap don trong giao dich: khoa ngoai giu dong khach truoc, de khoa cheo.
        foreach (['lap san' => true, 'lap trong giao dich' => false] as $kieu => $lapSan) {
            $khach = DB::table('khach_hang')->insertGetId(['so_dien_thoai' => $lapSan ? '0900000001' : '0900000002', 'ten' => 'Khách']);
            DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'so_diem' => 60, 'ly_do' => 'dieu_chinh']);
            $don = fn (): int => $lapSan ? DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A02'), 'khach_hang_id' => $khach, 'tien_hang' => 100_000, 'tong_tien' => 100_000]) : 0;

            $ketQua = $this->chayCungLuc('A02', $this->op, [['doi-diem', $khach, $nguoi, 50, $don()], ['doi-diem', $khach, $nguoi, 50, $don()]], ['khach_hang', ['id' => $khach]]);
            sort($ketQua);

            $this->assertSame(['tu-choi: Khách chỉ còn 10 điểm.', 'xong'], $ketQua, $kieu);
            $this->assertSame(10, (int) DB::table('lich_su_diem')->where('khach_hang_id', $khach)->sum('so_diem'));
            $this->assertSame($lapSan ? 2 : 1, DB::table('don_hang')->where('khach_hang_id', $khach)->count());
        }
    }

    public function test_huy_don_cung_luc_khach_doi_diem_o_may_khac_thi_diem_van_dung(): void
    {
        // Ban 600.000d duoc 60 diem; huy don do trong luc may khac doi 50 diem cho don khac.
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 600_000]);
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        app(CaLamViec::class)->mo($thuNgan, 0);
        $don = app(BanTaiQuay::class)->hoanThanh($thuNgan, ['gio' => [$this->op => 1], 'tong_da_xem' => 600_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 600_000]], 'nguoi_ban_id' => $thuNgan->id, 'so_dien_thoai' => '0900000003', 'ten_khach' => 'Khách']);
        $khach = (int) $don->khach_hang_id;
        $donKhac = DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A02'), 'khach_hang_id' => $khach, 'tien_hang' => 100_000, 'tong_tien' => 100_000]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [['huy-quay', $don->id, $thuNgan->id, $this->donVi('A02')], ['doi-diem', $khach, $thuNgan->id, 50, $donKhac]], ['khach_hang', ['id' => $khach]]);

        $this->assertSame('xong', $ketQua[0], implode(' | ', $ketQua));
        // Doi truoc thi am 50; huy truoc thi khong con diem de doi.
        $this->assertContains($ketQua[1], ['xong', 'tu-choi: Khách chỉ còn 0 điểm.']);
        $this->assertSame($ketQua[1] === 'xong' ? -50 : 0, (int) DB::table('lich_su_diem')->where('khach_hang_id', $khach)->sum('so_diem'));
    }

    public function test_tra_hang_cung_luc_khach_doi_diem_o_may_khac_thi_diem_van_dung(): void
    {
        // Ban hai mon 300.000d duoc 60 diem; tra mot mon (tru 30) trong luc may khac doi 50 diem cho don khac.
        DB::table('bien_the')->where('id', $this->op)->update(['gia_ban' => 300_000]);
        $thuNgan = $this->lamViec('ql.a01@example.com', 'A02');
        app(CaLamViec::class)->mo($thuNgan, 0);
        $don = app(BanTaiQuay::class)->hoanThanh($thuNgan, ['gio' => [$this->op => 2], 'tong_da_xem' => 600_000, 'khoan_tra' => [['hinh_thuc' => 'tien_mat', 'so_tien' => 600_000]], 'nguoi_ban_id' => $thuNgan->id, 'so_dien_thoai' => '0900000004', 'ten_khach' => 'Khách']);
        $khach = (int) $don->khach_hang_id;
        $donKhac = DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'don_vi_id' => $this->donVi('A02'), 'khach_hang_id' => $khach, 'tien_hang' => 100_000, 'tong_tien' => 100_000]);
        $dong = (int) $don->chiTiet()->value('id');

        $ketQua = $this->chayCungLuc('A02', $this->op, [['tra-quay', $don->id, $thuNgan->id, $this->donVi('A02'), $dong, 1], ['doi-diem', $khach, $thuNgan->id, 50, $donKhac]], ['khach_hang', ['id' => $khach]]);

        $this->assertSame('xong', $ketQua[0], implode(' | ', $ketQua));
        // Doi truoc thi con -20; tra truoc thi khong du 50 diem de doi.
        $this->assertContains($ketQua[1], ['xong', 'tu-choi: Khách chỉ còn 30 điểm.']);
        $this->assertSame($ketQua[1] === 'xong' ? -20 : 30, (int) DB::table('lich_su_diem')->where('khach_hang_id', $khach)->sum('so_diem'));
        $this->assertSame(-30, (int) DB::table('lich_su_diem')->where(['khach_hang_id' => $khach, 'ly_do' => 'tra_hang'])->sole()->so_diem);
    }

    public function test_hai_may_cung_bam_vao_lam_chi_co_mot_luot_va_nhieu_nguoi_cung_vao_deu_duoc(): void
    {
        $nguoi = $this->nhanVien('ql.a01@example.com')->id;

        $ketQua = $this->chayCungLuc('A01', $this->op, [['vao-lam', $this->donVi('A01'), $nguoi], ['vao-lam', $this->donVi('A02'), $nguoi]], ['users', ['id' => $nguoi]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Bạn đang làm ở', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, DB::table('cham_cong')->where('nhan_vien_id', $nguoi)->count());

        // Dau gio nhieu nguoi cung bam: khoa cheo giua ho phai duoc thu lai, khong ai bi loi.
        $viec = array_map(fn (string $email, string $ma): array => ['vao-lam', $this->donVi($ma), $this->nhanVien($email)->id],
            ['thungan.a01@example.com', 'thukho.a01@example.com', 'ql.mienbac@example.com', 'ql.chuoib@example.com'], ['A01', 'A01', 'A-MB', 'B']);

        $this->assertSame(array_fill(0, 4, 'xong'), $this->chayCungLuc('A01', $this->op, $viec, ['users', ['is_active' => 1]]));
        $this->assertSame(5, DB::table('cham_cong')->count());
    }

    private function themTon(string $ma): void
    {
        DB::table('ton_kho')->updateOrInsert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $this->op], ['so_luong' => 5, 'gia_von_binh_quan' => 500]);
    }

    public function test_hai_quan_ly_cung_duyet_mot_phieu_chi_cong_ton_mot_lan(): void
    {
        $phieu = $this->phieuNhap($this->donVi('A02'), $this->nhanVien('thukho.a01@example.com')->id);
        $viec = array_map(fn (string $email): array => ['duyet', $phieu, $this->nhanVien($email)->id, $this->op], ['ql.mienbac@example.com', 'ql.chuoia@example.com']);

        $ketQua = $this->chayCungLuc('A02', $this->op, $viec);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Phiếu đã được xử lý', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(9, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_hoan_thanh_phieu_nhap_hai_lan_cung_luc_chi_cong_ton_mot_lan(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        [$mot, $hai] = array_map(function (int $gia) use ($chu): int {
            $phieu = $this->phieuNhap($this->donVi('A02'), $chu, 'ban_nhap');
            DB::table('chi_tiet_phieu_nhap_hang')->insert(['phieu_nhap_hang_id' => $phieu, 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_nhap' => $gia]);

            return $phieu;
        }, [700, 900]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [['hoan-thanh', $mot, $chu], ['hoan-thanh', $mot, $chu], ['hoan-thanh', $hai, $chu]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 2, 'tu-choi' => 1], $dem, implode("\n", $ketQua));
        $this->assertSame(15, $this->ton('A02', $this->op));
        // Ton 5 gia 500, them 5 gia 700 va 5 gia 900: binh quan 700 du phieu nao vao truoc.
        $this->assertSame(700, (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->op])->value('gia_von_binh_quan'));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_duyet_va_tu_choi_cung_luc_chi_mot_viec_co_hieu_luc(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = $this->phieuNhap($this->donVi('A02'), $chu, 'cho_duyet');
        DB::table('chi_tiet_phieu_nhap_hang')->insert(['phieu_nhap_hang_id' => $phieu, 'bien_the_id' => $this->op, 'so_luong' => 5, 'gia_nhap' => 700]);

        $ketQua = $this->chayCungLuc('A02', $this->op, [['duyet-nhap', $phieu, $chu], ['duyet-nhap', $phieu, $chu], ['tu-choi-nhap', $phieu, $chu]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 1, 'tu-choi' => 2], $dem, implode("\n", $ketQua));
        $daDuyet = DB::table('phieu_nhap_hang')->where('id', $phieu)->value('trang_thai') === 'hoan_thanh';
        $this->assertSame($daDuyet ? 10 : 5, $this->ton('A02', $this->op));
        $this->assertTonKhopSoKho('A02', $this->op, 5);
    }

    public function test_nhieu_nguoi_cung_chi_khong_vuot_qua_no(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = $this->phieuNhap($this->donVi('A02'), $chu, 'hoan_thanh');
        DB::table('phieu_nhap_hang')->where('id', $phieu)->update(['tong_tien' => 1000]);
        $ncc = (int) DB::table('phieu_nhap_hang')->where('id', $phieu)->value('nha_cung_cap_id');

        // Ba so tien khac nhau nen khoa chong gui lap khong chan; thu tu nao cung chi hai lan vua voi 1000.
        $ketQua = $this->chayCungLuc('A02', $this->op, [['chi', $ncc, $chu, 400], ['chi', $ncc, $chu, 500], ['chi', $ncc, $chu, 600]], ['nha_cung_cap', ['id' => $ncc]]);
        $dem = array_count_values(array_map(fn (string $k): string => explode(':', $k)[0], $ketQua));

        $this->assertEquals(['xong' => 2, 'tu-choi' => 1], $dem, implode("\n", $ketQua));
        $this->assertLessThanOrEqual(1000, (int) DB::table('phieu_chi_nha_cung_cap')->sum('so_tien'));
    }

    public function test_hai_nguoi_cung_nhap_ton_dau_ky_chi_mot_lan_duoc_ghi(): void
    {
        $donVi = $this->donVi('A01');
        $nguoi = $this->nhanVien('chu@example.com')->id;

        $ketQua = $this->chayCungLuc('A01', $this->may, array_fill(0, 2, ['nhap-ton', $donVi, $nguoi, $this->may]));
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Có biến thể đã có nhập xuất', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(4, $this->ton('A01', $this->may));
        $this->assertTonKhopSoKho('A01', $this->may, 0);
    }

    public function test_hai_nguoi_cung_nhap_ton_cho_hang_da_chon_chi_mot_lan_duoc_ghi(): void
    {
        $donVi = $this->donVi('A01');
        $nguoi = $this->nhanVien('chu@example.com')->id;
        DB::table('ton_kho')->insert(['don_vi_id' => $donVi, 'bien_the_id' => $this->may, 'so_luong' => 0, 'gia_von_binh_quan' => 0]);

        $ketQua = $this->chayCungLuc('A01', $this->may, array_fill(0, 2, ['nhap-ton', $donVi, $nguoi, $this->may]));
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Có biến thể đã có nhập xuất', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(4, $this->ton('A01', $this->may));
        $this->assertTonKhopSoKho('A01', $this->may, 0);
    }

    public function test_hai_nguoi_cung_duyet_kiem_ke_chenh_lech_chi_vao_ton_mot_lan(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = DB::table('phieu_kiem_ke')->insertGetId(['don_vi_id' => $this->donVi('A02'), 'loai' => 'kiem_ke', 'trang_thai' => 'cho_duyet', 'nguoi_tao_id' => $chu, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('chi_tiet_phieu_kiem_ke')->insert(['phieu_kiem_ke_id' => $phieu, 'bien_the_id' => $this->may, 'so_luong_he_thong' => 5, 'so_luong_dem' => 3, 'so_luong_he_thong_luc_dem' => 5]);

        $ketQua = $this->chayCungLuc('A02', $this->may, array_fill(0, 2, ['duyet-kiem-ke', $phieu, $chu]));
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Phiếu đã được xử lý', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(3, $this->ton('A02', $this->may));
        $this->assertTonKhopSoKho('A02', $this->may, 5);
    }

    public function test_hai_nguoi_cung_quet_mot_mat_hang_thi_du_ca_hai_luot(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = DB::table('phieu_kiem_ke')->insertGetId(['don_vi_id' => $this->donVi('A02'), 'loai' => 'kiem_ke', 'nguoi_tao_id' => $chu, 'created_at' => now(), 'updated_at' => now()]);

        $ketQua = $this->chayCungLuc('A02', $this->may, array_fill(0, 2, ['cong-dem', $phieu, $chu, $this->may]));

        $this->assertSame(['xong', 'xong'], $ketQua, implode("\n", $ketQua));
        $this->assertSame(2, (int) DB::table('chi_tiet_phieu_kiem_ke')->where('phieu_kiem_ke_id', $phieu)->value('so_luong_dem'));
    }

    public function test_duyet_va_nhan_chuyen_kho_hai_lan_cung_luc_moi_viec_chi_mot_lan(): void
    {
        $chu = $this->nhanVien('chu@example.com')->id;
        $phieu = DB::table('phieu_chuyen_kho')->insertGetId(['tu_don_vi_id' => $this->donVi('A02'), 'den_don_vi_id' => $this->donVi('A01'), 'trang_thai' => 'cho_duyet', 'nguoi_tao_id' => $chu, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('chi_tiet_phieu_chuyen_kho')->insert(['phieu_chuyen_kho_id' => $phieu, 'bien_the_id' => $this->may, 'so_luong' => 2]);
        $tonDich = (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi('A01'), 'bien_the_id' => $this->may])->value('so_luong');

        foreach (['duyet-chuyen' => ['ton_kho', ['don_vi_id' => $this->donVi('A02'), 'bien_the_id' => $this->may]], 'nhan-chuyen' => ['phieu_chuyen_kho', ['id' => $phieu]]] as $viec => $khoa) {
            $ketQua = $this->chayCungLuc('A02', $this->may, array_fill(0, 2, [$viec, $phieu, $chu]), $khoa);
            sort($ketQua);

            $this->assertStringStartsWith('tu-choi: Phiếu đã được xử lý', $ketQua[0], implode("\n", $ketQua));
            $this->assertSame('xong', $ketQua[1]);
        }

        $this->assertSame(3, $this->ton('A02', $this->may));
        $this->assertSame($tonDich + 2, $this->ton('A01', $this->may));
    }

    public function test_hai_nguoi_cung_lap_phieu_kiem_ke_chi_mot_phieu(): void
    {
        $donVi = $this->donVi('A02');
        $chu = $this->nhanVien('chu@example.com')->id;

        $ketQua = $this->chayCungLuc('A02', $this->may, array_fill(0, 2, ['kiem-ke', $donVi, $chu]), ['org_units', ['id' => $donVi]]);
        sort($ketQua);

        $this->assertStringStartsWith('tu-choi: Đơn vị này đang có phiếu', $ketQua[0], implode("\n", $ketQua));
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(1, DB::table('phieu_kiem_ke')->where('loai', 'kiem_ke')->count());
    }

    public function test_hai_quay_cung_tra_het_don_web_thi_chi_mot_quay_tra_duoc(): void
    {
        $quanLy = $this->lamViec('ql.a01@example.com', 'A02');
        app(CaLamViec::class)->mo($quanLy, 500_000);
        $don = $this->don('A02', [[$this->op, 2]]);
        app(XuLyDonHang::class)->xacNhan($don, $quanLy, $quanLy->id);
        app(XuLyDonHang::class)->hoanThanh($don->refresh(), $quanLy);
        $dong = $don->chiTiet()->value('id');
        $viec = ['tra-quay', $don->id, $quanLy->id, $this->donVi('A02'), $dong, 2];

        $ketQua = $this->chayCungLuc('A02', $this->op, [$viec, $viec], ['don_hang', ['id' => $don->id]]);

        sort($ketQua);
        $this->assertStringContainsString('chỉ còn trả được', $ketQua[0]);
        $this->assertSame('xong', $ketQua[1]);
        $this->assertSame(5, $this->ton('A02', $this->op));
        $this->assertSame(1, DB::table('don_hang')->where('don_goc_id', $don->id)->count());
    }
}
