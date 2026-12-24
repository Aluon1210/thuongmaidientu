<?php

namespace App\Http\Controllers;

use App\Support\TinTuc;
use Illuminate\Contracts\View\View;

/**
 * Tin tuc cho khach (the ND-03). Khong bat loi khong tim thay (Laravel tra 404), khong luu dem.
 */
class TinTucController extends Controller
{
    public function danhSach(): View
    {
        return view('tin-tuc.danh-sach', ['bai' => TinTuc::danhSach(), 'muc' => null]);
    }

    public function chuyenMuc(string $duongDan): View
    {
        ['chuyen_muc' => $muc, 'bai' => $bai] = TinTuc::theoChuyenMuc($duongDan);

        return view('tin-tuc.danh-sach', ['bai' => $bai, 'muc' => $muc]);
    }

    public function bai(string $duongDan): View
    {
        return view('tin-tuc.bai', ['bai' => TinTuc::chiTiet($duongDan)->load('chuyenMuc')]);
    }
}
