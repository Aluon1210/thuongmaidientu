<?php

use App\Modules\Nen\Http\Middleware\GiamSatTruyCap;
use App\Modules\Nen\Http\Middleware\SecurityHeaders;
use App\Modules\NoiDung\Http\Middleware\ChanLapChiMuc;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Honeypot\ProtectAgainstSpam;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Header bao mat cho moi trang, ke ca /admin.
        $middleware->append(SecurityHeaders::class);

        // May tim kiem chi lap chi muc trang cong khai.
        $middleware->append(ChanLapChiMuc::class);

        // Chan IP va ghi luot truy cap. Dat sau hai lop tren de trang 403 van co header bao mat.
        $middleware->append(GiamSatTruyCap::class);

        // Ngan hang goi vao, khong co ma CSRF; BaoTienVeController kiem chu ky.
        $middleware->validateCsrfTokens(except: ['tien-ve/thong-bao']);

        // Doi mat khau thi moi phien dang mo o may khac bi dang xuat.
        $middleware->authenticateSessions();

        // Chan bot gui form. Chi kiem tra form co <x-honeypot />, form khac di qua binh thuong.
        $middleware->web(append: [ProtectAgainstSpam::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
