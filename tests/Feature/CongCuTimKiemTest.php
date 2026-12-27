<?php

namespace Tests\Feature;

use App\Models\Anh;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * ND-05: thay cho "cong cu thu cua may tim kiem" khi chua co ten mien. Duyet moi dia chi trong sitemap.xml
 * va kiem the mo ta, the chia se, du lieu co cau truc. Khong thay duoc Rich Results Test va Search Console.
 */
class CongCuTimKiemTest extends TestCase
{
    use RefreshDatabase;

    private const GOC = 'https://vi-du.test';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => self::GOC, 'app.name' => 'Cherry']);
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);

        Storage::fake('public');
        $anh = Anh::query()->create(['van_ban_thay_the' => 'Ảnh']);
        $anh->addMedia(UploadedFile::fake()->image('a.png', 1200, 630))->toMediaCollection('tep');
        DB::table('san_pham')->update(['anh_dai_dien_id' => $anh->id]);
        $bai = new BaiViet(['tieu_de' => 'Khai trương', 'duong_dan' => 'khai-truong', 'noi_dung' => '<p>Đoạn một.</p>', 'anh_dai_dien_id' => $anh->id, 'trang_thai' => 'da_dang', 'dang_luc' => now()->subHour()]);
        $bai->nguoi_viet_id = User::factory()->create()->id;
        $bai->save();
    }

    public function test_moi_dia_chi_trong_so_do_mo_duoc_va_khai_dung(): void
    {
        $xml = new DOMDocument;
        $this->assertTrue($xml->loadXML($this->get('/sitemap.xml')->assertOk()->getContent()));
        $this->assertSame('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->documentElement?->namespaceURI);
        $diaChi = array_map(fn ($n) => $n->textContent, iterator_to_array($xml->getElementsByTagName('loc'), false));
        $this->assertGreaterThan(5, count($diaChi));
        $this->assertSame($diaChi, array_values(array_unique($diaChi)));
        $this->assertStringContainsString("User-agent: *\nDisallow:\n", (string) $this->get('/robots.txt')->getContent());

        foreach ($diaChi as $loc) {
            $this->assertStringStartsWith(self::GOC.'/', $loc);
            $trang = $this->get(substr($loc, strlen(self::GOC)))->assertOk()->assertHeaderMissing('X-Robots-Tag');
            $xp = $this->phanTich((string) $trang->getContent());

            $this->assertSame([$loc], $this->thuocTinh($xp, '//link[@rel="canonical"]/@href'), $loc);
            $this->assertCount(1, $this->thuocTinh($xp, '//title'), $loc);
            $this->assertNotSame([''], $this->thuocTinh($xp, '//meta[@name="description"]/@content'), $loc);
            $this->assertNotContains('noindex', $this->thuocTinh($xp, '//meta[@name="robots"]/@content'), $loc);
            foreach (['og:title', 'og:url', 'og:type', 'og:site_name', 'og:description'] as $the) {
                $giaTri = $this->thuocTinh($xp, "//meta[@property=\"{$the}\"]/@content");
                $this->assertCount(1, $giaTri, "{$loc} {$the}");
                $this->assertNotSame('', $giaTri[0], "{$loc} {$the}");
            }
            $this->assertSame([$loc], $this->thuocTinh($xp, '//meta[@property="og:url"]/@content'), $loc);
        }
    }

    public function test_du_lieu_co_cau_truc_du_truong_bat_buoc(): void
    {
        $web = $this->duLieu('/')['WebSite'];
        $this->assertSame('Cherry', $web['name']);
        $this->assertSame(self::GOC.'/', $web['url']);

        $sp = $this->duLieu('/san-pham/iphone-17-256gb')['Product'];
        $this->assertNotEmpty($sp['name']);
        $this->tuyetDoi([...$sp['image'], $sp['url']]);
        $this->assertNotEmpty($sp['offers']);
        foreach ($sp['offers'] as $gia) {
            $this->assertGreaterThan(0, $gia['price']);
            $this->assertSame('VND', $gia['priceCurrency']);
            $this->assertStringStartsWith('https://schema.org/', $gia['availability']);
            $this->tuyetDoi([$gia['url']]);
        }

        $bai = $this->duLieu('/tin-tuc/khai-truong');
        $this->assertNotEmpty($bai['Article']['headline']);
        $this->assertNotEmpty($bai['Article']['author']['name']);
        $this->assertNotFalse(strtotime($bai['Article']['datePublished']));
        $this->tuyetDoi([$bai['Article']['image'], $bai['Article']['url']]);
        $muc = $bai['BreadcrumbList']['itemListElement'];
        $this->assertSame([1, 2, 3], array_column($muc, 'position'));
        foreach ($muc as $m) {
            $this->assertNotEmpty($m['name']);
            $this->tuyetDoi([$m['item']['@id']]);
        }
    }

    /** @return array<string, array<string, mixed>> theo @type */
    private function duLieu(string $duongDan): array
    {
        $xp = $this->phanTich((string) $this->get($duongDan)->assertOk()->getContent());
        $ketQua = [];
        foreach ($this->thuocTinh($xp, '//script[@type="application/ld+json"]') as $khoi) {
            $du = json_decode($khoi, true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('https://schema.org', $du['@context']);
            $ketQua[$du['@type']] = $du;
        }

        return $ketQua;
    }

    /** @param list<string> $diaChi */
    private function tuyetDoi(array $diaChi): void
    {
        foreach ($diaChi as $d) {
            $this->assertStringStartsWith(self::GOC.'/', $d);
        }
    }

    private function phanTich(string $html): DOMXPath
    {
        $doc = new DOMDocument;
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html);

        return new DOMXPath($doc);
    }

    /** @return list<string> */
    private function thuocTinh(DOMXPath $xp, string $duongDan): array
    {
        $nut = $xp->query($duongDan);
        $this->assertNotFalse($nut);

        return array_values(array_map(fn ($n) => trim((string) $n->textContent), iterator_to_array($nut, false)));
    }
}
