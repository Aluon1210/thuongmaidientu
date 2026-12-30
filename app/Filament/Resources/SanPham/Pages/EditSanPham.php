<?php

namespace App\Filament\Resources\SanPham\Pages;

use App\Actions\NhapTonDauKy;
use App\Filament\Resources\SanPham\Pages\Concerns\LuuSanPham;
use App\Filament\Resources\SanPham\SanPhamResource;
use App\Models\Anh;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use App\Support\MoTaSanPham;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * @property SanPham $record
 */
class EditSanPham extends EditRecord
{
    use LuuSanPham;

    protected static string $resource = SanPhamResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('xemTrenWeb')
                ->label('Xem trên web')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->visible(fn (): bool => DanhMucWeb::sanPhamDangBan()->where('id', $this->record->id)->exists())
                ->url(fn (): string => route('san-pham', $this->record->duong_dan), shouldOpenInNewTab: true),
            $this->nhapTonDauKy(),
            DeleteAction::make()
                ->failureNotificationTitle('Không xóa được: sản phẩm đã có tồn kho hoặc chứng từ. Hãy tắt "Còn kinh doanh".'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['bo_anh'] = $this->record->boAnh->map(fn (Anh $anh): array => ['anh_id' => $anh->id])->all();
        $data['mo_ta'] = MoTaSanPham::html($data['mo_ta'] ?? null);
        $data['seo'] = $this->record->seo?->only(['title', 'description']) ?? [];

        foreach ([1, 2] as $i) {
            $data["gia_tri_{$i}"] = $this->record->bienThe->pluck("thuoc_tinh_{$i}")->filter()->unique()->values()->all();
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->kiemMoTa($data);
    }

    private function luu(): void
    {
        $this->save();
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return $this->thongBaoDaLuu($this->record);
    }

    private function nhapTonDauKy(): Action
    {
        return Action::make('nhapTonDauKy')
            ->label('Nhập tồn đầu kỳ')
            ->icon(Heroicon::OutlinedArchiveBoxArrowDown)
            ->authorize(fn (): bool => Gate::allows('nhapTonDauKy', SanPham::class))
            ->modalDescription('Mỗi biến thể ở mỗi nơi chỉ nhập được một lần và hiện chưa sửa được trên màn hình. Chỉ gồm biến thể đã lưu.')
            ->modalSubmitActionLabel('Xác nhận ghi tồn')
            ->schema([
                Select::make('don_vi_id')
                    ->label('Cửa hàng hoặc kho')
                    ->options(fn (): array => OrgUnit::query()
                        ->whereIn('type', [OrgUnitType::Store, OrgUnitType::Warehouse])
                        ->where('is_active', true)
                        ->orderBy('_lft')
                        ->pluck('name', 'id')
                        ->all())
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set, int|string|null $state) => $set('dong', $this->dongChuaCoTon($state))),
                Repeater::make('dong')
                    ->label('Số lượng ban đầu')
                    ->helperText(fn (Get $get): string => blank($get('don_vi_id'))
                        ? 'Chọn nơi nhập trước.'
                        : ($get('dong') ? 'Để số lượng 0 nếu không nhập. Hàng tặng thì gõ giá vốn 0.' : 'Mọi biến thể đã có nhập xuất ở nơi này.'))
                    ->schema([
                        Hidden::make('bien_the_id'),
                        TextInput::make('nhan')->label('Biến thể')->readOnly()->dehydrated(false),
                        TextInput::make('so_luong')->label('Số lượng')->integer()->minValue(0)->maxValue(1_000_000)->required(),
                        TextInput::make('gia_von')->label(fn (Get $get): string => 'Giá vốn một cái ('.TienIch::kyHieu(OrgUnit::tienTeCua((int) $get('../../don_vi_id'))).')')->integer()->minValue(0)->maxValue(999_999_999_999)->required(fn (Get $get): bool => (int) $get('so_luong') > 0),
                    ])
                    ->columns(3)
                    ->default([])
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false),
            ])
            // NhapTonDauKy tu mo giao dich; nam trong giao dich cua Filament thi Laravel khong thu lai duoc.
            ->databaseTransaction(false)
            ->action(function (array $data, Action $action): void {
                /** @var User $nguoi */
                $nguoi = Auth::user();
                $dong = [];

                foreach ($data['dong'] ?? [] as $d) {
                    $dong[(int) $d['bien_the_id']] = ['so_luong' => (int) $d['so_luong'], 'gia_von' => (int) $d['gia_von']];
                }

                try {
                    app(NhapTonDauKy::class)->handle(OrgUnit::query()->whereKey($data['don_vi_id'])->firstOrFail(), $dong, $nguoi);
                } catch (ValidationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Đã ghi tồn đầu kỳ.')->send();
            });
    }

    /**
     * @return list<array{bien_the_id: int, nhan: string, so_luong: int, gia_von: null}>
     */
    private function dongChuaCoTon(int|string|null $donVi): array
    {
        if (blank($donVi)) {
            return [];
        }

        // Cung dieu kien voi NhapTonDauKy: dong ton 0 do cua hang chon hang khong chan.
        return array_values($this->record->bienThe()
            ->whereNotIn('id', DB::table('bien_dong_kho')->where('don_vi_id', $donVi)->select('bien_the_id'))
            ->orderBy('id')
            ->get()
            ->map(fn (BienThe $bienThe): array => ['bien_the_id' => $bienThe->id, 'nhan' => $bienThe->nhan(), 'so_luong' => 0, 'gia_von' => null])
            ->all());
    }
}
