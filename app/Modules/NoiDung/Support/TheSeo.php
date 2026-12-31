<?php

namespace App\Modules\NoiDung\Support;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\NoiDung\Models\BaiViet;
use Illuminate\Support\Str;
use RalphJSmit\Laravel\SEO\Support\SEOData;
use Spatie\SchemaOrg\ItemAvailability;
use Spatie\SchemaOrg\Schema;

/**
 * Du lieu the mo ta cua trang khach (the ND-05). Dung SEOData roi truyen vao seo() trong layouts::cua-hang.
 * Khong gan trait HasSEO vao model: no ghi them mot dong vao bang seo moi lan tao ban ghi.
 */
final class TheSeo
{
    public static function baiViet(BaiViet $bai): SEOData
    {
        $seo = self::trang(
            $bai->seo?->title ?: $bai->tieu_de,
            $bai->seo?->description ?: self::moTa((string) $bai->noiDungHien()) ?: $bai->tieu_de,
            self::diaChi($bai->tenDuongDan(), $bai->duong_dan),
            $bai->anhDaiDien?->getFirstMediaUrl('tep'),
            $bai->loai === 'trang' ? 'website' : 'article',
        );
        $seo->published_time = $bai->dang_luc;
        $seo->modified_time = $bai->updated_at;

        return $seo;
    }

    public static function cauTrucBaiViet(BaiViet $bai): string
    {
        $url = self::diaChi('tin-tuc.bai', $bai->duong_dan);
        $article = Schema::article()->headline($bai->tieu_de)->url($url)->mainEntityOfPage($url);
        if ($bai->nguoiViet) {
            $article->author(Schema::person()->name($bai->nguoiViet->name));
        }
        if ($bai->dang_luc) {
            $article->datePublished($bai->dang_luc);
        }
        if ($bai->updated_at) {
            $article->dateModified($bai->updated_at);
        }
        if ($anh = $bai->anhDaiDien?->getFirstMediaUrl('tep')) {
            $article->image(self::anhTuyetDoi($anh));
        }
        $breadcrumb = Schema::breadcrumbList()->itemListElement([
            Schema::listItem()->position(1)->name('Trang chủ')->item(Schema::webPage()->setProperty('@id', self::diaChi('home'))),
            Schema::listItem()->position(2)->name('Tin tức')->item(Schema::webPage()->setProperty('@id', self::diaChi('tin-tuc'))),
            Schema::listItem()->position(3)->name($bai->tieu_de)->item(Schema::webPage()->setProperty('@id', $url)),
        ]);

        return $article->toScript().$breadcrumb->toScript();
    }

    /**
     * Dia chi tuyet doi theo APP_URL, khong theo may chu cua yeu cau.
     *
     * @param  array<string, mixed>|string  $thamSo
     */
    public static function diaChi(string $ten, array|string $thamSo = []): string
    {
        return rtrim((string) config('app.url'), '/').route($ten, $thamSo, false);
    }

    /** Dia chi anh tuong doi thi ghep voi APP_URL; de nguyen thi thu vien ghep theo may chu cua yeu cau va ep https. */
    private static function anhTuyetDoi(string $url): string
    {
        return str_starts_with($url, '/') ? rtrim((string) config('app.url'), '/').$url : $url;
    }

    /** Doan mo ta mot dong tu van ban hoac HTML; null khi khong con chu nao. */
    public static function moTa(string $noiDung): ?string
    {
        $chu = self::chu($noiDung);

        return $chu === '' ? null : Str::limit($chu, 160);
    }

    /** Chu tran mot dong tu van ban hoac HTML. */
    public static function chu(string $noiDung): string
    {
        // Chen khoang trang truoc moi the de hai doan khong dinh lien nhau.
        return Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $noiDung)), ENT_QUOTES | ENT_HTML5));
    }

    /**
     * Product JSON-LD: moi phien ban mot Offer, gia va con hang lay tu chinh du lieu trang dang hien.
     * toScript() ma hoa < va >, nen ten hay mo ta chua the dong script khong lam vo trang.
     * Khong ghi thuong hieu, ma, chinh sach vi he thong khong luu.
     *
     * @param  array<string, mixed>  $sp  mot phan tu cua DanhMucWeb::sanPham()
     * @param  array<string, mixed>  $chiTiet  DanhMucWeb::chiTiet()
     */
    public static function sanPham(array $sp, array $chiTiet, string $diaChi, bool $nhanDon): string
    {
        $conHang = $nhanDon ? ItemAvailability::InStock : ItemAvailability::InStoreOnly;
        $sanPham = Schema::product()
            ->name($sp['ten'])
            ->url($diaChi)
            ->offers(array_map(fn (array $b) => Schema::offer()
                ->name($b['ten'])
                ->url($diaChi.'?bt='.$b['id'])
                ->price($b['gia'])
                ->priceCurrency(NuocWeb::tienTe())
                ->setProperty('availability', $b['kho'] === [] ? ItemAvailability::OutOfStock : $conHang), $chiTiet['bienThe']));

        if ($chiTiet['anh'] !== []) {
            $sanPham->image(array_map(self::anhTuyetDoi(...), array_column($chiTiet['anh'], 'url')));
        }
        $moTa = self::chu($chiTiet['moTa']);
        if ($moTa !== '') {
            $sanPham->description($moTa);
        }
        if ($sp['dg'] > 0) {
            $sanPham->aggregateRating(Schema::aggregateRating()->ratingValue($sp['sao'])->reviewCount($sp['dg']));
        }

        return $sanPham->toScript();
    }

    /** Ten trang web de may tim kiem hien dung ten (the ND-05). */
    public static function trangWeb(): string
    {
        return Schema::webSite()->name((string) config('app.name'))->url(self::diaChi('home'))->toScript();
    }

    /** $chuan la dia chi chuan, lay tu diaChi(). */
    public static function trang(string $tieuDe, ?string $moTa, string $chuan, ?string $anh = null, string $loai = 'website'): SEOData
    {
        return new SEOData(
            title: $tieuDe.' - '.config('app.name'),
            description: $moTa,
            image: $anh ? self::anhTuyetDoi($anh) : null,
            url: $chuan,
            type: $loai,
            site_name: (string) config('app.name'),
            canonical_url: $chuan,
        );
    }
}
