<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\Concerns\TaoPhieuNhapHang;
use Tests\TestCase;

/**
 * Bang man hinh x vai tro (VH-05): mo thang tung duong dan bang tung kieu nguoi dung.
 * Them man hinh moi thi phai them vao bang, neu khong kiem thu dau tien hong.
 *
 * kh: khach (khong phan cong); tn, tk, ql: thu ngan, thu kho, quan ly A01; kt: ke toan goc;
 * qa, qb: quan ly chuoi A, B; hn: quan ly tinh Ha Noi (A01, A02, B02); chu: chu doanh nghiep.
 */
class MaTranQuyenTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen, TaoPhieuNhapHang;

    private const AI = [
        'kh' => null,
        'tn' => 'thungan.a01',
        'tk' => 'thukho.a01',
        'kt' => 'ketoan',
        'ql' => 'ql.a01',
        'qa' => 'ql.chuoia',
        'qb' => 'ql.chuoib',
        'hn' => 'ql.hanoi',
        'chu' => 'chu',
    ];

    private const QUAN_LY = 'ql qa qb hn chu';

    private const BAN_QUAY = 'tn ql qa qb hn chu';

    /** duong dan => ai mo duoc (200). Khach chua dang nhap luon bi day ve trang dang nhap. */
    private const BANG = [
        'admin' => 'tn tk kt ql qa qb hn chu',
        'admin/album-anh' => 'chu',
        'admin/bai-viet' => 'chu',
        'admin/bai-viet/create' => 'chu',
        'admin/ban-hang' => self::BAN_QUAY,
        'admin/bang-cong' => self::QUAN_LY,
        'admin/bang-hoa-hong' => 'kt ql qa qb hn chu',
        'admin/bao-hanh' => self::BAN_QUAY,
        'admin/bao-hanh/create' => self::BAN_QUAY,
        'admin/binh-luan' => 'chu',
        'admin/ca-cho-xac-nhan' => self::QUAN_LY,
        'admin/duyet-giam-gia' => self::QUAN_LY,
        'admin/ca-lam' => self::BAN_QUAY,
        'admin/chia-chi-tieu-nhan-vien' => self::QUAN_LY,
        'admin/cho-duyet' => self::QUAN_LY,
        'admin/chon-hang' => self::QUAN_LY,
        'admin/chuyen-muc' => 'chu',
        'admin/danh-gia' => 'chu',
        'admin/dat-chi-tieu-cua-hang' => self::QUAN_LY,
        'admin/dat-quy-tac-hoa-hong' => 'chu',
        'admin/doanh-so-cua-toi' => 'tn tk kt ql qa qb hn chu',
        'admin/doanh-so-nhan-vien' => self::QUAN_LY,
        'admin/doi-chieu-chuyen-khoan' => 'kt ql qa qb hn chu',
        'admin/doi-tra-hang' => self::BAN_QUAY,
        'admin/don-hang' => 'tn kt ql qa qb hn chu',
        'admin/don-trong-ca' => self::BAN_QUAY,
        'admin/du-tru-nhap' => self::QUAN_LY,
        'admin/giam-sat-truy-cap' => 'chu',
        'admin/hoa-don-chua-gui' => 'kt ql qa qb hn chu',
        'admin/hoan-tien' => 'kt chu',
        'admin/hoan-tien-mat' => self::BAN_QUAY,
        'admin/khach-hang' => self::QUAN_LY,
        'admin/kho-anh' => 'chu',
        'admin/muc-ton' => self::QUAN_LY,
        'admin/nhap-ton-dau-ky' => self::QUAN_LY,
        'admin/nha-cung-cap' => 'tk kt ql qa qb hn chu',
        'admin/nhom-hang' => 'chu',
        'admin/org-units' => 'kt ql qa qb hn chu',
        // Quan ly tinh khong tao don vi.
        'admin/org-units/create' => 'ql qa qb chu',
        'admin/phieu-chuyen-kho' => 'tk kt ql qa qb hn chu',
        'admin/phieu-chuyen-kho/create' => 'tk ql qa qb hn chu',
        'admin/phieu-kiem-ke' => 'tk kt ql qa qb hn chu',
        'admin/phieu-nhap' => 'tk kt ql qa qb hn chu',
        'admin/phieu-nhap/create' => 'tk ql qa qb hn chu',
        // Quet ho bang dien thoai: cung quyen ban tai quay; ma ghep kiem tra o QuetHoTest.
        'admin/quet-ho' => self::BAN_QUAY,
        'admin/san-pham' => 'tk ql qa qb hn chu',
        // Thu kho tao duoc; quan ly chi tu cap chuoi, vung, tinh tro len.
        'admin/san-pham/create' => 'tk qa qb hn chu',
        'admin/san-pham/nhap-tu-tep' => 'tk qa qb hn chu',
        'admin/settings' => 'chu',
        'admin/shield/roles' => 'chu',
        'admin/shield/roles/create' => 'chu',
        'admin/so-quy' => 'kt ql qa qb hn chu',
        'admin/so-kho' => 'tk kt ql qa qb hn chu',
        'admin/staff' => 'kt ql qa qb hn chu',
        'admin/staff/create' => 'ql qa qb hn chu',
        // Ke toan chi thay tien ve khi dang lam o don vi goc.
        'admin/tien-ve-chua-khop' => 'kt chu',
        'admin/tra-cuu-con-hang' => 'tn tk kt ql qa qb hn chu',
        'admin/tra-cuu-hoa-don' => self::BAN_QUAY,
        'admin/xep-hang-cua-hang' => 'kt ql qa qb hn chu',
        // Trang mau cua bo khung, khong co du lieu.
        'dashboard' => 'kh tn tk kt ql qa qb hn chu',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_bang_co_du_moi_man_hinh_quan_tri(): void
    {
        $co = collect(Route::getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods(), true)
                && preg_match('#^(admin|dashboard)(/|$)#', $r->uri()) === 1
                && ! str_contains($r->uri(), '{') && $r->uri() !== 'admin/login')
            ->map->uri()->sort()->values()->all();

        $this->assertSame(collect(array_keys(self::BANG))->sort()->values()->all(), $co);
    }

    public function test_mo_thang_tung_man_hinh(): void
    {
        $this->doBang(self::BANG);
    }

    public function test_mo_thang_ban_ghi_cua_cua_hang_a01(): void
    {
        $id = $this->banGhi('A01', 'A02');
        $nv = $this->nhanVien('thungan.a01@example.com')->id;

        $this->doBang([
            "admin/don-hang/{$id['don']}" => 'tn kt ql qa hn chu',
            "admin/hoa-don/{$id['hoaDon']}" => 'tn ql qa hn chu',
            "admin/khach-hang/{$id['khach']}" => 'ql qa hn chu',
            "admin/khach-hang/{$id['khach']}/sua" => 'ql qa hn chu',
            "admin/phieu-nhap/{$id['nhap']}" => 'tk kt ql qa hn chu',
            "admin/phieu-nhap/{$id['nhap']}/edit" => 'tk ql qa hn chu',
            "admin/phieu-chuyen-kho/{$id['chuyen']}" => 'tk kt ql qa hn chu',
            // Chi nguoi lap (thu kho A01) sua ban nhap.
            "admin/phieu-chuyen-kho/{$id['chuyen']}/edit" => 'tk',
            "admin/phieu-kiem-ke/{$id['kiemKe']}" => 'tk kt ql qa hn chu',
            // So CCCD nam o trang nay: chi nguoi quan ly duoc nhan vien do.
            "admin/staff/{$nv}/edit" => 'ql qa hn chu',
            "admin/org-units/{$this->donVi('A01')}/edit" => 'ql qa hn chu',
        ]);
    }

    public function test_mo_thang_ban_ghi_cua_cua_hang_b01(): void
    {
        $id = $this->banGhi('B01', 'B-MT');
        $nv = User::factory()->create();
        $nv->assignments()->create(['org_unit_id' => $this->donVi('B01'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);

        $this->doBang([
            "admin/don-hang/{$id['don']}" => 'kt qb chu',
            "admin/hoa-don/{$id['hoaDon']}" => 'qb chu',
            "admin/khach-hang/{$id['khach']}" => 'qb chu',
            "admin/khach-hang/{$id['khach']}/sua" => 'qb chu',
            "admin/phieu-nhap/{$id['nhap']}" => 'kt qb chu',
            "admin/phieu-nhap/{$id['nhap']}/edit" => 'qb chu',
            "admin/phieu-chuyen-kho/{$id['chuyen']}" => 'kt qb chu',
            "admin/phieu-chuyen-kho/{$id['chuyen']}/edit" => '',
            "admin/phieu-kiem-ke/{$id['kiemKe']}" => 'kt qb chu',
            "admin/staff/{$nv->id}/edit" => 'qb chu',
            "admin/org-units/{$this->donVi('B01')}/edit" => 'qb chu',
        ]);
    }

    public function test_mo_thang_ban_ghi_dung_chung_toan_cong_ty(): void
    {
        $sp = (int) DB::table('san_pham')->value('id');
        $ncc = (int) DB::table('nha_cung_cap')->insertGetId(['ten' => 'Nhà cung cấp']);
        $bai = (int) DB::table('bai_viet')->insertGetId([
            'tieu_de' => 'Bài', 'duong_dan' => 'bai', 'nguoi_viet_id' => $this->nhanVien('chu@example.com')->id,
        ]);
        $vaiTro = Role::findByName('Thu ngân', 'web')->id;
        $chuCuaHang = $this->nhanVien('chu@example.com')->id;

        $this->doBang([
            "admin/san-pham/{$sp}/edit" => 'chu',
            "admin/san-pham/{$sp}/in-tem" => 'tk ql qa qb hn chu',
            "admin/nha-cung-cap/{$ncc}/cong-no" => 'kt chu',
            "admin/bai-viet/{$bai}/edit" => 'chu',
            "admin/bai-viet/{$bai}/xem-truoc" => 'chu',
            "admin/shield/roles/{$vaiTro}" => 'chu',
            "admin/shield/roles/{$vaiTro}/edit" => 'chu',
            // Khong ai duoi quyen mo duoc ho so (co CCCD) cua chu doanh nghiep.
            "admin/staff/{$chuCuaHang}/edit" => 'chu',
        ]);
    }

    public function test_so_cccd_khong_hien_o_danh_sach_nhan_vien_va_khong_vao_nhat_ky(): void
    {
        $nv = $this->nhanVien('thungan.a01@example.com');
        $nv->update(['so_cccd' => '001099012345']);

        foreach (['ketoan', 'ql.a01', 'chu'] as $email) {
            $this->flushSession();
            $this->actingAs($this->nhanVien($email.'@example.com'))->get('/admin/staff')->assertOk()->assertDontSee('001099012345');
        }
        $this->assertStringNotContainsString('001099012345', (string) DB::table('activity_log')->get()->toJson());
        $this->assertNotSame('001099012345', DB::table('users')->where('id', $nv->id)->value('so_cccd'));
    }

    public function test_o_tim_kiem_toan_cuc_khong_lo_nhan_vien_don_vi_va_khach_ngoai_pham_vi(): void
    {
        $nv = User::factory()->create(['name' => 'Zzyzx Ngoài Phạm Vi']);
        $nv->assignments()->create(['org_unit_id' => $this->donVi('B01'), 'role_id' => Role::findByName('Thu ngân', 'web')->id]);
        $this->banGhi('B01', 'B-MT');
        DB::table('khach_hang')->update(['ten' => 'Zzyzx Khách']);
        $tenB01 = OrgUnit::query()->findOrFail($this->donVi('B01'))->name;

        $tim = function (string $email, string $chu): string {
            $u = $this->nhanVien($email.'@example.com');
            $this->actingAs($u->workAt($u->assignments()->first()->orgUnit));
            Filament::setCurrentPanel(Filament::getPanel('admin'));

            return (string) json_encode(
                Filament::getGlobalSearchProvider()->getResults($chu)?->getCategories()->flatten()->map->url->values(),
            );
        };

        $this->assertSame('[]', $tim('ql.a01', 'Zzyzx'));
        $this->assertSame('[]', $tim('ql.a01', $tenB01));
        $this->assertSame('[]', $tim('thukho.a01', 'Zzyzx'));
        // Doi chung: chu thi tim thay, nhung khach hang khong bao gio nam trong o tim chung.
        $chu = $tim('chu', 'Zzyzx');
        $this->assertStringContainsString("staff\\/{$nv->id}", $chu);
        $this->assertStringNotContainsString('khach-hang', $chu);
    }

    /** @return array{don: int, hoaDon: string, khach: int, nhap: int, chuyen: int, kiemKe: int} */
    private function banGhi(string $cuaHang, string $noiNhan): array
    {
        $donVi = $this->donVi($cuaHang);
        $thuKho = $this->nhanVien('thukho.a01@example.com')->id;
        $moc = ['created_at' => now(), 'updated_at' => now()];
        $khach = (int) DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '09'.str_pad((string) $donVi, 8, '0', STR_PAD_LEFT), 'ten' => 'Khách']);
        $don = [
            'don_vi_id' => $donVi, 'khach_hang_id' => $khach, 'tien_hang' => 100_000, 'tong_tien' => 100_000,
            'ten_nguoi_nhan' => 'Khách', 'so_dien_thoai_nhan' => '0912345678', 'dia_chi_giao' => '1 Phố Huế',
        ] + $moc;
        $taiQuay = (int) DB::table('don_hang')->insertGetId(['kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh'] + $don);

        return [
            'don' => (int) DB::table('don_hang')->insertGetId(['kenh' => 'truc_tuyen', 'trang_thai' => 'cho_xac_nhan'] + $don),
            'hoaDon' => 'DH'.str_pad((string) $taiQuay, 6, '0', STR_PAD_LEFT),
            'khach' => $khach,
            'nhap' => $this->phieuNhap($donVi, $thuKho, 'ban_nhap'),
            'chuyen' => (int) DB::table('phieu_chuyen_kho')->insertGetId(['tu_don_vi_id' => $donVi, 'den_don_vi_id' => $this->donVi($noiNhan), 'nguoi_tao_id' => $thuKho] + $moc),
            'kiemKe' => (int) DB::table('phieu_kiem_ke')->insertGetId(['don_vi_id' => $donVi, 'nguoi_tao_id' => $thuKho] + $moc),
        ];
    }

    /** @param array<string, string> $bang duong dan => ma nguoi mo duoc */
    private function doBang(array $bang): void
    {
        $nguoi = [];
        foreach (self::AI as $ma => $email) {
            $nguoi[$ma] = $email === null ? User::factory()->create() : $this->nhanVien($email.'@example.com');
        }
        $sai = [];

        foreach ($bang as $duong => $duoc) {
            auth()->logout();
            $this->flushSession();
            $khachVangLai = $this->get('/'.$duong)->status();
            if ($khachVangLai !== 302) {
                $sai[] = "{$duong}: chua dang nhap nhan {$khachVangLai}";
            }

            $duoc = array_filter(explode(' ', $duoc));
            foreach ($nguoi as $ma => $u) {
                $this->flushSession();
                $traLoi = $this->actingAs($u)->get('/'.$duong);
                $status = $traLoi->status();
                // Trang sua dua nguoi chi duoc xem ve trang xem: cung la khong duoc sua.
                $veTrangXem = $status === 302 && str_ends_with($duong, '/edit')
                    && $traLoi->headers->get('Location') === url(substr($duong, 0, -5));
                $dung = in_array($ma, $duoc, true) ? $status === 200 : ($veTrangXem || in_array($status, [403, 404], true));
                if (! $dung) {
                    $sai[] = "{$duong}: {$ma} nhan {$status}";
                }
            }
        }

        $this->assertSame([], $sai);
    }
}
