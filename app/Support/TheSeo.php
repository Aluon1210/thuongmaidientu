<?php

namespace App\Support;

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
                ->priceCurrency('VND')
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
