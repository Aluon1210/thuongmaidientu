<?php

namespace App\Modules\NoiDung\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chi trang cong khai duoc may tim kiem lap chi muc (the ND-05).
 * Liet ke trang duoc phep, nen trang moi mac dinh khong bi lap chi muc.
 */
class ChanLapChiMuc
{
    private const DUOC_PHEP = ['home', 'cua-hang', 'san-pham', 'tin-tuc', 'tin-tuc.chuyen-muc', 'tin-tuc.bai'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->routeIs(...self::DUOC_PHEP)) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
