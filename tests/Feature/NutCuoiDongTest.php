<?php

namespace Tests\Feature;

use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Tests\TestCase;

/** VH-17: kieu chung cho nut bam va the chuyen trang phai co tren trang quan tri. */
class NutCuoiDongTest extends TestCase
{
    public function test_kieu_nut_va_the_duoc_chen_vao_trang_quan_tri(): void
    {
        $html = (string) FilamentView::renderHook(PanelsRenderHook::STYLES_AFTER);

        $this->assertStringContainsString('.fi-tabs { flex-wrap: wrap; }', $html);
        $this->assertStringContainsString('min-height: 1.5rem', $html);
    }
}
