<?php

namespace App\Modules\BaoHanh\Filament\Resources\Pages;

use App\Modules\BaoHanh\Filament\Resources\PhieuBaoHanhResource;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListPhieuBaoHanh extends ListRecords
{
    protected static string $resource = PhieuBaoHanhResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tiếp nhận máy')];
    }

    public function getTabs(): array
    {
        $tabs = ['tat_ca' => Tab::make('Tất cả')->badge(PhieuBaoHanhResource::getEloquentQuery()->count())];
        foreach (PhieuBaoHanh::TRANG_THAI as $ma => $nhan) {
            $tabs[$ma] = Tab::make($nhan)->badge(PhieuBaoHanhResource::getEloquentQuery()->where('trang_thai', $ma)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('trang_thai', $ma));
        }

        return $tabs;
    }
}
