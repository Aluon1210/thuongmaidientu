<?php

namespace App\Modules\NoiDung\Http\Controllers;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Http\Controllers\Controller;
use App\Modules\NoiDung\Support\TheSeo;
use App\Modules\NoiDung\Support\TinTuc;
use App\Modules\NoiDung\Support\TrangTinh;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;
use Symfony\Component\HttpFoundation\Response as PhanHoi;

/**
 * So do trang va robots.txt (the ND-05). Khong luu dem, de bai hen gio tu vao so do dung gio.
 * So truy van khong tang theo so san pham, so bai.
 */
class MayTimKiemController extends Controller
{
    /** shortcut: mot tep chua toi da 50.000 dia chi; gan toi muc do thi tach bang SitemapIndex. */
    public function soDo(Request $request): PhanHoi
    {
        $sanPham = DanhMucWeb::sanPhamDangBan()
            ->whereExists(fn ($q) => $q->from('bien_the')->whereColumn('bien_the.san_pham_id', 'san_pham.id')->where('bien_the.dang_hoat_dong', true))
            ->orderBy('id')
            ->get(['duong_dan', 'nhom_hang_id', 'updated_at']);
        $nhomTheoId = DanhMucWeb::nhomCuaId();
        // Nhom cap 1 co san pham dang hien: dung dia chi /cua-hang?nhom=... cua trang cua hang.
        $nhom = $sanPham->map(fn (\stdClass $sp) => $nhomTheoId[$sp->nhom_hang_id][0] ?? '')->filter()->unique();

        $soDo = Sitemap::create()
            ->add(Url::create(TheSeo::diaChi('home')))
            ->add(Url::create(TheSeo::diaChi('cua-hang')))
            ->add(Url::create(TheSeo::diaChi('tin-tuc')));
        foreach ($nhom as $duongDan) {
            $soDo->add(Url::create(TheSeo::diaChi('cua-hang', ['nhom' => $duongDan])));
        }
        foreach ($sanPham as $sp) {
            $trang = Url::create(TheSeo::diaChi('san-pham', $sp->duong_dan));
            $soDo->add($sp->updated_at === null ? $trang : $trang->setLastModificationDate(now()->parse($sp->updated_at)));
        }
        foreach (TinTuc::chuyenMucCoBai() as $duongDan) {
            $soDo->add(Url::create(TheSeo::diaChi('tin-tuc.chuyen-muc', $duongDan)));
        }
        foreach (TinTuc::choSoDo() as $bai) {
            $trang = Url::create(TheSeo::diaChi('tin-tuc.bai', $bai->duong_dan));
            $soDo->add($bai->updated_at === null ? $trang : $trang->setLastModificationDate($bai->updated_at));
        }

        foreach (TrangTinh::choSoDo() as $bai) {
            $trang = Url::create(TheSeo::diaChi('trang', $bai->duong_dan));
            $soDo->add($bai->updated_at === null ? $trang : $trang->setLastModificationDate($bai->updated_at));
        }

        return $soDo->toResponse($request);
    }

    /** Khong Disallow trang nao: bi chan thi may tim kiem khong doc duoc header noindex. */
    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".TheSeo::diaChi('so-do-trang')."\n")
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
