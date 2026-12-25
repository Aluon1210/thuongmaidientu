<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Modules\BanTaiQuay\Support\HoaDon;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use UnitEnum;

/**
 * Man hinh "Tra cuu hoa don" (the QUAY-11). Chi hien nhung gi TraCuuHoaDon tra ve.
 * Tu khoa khong len dia chi trang vi co the la so dien thoai khach.
 */
class TraCuuBaoHanh extends Page
{
    protected static ?string $slug = 'tra-cuu-hoa-don';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentMagnifyingGlass;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Tra cứu hóa đơn';

    protected static ?string $title = 'Tra cứu hóa đơn và bảo hành';

    protected string $view = 'filament.pages.tra-cuu-hoa-don';

    public string $tuKhoa = '';

    /** @var list<array<string, mixed>> */
    #[Locked]
    public array $don = [];

    #[Locked]
    public bool $conNua = false;

    #[Locked]
    public string $thongBao = '';

    public static function canAccess(): bool
    {
        return (bool) Auth::user()?->can(TraCuuHoaDon::QUYEN);
    }

    public function tim(): void
    {
        $this->reset('don', 'conNua', 'thongBao');

        if (trim($this->tuKhoa) === '') {
            $this->thongBao = 'Nhập đủ số điện thoại, mã hóa đơn hoặc số sê-ri.';

            return;
        }

        /** @var User $nguoi */
        $nguoi = Auth::user();
        ['don' => $this->don, 'con_nua' => $this->conNua] = TraCuuHoaDon::tim($nguoi, $this->tuKhoa);

        if ($this->don === []) {
            // Mot cau chung cho go sai, khong co va don chua xong: khong lo don dang co.
            $this->thongBao = 'Không tìm thấy hóa đơn. Kiểm tra lại đúng số điện thoại, mã hóa đơn hoặc số sê-ri.';
        }
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        // Tra cuu thay don moi cua hang, con in lai co gia tien nen chi don trong pham vi.
        return ['inDuoc' => HoaDon::maInDuoc($nguoi, array_column($this->don, 'ma'))];
    }
}
