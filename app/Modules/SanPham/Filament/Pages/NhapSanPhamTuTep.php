<?php

namespace App\Modules\SanPham\Filament\Pages;

use App\Filament\Resources\SanPham\SanPhamResource;
use App\Models\SanPham;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\SanPham\Actions\NhapTuTep;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Nhap san pham va ton dau ky tu tep: tai mau, tai tep, xem truoc loi theo dong, roi moi ghi (KHO-14).
 */
class NhapSanPhamTuTep extends Page
{
    use WithFileUploads;

    protected static string $resource = SanPhamResource::class;

    protected string $view = 'filament.resources.san-pham.nhap-tu-tep';

    protected static ?string $title = 'Nhập sản phẩm từ tệp';

    protected static ?string $breadcrumb = 'Nhập từ tệp';

    /** @var TemporaryUploadedFile|null */
    public $tep = null;

    public int|string|null $donViId = null;

    public static function canAccess(array $parameters = []): bool
    {
        return Gate::allows('create', SanPham::class);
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
        unset($this->ketQua);
    }

    /** @return array{dong: array<int, array<string, mixed>>, loi: array<int, list<string>>}|null */
    #[Computed]
    public function ketQua(): ?array
    {
        return $this->tep instanceof TemporaryUploadedFile ? app(NhapTuTep::class)->doc($this->tep->getRealPath()) : null;
    }

    public function duocNhapTon(): bool
    {
        return Gate::allows('nhapTonDauKy', SanPham::class);
    }

    /** @return array<int, string> */
    public function noiNhap(): array
    {
        return $this->duocNhapTon()
            ? OrgUnit::query()->whereIn('type', [OrgUnitType::Store, OrgUnitType::Warehouse])->where('is_active', true)->orderBy('_lft')->pluck('name', 'id')->all()
            : [];
    }

    /** Ly do chua nhap duoc ngoai loi tung dong; null la bam duoc (khi tep khong co loi). */
    public function vuong(): ?string
    {
        $coTon = array_filter($this->ketQua['dong'] ?? [], fn (array $d): bool => (int) $d['so_luong'] > 0) !== [];

        return match (true) {
            ! $coTon => null,
            ! $this->duocNhapTon() => 'Tệp có số lượng tồn nhưng bạn không được nhập tồn đầu kỳ. Để trống cột số lượng, hoặc nhờ người có quyền.',
            blank($this->donViId) => 'Chọn nơi nhập tồn.',
            default => null,
        };
    }

    public function taiMau(): BinaryFileResponse
    {
        $duongDan = (string) tempnam(sys_get_temp_dir(), 'mau');
        app(NhapTuTep::class)->mau($duongDan);

        return response()->download($duongDan, 'mau-nhap-san-pham.xlsx')->deleteFileAfterSend();
    }

    public function nhap(): void
    {
        abort_unless($this->tep instanceof TemporaryUploadedFile, 422);
        /** @var User $nguoi */
        $nguoi = Auth::user();
        $donVi = blank($this->donViId) ? null : OrgUnit::query()->find((int) $this->donViId);

        try {
            $so = app(NhapTuTep::class)->ghi($this->tep->getRealPath(), $donVi, $nguoi);
        } catch (ValidationException $loi) {
            Notification::make()->danger()->title($loi->getMessage())->send();

            return;
        }

        Notification::make()->success()->title("Đã nhập {$so} sản phẩm.")->send();
        $this->redirect(SanPhamResource::getUrl());
    }
}
