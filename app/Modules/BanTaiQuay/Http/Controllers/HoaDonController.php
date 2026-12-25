<?php

namespace App\Modules\BanTaiQuay\Http\Controllers;

use App\Modules\BanTaiQuay\Support\HoaDon;
use App\Modules\Nen\Http\Controllers\Controller;
use App\Modules\Nen\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Trang hoa don de in, nap trong khung an cua nut in (filament.partials.in-hoa-don).
 */
class HoaDonController extends Controller
{
    public function __invoke(Request $request, string $ma): Response
    {
        /** @var User $nguoi */
        $nguoi = $request->user();
        $don = HoaDon::truyVan()->findOrFail(HoaDon::id($ma));

        abort_unless(HoaDon::inDuoc($nguoi, $don), 403);

        $dua = filter_var($request->query('dua'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 1_000_000_000_000]]);

        return response()->view('filament.hoa-don', HoaDon::duLieu($don, $dua === false ? null : $dua))
            ->header('Cache-Control', 'private, no-store');
    }
}
