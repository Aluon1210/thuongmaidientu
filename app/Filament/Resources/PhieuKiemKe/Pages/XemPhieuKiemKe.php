<?php

namespace App\Filament\Resources\PhieuKiemKe\Pages;

use App\Actions\KiemKe;
use App\Filament\Resources\PhieuKiemKe\PhieuKiemKeResource;
use App\Filament\Resources\PhieuNhapHang\PhieuNhapHangResource;
use App\Models\BienThe;
use App\Models\ChiTietPhieuKiemKe;
use App\Models\PhieuKiemKe;
use App\Modules\Nen\Models\User;
use App\Support\ChoDuyet;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * Mot phieu kiem ke: dem (o quet, nhap so), xem, gui, duyet. Cung mot bang cho moi vai tro.
 */
class XemPhieuKiemKe extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = PhieuKiemKeResource::class;

    /** Dong duoi o quet: mon vua quet va tong da dem. */
    #[Locked]
    public string $vuaQuet = '';

    #[Locked]
    public bool $duocXet = false;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(PhieuKiemKeResource::canView($this->phieu()), 403);
        $this->tinhQuyenXet();
    }

    public function getTitle(): string
    {
        return PhieuKiemKe::LOAI[$this->phieu()->loai].' #'.$this->phieu()->id.' · '.$this->phieu()->donVi->name;
    }

    public function getSubheading(): ?string
    {
        $phieu = $this->phieu();

        if ($phieu->trang_thai === 'cho_duyet') {
            return 'Chờ người có quyền duyệt. Tồn kho chưa đổi.';
        }
        if ($phieu->trang_thai !== 'ban_nhap' || $phieu->ly_do_tu_choi === null) {
            return null;
        }

        return 'Bị từ chối bởi '.$phieu->nguoiDuyet?->name.': '.$phieu->ly_do_tu_choi.'. Mặt hàng lệch đã bị xóa số đếm, hãy đếm lại.';
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.resources.phieu-kiem-ke.quet')
                ->viewData(fn (): array => ['vuaQuet' => $this->vuaQuet])
                ->visible(fn (): bool => $this->demDuoc()),
            Section::make()->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('xem_trang_thai')->label('Trạng thái')->badge()
                    ->state(fn (): string => PhieuKiemKe::TRANG_THAI[$this->phieu()->trang_thai])
                    ->color(fn (): string => PhieuKiemKeResource::MAU[$this->phieu()->trang_thai]),
                TextEntry::make('xem_chua_dem')->label('Chưa đếm')
                    ->state(fn (): string => $this->soChuaDem().' / '.$this->phieu()->chiTiet()->count().' mặt hàng'),
                TextEntry::make('xem_lech')->label('Lệch')->state(fn (): string => $this->dongLech()->count().' mặt hàng'),
                TextEntry::make('xem_nguoi_lap')->label('Người lập')
                    ->state(fn (): string => $this->phieu()->nguoiTao?->name.' · '.$this->phieu()->created_at?->timezone(PhieuNhapHangResource::GIO)->format('d/m H:i')),
                TextEntry::make('xem_ghi_chu')->label('Ghi chú')->state(fn (): ?string => $this->phieu()->ghi_chu)
                    ->visible(fn (): bool => filled($this->phieu()->ghi_chu))->columnSpanFull(),
            ]),
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ChiTietPhieuKiemKe::query()->where('phieu_kiem_ke_id', $this->phieu()->id)->with('bienThe.sanPham'))
            ->defaultSort('id')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có mặt hàng nào')
            ->emptyStateDescription('Quét mã để thêm mặt hàng vào phiếu.')
            ->columns([
                TextColumn::make('bienThe.sanPham.ten')->label('Hàng')->wrap()
                    ->description(fn (ChiTietPhieuKiemKe $record): string => $record->bienThe->nhan())
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('bienThe', fn (Builder $q) => $q
                        ->where('ma_hang', 'like', "%{$search}%")
                        ->orWhere('ma_vach', 'like', "%{$search}%")
                        ->orWhereHas('sanPham', fn (Builder $q) => $q->where('ten', 'like', "%{$search}%")))),
                TextColumn::make('so_luong_dem')->label('Đếm được')->placeholder('Chưa đếm')->alignEnd()->weight('bold'),
                TextColumn::make('he_thong')->label('Hệ thống')->alignEnd()
                    ->state(fn (ChiTietPhieuKiemKe $record): int => $record->so_luong_he_thong_luc_dem ?? $record->so_luong_he_thong),
                TextColumn::make('chenh')->label('Chênh')->alignEnd()->placeholder('—')
                    ->state(fn (ChiTietPhieuKiemKe $record): ?string => $record->chenhLech() === null ? null : sprintf('%+d', $record->chenhLech()))
                    ->color(fn (?string $state): ?string => match (true) {
                        $state === null, (int) $state === 0 => null,
                        (int) $state < 0 => 'danger',
                        default => 'warning',
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->filters([
                SelectFilter::make('xem')->label('Hiện')->placeholder('Mọi mặt hàng')
                    ->options(['chua_dem' => 'Chưa đếm', 'da_dem' => 'Đã đếm', 'lech' => 'Lệch'])
                    ->default(fn (): ?string => $this->phieu()->trang_thai === 'cho_duyet' ? 'lech' : null)
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'chua_dem' => $query->whereNull('so_luong_dem'),
                        'da_dem' => $query->whereNotNull('so_luong_dem'),
                        'lech' => $query->whereNotNull('so_luong_dem')->whereColumn('so_luong_dem', '<>', 'so_luong_he_thong_luc_dem'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('nhapSo')
                    ->label('Nhập số')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->databaseTransaction(false)
                    ->visible(fn (): bool => $this->demDuoc())
                    ->modalHeading(fn (ChiTietPhieuKiemKe $record): string => PhieuNhapHangResource::tenHang($record->bienThe))
                    ->modalDescription(fn (ChiTietPhieuKiemKe $record): string => 'Đang ghi: '.($record->so_luong_dem ?? 'chưa đếm'))
                    ->modalSubmitActionLabel('Ghi số')
                    ->fillForm(fn (ChiTietPhieuKiemKe $record): array => ['so_cu' => $record->so_luong_dem])
                    ->schema([
                        Hidden::make('so_cu'),
                        TextInput::make('so')->label('Số vừa đếm')->integer()->minValue(0)->maxValue(1_000_000)->required(),
                    ])
                    ->action(fn (ChiTietPhieuKiemKe $record, array $data) => $this->nhapSo($record->bien_the_id, $data['so_cu'], (int) $data['so'])),
                Action::make('boDem')
                    ->label('Bỏ đếm')
                    ->color('gray')
                    ->databaseTransaction(false)
                    ->visible(fn (ChiTietPhieuKiemKe $record): bool => $record->so_luong_dem !== null && $this->demDuoc())
                    ->requiresConfirmation()
                    ->modalDescription('Dòng này trở về "chưa đếm", tồn của mặt hàng sẽ giữ nguyên.')
                    ->fillForm(fn (ChiTietPhieuKiemKe $record): array => ['so_cu' => $record->so_luong_dem])
                    ->schema([Hidden::make('so_cu')])
                    ->action(fn (ChiTietPhieuKiemKe $record, array $data) => $this->nhapSo($record->bien_the_id, $data['so_cu'], null)),
            ]);
    }

    /**
     * Goi tu o quet. Tim ma vach truoc roi ma hang (nhu man hinh phieu nhap); cong o may chu.
     * $luot chi de moi lan quet la mot loi goi rieng (xem quet.blade.php).
     */
    public function quet(string $ma, int $luot = 0): void
    {
        $ma = trim($ma);
        $bienThe = $ma === '' ? null : (BienThe::query()->where('ma_vach', $ma)->first() ?? BienThe::query()->where('ma_hang', $ma)->first());

        if ($bienThe === null) {
            $this->vuaQuet = "Không có mặt hàng nào mang mã \"{$ma}\".";
            Notification::make()->danger()->title($this->vuaQuet)->persistent()->send();

            return;
        }

        $this->ghi(function (KiemKe $kiemKe, User $nguoi, int $id) use ($bienThe): void {
            $kiemKe->congSoDem($nguoi, $id, $bienThe->id);
            $tong = $this->phieu()->chiTiet()->where('bien_the_id', $bienThe->id)->value('so_luong_dem');
            $this->vuaQuet = 'Vừa quét: '.PhieuNhapHangResource::tenHang($bienThe->load('sanPham')).' · đã đếm '.$tong;
        });
    }

    private function nhapSo(int $bienThe, mixed $cu, ?int $moi): void
    {
        $cu = $cu === null ? null : (int) $cu;

        $this->ghi(function (KiemKe $kiemKe, User $nguoi, int $id) use ($bienThe, $cu, $moi): void {
            // Dem lai ra dung so cu: bo roi ghi lai de lay so he thong luc nay.
            if ($moi !== null && $moi === $cu) {
                $kiemKe->ghiSoDem($nguoi, $id, [$bienThe => null], [$bienThe => $cu]);
                $cu = null;
            }
            $kiemKe->ghiSoDem($nguoi, $id, [$bienThe => $moi], [$bienThe => $cu]);
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->nutGui(),
            Action::make('huy')
                ->label('Hủy phiếu')
                ->color('gray')
                ->databaseTransaction(false)
                ->visible(fn (): bool => $this->demDuoc())
                ->requiresConfirmation()
                ->modalDescription('Số đã đếm không được dùng nữa. Tồn kho giữ nguyên.')
                ->action(fn () => $this->ghi(fn (KiemKe $k, User $u, int $id) => $k->huy($u, $id), 'Đã hủy phiếu.')),
            $this->nutXet('duyet')
                ->label('Duyệt')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modalDescription('Cộng phần chênh lệch dưới đây vào tồn kho và ghi sổ kho. Không sửa được nữa.')
                ->action(fn (array $data, Action $action) => $this->khiChuaDoi($data['dau'], $action, fn (KiemKe $k, User $u, int $id) => $k->duyet($u, $id), 'Đã duyệt, tồn kho đã cập nhật.')),
            $this->nutXet('tuChoi')
                ->label('Từ chối')
                ->color('danger')
                ->modalDescription('Phiếu trở về bản nháp, mặt hàng lệch bị xóa số đếm để đếm lại.')
                ->schema(fn (): array => [Hidden::make('dau'), $this->danhSachLech(), Textarea::make('ly_do')->label('Lý do')->required()->maxLength(255)])
                ->action(fn (array $data, Action $action) => $this->khiChuaDoi($data['dau'], $action, fn (KiemKe $k, User $u, int $id) => $k->tuChoi($u, $id, $data['ly_do']), 'Đã từ chối, phiếu trở về bản nháp.')),
        ];
    }

    private function nutGui(): Action
    {
        return Action::make('gui')
            ->label('Gửi')
            ->icon(Heroicon::OutlinedPaperAirplane)
            ->databaseTransaction(false)
            ->visible(fn (): bool => $this->demDuoc())
            ->modalHeading('Gửi phiếu kiểm kê')
            ->modalDescription(fn (): string => ($this->dongLech()->exists()
                ? 'Các mặt hàng lệch dưới đây phải được duyệt mới vào tồn.'
                : 'Không mặt hàng nào lệch, phiếu sẽ hoàn thành ngay.')
                .($this->soChuaDem() > 0 ? ' Còn '.$this->soChuaDem().' mặt hàng chưa đếm, tồn của chúng giữ nguyên.' : ''))
            ->modalSubmitActionLabel(fn (): string => $this->dongLech()->exists() ? 'Gửi duyệt' : 'Hoàn thành')
            ->fillForm(fn (): array => ['dau' => $this->dauVanTay()])
            ->schema(fn (): array => [Hidden::make('dau'), $this->danhSachLech()])
            ->action(fn (array $data, Action $action) => $this->khiChuaDoi($data['dau'], $action, fn (KiemKe $k, User $u, int $id) => ChoDuyet::bao($k->gui($u, $id)), 'Đã gửi phiếu.'));
    }

    private function nutXet(string $ten): Action
    {
        return Action::make($ten)
            ->databaseTransaction(false)
            ->visible(fn (): bool => $this->duocXet)
            ->fillForm(fn (): array => ['dau' => $this->dauVanTay()])
            ->schema(fn (): array => [Hidden::make('dau'), $this->danhSachLech()]);
    }

    /** Danh sach lech trong hop xac nhan. Khong co gia von. */
    private function danhSachLech(): RepeatableEntry
    {
        return RepeatableEntry::make('lech')
            ->label('Mặt hàng lệch')->hiddenLabel()
            ->visible(fn (): bool => $this->dongLech()->exists())
            ->state(fn (): array => $this->dongLech()->with('bienThe.sanPham')->get()->map(fn (ChiTietPhieuKiemKe $d): array => [
                'hang' => PhieuNhapHangResource::tenHang($d->bienThe),
                'he_thong' => $d->so_luong_he_thong_luc_dem,
                'dem' => $d->so_luong_dem,
                'chenh' => sprintf('%+d', $d->chenhLech()),
            ])->all())
            ->columns(['default' => 3, 'md' => 6])
            ->schema([
                TextEntry::make('hang')->label('Hàng')->columnSpan(['default' => 3, 'md' => 3]),
                TextEntry::make('he_thong')->label('Hệ thống'),
                TextEntry::make('dem')->label('Đếm được'),
                TextEntry::make('chenh')->label('Chênh'),
            ]);
    }

    /** Nguoi dung chi gui, duyet dung danh sach da thay trong hop. */
    private function khiChuaDoi(string $dau, Action $action, Closure $goi, string $thanhCong): void
    {
        if ($dau !== $this->dauVanTay()) {
            Notification::make()->danger()->title('Số đếm vừa đổi. Xem lại danh sách lệch rồi bấm lại.')->persistent()->send();
            $action->cancel();
        }

        $this->ghi($goi, $thanhCong);
    }

    /** Goi KiemKe, bao loi bang cau cua may chu, roi nap lai phieu. */
    private function ghi(Closure $goi, ?string $thanhCong = null): void
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        try {
            $kq = $goi(app(KiemKe::class), $nguoi, $this->phieu()->id);

            if ($thanhCong !== null) {
                Notification::make()->success()->title($thanhCong)->send();
            }
            if ($kq instanceof PhieuKiemKe && $kq->canhBao !== []) {
                Notification::make()->warning()->title('Không còn đủ hàng cho đơn trực tuyến')
                    ->body(implode(' ', $kq->canhBao))->persistent()->send();
            }
        } catch (ValidationException $loi) {
            $this->vuaQuet = '';
            Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
        }

        $this->phieu()->refresh();
        $this->tinhQuyenXet();
    }

    private function tinhQuyenXet(): void
    {
        /** @var User $nguoi */
        $nguoi = Auth::user();

        $this->duocXet = app(KiemKe::class)->duocDuyet($nguoi, $this->phieu());
    }

    private function demDuoc(): bool
    {
        return PhieuKiemKeResource::demDuoc($this->phieu());
    }

    private function soChuaDem(): int
    {
        return $this->phieu()->chiTiet()->whereNull('so_luong_dem')->count();
    }

    /** @return HasMany<ChiTietPhieuKiemKe, PhieuKiemKe> */
    private function dongLech(): HasMany
    {
        return $this->phieu()->chiTiet()->whereNotNull('so_luong_dem')->whereColumn('so_luong_dem', '<>', 'so_luong_he_thong_luc_dem');
    }

    private function dauVanTay(): string
    {
        return md5($this->phieu()->chiTiet()->get(['bien_the_id', 'so_luong_dem', 'so_luong_he_thong_luc_dem'])->toJson());
    }

    private function phieu(): PhieuKiemKe
    {
        /** @var PhieuKiemKe $phieu */
        $phieu = $this->getRecord();

        return $phieu;
    }
}
