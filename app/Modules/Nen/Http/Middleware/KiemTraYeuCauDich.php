<?php

namespace App\Modules\Nen\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KiemTraYeuCauDich
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(strlen($request->getContent()) > (int) config('ngon-ngu.so_byte'), 413, 'Nội dung cần dịch quá lớn.');

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
