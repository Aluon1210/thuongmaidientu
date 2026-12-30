<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * BC-02: quan ly (chinh cua hang hoac cap tren) chia chi tieu da duoc dat cho cua hang cho tung
 * nhan vien dang phan cong tai do, ke ca chia cho chinh minh. Khong chan khi tong vuot chi tieu
 * cua hang, chi canh bao.
 */
class ChiaChiTieuNhanVien extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'chia-chi-tieu-nhan-vien';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Chia chỉ tiêu nhân viên';

    protected static ?string $title = 'Chia chỉ tiêu nhân viên';

    protected string $view = 'filament.pages.chia-chi-tieu-nhan-vien';

    #[Url(as: 'cua-hang')]
    public string $donVi = '';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(BaoCaoBanHang::QUYEN_DAT_CHI_TIEU_THANG) ?? false;
    }

    public function mount(): void
    {
        if ($this->donVi === '') {
            $dau = $this->dsCuaHang()->first();
            $this->donVi = $dau === null ? '' : (string) $dau->id;
        }
    }

    /** @return Collection<int, OrgUnit> */
    public function dsCuaHang(): Collection
    {
        return OrgUnit::queryVisibleTo(self::nguoi())->where('type', OrgUnitType::Store)->orderBy('name')->get(['id', 'name']);
    }

    public function donViDangChon(): ?OrgUnit
    {
        $id = (int) $this->donVi;

        return $id > 0 ? $this->dsCuaHang()->firstWhere('id', $id) : null;
    }

    public function tienTe(): string
    {
        return OrgUnit::tienTeCua($this->donViDangChon()?->id);
    }

    /** @return array{chi_tieu: ?int, da_chia: int} */
    public function tongHop(): array
    {
        $donVi = $this->donViDangChon();

        if ($donVi === null) {
            return ['chi_tieu' => null, 'da_chia' => 0];
        }

        return [
            'chi_tieu' => BaoCaoBanHang::chiTieuCuaHang($donVi, self::thang()),
            'da_chia' => (int) DB::table('chi_tieu_thang')
                ->whereDate('thang', self::thang()->timezone('Asia/Ho_Chi_Minh')->startOfMonth()->toDateString())
                ->where('don_vi_id', $donVi->id)->whereNotNull('nhan_vien_id')->sum('so_tien'),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->nhanVienTaiCuaHang())
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Chọn một cửa hàng trong phạm vi để chia chỉ tiêu.')
            ->columns([
                TextColumn::make('name')->label('Nhân viên')
                    ->description(fn (User $record): ?string => $this->conLamTaiDay($record) ? $record->ma_nhan_vien : trim(($record->ma_nhan_vien ?? '').' · đã chuyển khỏi cửa hàng')),
                TextColumn::make('chi_tieu')->label('Đã chia tháng này')->alignEnd()
                    ->state(fn (User $record): ?int => $this->donViDangChon() === null ? null : BaoCaoBanHang::chiTieuCuaNguoiTaiCuaHang($record, $this->donViDangChon(), self::thang()))
                    ->formatStateUsing(fn (?int $state): string => $state === null ? 'Chưa chia' : TienIch::tien($state, $this->tienTe())),
            ])
            ->recordActions([$this->chia()]);
    }

    /** Nguoi nay con dang phan cong tai cua hang dang chon khong (nguoi da chuyen di van hien o bang de quan ly hieu vi sao tong lech). */
    private function conLamTaiDay(User $record): bool
    {
        $donVi = $this->donViDangChon();

        return $donVi !== null && $donVi->assignments()->where('model_id', $record->id)->where('model_type', (new User)->getMorphClass())->exists();
    }

    private function chia(): Action
    {
        return Action::make('chia')->label('Chia chỉ tiêu')->icon(Heroicon::OutlinedPencilSquare)
            ->visible(fn (User $record): bool => $this->conLamTaiDay($record))
            ->modalHeading(fn (User $record): string => 'Chia chỉ tiêu tháng này cho '.$record->name)
            ->modalSubmitActionLabel('Lưu')
            ->fillForm(fn (User $record): array => ['so_tien' => $this->donViDangChon() === null ? null : BaoCaoBanHang::chiTieuCuaNguoiTaiCuaHang($record, $this->donViDangChon(), self::thang())])
            ->schema([
                TextInput::make('so_tien')->label(fn (): string => 'Phần chia ('.TienIch::kyHieu($this->tienTe()).')')->integer()->minValue(0)->maxValue(1_000_000_000_000)->suffix(fn (): string => TienIch::kyHieu($this->tienTe()))->required(),
            ])
            ->action(function (User $record, array $data): void {
                $donVi = $this->donViDangChon();
                abort_if($donVi === null, 403);

                try {
                    BaoCaoBanHang::chiaChiTieuChoNhanVien(self::nguoi(), $donVi, $record, self::thang(), (int) $data['so_tien']);
                } catch (AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();

                    return;
                }

                $tong = $this->tongHop();
                if ($tong['chi_tieu'] !== null && $tong['da_chia'] > $tong['chi_tieu']) {
                    Notification::make()->warning()->title('Đã lưu, nhưng tổng đã chia vượt chỉ tiêu cửa hàng')->send();
                } else {
                    Notification::make()->success()->title('Đã lưu phần chia')->send();
                }
            });
    }

    /** @return Builder<User> */
    private function nhanVienTaiCuaHang(): Builder
    {
        $donVi = $this->donViDangChon();

        if ($donVi === null) {
            return User::query()->whereRaw('1 = 0');
        }

        $dangLam = $donVi->assignments()->where('model_type', (new User)->getMorphClass())->select('model_id');
        $daChia = DB::table('chi_tieu_thang')
            ->whereDate('thang', self::thang()->timezone('Asia/Ho_Chi_Minh')->startOfMonth()->toDateString())
            ->where('don_vi_id', $donVi->id)->whereNotNull('nhan_vien_id')->select('nhan_vien_id');

        return User::query()->where(fn (Builder $q): Builder => $q->whereIn('id', $dangLam)->orWhereIn('id', $daChia))->orderBy('name');
    }

    private static function thang(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Ho_Chi_Minh');
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
