<?php

namespace App\Filament\Resources\NhaCungCap\Pages;

use App\Actions\ChiNhaCungCap;
use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Models\User;
use App\Modules\DonTrucTuyen\Support\DonCuaKhach;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Cong no mot nha cung cap: ba so tong, lich su nhap va chi, ghi phieu chi. So lieu toan cong ty.
 */
class CongNoNhaCungCap extends ViewRecord
{
    protected static string $resource = NhaCungCapResource::class;

    protected function authorizeAccess(): void
    {
        parent::authorizeAccess();
        abort_unless(NhaCungCapResource::xemCongNo(), 403);
    }

    public function getTitle(): string
    {
        return 'Công nợ: '.$this->ncc()->ten;
    }

    public function getBreadcrumb(): string
    {
        return 'Công nợ';
    }

    public function getSubheading(): ?string
    {
        return 'Số liệu toàn công ty. Ghi phiếu chi không lấy tiền từ két.';
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('da_nhap')->label('Đã nhập (gồm thuế)')
                    ->state(fn (): string => DonCuaKhach::tien((int) $this->ncc()->phieuNhap()->where('trang_thai', 'hoan_thanh')->sum('tong_tien'))),
                TextEntry::make('da_tra')->label('Đã trả')
                    ->state(fn (): string => DonCuaKhach::tien((int) $this->ncc()->phieuChi()->sum('so_tien'))),
                TextEntry::make('no')->label('Còn nợ')->weight('bold')
                    ->state(fn (): string => DonCuaKhach::tien($this->conNo())),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('ghiPhieuChi')
                ->label('Ghi phiếu chi')
                ->icon(Heroicon::OutlinedBanknotes)
                ->visible(fn (): bool => Gate::allows('create', PhieuChiNhaCungCap::class))
                // ChiNhaCungCap tu mo giao dich; nam trong giao dich cua Filament thi khong thu lai duoc.
                ->databaseTransaction(false)
                ->modalDescription(fn (): string => 'Còn nợ '.DonCuaKhach::tien($this->conNo()).'. Không lấy tiền từ két.')
                ->modalSubmitActionLabel('Ghi phiếu chi')
                ->schema([
                    TextInput::make('so_tien')->label('Số tiền')->integer()->minValue(1)->maxValue(1_000_000_000_000)->suffix('đ')->required(),
                    Select::make('hinh_thuc')->label('Hình thức')->options(PhieuChiNhaCungCap::HINH_THUC)->required(),
                    DatePicker::make('ngay_chi')->label('Ngày chi')->required()
                        ->default(fn (): string => now(NhaCungCapResource::GIO)->toDateString())
                        ->maxDate(fn (): string => now(NhaCungCapResource::GIO)->toDateString()),
                    TextInput::make('ghi_chu')->label('Ghi chú')->maxLength(255),
                ])
                ->action(function (array $data, Action $action): void {
                    /** @var User $nguoi */
                    $nguoi = Auth::user();

                    try {
                        app(ChiNhaCungCap::class)->ghi($nguoi, ['nha_cung_cap_id' => $this->ncc()->id] + $data);
                    } catch (ValidationException $loi) {
                        Notification::make()->danger()->title($loi->getMessage())->send();
                        $action->halt();
                    }

                    Notification::make()->success()->title('Đã ghi phiếu chi.')->send();
                    // Tai lai trang de ba so tong va hai bang cung moi.
                    $this->redirect(NhaCungCapResource::getUrl('cong-no', ['record' => $this->ncc()]));
                }),
        ];
    }

    private function conNo(): int
    {
        return (int) NhaCungCap::query()->kemCongNo()->findOrFail($this->ncc()->id)->con_no;
    }

    private function ncc(): NhaCungCap
    {
        /** @var NhaCungCap $ncc */
        $ncc = $this->getRecord();

        return $ncc;
    }
}
