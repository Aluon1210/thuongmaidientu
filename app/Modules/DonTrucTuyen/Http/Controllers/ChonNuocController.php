<?php

namespace App\Modules\DonTrucTuyen\Http\Controllers;

use App\Modules\DonTrucTuyen\Support\NuocWeb;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Bo chon nuoc o dau trang ban hang: ghi cookie quoc_gia roi ve lai trang dang xem. Ma la thi ve Viet Nam. */
final class ChonNuocController
{
    /** Giu lua chon mot nam tren cung trinh duyet. */
    private const PHUT_GIU = 60 * 24 * 365;

    public function __invoke(Request $request): RedirectResponse
    {
        $ma = (string) $request->input('ma');
        $ma = isset(NuocWeb::danhSach()[$ma]) ? $ma : NuocWeb::GOC;

        return redirect()->back(fallback: route('home'))->withCookie(cookie(NuocWeb::COOKIE, $ma, self::PHUT_GIU));
    }
}
