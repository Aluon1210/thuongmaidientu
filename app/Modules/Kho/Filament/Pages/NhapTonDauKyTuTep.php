<?php

namespace App\Modules\Kho\Filament\Pages;

use App\Modules\Kho\Actions\NhapTonTuTep;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use UnitEnum;

/**
 * Nhap ton dau ky tu tep cho bien the da co: tai mau, chon noi nhap, xem truoc, roi moi ghi.
 */
class NhapTonDauKyTuTep extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'nhap-ton-dau-ky';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Kho';

    protected static ?string $navigationLabel = 'Nhập tồn đầu kỳ';

    protected static ?string $title = 'Nhập tồn đầu kỳ từ tệp';

    protected string $view = 'filament.pages.nhap-ton-dau-ky';

    /** @var TemporaryUploadedFile|null */
    public $tep = null;

    public int|string|null $donViId = null;

    public static function canAccess(): bool
    {
        $nguoi = Auth::user();

        return $nguoi instanceof User && app(NhapTonTuTep::class)->noiNhap($nguoi) !== [];
    }

    public function updatedTep(): void
    {
        try {
            $this->validate(['tep' => ['nullable', 'file', 'extensions:xlsx', 'max:5120']], [
                'tep.extensions' => 'Chỉ nhận tệp .xlsx.',
                'tep.max' => 'Tệp tối đa 5 MB.',
            ]);
        } catch (ValidationException $loi) {
            $this->tep = null;

            throw $loi;
        }

        $this->resetValidation();
    }

    /** @return array<int, string> */
    public function noiNhap(): array
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        return app(NhapTonTuTep::class)->noiNhap($nguoi);
    }

    /** @return array{dong: array<int, array<string, mixed>>, loi: array<int, list<string>>}|null */
    #[Computed]
    public function ketQua(): ?array
    {
        if (! $this->tep instanceof TemporaryUploadedFile) {
            return null;
        }
        // Chi doi chieu ton cua noi minh duoc nhap: ma don vi tu trinh duyet khong dang tin.
        $donVi = array_key_exists((int) $this->donViId, $this->noiNhap()) ? OrgUnit::query()->find((int) $this->donViId) : null;

        return app(NhapTonTuTep::class)->doc($this->tep->getRealPath(), $donVi);
    }

    public function taiMau(): BinaryFileResponse
    {
        $duongDan = (string) tempnam(sys_get_temp_dir(), 'mau');
        app(NhapTonTuTep::class)->mau($duongDan);

        return response()->download($duongDan, 'mau-nhap-ton-dau-ky.xlsx')->deleteFileAfterSend();
    }

    public function nhap(): void
    {
        abort_unless($this->tep instanceof TemporaryUploadedFile && filled($this->donViId), 422);
        /** @var User $nguoi */
        $nguoi = Auth::user();

        try {
            $so = app(NhapTonTuTep::class)->ghi($this->tep->getRealPath(), OrgUnit::query()->findOrFail((int) $this->donViId), $nguoi);
        } catch (ValidationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();

            return;
        }

        $this->reset('tep');
        unset($this->ketQua);
        Notification::make()->success()->title("Đã ghi tồn đầu kỳ cho {$so} mặt hàng.")->send();
    }
}
