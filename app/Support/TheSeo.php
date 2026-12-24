<?php

namespace App\Support;

use Illuminate\Support\Str;
use RalphJSmit\Laravel\SEO\Support\SEOData;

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

    /** Doan mo ta mot dong tu van ban hoac HTML; null khi khong con chu nao. */
    public static function moTa(string $noiDung): ?string
    {
        // Chen khoang trang truoc moi the de hai doan khong dinh lien nhau.
        $chu = Str::squish(html_entity_decode(strip_tags(str_replace('<', ' <', $noiDung)), ENT_QUOTES | ENT_HTML5));

        return $chu === '' ? null : Str::limit($chu, 160);
    }

    /** $chuan la dia chi chuan, lay tu diaChi(). */
    public static function trang(string $tieuDe, ?string $moTa, string $chuan, ?string $anh = null, string $loai = 'website'): SEOData
    {
        return new SEOData(
            title: $tieuDe.' - '.config('app.name'),
            description: $moTa,
            image: $anh ?: null,
            url: $chuan,
            type: $loai,
            site_name: (string) config('app.name'),
            canonical_url: $chuan,
        );
    }
}
