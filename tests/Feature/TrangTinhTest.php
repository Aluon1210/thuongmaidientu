<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Trang tinh cho khach (the ND-04).
 */
class TrangTinhTest extends TestCase
{
    use RefreshDatabase;

    public function test_chan_trang_khong_co_khoi_chinh_sach_khi_chua_co_trang(): void
    {
        $this->trang('ban-nhap', ['trang_thai' => 'ban_nhap']);
        $this->trang('tin-thuong', ['loai' => 'bai_viet']);

        $this->get(route('home'))->assertOk()->assertDontSee('<h3>Chính sách</h3>', false);
    }

    public function test_trang_dang_mo_duoc_tu_chan_trang_va_khong_lan_vao_tin(): void
    {
        $this->get(route('home'))->assertDontSee('<h3>Chính sách</h3>', false);
        // Luu bai xoa dem ngay, du chan trang vua duoc dem.
        $bai = $this->trang('doi-tra', ['noi_dung' => '<p>Noi dung thu</p>']);

        $this->get(route('home'))->assertSee('<h3>Chính sách</h3>', false)
            ->assertSee(route('trang', 'doi-tra'), false)->assertDontSee('Tin mới');
        $this->get(route('trang', 'doi-tra'))->assertOk()
            ->assertSee('<p>Noi dung thu</p>', false)
            ->assertSee('<link rel="canonical" href="'.config('app.url').'/trang/doi-tra">', false)
            ->assertDontSee('Viết bình luận');
        $this->get(route('tin-tuc'))->assertSee('Chưa có tin nào.');
        $this->get(route('tin-tuc.bai', 'doi-tra'))->assertNotFound();
        $this->get('/sitemap.xml')->assertSee('/trang/doi-tra')->assertDontSee('/tin-tuc/doi-tra');

        $bai->delete();
        $this->get(route('home'))->assertDontSee('<h3>Chính sách</h3>', false);
        $this->get(route('trang', 'doi-tra'))->assertNotFound();
    }

    public function test_trang_chua_duoc_hien_va_tin_tuc_thi_404(): void
    {
        $this->trang('ban-nhap', ['trang_thai' => 'ban_nhap']);
        $this->trang('cho-duyet', ['trang_thai' => 'cho_duyet']);
        $this->trang('hen-gio', ['dang_luc' => now()->addHour()]);
        $this->trang('tin-thuong', ['loai' => 'bai_viet']);

        foreach (['ban-nhap', 'cho-duyet', 'hen-gio', 'tin-thuong'] as $duongDan) {
            $this->get(route('trang', $duongDan))->assertNotFound();
        }
        $this->get('/sitemap.xml')->assertDontSee('/trang/');
    }

    public function test_dia_chi_cu_chuyen_huong(): void
    {
        $bai = $this->trang('moi');
        DB::table('duong_dan_bai_viet')->insert(['bai_viet_id' => $bai->id, 'duong_dan' => 'cu']);

        $this->get(route('trang', 'cu'))->assertStatus(301)->assertRedirect(config('app.url').'/trang/moi');
    }

    public function test_cho_thay_the_ban_kinh_giao_theo_cai_dat(): void
    {
        $noiDung = '<p>Giao dưới [ban_kinh_giao].</p>';
        $this->trang('giao-hang', ['noi_dung' => $noiDung]);
        $tin = $this->trang('tin-giao', ['loai' => 'bai_viet', 'noi_dung' => $noiDung]);

        $this->get(route('trang', 'giao-hang'))->assertSee('<p>Giao dưới 100 km.</p>', false)->assertDontSee('[ban_kinh_giao]');

        app(BusinessSettings::class)->fill(['ban_kinh_giao_km' => 7])->save();
        $this->get(route('trang', 'giao-hang'))->assertSee('<p>Giao dưới 7 km.</p>', false)
            ->assertSee('<meta name="description" content="Giao dưới 7 km.">', false);
        // Chi trang tinh moi thay.
        $this->assertStringContainsString('[ban_kinh_giao]', $tin->noiDungHien()->toHtml());
    }

    /** @param array<string, mixed> $them */
    private function trang(string $duongDan, array $them = []): BaiViet
    {
        $bai = new BaiViet($them + ['loai' => 'trang', 'tieu_de' => "Trang {$duongDan}", 'duong_dan' => $duongDan, 'trang_thai' => 'da_dang']);
        $bai->nguoi_viet_id = User::factory()->create()->id;
        $bai->save();

        return $bai;
    }
}
