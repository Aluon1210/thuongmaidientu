<?php

namespace Tests\Feature;

use App\Models\Anh;
use App\Models\GiaBanTheoNuoc;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The ND-05: the mo ta, so do trang, du lieu co cau truc, chan lap chi muc. */
class TimKiemTest extends TestCase
{
    use RefreshDatabase;

    private const MA = 'iphone-17-256gb';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://vi-du.test', 'app.name' => 'Cherry']);
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
    }

    public function test_the_mo_ta_va_dia_chi_chuan(): void
    {
        DB::table('san_pham')->where('duong_dan', self::MA)->update(['ten' => 'Máy "A" <b>', 'mo_ta' => "Dòng một.\n\nDòng hai.", 'anh_dai_dien_id' => null]);
        DB::table('san_pham_anh')->delete();
        DB::table('bien_the')->update(['anh_id' => null]);

        $trang = $this->get('/san-pham/'.self::MA.'?bt=1&kv=quan-1')->assertOk()->assertHeaderMissing('X-Robots-Tag');
        $html = $trang->getContent();

        $this->assertSame(1, substr_count($html, '<title>'));
        $trang->assertSee('<title>Máy &quot;A&quot; &lt;b&gt; - Cherry</title>', false)
            ->assertSee('name="description" content="Dòng một. Dòng hai."', false)
            ->assertSee('rel="canonical" href="https://vi-du.test/san-pham/'.self::MA.'"', false)
            ->assertDontSee('og:image', false);

        $this->get('/cua-hang?q=loa&kv=quan-1&sap=moi')->assertSee('rel="canonical" href="https://vi-du.test/cua-hang"', false);
        $this->get('/?kv=quan-1')->assertSee('rel="canonical" href="https://vi-du.test/"', false);
    }

    public function test_bai_viet_co_anh_va_khong_anh(): void
    {
        $nguoi = User::factory()->create();
        $bai = new BaiViet(['tieu_de' => 'Khai trương', 'duong_dan' => 'khai-truong', 'noi_dung' => '<p>Đoạn một.</p><p>Đoạn hai.</p>', 'trang_thai' => 'da_dang', 'dang_luc' => now()->subHour()]);
        $bai->nguoi_viet_id = $nguoi->id;
        $bai->save();

        $this->get('/tin-tuc/khai-truong')->assertOk()
            ->assertSee('name="description" content="Đoạn một. Đoạn hai."', false)
            ->assertSee('property="og:type" content="article"', false)
            ->assertSee('rel="canonical" href="https://vi-du.test/tin-tuc/khai-truong"', false)
            ->assertDontSee('og:image', false);
        $this->get('/tin-tuc?page=2')->assertSee('rel="canonical" href="https://vi-du.test/tin-tuc?page=2"', false);
    }

    public function test_co_anh_thi_co_anh_chia_se(): void
    {
        Storage::fake('public');
        $anh = Anh::query()->create(['van_ban_thay_the' => 'Ảnh']);
        $anh->addMedia(UploadedFile::fake()->image('a.png', 50, 50))->toMediaCollection('tep');
        DB::table('san_pham')->where('duong_dan', self::MA)->update(['anh_dai_dien_id' => $anh->id]);
        $bai = new BaiViet(['tieu_de' => 'Có ảnh', 'duong_dan' => 'co-anh', 'anh_dai_dien_id' => $anh->id, 'trang_thai' => 'da_dang', 'dang_luc' => now()->subHour()]);
        $bai->nguoi_viet_id = User::factory()->create()->id;
        $bai->save();
        $diaChiAnh = 'https://vi-du.test/storage/'.$anh->getFirstMedia('tep')?->getPathRelativeToRoot();
        $the = 'property="og:image" content="'.$diaChiAnh.'"';

        $html = $this->get('/san-pham/'.self::MA)->assertSee($the, false)->getContent();
        $this->assertContains($diaChiAnh, $this->duLieu($html)['image']);
        $this->get('/tin-tuc/co-anh')->assertSee($the, false);
    }

    public function test_trang_rieng_khong_duoc_lap_chi_muc(): void
    {
        foreach (['/gio-hang', '/login', '/register', '/admin', '/tai-khoan', '/khong-co-trang-nay'] as $duongDan) {
            $this->get($duongDan)->assertHeader('X-Robots-Tag', 'noindex');
        }
        foreach (['/', '/cua-hang', '/tin-tuc'] as $duongDan) {
            $this->get($duongDan)->assertOk()->assertHeaderMissing('X-Robots-Tag');
        }
    }

    public function test_so_do_chi_gom_trang_dang_hien(): void
    {
        $nguoi = User::factory()->create();
        $cha = ChuyenMuc::query()->create(['ten' => 'Cha', 'duong_dan' => 'cha']);
        $con = ChuyenMuc::query()->create(['ten' => 'Con', 'duong_dan' => 'con', 'chuyen_muc_cha_id' => $cha->id]);
        ChuyenMuc::query()->create(['ten' => 'Rỗng', 'duong_dan' => 'rong']);
        $tao = function (string $duongDan, string $trangThai, $luc) use ($nguoi, $con): BaiViet {
            $bai = new BaiViet(['tieu_de' => $duongDan, 'duong_dan' => $duongDan, 'trang_thai' => $trangThai, 'dang_luc' => $luc]);
            $bai->nguoi_viet_id = $nguoi->id;
            $bai->save();
            $bai->chuyenMuc()->attach($con);

            return $bai;
        };
        $tao('da-dang', 'da_dang', now()->subHour());
        $tao('ban-nhap', 'ban_nhap', null);
        $tao('cho-duyet', 'cho_duyet', null);
        $tao('hen-gio', 'da_dang', now()->addHour());
        $tao('thung-rac', 'da_dang', now()->subHour())->delete();
        DB::table('san_pham')->where('duong_dan', self::MA)->update(['trang_thai' => 'ban_nhap']);
        $hien = DanhMucWeb::sanPhamDangBan()->pluck('duong_dan');
        $this->assertNotEmpty($hien);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        foreach (['/', '/cua-hang', '/cua-hang?nhom=dien-thoai', '/tin-tuc', '/tin-tuc/da-dang', '/tin-tuc/chuyen-muc/cha', '/tin-tuc/chuyen-muc/con', '/san-pham/'.$hien[0]] as $duongDan) {
            $this->assertStringContainsString('<loc>https://vi-du.test'.$duongDan.'</loc>', $xml);
        }
        foreach (['ban-nhap', 'cho-duyet', 'hen-gio', 'thung-rac', 'chuyen-muc/rong', self::MA.'<', 'gio-hang', 'tai-khoan', 'admin'] as $khong) {
            $this->assertStringNotContainsString($khong, $xml);
        }

        $this->travel(2)->hours();
        $this->assertStringContainsString('/tin-tuc/hen-gio</loc>', $this->get('/sitemap.xml')->getContent());
    }

    public function test_so_truy_van_cua_so_do_khong_tang_theo_so_san_pham_va_bai(): void
    {
        $nguoi = User::factory()->create();
        $them = function (int $so) use ($nguoi): void {
            $bai = new BaiViet(['tieu_de' => "Bài {$so}", 'duong_dan' => "bai-{$so}", 'trang_thai' => 'da_dang', 'dang_luc' => now()->subHour()]);
            $bai->nguoi_viet_id = $nguoi->id;
            $bai->save();
        };
        $dem = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/sitemap.xml')->assertOk();

            return count(DB::getQueryLog());
        };
        DB::table('san_pham')->where('duong_dan', '!=', self::MA)->update(['dang_hoat_dong' => false]);
        $them(1);
        $it = $dem();
        DB::table('san_pham')->update(['dang_hoat_dong' => true]);
        foreach (range(2, 6) as $so) {
            $them($so);
        }

        $this->assertSame($it, $dem());
    }

    public function test_robots_ghi_so_do_va_khong_chan_trang_nao(): void
    {
        $this->assertFileDoesNotExist(public_path('robots.txt'));
        $this->get('/robots.txt')->assertOk()
            ->assertSee("User-agent: *\nDisallow:\n\nSitemap: https://vi-du.test/sitemap.xml", false);
    }

    public function test_du_lieu_san_pham_khop_trang_va_an_toan(): void
    {
        $id = DB::table('san_pham')->where('duong_dan', self::MA)->value('id');
        $ten = 'Máy </script><script>alert(1)</script>';
        DB::table('san_pham')->where('id', $id)->update(['ten' => $ten, 'mo_ta' => 'Mô tả </script> "thử"']);
        DB::table('danh_gia')->where('san_pham_id', $id)->delete();

        $html = $this->get('/san-pham/'.self::MA)->assertOk()->assertDontSee('<script>alert(1)', false)->getContent();
        $duLieu = $this->duLieu($html);
        $gia = DB::table('bien_the')->join('gia_ban_theo_nuoc', 'bien_the_id', '=', 'bien_the.id')->where('quoc_gia_id', GiaBanTheoNuoc::idNuoc())->where('san_pham_id', $id)->where('dang_hoat_dong', true)->orderBy('bien_the.id')->pluck('gia_ban')->map(fn ($g) => (int) $g)->all();

        $this->assertSame($ten, $duLieu['name']);
        $this->assertSame($gia, array_column($duLieu['offers'], 'price'));
        $this->assertSame(['VND'], array_values(array_unique(array_column($duLieu['offers'], 'priceCurrency'))));
        $this->assertContains('https://schema.org/InStock', array_column($duLieu['offers'], 'availability'));
        $this->assertArrayNotHasKey('aggregateRating', $duLieu);
        $this->assertArrayNotHasKey('brand', $duLieu);

        foreach ([['da_duyet', 4], ['cho_duyet', 1]] as [$trangThai, $sao]) {
            DB::table('danh_gia')->insert(['san_pham_id' => $id, 'ho_ten' => 'Người Mua', 'email' => 'a@example.com', 'so_sao' => $sao, 'trang_thai' => $trangThai, 'created_at' => now()]);
        }
        app(BusinessSettings::class)->fill(['nhan_don_truc_tuyen' => false])->save();
        $duLieu = $this->duLieu($this->get('/san-pham/'.self::MA)->getContent());
        $this->assertSame(1, $duLieu['aggregateRating']['reviewCount']);
        $this->assertEquals(4, $duLieu['aggregateRating']['ratingValue']);
        $this->assertNotContains('https://schema.org/InStock', array_column($duLieu['offers'], 'availability'));
        $this->assertContains('https://schema.org/InStoreOnly', array_column($duLieu['offers'], 'availability'));

        DB::table('ton_kho')->update(['so_luong' => 0]);
        $duLieu = $this->duLieu($this->get('/san-pham/'.self::MA)->getContent());
        $this->assertSame(['https://schema.org/OutOfStock'], array_values(array_unique(array_column($duLieu['offers'], 'availability'))));
    }

    /** @return array<string, mixed> */
    private function duLieu(string $html): array
    {
        $this->assertSame(1, preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $khop));

        return json_decode($khop[1], true, flags: JSON_THROW_ON_ERROR);
    }
}
