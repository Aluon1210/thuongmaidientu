<?php

namespace App\Modules\Nen\Http\Controllers;

use App\Modules\Nen\Http\Middleware\SetActiveOrgUnit;
use App\Modules\Nen\Http\Requests\DichNgonNguRequest;
use App\Modules\Nen\Support\DichTuDong;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NgonNguController extends Controller
{
    public function danhSach(DichTuDong $dich): JsonResponse
    {
        return response()->json($dich->danhSach());
    }

    public function bang(Request $request, string $ma, DichTuDong $dich): JsonResponse
    {
        $bang = $dich->bang($ma);
        abort_if($bang === null, 404);

        // Bang khong chua du lieu nguoi dung: cho trinh duyet luu dem, hoi lai bang ETag theo noi dung tep.
        $phanHoi = response()->json(['ngon_ngu' => $ma, 'bang' => (object) $bang['bang']])
            ->setEtag(hash('sha256', $bang['noi_dung']))
            ->setPublic()
            ->setMaxAge(300);
        $phanHoi->isNotModified($request);

        return $phanHoi;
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
