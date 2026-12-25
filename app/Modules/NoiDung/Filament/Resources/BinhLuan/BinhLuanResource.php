<?php

namespace App\Modules\NoiDung\Filament\Resources\BinhLuan;

use App\Modules\NoiDung\Filament\Resources\BinhLuan\Pages\ListBinhLuan;
use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\NoiDung\Models\BinhLuan;
use Filament\Tables\Columns\TextColumn;

/** Duyet va tra loi binh luan (the ND-07): the thu hai cua man hinh duyet danh gia. Quyen o BinhLuanPolicy. */
class BinhLuanResource extends DanhGiaResource
{
    protected static ?string $model = BinhLuan::class;

    protected static ?string $slug = 'binh-luan';

    protected static ?string $navigationLabel = 'Bình luận';

    protected static ?string $modelLabel = 'bình luận';

    protected static ?string $pluralModelLabel = 'Bình luận';

    /** Da co muc "Danh gia, binh luan" thi khong them muc nua; chi hien khi nguoi nay khong duoc xem danh gia. */
    public static function shouldRegisterNavigation(): bool
    {
        return ! DanhGiaResource::canAccess();
    }

    public static function getNavigationItemActiveRoutePattern(): string
    {
        return static::getRouteBaseName().'.*';
    }

    public static function getPages(): array
    {
        return ['index' => ListBinhLuan::route('/')];
    }

    protected static function cotDoiTuong(): array
    {
        return [TextColumn::make('baiViet.tieu_de')->label('Bài viết')->wrap()->placeholder('(Bài đã xóa)')];
    }
}
