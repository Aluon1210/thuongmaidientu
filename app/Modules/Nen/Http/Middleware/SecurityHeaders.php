<?php

namespace App\Modules\Nen\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Them cac header bao mat co ban vao moi trang.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Trinh duyet khong duoc tu doan loai file (chan tan cong qua file upload).
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Chi trang cua chinh minh moi duoc nhung trang nay vao iframe (chong clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Khi bam link sang trang khac, chi gui ten mien, khong gui duong dan day du.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Chi cho dung camera (quet ma vach o POS) va vi tri (tim cua hang gan nhat) tren trang cua minh.
        $response->headers->set('Permissions-Policy', 'camera=(self), geolocation=(self), microphone=(), usb=()');

        // Bat buoc dung HTTPS trong 1 nam. Chi bat tren server that da co HTTPS.
        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
