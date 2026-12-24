<?php

namespace Tests\Feature;

use App\Models\BaiViet;
use App\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** The ND-05: the mo ta, so do trang, du lieu co cau truc, chan lap chi muc. */
class TimKiemTest extends TestCase
{
    use RefreshDatabase;

    private const MA = 'iphone-17-256gb';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://vi-du.test', 'app.name' => 'ghé']);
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
        $trang->assertSee('<title>Máy &quot;A&quot; &lt;b&gt; - ghé</title>', false)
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

    public function test_trang_rieng_khong_duoc_lap_chi_muc(): void
    {
        foreach (['/gio-hang', '/login', '/register', '/admin', '/tai-khoan', '/khong-co-trang-nay'] as $duongDan) {
            $this->get($duongDan)->assertHeader('X-Robots-Tag', 'noindex');
        }
        foreach (['/', '/cua-hang', '/tin-tuc'] as $duongDan) {
            $this->get($duongDan)->assertOk()->assertHeaderMissing('X-Robots-Tag');
        }
    }
}
