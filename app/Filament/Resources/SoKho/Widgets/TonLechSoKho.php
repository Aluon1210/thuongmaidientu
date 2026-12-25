<?php

namespace App\Filament\Resources\SoKho\Widgets;

use App\Models\TonKho;
use App\Modules\Nen\Models\User;
use App\Support\DoiSoatKho;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Canh bao dau trang so kho. Dat ngoai app/Filament/Widgets de khong tu hien tren trang tong quan.
 */
class TonLechSoKho extends TableWidget
{
    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $so = fn (int $state): string => number_format($state, 0, ',', '.');

        return $table
            ->heading('Cảnh báo: tồn lệch với sổ kho')
            ->description('Số tồn trên máy khác tổng các dòng sổ kho. Hãy kiểm hàng và báo người quản trị.')
            ->query(function (): Builder {
                /** @var User $user */
                $user = Auth::user();

                return DoiSoatKho::lech($user)->with(['donVi', 'bienThe.sanPham']);
            })
            ->paginated([10])
            ->stackedOnMobile()
            ->emptyStateHeading('Không còn mặt hàng nào lệch')
            ->columns([
                TextColumn::make('donVi.name')->label('Nơi'),
                TextColumn::make('bienThe.sanPham.ten')->label('Mặt hàng')
                    ->description(fn (TonKho $record): string => $record->bienThe->nhan())->wrap(),
                TextColumn::make('so_luong')->label('Tồn trên máy')->alignEnd()->formatStateUsing($so),
                TextColumn::make('tong_so_kho')->label('Tổng sổ kho')->alignEnd()->formatStateUsing($so),
                TextColumn::make('chenh_lech')->label('Chênh lệch')->alignEnd()->color('danger')->weight('bold')
                    ->state(fn (TonKho $record): string => ($record->so_luong > $record->getAttribute('tong_so_kho') ? '+' : '')
                        .$so($record->so_luong - $record->getAttribute('tong_so_kho'))),
            ]);
    }
}
