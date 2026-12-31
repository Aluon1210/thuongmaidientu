<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\DichTuDong;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NgonNguTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['ngon-ngu.bat' => true, 'ngon-ngu.dia_chi' => 'http://127.0.0.1:5005']);
        Cache::flush();
        $this->giaLap();
        // Mac dinh co bang cho en, fr, zh-Hant de khong phu thuoc thu muc lang/ dung chung.
        $this->thuMucBang(['en.json' => '{}', 'fr.json' => '{}', 'zh-Hant.json' => '{}']);
    }

    /** Thay toan bo gia lap: Laravel dung gia lap khop dau tien nen khong the chong them. */
    private function giaLap(array $rieng = []): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake($rieng + [
            '*/languages' => Http::response([
                ['code' => 'vi', 'targets' => ['en', 'fr', 'zt']],
                ['code' => 'en', 'targets' => ['vi', 'fr']],
            ]),
            '*/translate' => Http::response(['translatedText' => ['Add to cart']]),
        ]);
    }

    private function duLieu(array $them = []): array
    {
        return array_replace([
            'ngon_ngu_nguon' => 'vi', 'ngon_ngu' => 'en',
            'doan' => [['ma' => 'd0', 'noi_dung' => 'Thêm vào giỏ hàng']],
        ], $them);
    }

    public function test_chi_cong_bo_ngon_ngu_co_bang_dich_va_anh_xa_phon_the(): void
    {
        // ja co bang nhung dich vu khong co mo hinh; de co mo hinh nhung chua co bang.
        $this->thuMucBang(['en.json' => '{}', 'fr.json' => '{}', 'zh-Hant.json' => '{}', 'ja.json' => '{}', 'xx.json' => '{}']);
        $this->giaLap(['*/languages' => Http::response([['code' => 'vi', 'targets' => ['en', 'fr', 'zt', 'de']]])]);
        $phanHoi = $this->getJson('/ngon-ngu')->assertOk()->assertJsonPath('san_sang', true);
        $this->assertSame(
            ['vi' => false, 'en' => true, 'fr' => true, 'ja' => false, 'zh-Hant' => true],
            collect($phanHoi->json('ngon_ngu'))->pluck('dich_may', 'ma')->all(),
        );
    }

    public function test_may_dich_tat_ngon_ngu_co_bang_van_chon_duoc_va_tra_bang(): void
    {
        $this->thuMucBang(['en.json' => '{"Giỏ hàng": "Cart"}']);
        $this->giaLap(['*' => Http::failedConnection()]);
        $this->getJson('/ngon-ngu')->assertOk()->assertJsonPath('san_sang', true)
            ->assertJsonPath('ngon_ngu.1', ['ma' => 'en', 'ten' => 'English', 'nhan' => 'EN', 'dich_may' => false]);
        $this->getJson('/ngon-ngu/bang/en')->assertOk()->assertJsonPath('bang', ['Giỏ hàng' => 'Cart']);
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(503);
    }

    public function test_tieng_lao_chi_dung_bang_dich_tay_khong_goi_may_dich(): void
    {
        // Ke ca khi bo dich bao co duong dich sang lo, tieng Lao van khong dich may (OpenSpec da-quoc-gia, the 6).
        $this->thuMucBang(['en.json' => '{}', 'lo.json' => '{"Giỏ hàng": "ກະຕ່າສິນຄ້າ"}']);
        $this->giaLap(['*/languages' => Http::response([['code' => 'vi', 'targets' => ['en', 'lo']]])]);
        $this->assertSame(['vi' => false, 'en' => true, 'lo' => false], collect($this->getJson('/ngon-ngu')->assertOk()->json('ngon_ngu'))->pluck('dich_may', 'ma')->all());
        $this->getJson('/ngon-ngu/bang/lo')->assertOk()->assertJsonPath('bang', ['Giỏ hàng' => 'ກະຕ່າສິນຄ້າ']);

        // Chu khong co trong bang giu nguyen tieng Viet, khong gui yeu cau dich nao.
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['ngon_ngu' => 'lo']))->assertOk()
            ->assertJsonPath('ban_dich.0.noi_dung', 'Thêm vào giỏ hàng');
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/translate'));
    }

    public function test_chua_co_bang_nao_chi_con_tieng_viet(): void
    {
        $this->thuMucBang([]);
        $this->getJson('/ngon-ngu')->assertOk()->assertJsonPath('san_sang', false)->assertJsonCount(1, 'ngon_ngu');
    }

    public function test_tat_tinh_nang_khong_goi_mang(): void
    {
        config(['ngon-ngu.bat' => false]);
        $this->getJson('/ngon-ngu')->assertOk()->assertJsonPath('san_sang', false)->assertJsonCount(1, 'ngon_ngu');
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(503);
        Http::assertNothingSent();
    }

    public function test_dich_thanh_cong_cho_khach_va_khong_luu_phan_hoi_o_trinh_duyet(): void
    {
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertOk()
            ->assertJsonPath('ban_dich.0.noi_dung', 'Add to cart')
            ->assertHeader('Cache-Control', 'no-store, private');
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/translate')
            && $request['format'] === 'text' && $request['source'] === 'vi');
    }

    public function test_ve_ngon_ngu_nguon_khong_goi_dich_ke_ca_khi_tat(): void
    {
        config(['ngon-ngu.bat' => false]);
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['ngon_ngu' => 'vi']))->assertOk()
            ->assertJsonPath('ban_dich.0.noi_dung', 'Thêm vào giỏ hàng');
        Http::assertNothingSent();
    }

    public function test_tu_choi_ma_ngon_ngu_la_va_ma_doan_trung(): void
    {
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['ngon_ngu' => '../../en']))->assertUnprocessable();
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['doan' => [
            ['ma' => 'd0', 'noi_dung' => 'Một'], ['ma' => 'd0', 'noi_dung' => 'Hai'],
        ]]))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_tu_choi_du_lieu_sai_kieu_rong_va_qua_dai(): void
    {
        foreach ([null, 'chu', [], [['ma' => 'a', 'noi_dung' => ['sai']]], [['ma' => 'a', 'noi_dung' => str_repeat('a', 1001)]]] as $doan) {
            $this->postJson('/ngon-ngu/dich', $this->duLieu(['doan' => $doan]))->assertUnprocessable();
        }
        $doan = array_map(fn ($i): array => ['ma' => 'd'.$i, 'noi_dung' => str_repeat('a', 900)], range(1, 5));
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['doan' => $doan]))->assertUnprocessable();
        Http::assertNothingSent();
    }

    public function test_gioi_han_than_yeu_cau(): void
    {
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['khong_dung' => str_repeat('a', 70000)]))->assertStatus(413);
        Http::assertNothingSent();
    }

    public function test_tu_choi_ngon_ngu_chua_co_duong_dich(): void
    {
        $this->postJson('/ngon-ngu/dich', $this->duLieu(['ngon_ngu' => 'ja']))->assertUnprocessable();
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/translate'));
    }

    public function test_loai_trung_va_dung_lai_bo_nho_dem(): void
    {
        $doan = [['ma' => 'a', 'noi_dung' => 'Thêm vào giỏ hàng'], ['ma' => 'b', 'noi_dung' => 'Thêm vào giỏ hàng']];
        $dich = app(DichTuDong::class);
        $ketQua = $dich->dich($doan, 'vi', 'en', 'phien-1');
        $this->assertSame(['a', 'b'], array_column($ketQua, 'ma'));
        $this->assertSame(['Add to cart', 'Add to cart'], array_column($ketQua, 'noi_dung'));
        $dich->dich($doan, 'vi', 'en', 'phien-1');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/translate') && count($request['q']) === 1);
    }

    public function test_cach_ly_noi_dung_theo_ngu_canh(): void
    {
        $dich = app(DichTuDong::class);
        foreach (['phien-1-nguoi-1-donvi-1', 'phien-2-nguoi-1-donvi-1', 'phien-1-nguoi-2-donvi-1', 'phien-1-nguoi-1-donvi-2'] as $nguCanh) {
            $dich->dich($this->duLieu()['doan'], 'vi', 'en', $nguCanh);
        }
        Http::assertSentCount(5);
    }

    public function test_khong_vuot_so_cho_dich_dong_thoi(): void
    {
        $cho0 = Cache::lock('dich:cho:0', 30);
        $cho1 = Cache::lock('dich:cho:1', 30);
        $cho0->get();
        $cho1->get();
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(429)->assertHeader('Retry-After', '5');
        Http::assertNotSent(fn ($request): bool => str_ends_with($request->url(), '/translate'));
        $cho0->release();
        $cho1->release();
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertOk();
    }

    public function test_tra_loi_khi_phan_hoi_dich_thieu_hoac_sai(): void
    {
        $this->giaLap(['*/translate' => Http::response(['translatedText' => []])]);
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(502);
        $this->assertTrue(Cache::lock('dich:cho:0', 30)->get());
    }

    public function test_mat_ket_noi_khong_tiet_lo_dia_chi_noi_bo(): void
    {
        $this->giaLap(['*' => Http::failedConnection()]);
        $this->getJson('/ngon-ngu')->assertOk()->assertDontSee('127.0.0.1:5005')->assertJsonPath('ngon_ngu.1.dich_may', false);
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(503)->assertDontSee('127.0.0.1:5005');
    }

    public function test_khong_goi_dich_vu_cong_cong_hoac_theo_chuyen_huong(): void
    {
        config(['ngon-ngu.dia_chi' => 'https://libretranslate.com']);
        $this->getJson('/ngon-ngu')->assertJsonPath('ngon_ngu.1.dich_may', false);
        Http::assertNothingSent();
        config(['ngon-ngu.dia_chi' => 'http://127.0.0.1:5005']);
        $this->giaLap(['*/languages' => Http::response('', 302, ['Location' => 'https://libretranslate.com'])]);
        $this->getJson('/ngon-ngu')->assertJsonPath('ngon_ngu.1.dich_may', false);
        Http::assertSentCount(1);
    }

    public function test_gioi_han_tan_suat(): void
    {
        config(['ngon-ngu.yeu_cau_ip' => 1]);
        $this->getJson('/ngon-ngu')->assertOk();
        $this->getJson('/ngon-ngu')->assertStatus(429);
    }

    public function test_yeu_cau_dich_phai_co_ma_chong_gia_mao(): void
    {
        $this->app->instance('env', 'local');
        $this->postJson('/ngon-ngu/dich', $this->duLieu())->assertStatus(419);
        Http::assertNothingSent();
    }

    public function test_cot_filament_ten_nguoi_lien_he_va_ma_giu_nguyen(): void
    {
        foreach (['name', 'nguoiTao.name', 'donVi.name', 'so_dien_thoai_nhan', 'email', 'dia_chi_giao', 'ma_nhan_vien', 'so_seri', 'code'] as $cot) {
            $this->assertSame('no', TextColumn::make($cot)->getExtraAttributes()['translate'] ?? null, $cot);
        }
        $this->assertSame('no', TextEntry::make('ho_ten')->getExtraAttributes()['translate'] ?? null);
        foreach (['ten', 'sanPham.ten', 'trang_thai', 'ghi_chu', 'so_luong', 'tong_tien'] as $cot) {
            $this->assertArrayNotHasKey('translate', TextColumn::make($cot)->getExtraAttributes(), $cot);
        }
    }

    public function test_ten_nguoi_gui_duoc_danh_dau_giu_nguyen(): void
    {
        $this->actingAs(new User(['name' => 'Nguyễn Văn An']));
        $this->assertStringContainsString('<b translate="no">Nguyễn Văn An</b>', view('partials.nguoi-gui')->render());
    }

    private function thuMucBang(array $tep): string
    {
        $thuMuc = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bang-dich-'.uniqid();
        mkdir($thuMuc);
        foreach ($tep as $ten => $noiDung) {
            file_put_contents($thuMuc.DIRECTORY_SEPARATOR.$ten, $noiDung);
        }
        config(['ngon-ngu.thu_muc_bang' => $thuMuc]);
        $this->beforeApplicationDestroyed(function () use ($thuMuc): void {
            array_map('unlink', glob($thuMuc.DIRECTORY_SEPARATOR.'*'));
            rmdir($thuMuc);
        });

        return $thuMuc;
    }

    public function test_tra_bang_dich_duoc_luu_dem_chung_va_hoi_lai_bang_etag(): void
    {
        $noiDung = json_encode(['Giỏ hàng' => 'Cart', 'Thêm vào giỏ' => 'Add to cart'], JSON_UNESCAPED_UNICODE);
        $this->thuMucBang(['en.json' => $noiDung, 'zh-Hant.json' => '{}']);

        $phanHoi = $this->getJson('/ngon-ngu/bang/en')->assertOk()
            ->assertExactJson(['ngon_ngu' => 'en', 'bang' => ['Giỏ hàng' => 'Cart', 'Thêm vào giỏ' => 'Add to cart']]);
        $etag = $phanHoi->headers->get('ETag');
        $this->assertSame('"'.hash('sha256', $noiDung).'"', $etag);
        $this->assertStringContainsString('public', (string) $phanHoi->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=300', (string) $phanHoi->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-store', (string) $phanHoi->headers->get('Cache-Control'));

        $this->getJson('/ngon-ngu/bang/en', ['If-None-Match' => $etag])->assertStatus(304)->assertContent('');
        // Bang rong van la doi tuong JSON, khong thanh mang.
        $this->getJson('/ngon-ngu/bang/zh-Hant')->assertOk()->assertContent('{"ngon_ngu":"zh-Hant","bang":{}}');
        Http::assertNothingSent();
    }

    public function test_bang_dich_tra_404_cho_ma_la_tieng_viet_hoac_chua_co_tep(): void
    {
        $this->thuMucBang(['vi.json' => '{"a":"b"}', 'xx.json' => '{"a":"b"}']);
        foreach (['fr', 'vi', 'xx', '..', 'en%2F..%2Fvi'] as $ma) {
            $this->get('/ngon-ngu/bang/'.$ma)->assertNotFound();
        }
    }

    public function test_tep_bang_dich_sai_dinh_dang_bao_loi(): void
    {
        $this->withoutExceptionHandling();
        foreach (['["Cart"]', '{"Giỏ hàng": ""}', '{"Giỏ hàng": {"x": "y"}}', '{khong hop le'] as $noiDung) {
            $this->thuMucBang(['en.json' => $noiDung]);
            try {
                $this->get('/ngon-ngu/bang/en');
                $this->fail('Phai bao loi voi: '.$noiDung);
            } catch (\RuntimeException|\JsonException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_bang_dich_that_doc_duoc_cho_moi_ngon_ngu_cau_hinh(): void
    {
        config(['ngon-ngu.thu_muc_bang' => lang_path('giao-dien')]);
        $dich = app(DichTuDong::class);
        foreach (array_keys(config('ngon-ngu.ngon_ngu')) as $ma) {
            if ($ma === 'vi') {
                continue;
            }
            $bang = $dich->bang($ma);
            $this->assertNotNull($bang, "Thieu bang {$ma}");
            // Ngon ngu chi dich tay (tieng Lao) chi gom chu trang ban hang.
            $this->assertGreaterThan(config("ngon-ngu.ngon_ngu.{$ma}.dich_may", true) ? 800 : 150, count($bang['bang']), "Bang {$ma} qua it muc");
            $this->assertSame('Cart', $dich->bang('en')['bang']['Giỏ hàng']);
        }
        $this->getJson('/ngon-ngu')->assertOk()->assertJsonCount(16, 'ngon_ngu');
    }
}
