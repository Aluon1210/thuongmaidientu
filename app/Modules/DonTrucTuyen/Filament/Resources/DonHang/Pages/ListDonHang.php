<?php

namespace App\Modules\DonTrucTuyen\Filament\Resources\DonHang\Pages;

use App\Modules\DonTrucTuyen\Filament\Resources\DonHang\DonHangResource;
use App\Modules\DonTrucTuyen\Models\DonHang;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;

class ListDonHang extends ListRecords
{
    protected static string $resource = DonHangResource::class;

    /**
     * Cua hang cua tung don o lan ve bang gan nhat: nut Tu choi so voi gia tri nay (the WEB-12).
     *
     * @var array<int, int>
     */
    #[Locked]
    public array $donViDaThay = [];

    /** Sau khi ve: getTableRecords() tra lai dung cac dong vua hien. */
    public function dehydrate(): void
    {
        $ds = $this->getTableRecords();
        foreach ($ds instanceof Paginator || $ds instanceof CursorPaginator ? $ds->items() : $ds as $don) {
            if ($don instanceof DonHang) {
                $this->donViDaThay[$don->id] = $don->don_vi_id;
            }
        }
    }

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
