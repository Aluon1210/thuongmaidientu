<?php

namespace App\Modules\NoiDung\Filament\Forms\Plugins;

use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Illuminate\Support\Facades\Vite;

final class KeoThaKhoi implements RichContentPlugin
{
    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    public function getTipTapJsExtensions(): array
    {
        return [Vite::asset('resources/js/filament/keo-tha-khoi.js')];
    }

    public function getEditorTools(): array
    {
        return [];
    }

    public function getEditorActions(): array
    {
        return [];
    }
}
