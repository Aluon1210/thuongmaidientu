<?php

namespace App\Modules\Nen\Filament\Pages;

use App\Modules\Nen\Actions\ChamCong as NghiepVu;
use App\Modules\Nen\Models\ChamCong;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\BangCong;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Bang cong cua nhan vien trong pham vi dang lam viec, kem sua gio.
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

    /** Trong = moi nhan vien trong pham vi. */
    #[Url(as: 'nhan-vien')]
    public string $nhanVien = '';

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
        if (in_array($o, ['thang', 'nhanVien'], true)) {
            $this->thang = BangCong::chuanThang($this->thang);
            $this->resetPage();
        }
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
        return $table
            ->query(fn () => ChamCong::query()->trongPhamVi(self::nguoi())->with(['donVi', 'nhanVien'])
                ->whereBetween('vao_luc', BangCong::khoang($this->thang))
                ->when($this->nhanVien !== '', fn ($q) => $q->where('nhan_vien_id', $this->maNhanVien())))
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
