<?php

namespace App\Modules\BanTaiQuay\Filament\Pages;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\BanTaiQuay\Actions\CaLamViec;
use App\Modules\BanTaiQuay\Actions\HoanTienMat;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use App\Modules\ThanhToan\Models\ThanhToan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Khoan hoan tien mat cua don web da tra truoc: quan ly duyet, thu ngan bam khi da dua tien. Luat o HoanTienMat.
 */
class HoanTienMatQuay extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $slug = 'hoan-tien-mat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Hoàn tiền mặt';

    protected static ?string $title = 'Hoàn tiền mặt';

    protected string $view = 'filament.pages.ca-cho-xac-nhan';

    public static function canAccess(): bool
    {
        $nguoi = Auth::user();

        return $nguoi?->can(QuyTacDuyet::QUYEN) === true || $nguoi?->can(CaLamViec::QUYEN) === true;
    }

    public static function getNavigationBadge(): ?string
    {
        $so = self::truyVan()->count();

        return $so === 0 ? null : (string) $so;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => self::truyVan()
                ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
                ->leftJoin('users', 'users.id', '=', 'don_hang.nguoi_tao_id')
                ->select(['thanh_toan.*', 'don_hang.don_vi_id', 'don_hang.nguoi_tao_id', 'don_hang.ten_nguoi_nhan',
                    'don_hang.so_dien_thoai_nhan', 'don_hang.ghi_chu', 'org_units.name as cua_hang', 'users.name as nguoi_lap']))
            ->defaultSort('thanh_toan.id')
            ->stackedOnMobile()
            // Khach dang doi o quay: duyet xong phai tu hien.
            ->poll('10s')
            ->emptyStateHeading('Không có khoản tiền mặt nào chờ hoàn')
            ->columns([
                TextColumn::make('don_hang_id')->label('Đơn trả')->formatStateUsing(fn (int $state): string => TienIch::ma($state)),
                TextColumn::make('so_tien')->label('Cần hoàn')->alignEnd()->weight('bold')->formatStateUsing(fn (int $state, ThanhToan $record): string => TienIch::tien(-$state, OrgUnit::tienTeCua((int) $record->getAttribute('don_vi_id')))),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'da_duyet' ? 'Đã duyệt, đưa tiền' : 'Chờ duyệt, chưa đưa tiền')
                    ->color(fn (string $state): string => $state === 'da_duyet' ? 'success' : 'warning'),
                TextColumn::make('ten_nguoi_nhan')->label('Khách')->description(fn (ThanhToan $record): ?string => SoDienThoai::hien($record->getAttribute('so_dien_thoai_nhan')))->wrap(),
                TextColumn::make('ghi_chu')->label('Lý do')->wrap(),
                TextColumn::make('cua_hang')->label('Cửa hàng')->wrap(),
                TextColumn::make('nguoi_lap')->label('Người trả hàng'),
                TextColumn::make('created_at')->label('Từ lúc')->dateTime('d/m H:i', SanPhamForm::MUI_GIO),
            ])
            ->recordActions([
                $this->nut('duyet', 'Duyệt', 'success', 'Duyệt xong, thu ngân mới được đưa tiền.')
                    ->visible(fn (ThanhToan $record): bool => $record->trang_thai === 'cho_thanh_toan' && self::duyetDuoc($record)),
                $this->nut('chi', 'Đã đưa tiền mặt cho khách', 'primary', 'Chỉ bấm sau khi đã đưa đủ tiền. Ghi chi vào ca đang mở của bạn, không sửa lại được.')
                    ->visible(fn (ThanhToan $record): bool => $record->trang_thai === 'da_duyet'
                        && self::nguoi()->can(CaLamViec::QUYEN) && (int) $record->getAttribute('don_vi_id') === self::nguoi()->activeUnit()?->id),
                $this->nut('chuyen_khoan', 'Đổi sang chuyển khoản', 'gray', 'Khoản chuyển sang mục Cần hoàn tiền, không đưa tiền mặt.')
                    ->visible(fn (ThanhToan $record): bool => self::duyetDuoc($record)),
                $this->nut('huy', 'Hủy khoản', 'danger', 'Khách sẽ không được hoàn khoản này, hàng đã trả vẫn nằm trong kho. Không hoàn tác được.')
                    ->schema([Textarea::make('ly_do')->label('Lý do hủy')->required()->maxLength(255)->rows(3)])
                    ->visible(fn (ThanhToan $record): bool => self::duyetDuoc($record)),
            ]);
    }

    private function nut(string $viec, string $nhan, string $mau, string $moTa): Action
    {
        return Action::make($viec)->label($nhan)->button()->color($mau)
            ->requiresConfirmation()
            ->modalHeading($nhan.'?')
            ->modalDescription(fn (ThanhToan $record): string => TienIch::ma($record->don_hang_id).' · '.TienIch::tien(-$record->so_tien, OrgUnit::tienTeCua((int) $record->getAttribute('don_vi_id'))).'. '.$moTa)
            ->modalCancelActionLabel('Không')
            // HoanTienMat tu mo giao dich.
            ->databaseTransaction(false)
            ->action(function (ThanhToan $record, array $data) use ($viec, $nhan): void {
                try {
                    $viec === 'chi'
                        ? app(HoanTienMat::class)->chi(self::nguoi(), (int) $record->getKey())
                        : app(HoanTienMat::class)->duyet(self::nguoi(), (int) $record->getKey(), $viec, (string) ($data['ly_do'] ?? ''));
                    Notification::make()->success()->title('Đã ghi: '.mb_strtolower($nhan).'.')->send();
                } catch (ValidationException|AuthorizationException $loi) {
                    Notification::make()->danger()->title($loi->getMessage())->send();
                }
            });
    }

    private static function duyetDuoc(ThanhToan $khoan): bool
    {
        return app(QuyTacDuyet::class)->duocDuyet(
            self::nguoi(), OrgUnit::query()->findOrFail((int) $khoan->getAttribute('don_vi_id')), (int) $khoan->getAttribute('nguoi_tao_id'),
        );
    }

    /** @return Builder<ThanhToan> nguoi duyet thay pham vi duyet duoc, thu ngan thay cua hang dang lam */
    private static function truyVan(): Builder
    {
        $q = ThanhToan::query()->join('don_hang', 'don_hang.id', '=', 'thanh_toan.don_hang_id')
            ->where('thanh_toan.hinh_thuc', 'tien_mat')->where('thanh_toan.so_tien', '<', 0)
            ->whereIn('thanh_toan.trang_thai', ['cho_thanh_toan', 'da_duyet']);

        return self::nguoi()->can(QuyTacDuyet::QUYEN)
            ? app(QuyTacDuyet::class)->locDuyetDuoc($q, self::nguoi(), 'don_hang.don_vi_id', [])
            : $q->where('don_hang.don_vi_id', self::nguoi()->activeUnit()?->id);
    }

    private static function nguoi(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
