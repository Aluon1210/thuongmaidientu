<?php

namespace App\Modules\ThanhToan\Actions;

use App\Support\NhacKiemKe;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Doc dinh ky giao dich tien vao tu API SePay v2 va ghi nhu bao tien ve (bu cho webhook bi sot,
 * va chay duoc tren may khong co ten mien). Cung ma giao dich voi webhook nen khong ghi trung.
 */
class DocGiaoDichSePay
{
    public const MOC = 'sepay:giao-dich-cuoi';

    /** Chan vong lap khi SePay tra sai phan trang: 50 trang x 100 dong moi lan chay. */
    private const TOI_DA_TRANG = 50;

    public function __construct(private DoiChieuTienVe $doiChieu) {}

    /**
     * @return int|null so khoan moi ghi; null khi chua dat token
     *
     * @throws RequestException SePay loi hoac het luot goi; moc khong doi nen lan sau doc lai
     */
    public function handle(): ?int
    {
        $token = (string) config('services.sepay.token');
        if ($token === '') {
            return null;
        }

        $moc = Cache::get(self::MOC);
        // Lan dau chua co moc: doc lai mot ngay gan nhat.
        $loc = is_string($moc) && $moc !== ''
            ? ['since_id' => $moc]
            : ['transaction_date_from' => now(NhacKiemKe::GIO)->subDay()->format('Y-m-d H:i:s')];

        $moi = 0;
        for ($trang = 1; $trang <= self::TOI_DA_TRANG; $trang++) {
            $kq = Http::baseUrl(rtrim((string) config('services.sepay.url'), '/'))->withToken($token)->acceptJson()->timeout(20)
                ->get('/transactions', $loc + ['transfer_type' => 'in', 'transaction_date_sort' => 'asc', 'per_page' => 100, 'page' => $trang])
                ->throw()->json();

            foreach ((array) ($kq['data'] ?? []) as $gd) {
                $moi += $this->ghi((array) $gd);
                $moc = (string) $gd['id'];
            }
            if (! ($kq['meta']['pagination']['has_more'] ?? false)) {
                break;
            }
        }

        if (is_string($moc) && $moc !== '') {
            Cache::forever(self::MOC, $moc);
        }

        return $moi;
    }

    /** @param  array<mixed>  $gd */
    private function ghi(array $gd): int
    {
        $ma = (string) preg_replace('/\s+/u', '', (string) ($gd['reference_number'] ?? ''));
        $soTien = $gd['amount_in'] ?? 0;
        // Webhook dung id so cua SePay khi thieu ma ngan hang, API chi co UUID: ghi o day se thanh hai khoan.
        if (! preg_match('#\A[A-Za-z0-9._/\-]{4,100}\z#', $ma) || ! is_int($soTien) || $soTien < 1) {
            Log::warning('Giao dich SePay khong co ma ngan hang hop le, de webhook ghi', ['sepay_id' => $gd['id'] ?? null]);

            return 0;
        }

        try {
            return $this->doiChieu->nhan($soTien, (string) ($gd['transaction_content'] ?? ''), $ma)->wasRecentlyCreated ? 1 : 0;
        } catch (ValidationException $loi) {
            Log::warning('Giao dich SePay khong ghi duoc', ['sepay_id' => $gd['id'] ?? null, 'loi' => $loi->errors()]);

            return 0;
        }
    }
}
