<?php

namespace App\Modules\ThanhToan\Http\Controllers;

use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Nhan bao tien ve tu nguon cua ngan hang (the QUAY-16). Than JSON, chu ky HMAC-SHA256 cua than tho o X-Chu-Ky.
 * Goi lai cung ma giao dich khong ghi them.
 */
class BaoTienVeController
{
    public function __invoke(Request $request, DoiChieuTienVe $doiChieu): JsonResponse
    {
        $khoa = (string) config('services.tien_ve.khoa');
        abort_if($khoa === '', 404);
        abort_unless(hash_equals(hash_hmac('sha256', $request->getContent(), $khoa), (string) $request->header('X-Chu-Ky')), 401);

        $du = validator((array) $request->json()->all(), [
            'so_tien' => ['required', 'integer'],
            'noi_dung' => ['present', 'nullable', 'string', 'max:2000'],
            'ma_giao_dich' => ['required', 'string', 'max:200'],
        ])->validate();

        $khoan = $doiChieu->nhan((int) $du['so_tien'], (string) $du['noi_dung'], $du['ma_giao_dich']);

        return response()->json(['ok' => true, 'moi' => $khoan->wasRecentlyCreated]);
    }
}
