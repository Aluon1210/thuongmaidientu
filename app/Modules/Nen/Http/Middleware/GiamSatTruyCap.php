<?php

namespace App\Modules\Nen\Http\Middleware;

use App\Modules\Nen\Actions\ChanIp;
use App\Modules\Nen\Models\LenhChanIp;
use App\Modules\Nen\Models\LuotTruyCap;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Tu choi dia chi IP dang bi chan, roi ghi mot dong cho moi yeu cau sau khi da co phan hoi cuoi cung.
 * Loi cua phan nay khong bao gio lam hong phan hoi.
 */
class GiamSatTruyCap
{
    private const BI_CHAN = 'giam_sat_bi_chan';

    public function handle(Request $request, Closure $next): Response
    {
        if (config('giam-sat.bat_chan') && ! $request->is('up') && $this->dangBiChan($request)) {
            $request->attributes->set(self::BI_CHAN, true);
            abort(403);
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (! config('giam-sat.ghi') || $request->is('up')) {
            return;
        }

        try {
            $biChan = $request->attributes->getBoolean(self::BI_CHAN);
            $route = $request->route();

            LuotTruyCap::query()->create([
                'thoi_diem' => now(),
                'dia_chi_ip' => $this->ip($request),
                'phuong_thuc' => mb_substr($request->method(), 0, 10),
                'mau_duong_dan' => mb_substr(match (true) {
                    $biChan => '(bị chặn)',
                    $route === null => '(chưa khớp)',
                    default => '/'.ltrim($route->uri(), '/'),
                }, 0, 191),
                'ma_phan_hoi' => $response->getStatusCode(),
                'thoi_gian_ms' => max(0, (int) round((microtime(true) - (float) $request->server('REQUEST_TIME_FLOAT', microtime(true))) * 1000)),
                'bi_chan' => $biChan,
            ]);
        } catch (Throwable $loi) {
            report($loi);
        }
    }

    private function dangBiChan(Request $request): bool
    {
        try {
            return LenhChanIp::query()->conHieuLuc($this->ip($request))->exists();
        } catch (Throwable $loi) {
            // Kho lenh loi thi cho di tiep, khong khoa ca trang web.
            report($loi);

            return false;
        }
    }

    private function ip(Request $request): string
    {
        return ChanIp::chuanHoa((string) $request->ip()) ?? '0.0.0.0';
    }
}
