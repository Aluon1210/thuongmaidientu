<?php

namespace App\Filament\Resources\PhieuKiemKe\Pages;

use App\Actions\KiemKe;
use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Modules\Nen\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ListPhieuKiemKe extends ListRecords
{
    protected static string $resource = PhieuKiemKeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('lap')
                ->label('Lập phiếu kiểm kê')
                ->visible(fn (): bool => PhieuKiemKeResource::canCreate())
                ->databaseTransaction(false)
                ->modalDescription('Máy chép số tồn hiện tại của nơi được chọn, rồi bạn đếm.')
                ->modalSubmitActionLabel('Bắt đầu đếm')
                ->schema([
                    Select::make('don_vi_id')
                        ->label('Nơi kiểm kê')
                        ->options(fn (): array => PhieuNhapHangResource::noiNhan())
                        ->default(function (): ?int {
                            /** @var User $user */
                            $user = Auth::user();
                            $dangO = $user->activeUnit()?->id;

                            return isset(PhieuNhapHangResource::noiNhan()[$dangO]) ? $dangO : null;
                        })
                        ->required(),
                    TextInput::make('ghi_chu')->label('Ghi chú')->maxLength(255),
                ])
                ->action(function (array $data, Action $action): void {
                    /** @var User $user */
                    $user = Auth::user();

                    try {
                        $phieu = app(KiemKe::class)->batDau($user, (int) $data['don_vi_id'], $data['ghi_chu'] ?? null);
                    } catch (ValidationException $loi) {
                        Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
                        $action->halt();

                        return;
                    }

                    $this->redirect(PhieuKiemKeResource::getUrl('view', ['record' => $phieu]));
                }),
        ];
    }
}
