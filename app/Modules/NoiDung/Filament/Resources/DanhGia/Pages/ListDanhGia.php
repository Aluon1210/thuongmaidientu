<?php

namespace App\Modules\NoiDung\Filament\Resources\DanhGia\Pages;

use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\NoiDung\Models\DanhGia;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDanhGia extends ListRecords
{
    protected static string $resource = DanhGiaResource::class;

    /** The dau tien (cho duyet) duoc mo san. */
    public function getTabs(): array
    {
        $loc = fn (string $trangThai): Tab => Tab::make(DanhGia::TRANG_THAI[$trangThai])
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('trang_thai', $trangThai))
            // Nguoi khac vua xu ly thi dong da roi the nay: van tim thay de bao ro, thay vi bam ma im lang.
            ->excludeQueryWhenResolvingRecord();

        return [
            'cho_duyet' => $loc('cho_duyet'),
            'da_duyet' => $loc('da_duyet'),
            'tu_choi' => $loc('tu_choi'),
            'tat_ca' => Tab::make('Tất cả'),
        ];
    }
}
