<?php

namespace App\Filament\Pages\Concerns;

use App\Models\SanPham;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Trang hang cua cua hang (chon hang, muc ton): o chon cua hang dat tren bang, cung mot quyen chonHang.
 */
trait ChonCuaHang
{
    public ?int $donVi = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->can('chonHang', SanPham::class) ?? false;
    }

    public function mount(): void
    {
        $cuaHang = self::cuaHang();
        $dangO = self::nguoi()->activeUnit()?->id;

        // Nhieu cua hang ma khong dung o cua hang nao thi de trong, khoi dua nham cho.
        $this->donVi = isset($cuaHang[$dangO]) ? $dangO : (count($cuaHang) === 1 ? array_key_first($cuaHang) : null);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('donVi')
                ->label('Cửa hàng')
                ->options(fn (): array => self::cuaHang())
                ->placeholder('Chọn cửa hàng')
                ->live()
                ->afterStateUpdated(fn () => $this->doiCuaHang()),
            EmbeddedTable::make(),
        ]);
    }

    /** Viec dang lam do cua cua hang truoc khong mang sang cua hang moi. */
    protected function doiCuaHang(): void
    {
        $this->deselectAllTableRecords();
        $this->resetPage();
    }

    /** Gia tri tren trinh duyet sua duoc: ngoai pham vi thi coi nhu chua chon (khi ghi, ChonSanPham kiem lai). */
    private function cuaHangDangChon(): ?int
    {
        return isset(self::cuaHang()[$this->donVi]) ? $this->donVi : null;
    }

    /** @return array<int, string> Cua hang dang hoat dong trong pham vi dang lam viec. */
    private static function cuaHang(): array
    {
        return once(fn (): array => OrgUnit::queryVisibleTo(self::nguoi())
            ->where('type', OrgUnitType::Store)
            ->where('is_active', true)
            ->orderBy('_lft')
            ->pluck('name', 'id')
            ->all());
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
