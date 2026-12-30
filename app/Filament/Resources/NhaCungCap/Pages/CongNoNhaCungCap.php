<?php

namespace App\Filament\Resources\NhaCungCap\Pages;

use App\Actions\ChiNhaCungCap;
use App\Filament\Concerns\CoChonNuoc;
use App\Filament\Resources\NhaCungCap\NhaCungCapResource;
use App\Models\NhaCungCap;
use App\Models\PhieuChiNhaCungCap;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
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
    use CoChonNuoc;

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
        $nuoc = PhamViTien::nuocThayDuoc($this->nguoi());

        return (count($nuoc) > 1 ? 'Số liệu của '.($nuoc[PhamViTien::nuoc($this->nguoi())] ?? '').'.' : 'Số liệu toàn công ty.').' Ghi phiếu chi không lấy tiền từ két.';
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 3])->schema([
                TextEntry::make('da_nhap')->label('Đã nhập (gồm thuế)')
                    ->state(fn (): string => $this->tien((int) PhamViTien::loc($this->ncc()->phieuNhap()->where('trang_thai', 'hoan_thanh'), $this->nguoi())->sum('tong_tien'))),
                TextEntry::make('da_tra')->label('Đã trả')
                    ->state(fn (): string => $this->tien((int) PhamViTien::loc($this->ncc()->phieuChi(), $this->nguoi())->sum('so_tien'))),
                TextEntry::make('no')->label('Còn nợ')->weight('bold')
                    ->state(fn (): string => $this->tien($this->conNo())),
            ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->chonNuoc(),
            Action::make('ghiPhieuChi')
                ->label('Ghi phiếu chi')
                ->icon(Heroicon::OutlinedBanknotes)
                ->visible(fn (): bool => Gate::allows('create', PhieuChiNhaCungCap::class))
                // ChiNhaCungCap tu mo giao dich; nam trong giao dich cua Filament thi khong thu lai duoc.
                ->databaseTransaction(false)
                ->modalDescription(fn (): string => 'Còn nợ '.$this->tien($this->conNo()).'. Không lấy tiền từ két.')
                ->modalSubmitActionLabel('Ghi phiếu chi')
                ->schema([
                    TextInput::make('so_tien')->label('Số tiền')->integer()->minValue(1)->maxValue(1_000_000_000_000)->suffix(fn (): string => TienIch::kyHieu(PhamViTien::tienTe($this->nguoi())))->required(),
                    Select::make('hinh_thuc')->label('Hình thức')->options(PhieuChiNhaCungCap::HINH_THUC)->required(),
                    DatePicker::make('ngay_chi')->label('Ngày chi')->required()
                        ->default(fn (): string => now(NhaCungCapResource::GIO)->toDateString())
                        ->maxDate(fn (): string => now(NhaCungCapResource::GIO)->toDateString()),
                    TextInput::make('ghi_chu')->label('Ghi chú')->maxLength(255),
                ])
                ->action(function (array $data, Action $action): void {
                    $nguoi = $this->nguoi();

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

    private function tien(int $so): string
    {
        return TienIch::tien($so, PhamViTien::tienTe($this->nguoi()));
    }

    private function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function conNo(): int
    {
        return (int) NhaCungCap::query()->kemCongNo(PhamViTien::nuoc($this->nguoi()))->findOrFail($this->ncc()->id)->con_no;
    }

    private function ncc(): NhaCungCap
    {
        /** @var NhaCungCap $ncc */
        $ncc = $this->getRecord();

        return $ncc;
    }
}
