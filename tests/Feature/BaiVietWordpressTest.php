<?php

namespace Tests\Feature;

use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\LuuBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Modules\NoiDung\Filament\Resources\BaiViet\Pages\ListBaiViet;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use RalphJSmit\Laravel\SEO\Models\SEO;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class BaiVietWordpressTest extends TestCase
{
    use RefreshDatabase;

    private User $chu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->chu = User::query()->where('email', 'chu@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
        $this->actingAs($this->chu);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        config(['app.url' => 'https://vi-du.test']);
    }

    private function luu(?BaiViet $bai = null, array $them = []): BaiViet
    {
        return app(LuuBaiViet::class)->handle($bai, $them + [
            'tieu_de' => 'Bài thử', 'duong_dan' => $bai?->duong_dan ?? 'bai-thu',
            'loai' => 'bai_viet', 'trang_thai' => 'ban_nhap', 'noi_dung' => '<p>Đoạn thứ nhất.</p>',
        ], $this->chu);
    }

    public function test_luu_mo_lai_seo_chuyen_muc_va_noi_dung(): void
    {
        $muc = ChuyenMuc::query()->create(['ten' => 'Tin', 'duong_dan' => 'tin']);
        Livewire::test(CreateBaiViet::class)->fillForm([
            'tieu_de' => 'Bài kéo thả', 'chuyenMuc' => [$muc->id],
            'noi_dung' => '<h2>Mở đầu</h2><p><strong>Tiếng Việt</strong></p>',
            'seo' => ['title' => 'Tiêu đề riêng', 'description' => 'Mô tả riêng'],
        ])->call('luuVoiTrangThai', 'ban_nhap')->assertHasNoFormErrors();
        $bai = BaiViet::query()->sole();
        $this->assertSame('bai-keo-tha', $bai->duong_dan);
        $this->assertSame('Tiêu đề riêng', $bai->seo->title);
        $this->assertCount(1, $bai->chuyenMuc);
        $this->assertDatabaseHas('duong_dan_bai_viet', ['bai_viet_id' => $bai->id, 'duong_dan' => 'bai-keo-tha']);
        Livewire::test(EditBaiViet::class, ['record' => $bai->id])
            ->assertFormSet(['seo' => ['title' => 'Tiêu đề riêng', 'description' => 'Mô tả riêng']])
            ->fillForm(['seo' => ['title' => '', 'description' => '']])->call('save')->assertHasNoFormErrors();
        $this->assertNull($bai->refresh()->seo);
    }

    public function test_dia_chi_cu_chuyen_mot_buoc_va_khong_bi_bai_khac_chiem(): void
    {
        $a = $this->luu(them: ['duong_dan' => 'a', 'trang_thai' => 'da_dang']);
        $b = $this->luu($a, ['duong_dan' => 'b', 'trang_thai' => 'da_dang']);
        $c = $this->luu($b, ['duong_dan' => 'c', 'trang_thai' => 'da_dang']);
        foreach (['a', 'b'] as $cu) {
            $this->get('/tin-tuc/'.$cu.'?utm_source=thu')->assertStatus(301)->assertRedirect('https://vi-du.test/tin-tuc/c');
        }
        $this->luu($c, ['duong_dan' => 'a', 'trang_thai' => 'da_dang']);
        $this->get('/tin-tuc/a')->assertOk();
        $this->get('/tin-tuc/c')->assertRedirect('https://vi-du.test/tin-tuc/a');
        try {
            $this->luu(them: ['duong_dan' => 'b', 'seo' => ['title' => 'Không được ghi']]);
            $this->fail('Phai chan duong dan cu');
        } catch (ValidationException $loi) {
            $this->assertArrayHasKey('duong_dan', $loi->errors());
        }
        $this->assertSame(1, BaiViet::query()->count());
        $this->assertDatabaseCount('seo', 0);
    }

    public function test_dia_chi_cu_khong_tiet_lo_bai_khong_con_cong_khai(): void
    {
        $bai = $this->luu(them: ['duong_dan' => 'cu', 'trang_thai' => 'da_dang']);
        $bai = $this->luu($bai, ['duong_dan' => 'moi']);
        $this->get('/tin-tuc/cu')->assertNotFound()->assertHeaderMissing('Location');
        $this->get('/sitemap.xml')->assertDontSee('/tin-tuc/cu<', false)->assertDontSee('/tin-tuc/moi<', false);
        $bai->delete();
        $this->get('/tin-tuc/cu')->assertNotFound();
        $this->get('/tin-tuc/moi')->assertNotFound();
    }

    public function test_xem_truoc_can_dang_nhap_quyen_va_khong_lap_chi_muc(): void
    {
        $bai = $this->luu();
        $url = route('bai-viet.xem-truoc', $bai, false);
        $this->get($url)->assertOk()->assertSee('Xem trước bản đã lưu')->assertHeader('X-Robots-Tag', 'noindex')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->get('/tin-tuc/bai-thu')->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee('xem-truoc');
        $this->assertSame('ban_nhap', $bai->refresh()->trang_thai);
        $this->flushSession();
        $this->actingAs(User::query()->where('email', 'thungan.a01@example.com')->sole());
        $this->get($url)->assertForbidden();
        auth()->logout();
        $this->get($url)->assertRedirect(route('login'));
    }

    public function test_quyen_theo_don_vi_cua_nhan_vien_duoc_cap_quyen(): void
    {
        $bai = $this->luu();
        $nhanVien = User::query()->where('email', 'ketoan@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
        Permission::findOrCreate('Update:BaiViet', 'web');
        $nhanVien->givePermissionTo('Update:BaiViet');
        $this->flushSession();
        $this->actingAs($nhanVien)->withSession([SetActiveOrgUnit::SESSION_KEY => $nhanVien->activeUnit()->id]);
        $this->get(route('bai-viet.xem-truoc', $bai, false))->assertOk();
        $this->flushSession();
        $this->actingAs(User::query()->where('email', 'ql.a01@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'A01')->sole()))
            ->withSession([SetActiveOrgUnit::SESSION_KEY => OrgUnit::query()->where('code', 'A01')->value('id')]);
        $this->get(route('bai-viet.xem-truoc', $bai, false))->assertForbidden();
    }

    public function test_seo_rieng_du_lieu_co_cau_truc_va_ky_tu_dac_biet(): void
    {
        $bai = $this->luu(them: ['trang_thai' => 'da_dang', 'seo' => ['title' => 'SEO "riêng"', 'description' => 'Mô tả riêng']]);
        $html = $this->get('/tin-tuc/bai-thu?utm_source=thu')->assertOk()
            ->assertSee('SEO &quot;riêng&quot;', false)->assertSee('name="description" content="Mô tả riêng"', false)
            ->assertSee('href="https://vi-du.test/tin-tuc/bai-thu"', false)->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $data = array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $matches[1]);
        $this->assertSame(['Article', 'BreadcrumbList'], array_column($data, '@type'));
        $this->assertSame($bai->tieu_de, $data[0]['headline']);
        $this->assertSame($this->chu->name, $data[0]['author']['name']);
        $this->assertSame(1, substr_count($html, '<title>'));
        $this->luu($bai, ['tieu_de' => '</script><script>alert(7)</script>', 'trang_thai' => 'da_dang']);
        $this->get('/tin-tuc/bai-thu')->assertOk()->assertDontSee('<script>alert(7)', false);
    }

    public function test_noi_dung_giu_dinh_dang_an_toan_va_kich_thuoc_anh(): void
    {
        $bai = new BaiViet(['noi_dung' => '<h2>Tiêu đề</h2><p style="text-align: center;position:fixed;background-image:url(https://x.test)"><strong>Đậm</strong><u>Gạch chân</u><mark>Nền</mark><span class="color" data-color="red" style="--color:red">Màu</span></p><img src="/storage/a.jpg" width="320" height="180" alt="Ảnh" onerror="alert(1)"><script>alert(2)</script>']);
        $html = (string) $bai->noiDungHien();
        $this->assertStringContainsString('text-align: center', $html);
        $this->assertStringContainsString('--color: red', $html);
        $this->assertStringContainsString('width="320"', $html);
        $this->assertStringContainsString('<u>Gạch chân</u>', $html);
        $this->assertStringNotContainsString('position:', $html);
        $this->assertStringNotContainsString('url(', $html);
        $this->assertStringNotContainsString('alert(', $html);
    }

    public function test_loi_dang_bai_khong_lam_lan_luu_sau_vo_tinh_dang(): void
    {
        $page = Livewire::test(CreateBaiViet::class)->fillForm(['tieu_de' => '', 'duong_dan' => 'thu-loi'])
            ->call('luuVoiTrangThai', 'da_dang')->assertHasFormErrors(['tieu_de']);
        $page->assertSet('data.trang_thai', 'ban_nhap')->fillForm(['tieu_de' => 'Đã sửa'])
            ->call('luuVoiTrangThai', 'ban_nhap')->assertHasNoFormErrors();
        $this->assertSame('ban_nhap', BaiViet::query()->sole()->trang_thai);
    }

    public function test_nang_cap_dang_ky_dia_chi_cua_bai_cu_gom_thung_rac(): void
    {
        $bai = $this->luu();
        $bai->delete();
        $migration = require database_path('migrations/2026_12_24_230000_tao_bang_duong_dan_bai_viet.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('duong_dan_bai_viet', ['bai_viet_id' => $bai->id, 'duong_dan' => 'bai-thu']);
        $this->assertSoftDeleted($bai);
    }

    public function test_loi_luu_seo_quay_lui_ca_bai_chuyen_muc_va_dia_chi(): void
    {
        $muc = ChuyenMuc::query()->create(['ten' => 'Tin', 'duong_dan' => 'tin']);
        SEO::saving(function (): void {
            throw new \RuntimeException('Loi luu SEO gia lap');
        });
        try {
            $this->luu(them: ['seo' => ['title' => 'Tiêu đề'], 'chuyenMuc' => [$muc->id]]);
            $this->fail('Phai bao loi');
        } catch (\RuntimeException $loi) {
            $this->assertSame('Loi luu SEO gia lap', $loi->getMessage());
        }
        $this->assertDatabaseCount('bai_viet', 0);
        $this->assertDatabaseCount('bai_viet_chuyen_muc', 0);
        $this->assertDatabaseCount('duong_dan_bai_viet', 0);
        $this->assertDatabaseCount('seo', 0);
    }

    public function test_nguoi_chi_xem_doc_duoc_seo_va_khong_co_nut_luu(): void
    {
        $bai = $this->luu(them: ['seo' => ['title' => 'SEO chỉ xem']]);
        foreach (['ViewAny:BaiViet', 'View:BaiViet'] as $quyen) {
            Permission::findOrCreate($quyen, 'web');
        }
        $nhanVien = User::query()->where('email', 'ketoan@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole());
        $nhanVien->givePermissionTo(['ViewAny:BaiViet', 'View:BaiViet']);
        $this->actingAs($nhanVien);
        $page = Livewire::test(ListBaiViet::class)
            ->assertTableActionVisible('view', $bai)
            ->mountTableAction('view', $bai)
            ->assertSet('mountedActions.0.name', 'view')
            ->assertSet('mountedActions.0.data.seo.title', 'SEO chỉ xem');
        $this->assertFalse($nhanVien->can('update', $bai));
    }

    public function test_xem_truoc_duoc_trang_tinh_nhap_va_tu_choi_thung_rac(): void
    {
        $bai = $this->luu(them: ['loai' => 'trang']);
        // Trang tinh chua dang thi khach khong thay, nguoi soan van xem truoc duoc.
        $this->get('/trang/'.$bai->duong_dan)->assertNotFound();
        $this->get(route('bai-viet.xem-truoc', $bai, false))->assertOk()->assertSee($bai->tieu_de)->assertHeader('X-Robots-Tag', 'noindex');
        Livewire::test(EditBaiViet::class, ['record' => $bai->id])->assertActionVisible('xemTruoc');
        $bai->delete();
        $this->get(route('bai-viet.xem-truoc', $bai, false))->assertNotFound();
    }

    public function test_dang_va_go_bai_cap_nhat_ngay_ban_ghi_tren_trang_sua(): void
    {
        $bai = $this->luu();
        $page = Livewire::test(EditBaiViet::class, ['record' => $bai->id])
            ->call('luuVoiTrangThai', 'da_dang')->assertHasNoFormErrors()->assertNotified('Đã đăng bài.');
        $this->assertSame('da_dang', $page->instance()->getRecord()->trang_thai);
        $page->call('luuVoiTrangThai', 'ban_nhap')->assertHasNoFormErrors()->assertNotified('Đã lưu bản nháp.');
        $this->assertSame('ban_nhap', $page->instance()->getRecord()->trang_thai);
    }
}
