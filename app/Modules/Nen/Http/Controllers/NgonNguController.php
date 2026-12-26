<?php

namespace App\Modules\Nen\Http\Controllers;

use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Http\Requests\DichNgonNguRequest;
use App\Modules\Nen\Support\DichTuDong;
use Illuminate\Http\JsonResponse;

class NgonNguController extends Controller
{
    public function danhSach(DichTuDong $dich): JsonResponse
    {
        return response()->json($dich->danhSach());
    }

    public function dich(DichNgonNguRequest $request, DichTuDong $dich): JsonResponse
    {
        /** @var array{ngon_ngu_nguon: string, ngon_ngu: string, doan: list<array{ma: string, noi_dung: string}>} $duLieu */
        $duLieu = $request->validated();
        $nguCanh = json_encode([
            $request->session()->getId(),
            $request->user()?->getAuthIdentifier(),
            $request->session()->get(SetActiveOrgUnit::SESSION_KEY),
        ], JSON_THROW_ON_ERROR);

        return response()->json([
            'ngon_ngu' => $duLieu['ngon_ngu'],
            'ban_dich' => $dich->dich($duLieu['doan'], $duLieu['ngon_ngu_nguon'], $duLieu['ngon_ngu'], $nguCanh),
        ]);
    }
}
