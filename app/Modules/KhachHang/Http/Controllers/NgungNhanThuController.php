<?php

namespace App\Modules\KhachHang\Http\Controllers;

use App\Modules\KhachHang\Models\KhachHang;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Lien ket "Ngung nhan thu" cuoi thu tri an, co chu ky nen khong can dang nhap.
 * Mo lien ket chi hien nut xac nhan: may quet thu mo truoc lien ket thi khong lam khach mat thu.
 */
class NgungNhanThuController
{
    public function hoi(KhachHang $khach): View
    {
        return view('thu.ngung-nhan', ['daNgung' => $khach->ngung_nhan_thu_at !== null]);
    }

    public function ngung(Request $request, KhachHang $khach): View
    {
        if ($khach->ngung_nhan_thu_at === null) {
            // Ghi thang, khong qua luat phan quyen cua nhan vien; khong ghi nhat ky sua ho so.
            KhachHang::query()->whereKey($khach->id)->update(['ngung_nhan_thu_at' => now()]);
        }

        return view('thu.ngung-nhan', ['daNgung' => true]);
    }
}
