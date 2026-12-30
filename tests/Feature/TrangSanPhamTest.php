<?php

namespace Tests\Feature;

use App\Models\Anh;
use App\Modules\DonTrucTuyen\Support\GioHang;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TrangSanPhamTest extends TestCase
{
    use RefreshDatabase;

    private const MA = 'iphone-17-256gb';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_mo_duoc_tu_the_san_pham_va_chi_lo_danh_gia_da_duyet(): void
    {
        DB::table('san_pham')->where('duong_dan', self::MA)->update(['mo_ta' => '<script>alert(1)</script>']);
        foreach ([['da_duyet', 'Máy chạy êm'], ['cho_duyet', 'Chưa được duyệt']] as [$trangThai, $noiDung]) {
            DB::table('danh_gia')->insert(['san_pham_id' => $this->sanPham(), 'ho_ten' => 'Người Mua', 'email' => 'bi.mat@example.com', 'so_sao' => 5, 'noi_dung' => $noiDung, 'trang_thai' => $trangThai, 'created_at' => now()]);
        }

        $this->get(route('cua-hang'))->assertSee(route('san-pham', self::MA), false);
        $this->get(route('san-pham', self::MA))
            ->assertOk()
            ->assertSee(['Thêm vào giỏ', 'Còn ở đâu', 'Máy chạy êm', '&lt;script&gt;'], false)
            ->assertDontSee(['<script>alert(1)', 'Chưa được duyệt', 'bi.mat@example.com'], false);
    }

    public function test_chua_dang_hoac_khong_ton_tai_thi_khong_tim_thay(): void
    {
        $this->get(route('san-pham', 'khong-co'))->assertNotFound();

        DB::table('san_pham')->where('duong_dan', self::MA)->update(['trang_thai' => 'ban_nhap']);
        $this->get(route('san-pham', self::MA))->assertNotFound();
    }

    public function test_doi_phien_ban_doi_gia_va_bo_qua_phien_ban_cua_san_pham_khac(): void
    {
        $bienThe = DB::table('bien_the')->where('san_pham_id', $this->sanPham())->orderBy('id')->pluck('id');
        $this->assertGreaterThan(1, $bienThe->count());
        $this->datGia($bienThe[1], 12_345_000);
        $khac = DB::table('bien_the')->where('san_pham_id', '!=', $this->sanPham())->value('id');

        $trang = Livewire::withQueryParams(['bt' => (string) $khac])->test('pages::san-pham', ['duongDan' => self::MA]);
        $this->assertContains((int) $trang->get('bt'), $bienThe->all());

        $trang->set('bt', (string) $bienThe[1])->assertSee('12.345.000 ₫');
    }

    public function test_chua_chon_noi_giao_thi_het_quanh_ghi_ro_phuong_dang_xem(): void
    {
        $bienThe = DB::table('bien_the')->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.duong_dan', self::MA)->pluck('bien_the.id');
        DB::table('ton_kho')->whereIn('bien_the_id', $bienThe)->delete();
        DB::table('ton_kho')->insert(['bien_the_id' => $bienThe[0], 'don_vi_id' => DB::table('org_units')->where('code', 'A11')->value('id'), 'so_luong' => 5]);

        DB::table('org_units')->where('code', 'A11')->update(['phone' => '024 3333 4444']);

        Livewire::test('pages::san-pham', ['duongDan' => self::MA])
            ->assertSee('Hết quanh phường Cầu Giấy')->assertDontSee('Hết quanh bạn')
            ->assertSee('Đổi nơi giao')
            ->assertSeeHtml('<a class="nut nut-vien" href="tel:02433334444">');
    }

    public function test_giao_duoc_thi_khong_moi_doi_noi_giao(): void
    {
        Livewire::test('pages::san-pham', ['duongDan' => self::MA])->assertSee('Mua ngay')->assertDontSee('Đổi nơi giao');
    }

    public function test_them_vao_gio_va_het_hang_thi_khoa_nut(): void
    {
        $trang = Livewire::test('pages::san-pham', ['duongDan' => self::MA]);
        $chon = (int) $trang->get('bt');
        $trang->call('themBienThe', $chon)->assertSee('vào giỏ.');
        $this->assertSame(1, GioHang::tongSoLuong());

        DB::table('ton_kho')->update(['so_luong' => 0]);
        Livewire::test('pages::san-pham', ['duongDan' => self::MA])
            ->assertSee('Tạm hết hàng ở mọi cửa hàng')
            ->assertSeeHtml('disabled');
    }

    public function test_doi_mot_thuoc_tinh_thi_giu_thuoc_tinh_kia(): void
    {
        $sp = $this->sanPham();
        DB::table('san_pham')->where('id', $sp)->update(['ten_thuoc_tinh_1' => 'Dung lượng', 'ten_thuoc_tinh_2' => 'Màu']);
        $goc = (array) DB::table('bien_the')->where('san_pham_id', $sp)->orderBy('id')->first();
        DB::table('bien_the')->where('san_pham_id', $sp)->update(['dang_hoat_dong' => false]);
        $id = [];
        foreach (['256 Đen', '256 Trắng', '512 Đen', '512 Trắng'] as $i => $ten) {
            [$a, $b] = explode(' ', $ten);
            $id[$ten] = DB::table('bien_the')->insertGetId(array_merge($goc, ['id' => null, 'thuoc_tinh_1' => $a, 'thuoc_tinh_2' => $b, 'ma_hang' => "THU-$i", 'ma_vach' => null, 'dang_hoat_dong' => true]));
            $this->datGia($id[$ten], $this->giaCua((int) $goc['id']));
        }

        DB::table('gia_ban_theo_nuoc')->whereIn('bien_the_id', [$id['512 Đen'], $id['512 Trắng']])->update(['gia_ban' => 30_000_000]);

        $trang = Livewire::withQueryParams(['bt' => (string) $id['512 Đen']])->test('pages::san-pham', ['duongDan' => self::MA]);
        // Gia chi ghi o hai nut dung luong; hai nut mau cung gia nen khong ghi.
        $this->assertSame(2, substr_count($trang->html(), '<small class="so">'));
        [$dungLuong, $mau] = $trang->instance()->nhomChon;

        $this->assertSame([$id['256 Đen'], $id['512 Đen']], array_column($dungLuong['luaChon'], 'id'));
        $this->assertSame([$id['512 Đen'], $id['512 Trắng']], array_column($mau['luaChon'], 'id'));
    }

    public function test_mua_ngay_vao_gio_roi_sang_gio_hang(): void
    {
        Livewire::test('pages::san-pham', ['duongDan' => self::MA])
            ->call('muaNgay')
            ->assertRedirect(route('gio-hang'));
        $this->assertSame(1, GioHang::tongSoLuong());
    }

    public function test_goi_y_cung_nhom_khong_gom_chinh_no(): void
    {
        $ma = array_column(Livewire::test('pages::san-pham', ['duongDan' => self::MA])->instance()->cungNhom, 'ma');

        $this->assertNotEmpty($ma);
        $this->assertLessThanOrEqual(5, count($ma));
        $this->assertNotContains(self::MA, $ma);
    }

    public function test_bo_anh_co_nut_chuyen_va_so_thu_tu(): void
    {
        Storage::fake('public');
        foreach (['Mặt trước', 'Mặt sau'] as $thuTu => $moTa) {
            $anh = Anh::query()->create(['van_ban_thay_the' => $moTa]);
            $anh->addMedia(UploadedFile::fake()->image("a$thuTu.png", 50, 50))->toMediaCollection('tep');
            DB::table('san_pham_anh')->insert(['san_pham_id' => $this->sanPham(), 'anh_id' => $anh->id, 'thu_tu' => $thuTu]);
        }

        Livewire::test('pages::san-pham', ['duongDan' => self::MA])->assertSee(['Ảnh trước', 'Ảnh sau', 'Xem ảnh 2: Mặt sau', '1/2']);
    }

    private function sanPham(): int
    {
        return (int) DB::table('san_pham')->where('duong_dan', self::MA)->value('id');
    }
}
