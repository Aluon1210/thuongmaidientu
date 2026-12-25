<?php

namespace App\Filament\Pages;

use App\Modules\Nen\Models\User;
use App\Support\TraCuuConHang;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * "Con hang o dau" (KHO-13): moi nhan vien dung duoc, khong co quyen trang. Chi hien nhung gi TraCuuConHang tra ve.
 */
class ConHang extends Page
{
    protected static ?string $slug = 'tra-cuu-con-hang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Còn hàng ở đâu';

    protected static ?string $title = 'Còn hàng ở đâu';

    protected string $view = 'filament.pages.con-hang';

    public string $tuKhoa = '';

    /** @var list<array{bien_the_id: int, ten: string, ma_hang: string, ma_vach: string|null, ngung_ban: bool}> */
    #[Locked]
    public array $matHang = [];

    /** @var array<string, mixed>|null mat hang dang xem va noi con */
    #[Locked]
    public ?array $dangXem = null;

    #[Locked]
    public string $thongBao = '';

    public function tim(): void
    {
        $this->reset('matHang', 'dangXem', 'thongBao');

        try {
            $this->matHang = TraCuuConHang::tim(self::nguoi(), $this->tuKhoa);
        } catch (ValidationException $loi) {
            $this->thongBao = $loi->getMessage();

            return;
        }

        if ($this->matHang === []) {
            $this->thongBao = 'Không có mặt hàng nào khớp "'.trim($this->tuKhoa).'".';
        } elseif (count($this->matHang) === 1) {
            $this->xem($this->matHang[0]['bien_the_id']);
        }
    }

    public function xem(int $bienThe): void
    {
        $this->reset('dangXem', 'thongBao');
        $hang = collect($this->matHang)->firstWhere('bien_the_id', $bienThe);

        if ($hang === null) {
            return;
        }
        if ($hang['ngung_ban']) {
            $this->thongBao = $hang['ten'].': mặt hàng đã ngừng bán.';

            return;
        }

        try {
            $this->dangXem = $hang + TraCuuConHang::noiCon(self::nguoi(), $bienThe);
        } catch (ValidationException $loi) {
            $this->thongBao = $loi->getMessage();
        }
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
