<?php

namespace App\Modules\NoiDung\Http\Controllers;

use App\Modules\Nen\Http\Controllers\Controller;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Support\TheSeo;
use App\Modules\NoiDung\Support\TinTuc;
use App\Modules\NoiDung\Support\TrangTinh;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use RalphJSmit\Laravel\SEO\Support\SEOData;

/**
 * Tin tuc (the ND-03) va trang tinh (the ND-04) cho khach. Khong bat loi khong tim thay (Laravel tra 404), khong luu dem.
 */
class TinTucController extends Controller
{
    public function danhSach(): View
    {
        $bai = TinTuc::danhSach();

        return view('tin-tuc.danh-sach', ['bai' => $bai, 'muc' => null, 'seo' => $this->seoDanhSach(
            $bai, 'Tin tức', 'Tin mới từ '.config('app.name').'.', 'tin-tuc', [],
        )]);
    }

    public function chuyenMuc(string $duongDan): View
    {
        ['chuyen_muc' => $muc, 'bai' => $bai] = TinTuc::theoChuyenMuc($duongDan);

        return view('tin-tuc.danh-sach', ['bai' => $bai, 'muc' => $muc, 'seo' => $this->seoDanhSach(
            $bai, $muc->ten, 'Tin '.$muc->ten.' từ '.config('app.name').'.', 'tin-tuc.chuyen-muc', ['duongDan' => $duongDan],
        )]);
    }

    public function bai(string $duongDan): View|RedirectResponse
    {
        try {
            $bai = TinTuc::chiTiet($duongDan);
        } catch (ModelNotFoundException) {
            $bai = TinTuc::tuDiaChiCu($duongDan);

            return redirect()->away(TheSeo::diaChi('tin-tuc.bai', $bai->duong_dan), 301)->header('Cache-Control', 'no-store');
        }
        $bai->load(['chuyenMuc', 'seo', 'nguoiViet']);

        return view('tin-tuc.bai', ['bai' => $bai, 'seo' => TheSeo::baiViet($bai), 'duLieuCoCauTruc' => TheSeo::cauTrucBaiViet($bai)]);
    }

    /** Trang tinh (the ND-04). */
    public function trang(string $duongDan): View|RedirectResponse
    {
        try {
            $bai = TrangTinh::chiTiet($duongDan);
        } catch (ModelNotFoundException) {
            $bai = TrangTinh::tuDiaChiCu($duongDan);

            return redirect()->away(TheSeo::diaChi('trang', $bai->duong_dan), 301)->header('Cache-Control', 'no-store');
        }
        $bai->load(['seo', 'anhDaiDien.media']);

        return view('tin-tuc.bai', ['bai' => $bai, 'seo' => TheSeo::baiViet($bai)]);
    }

    public function xemTruoc(BaiViet $baiViet): Response
    {
        Gate::authorize('update', $baiViet);
        abort_unless($baiViet->loai === 'bai_viet' && ! $baiViet->trashed(), 404);
        $baiViet->load(['chuyenMuc', 'seo', 'nguoiViet', 'anhDaiDien.media']);

        return response()->view('tin-tuc.bai', ['bai' => $baiViet, 'seo' => TheSeo::baiViet($baiViet), 'xemTruoc' => true])
            ->header('X-Robots-Tag', 'noindex')->header('Cache-Control', 'private, no-store');
    }

    /**
     * Trang 2 tro di co dia chi chuan rieng.
     *
     * @param  LengthAwarePaginator<int, BaiViet>  $bai
     * @param  array<string, string>  $thamSo
     */
    private function seoDanhSach(LengthAwarePaginator $bai, string $tieuDe, string $moTa, string $duongDan, array $thamSo): SEOData
    {
        if ($bai->currentPage() > 1) {
            $thamSo['page'] = $bai->currentPage();
        }

        return TheSeo::trang($tieuDe, $moTa, TheSeo::diaChi($duongDan, $thamSo));
    }
}
