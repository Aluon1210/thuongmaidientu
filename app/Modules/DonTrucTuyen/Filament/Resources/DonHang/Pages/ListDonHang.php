<?php

namespace App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListDonHang extends ListRecords
{
    protected static string $resource = DonHangResource::class;

    /** The dau tien duoc mo san. */
    public function getTabs(): array
    {
        $loc = fn (string $nhan, array $trangThai): Tab => Tab::make($nhan)->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('trang_thai', $trangThai));

        return [
            'cho' => $loc('Chờ xác nhận', ['cho_xac_nhan']),
            'dang' => $loc('Đang giao', ['dang_giao']),
            'xong' => $loc('Đã kết thúc', ['hoan_thanh', 'giao_that_bai', 'da_huy']),
            'tat_ca' => Tab::make('Tất cả'),
        ];
    }
}
