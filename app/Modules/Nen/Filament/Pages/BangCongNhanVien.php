<?php

namespace App\Modules\Nen\Filament\Pages;

use App\Modules\Nen\Actions\ChamCong as NghiepVu;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Filament\Exports\BangCongExporter;
use App\Modules\Nen\Models\ChamCong;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\BangCong;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Bang cong trong pham vi dang lam viec. Chua chon nhan vien: tong thang cua ca cua hang (VH-12).
 * Da chon: tung luot cua nguoi do, kem sua gio.
 */
class BangCongNhanVien extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'bang-cong';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Tổ chức';

    protected static ?string $navigationLabel = 'Bảng công';

    protected static ?string $title = 'Bảng công';

    protected string $view = 'filament.pages.bang-cong';

    #[Url]
    public string $thang = '';

    /** Trong = bang tong ca cua hang. */
    #[Url(as: 'nhan-vien')]
    public string $nhanVien = '';

    /** Trong = cua hang dau tien trong pham vi. */
    #[Url(as: 'cua-hang')]
    public string $cuaHang = '';

    /** @var array<int, array{so_ngay: int, so_phut: int, chua_tan: int, da_sua: int}>|null */
    private ?array $congCuaHang = null;

    public static function canAccess(): bool
    {
        return Auth::user()?->can(NghiepVu::QUYEN) === true;
    }

    public function mount(): void
    {
        $this->thang = BangCong::chuanThang($this->thang);
    }

    public function updated(string $o): void
    {
        if (! in_array($o, ['thang', 'nhanVien', 'cuaHang'], true)) {
            return;
        }

        $this->thang = BangCong::chuanThang($this->thang);
        $this->congCuaHang = null;
        $this->resetPage();

        // Hai che do co bo cot khac nhau: tai lai trang de bang dung lai tu dau.
        if ($o === 'nhanVien') {
            $this->redirect(static::getUrl(array_filter([
                'thang' => $this->thang,
                'nhan-vien' => $this->nhanVien === '' ? null : $this->maNhanVien(),
                'cua-hang' => $this->cuaHang,
            ])));
        }
    }

    /** @return array<int, string> cua hang trong pham vi dang lam viec */
    public function dsCuaHang(): array
    {
        return OrgUnit::queryVisibleTo(self::nguoi())->where('type', OrgUnitType::Store->value)
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** @return array<int, string> nguoi trong pham vi, ke ca nguoi da nghi neu la chu */
    public function dsNhanVien(): array
    {
        $nguoi = self::nguoi();

        return User::query()
            ->where(fn ($q) => $q->whereIn('id', User::query()->staffVisibleTo($nguoi)->select('id'))
                ->when($nguoi->isOwner(), fn ($q) => $q->orWhereIn('id', ChamCong::query()->select('nhan_vien_id'))))
            ->orderBy('name')->get(['id', 'name', 'ma_nhan_vien'])
            ->mapWithKeys(fn (User $u): array => [$u->id => trim("{$u->name} {$u->ma_nhan_vien}")])->all();
    }

    /** @return array{so_ngay: int, so_phut: int}|null */
    public function tong(): ?array
    {
        return $this->nhanVien === '' ? null : BangCong::thang($this->maNhanVien(), $this->thang);
    }

    public function table(Table $table): Table
    {
        if ($this->nhanVien === '') {
            return $this->bangCuaHang($table);
        }

        return $table
            ->query(fn () => ChamCong::query()->trongPhamVi(self::nguoi())->with(['donVi', 'nhanVien'])
                ->whereBetween('vao_luc', BangCong::khoang($this->thang))
                ->where('nhan_vien_id', $this->maNhanVien()))
            ->defaultSort('vao_luc', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Tháng này chưa có lượt chấm công.')
            ->columns([
                TextColumn::make('nhanVien.name')->label('Nhân viên')->description(fn (ChamCong $record): ?string => $record->nhanVien->ma_nhan_vien),
                TextColumn::make('donVi.name')->label('Nơi làm'),
                TextColumn::make('vao_luc')->label('Vào')->dateTime('H:i d/m/Y', BangCong::GIO)->sortable()->tooltip(fn (ChamCong $record): ?string => $record->ip_vao),
                TextColumn::make('ra_luc')->label('Về')->dateTime('H:i d/m/Y', BangCong::GIO)->placeholder('Chưa tan')->tooltip(fn (ChamCong $record): ?string => $record->ip_ra),
                TextColumn::make('so_gio')->label('Số giờ')->alignEnd()->placeholder('—')
                    ->state(fn (ChamCong $record): ?string => $record->ra_luc === null ? null : BangCong::gio((int) $record->soPhut())),
                TextColumn::make('ip_vao')->label('Địa chỉ mạng')->toggleable(isToggledHiddenByDefault: true)
                    ->formatStateUsing(fn (ChamCong $record): string => $record->ip_vao.($record->ip_ra === null ? '' : ' / '.$record->ip_ra)),
            ])
            ->recordActions([$this->suaGio()]);
    }

    private function bangCuaHang(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $cong = $this->congCuaHang();
                $coCong = collect($cong)->contains(fn (array $c): bool => $c['so_phut'] > 0 || $c['so_ngay'] > 0 || $c['chua_tan'] > 0);

                return User::query()->whereKey($coCong ? array_keys($cong) : []);
            })
            ->defaultSort('name')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có công')
            ->recordUrl(fn (User $record): string => static::getUrl(['thang' => $this->thang, 'nhan-vien' => $record->id, 'cua-hang' => $this->maCuaHang()]))
            ->columns([
                TextColumn::make('name')->label('Nhân viên')->description(fn (User $record): ?string => $record->ma_nhan_vien)->sortable(),
                $this->cotCong('so_ngay', 'Số ngày công'),
                $this->cotCong('so_phut', 'Tổng giờ')->formatStateUsing(fn (mixed $state): string => BangCong::gio((int) $state)),
                $this->cotCong('chua_tan', 'Lượt chưa tan'),
                $this->cotCong('da_sua', 'Lượt đã sửa'),
            ])
            ->headerActions([
                ExportAction::make()->label('Xuất Excel')->modelLabel('bảng công')->pluralModelLabel('bảng công')
                    ->exporter(BangCongExporter::class)
                    ->formats([ExportFormat::Xlsx])
                    ->columnMapping(false)
                    ->options(fn (): array => ['donVi' => $this->maCuaHang(), 'thang' => $this->thang])
                    ->fileName(fn (): string => 'bang-cong-'.$this->thang)
                    ->visible(fn (): bool => self::canAccess())
                    ->before(function (ExportAction $action): void {
                        if (! $this->getFilteredTableQuery()?->exists()) {
                            Notification::make()->warning()->title('Chưa có công để xuất.')->send();
                            $action->halt();
                        }
                    }),
            ]);
    }

    private function cotCong(string $ten, string $nhan): TextColumn
    {
        return TextColumn::make($ten)->label($nhan)->alignEnd()
            ->state(fn (User $record): int => $this->congCuaHang()[$record->id][$ten]);
    }

    /** @return array<int, array{so_ngay: int, so_phut: int, chua_tan: int, da_sua: int}> */
    private function congCuaHang(): array
    {
        $donVi = $this->maCuaHang();

        return $this->congCuaHang ??= $donVi === null ? [] : BangCong::cuaHang($donVi, $this->thang);
    }

    /** Ma tren duong dan do nguoi dung go: ngoai pham vi thi tu choi. */
    private function maCuaHang(): ?int
    {
        $ds = $this->dsCuaHang();

        if ($this->cuaHang === '') {
            return array_key_first($ds);
        }

        abort_unless(array_key_exists((int) $this->cuaHang, $ds), 403);

        return (int) $this->cuaHang;
    }

    private function suaGio(): Action
    {
        return Action::make('suaGio')->label('Sửa giờ')->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (ChamCong $record): bool => $record->nhan_vien_id !== Auth::id())
            ->modalHeading(fn (ChamCong $record): string => 'Sửa giờ của '.$record->nhanVien->name)
            ->modalSubmitActionLabel('Lưu')
            ->fillForm(fn (ChamCong $record): array => ['vao_luc' => $record->vao_luc, 'ra_luc' => $record->ra_luc])
            ->schema([
                DateTimePicker::make('vao_luc')->label('Giờ vào')->timezone(BangCong::GIO)->seconds(false)->required(),
                DateTimePicker::make('ra_luc')->label('Giờ về')->timezone(BangCong::GIO)->seconds(false)
                    ->required(fn (ChamCong $record): bool => $record->ra_luc !== null),
                Textarea::make('ly_do')->label('Lý do')->required()->minLength(3)->maxLength(255)->rows(2),
            ])
            ->action(function (ChamCong $record, array $data, Action $action): void {
                try {
                    app(NghiepVu::class)->sua(
                        self::nguoi(), $record->id,
                        CarbonImmutable::parse($data['vao_luc'], 'UTC'),
                        filled($data['ra_luc']) ? CarbonImmutable::parse($data['ra_luc'], 'UTC') : null,
                        $data['ly_do'],
                    );
                } catch (ValidationException $loi) {
                    $dau = 'mountedActions.'.$action->getNestingIndex().'.data.';
                    throw ValidationException::withMessages(collect($loi->errors())->mapWithKeys(fn (array $tb, string $o): array => [$dau.$o => $tb])->all());
                }
                Notification::make()->success()->title('Đã sửa giờ')->send();
            });
    }

    /** Ma tren duong dan do nguoi dung go: ngoai pham vi thi tu choi. */
    private function maNhanVien(): int
    {
        abort_unless(array_key_exists((int) $this->nhanVien, $this->dsNhanVien()), 403);

        return (int) $this->nhanVien;
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
