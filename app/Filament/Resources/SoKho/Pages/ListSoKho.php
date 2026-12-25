<?php

namespace App\Filament\Resources\SoKho\Pages;

use App\Filament\Resources\SoKho\SoKhoResource;
use App\Filament\Resources\SoKho\Widgets\TonLechSoKho;
use App\Modules\Nen\Models\User;
use App\Support\DoiSoatKho;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;

class ListSoKho extends ListRecords
{
    protected static string $resource = SoKhoResource::class;

    public bool $coLech = false;

    public function mount(): void
    {
        parent::mount();

        /** @var User $user */
        $user = Auth::user();
        // Doi soat cong ca so kho: chi hoi mot lan khi mo trang, loc va chuyen trang khong chay lai.
        $this->coLech = DoiSoatKho::lech($user)->exists();
    }

    protected function getHeaderWidgets(): array
    {
        return $this->coLech ? [TonLechSoKho::class] : [];
    }
}
