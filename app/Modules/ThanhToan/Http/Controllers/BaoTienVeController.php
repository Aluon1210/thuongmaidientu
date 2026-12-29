<?php

namespace App\Modules\ThanhToan\Http\Controllers;

use App\Modules\ThanhToan\Actions\DoiChieuTienVe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Nhan bao tien ve tu SePay (the QUAY-16, chu chon SePay 29/12/2026). Than JSON cua SePay,
 * chu ky X-SePay-Signature = "sha256=" + HMAC-SHA256 hex cua "{X-SePay-Timestamp}.{than tho}".
 * Goi lai cung ma giao dich khong ghi them.
 */
class BaoTienVeController
{
    /** Lech qua 5 phut thi coi la gui lai yeu cau cu (theo khuyen cao cua SePay). */
    private const LECH_GIAY = 300;

    public function __invoke(Request $request, DoiChieuTienVe $doiChieu): JsonResponse
    {
        $khoa = (string) config('services.tien_ve.khoa');
        abort_if($khoa === '', 404);
        $luc = (string) $request->header('X-SePay-Timestamp');
        abort_unless(ctype_digit($luc) && abs(time() - (int) $luc) <= self::LECH_GIAY, 401);
        abort_unless(hash_equals('sha256='.hash_hmac('sha256', $luc.'.'.$request->getContent(), $khoa), (string) $request->header('X-SePay-Signature')), 401);

        $du = validator((array) $request->json()->all(), [
            'id' => ['required', 'integer', 'min:1'],
            'transferType' => ['required', 'in:in,out'],
            'transferAmount' => ['required', 'integer'],
            'content' => ['present', 'nullable', 'string', 'max:2000'],
            'referenceCode' => ['nullable', 'string', 'max:200'],
        ])->validate();

        // Tien ra khong phai tien khach tra: bao nhan de SePay khong gui lai.
        if ($du['transferType'] === 'out') {
            return response()->json(['success' => true, 'moi' => false]);
        }

        // Ma cua ngan hang trung voi ma ke toan go tay tu sao ke, nen uu tien; thieu hoac co ky tu la thi dung id co dinh cua SePay.
        $ma = (string) preg_replace('/\s+/u', '', (string) ($du['referenceCode'] ?? ''));
        $ma = preg_match('#\A[A-Za-z0-9._/\-]{4,100}\z#', $ma) ? $ma : 'SEPAY'.$du['id'];
        $khoan = $doiChieu->nhan((int) $du['transferAmount'], (string) $du['content'], $ma);

        return response()->json(['success' => true, 'moi' => $khoan->wasRecentlyCreated]);
    }
}
