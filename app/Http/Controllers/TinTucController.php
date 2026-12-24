<?php

namespace App\Http\Controllers;

use App\Models\BaiViet;
use App\Support\TheSeo;
use App\Support\TinTuc;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use RalphJSmit\Laravel\SEO\Support\SEOData;

/**
 * Tin tuc cho khach (the ND-03). Khong bat loi khong tim thay (Laravel tra 404), khong luu dem.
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

    public function bai(string $duongDan): View
    {
        $bai = TinTuc::chiTiet($duongDan)->load('chuyenMuc');
        $seo = TheSeo::trang(
            $bai->tieu_de,
            TheSeo::moTa((string) $bai->noiDungHien()),
            TheSeo::diaChi('tin-tuc.bai', $duongDan),
            $bai->anhDaiDien?->getFirstMediaUrl('tep'),
            'article',
        );
        $seo->published_time = $bai->dang_luc;
        $seo->modified_time = $bai->updated_at;

        return view('tin-tuc.bai', ['bai' => $bai, 'seo' => $seo]);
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
