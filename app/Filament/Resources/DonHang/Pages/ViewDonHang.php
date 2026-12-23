<?php

namespace App\Filament\Resources\DonHang\Pages;

use App\Actions\XuLyDonHang;
use App\Filament\Resources\DonHang\DonHangResource;
use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\User;
use App\Support\DonCuaKhach;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * @property DonHang $record
 */
class ViewDonHang extends ViewRecord
{
    protected static string $resource = DonHangResource::class;

    /**
     * Trang thai nguoi dung dang thay. Nut hien theo gia tri nay, khong theo co so du lieu,
     * de nguoi bam sau van duoc bao "don da duoc xu ly" thay vi bam ma khong co gi xay ra.
     */
    public string $trangThaiDangXem = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);
        $this->trangThaiDangXem = $this->record->trang_thai;
    }

    public function getTitle(): string
    {
        return 'Đơn '.$this->record->ma();
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->thaoTac('xacNhan', 'cho_xac_nhan')
                ->label('Xác nhận và giao')
                ->modalSubmitActionLabel('Xác nhận và giao')
                ->icon(Heroicon::OutlinedTruck)
                ->modalDescription('Hàng được trừ khỏi tồn kho của cửa hàng.')
                ->schema(fn (DonHang $record): array => [
                    Select::make('nguoi_giao_id')
                        ->label('Người giao')
                        ->options(fn (): array => XuLyDonHang::nguoiGiao($record->don_vi_id)->pluck('name', 'id')->all())
                        ->default(fn (): ?int => XuLyDonHang::nguoiGiao($record->don_vi_id)->whereKey(Auth::id())->exists() ? (int) Auth::id() : null)
                        ->required(),
                    ...$this->oSeri($record),
                ])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->xacNhan($don, $nguoi, (int) $data['nguoi_giao_id'], $data['seri'] ?? []), 'Đã chuyển sang đang giao.')),
            $this->thaoTac('hoanThanh', 'dang_giao')
                ->label('Đã giao, đã thu tiền')
                ->modalSubmitActionLabel('Đã giao, đã thu tiền')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modalDescription(fn (DonHang $record): string => 'Xác nhận đã giao hàng và thu đủ '.DonCuaKhach::tien($record->tong_tien).' từ khách.')
                ->fillForm(fn (DonHang $record): array => ['seri' => $record->chiTiet->pluck('so_seri', 'id')->all()])
                ->schema(fn (DonHang $record): array => $this->oSeri($record))
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->hoanThanh($don, $nguoi, $data['seri'] ?? []), 'Đơn đã hoàn thành.')),
            $this->thaoTac('giaoThatBai', 'dang_giao')
                ->label('Giao không thành')
                ->modalSubmitActionLabel('Giao không thành')
                ->color('danger')
                ->modalDescription('Chỉ bấm khi hàng đã mang về cửa hàng: số lượng được cộng lại vào tồn kho.')
                ->schema([$this->oLyDo()])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->giaoThatBai($don, $nguoi, $data['ly_do']), 'Đã ghi giao không thành và nhập hàng về.')),
            $this->thaoTac('huy', 'cho_xac_nhan')
                ->label('Hủy đơn')
                ->modalSubmitActionLabel('Hủy đơn')
                ->color('danger')
                ->schema([$this->oLyDo()])
                ->action($this->chay(fn (XuLyDonHang $xuLy, DonHang $don, User $nguoi, array $data) => $xuLy->huy($don, $nguoi, $data['ly_do']), 'Đã hủy đơn.')),
        ];
    }

    private function thaoTac(string $ten, string $trangThai): Action
    {
        return Action::make($ten)
            // XuLyDonHang tu mo giao dich; nam trong giao dich cua Filament thi Laravel khong thu lai duoc.
            ->databaseTransaction(false)
            ->authorize(fn (): bool => Gate::allows('xuLy', $this->record))
            ->visible(fn (): bool => $this->trangThaiDangXem === $trangThai);
    }

    private function chay(Closure $goi, string $thanhCong): Closure
    {
        return function (array $data, DonHang $record, Action $action) use ($goi, $thanhCong): void {
            /** @var User $nguoi */
            $nguoi = Auth::user();

            try {
                $goi(app(XuLyDonHang::class), $record, $nguoi, $data);
            } catch (ValidationException $loi) {
                $this->capNhat();
                Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
                $action->halt();
            }

            $this->capNhat();
            Notification::make()->success()->title($thanhCong)->send();
        };
    }

    private function capNhat(): void
    {
        $this->record->refresh();
        $this->trangThaiDangXem = $this->record->trang_thai;
        // So don cho tren thanh ben doi ngay, khong doi chuyen trang.
        $this->dispatch('refresh-sidebar');
    }

    /**
     * @return list<TextInput>
     */
    private function oSeri(DonHang $don): array
    {
        return array_values($don->dongNhapSeri()
            ->map(fn (ChiTietDonHang $dong): TextInput => TextInput::make("seri.{$dong->id}")
                ->label('Sê-ri / IMEI: '.$dong->ten_hang)
                ->maxLength(100)
                // May quet go Enter sau ma: chuyen sang o ke tiep thay vi gui bieu mau.
                ->extraInputAttributes(['x-on:keydown.enter.prevent' => '$focus.next()']))
            ->all());
    }

    private function oLyDo(): Textarea
    {
        return Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255);
    }
}
