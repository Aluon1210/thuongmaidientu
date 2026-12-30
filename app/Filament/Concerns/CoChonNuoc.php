<?php

namespace App\Filament\Concerns;

use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/** Nut chon nuoc o dau trang tinh tien; chi hien khi pham vi nguoi xem co tu hai nuoc. */
trait CoChonNuoc
{
    protected function chonNuoc(): ActionGroup
    {
        /** @var User $user */
        $user = Auth::user();
        $cacNuoc = PhamViTien::nuocThayDuoc($user);
        $dangXem = PhamViTien::nuoc($user);

        return ActionGroup::make(array_map(
            fn (int $id, string $ten): Action => Action::make('nuoc_'.$id)
                ->label($ten)
                ->icon($id === $dangXem ? Heroicon::Check : null)
                ->visible(count($cacNuoc) > 1)
                ->action(function () use ($user, $id): void {
                    PhamViTien::nuoc($user, $id);
                    // Tai lai ca trang de moi khoi, bang va o chon cung doi.
                    $this->js('window.location.reload()');
                }),
            array_keys($cacNuoc), $cacNuoc,
        ))
            ->label('Nước: '.($cacNuoc[$dangXem] ?? '—'))
            ->icon(Heroicon::OutlinedGlobeAsiaAustralia)
            ->color('gray')
            ->button();
    }
}
