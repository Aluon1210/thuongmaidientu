<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Modules\BanTaiQuay\Actions\DoiNguoiBan;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Actions\QuyTacDuyet;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use App\Modules\Nen\Support\TienIch;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Doanh so tung nhan vien: don tai quay trong pham vi don vi dang lam viec cua quan ly (khong phai
 * pham vi cua nguoi ban). Gom ca nguoi da nghi hoac chuyen noi khac nhung co don trong ky, de tong
 * khop doanh thu don quay cua pham vi (the BC-01). Cach tinh dung chung voi BC-04, da tru don tra.
 */
class DoanhSoNhanVien extends Page implements HasTable
{
    use CoChonNuoc;
    use InteractsWithTable;

    protected static ?string $slug = 'doanh-so-nhan-vien';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Doanh số nhân viên';

    protected static ?string $title = 'Doanh số nhân viên';

    public static function canAccess(): bool
    {
        return Auth::user()?->can(BaoCaoBanHang::QUYEN_DOANH_SO_THEO_NGUOI_BAN) ?? false;
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /**
     * Sua don ghi nham nguoi ban (the BC-03): go ma don, xem thong tin trong pham vi dang xem, chon
     * nguoi ban moi dang phan cong tai dung cua hang do, xac nhan. Quyen va cac dieu kien that su
     * nam ca trong DoiNguoiBan, nut o day chi la hang rao dau: an voi ai khong co quyen Duyet:ChungTu.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        /** @var User $user */
        $user = Auth::user();

        return [
            $this->chonNuoc(),
            Action::make('doiNguoiBan')
                ->label('Đổi người bán của đơn')
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowPath)
                ->visible(fn (): bool => $user->can(QuyTacDuyet::QUYEN))
                ->modalSubmitActionLabel('Đổi người bán')
                ->schema([
                    TextInput::make('ma_don')->label('Mã đơn')->placeholder('DH000123')->required()->live(onBlur: true),
                    Placeholder::make('thong_tin')
                        ->label('Thông tin đơn')
                        ->content(function (Get $get) use ($user): string {
                            $don = $this->donTheoMa($user, (string) $get('ma_don'));

                            return $don === null
                                ? 'Không tìm thấy đơn.'
                                : "{$don['cua_hang']} · {$don['ngay']} · ".TienIch::tien($don['tong_tien'], OrgUnit::tienTeCua($don['don_vi_id'])).". Người bán hiện tại: {$don['nguoi_ban']}";
                        })
                        ->visible(fn (Get $get): bool => filled($get('ma_don'))),
                    Select::make('nguoi_ban_moi_id')
                        ->label('Người bán mới')
                        ->options(function (Get $get) use ($user): array {
                            $don = $this->donTheoMa($user, (string) $get('ma_don'));

                            return $don === null ? [] : User::query()->where('is_active', true)
                                ->whereKeyNot(array_filter([$don['nguoi_ban_id'], $user->id]))
                                ->whereHas('assignments', fn (Builder $q) => $q->where('org_unit_id', $don['don_vi_id']))
                                ->orderBy('name')->pluck('name', 'id')->all();
                        })
                        ->visible(fn (Get $get): bool => filled($get('ma_don')))
                        ->required(),
                ])
                ->action(function (array $data, Action $action) use ($user): void {
                    $don = $this->donTheoMa($user, (string) ($data['ma_don'] ?? ''));

                    if ($don === null) {
                        Notification::make()->danger()->title('Không tìm thấy đơn.')->send();
                        $action->halt();

                        return;
                    }

                    $nguoiMoi = User::query()->find((int) $data['nguoi_ban_moi_id']);

                    if ($nguoiMoi === null) {
                        Notification::make()->danger()->title('Chọn người bán mới.')->send();
                        $action->halt();

                        return;
                    }

                    try {
                        app(DoiNguoiBan::class)->doi($user, $don['id'], $nguoiMoi);
                    } catch (ValidationException $loi) {
                        Notification::make()->danger()->title((string) collect($loi->errors())->flatten()->first())->persistent()->send();
                        $action->halt();

                        return;
                    } catch (AuthorizationException $loi) {
                        Notification::make()->danger()->title($loi->getMessage())->persistent()->send();
                        $action->halt();

                        return;
                    }

                    Notification::make()->success()->title('Đã đổi người bán.')->send();
                }),
        ];
    }

    /**
     * Don theo ma, chi trong pham vi dang lam viec cua nguoi xem; ngoai pham vi hoac khong co deu tra
     * null, khong de lo don co ton tai.
     *
     * @return array{id: int, don_vi_id: int, cua_hang: string, ngay: string, tong_tien: int, nguoi_ban: string, nguoi_ban_id: int|null}|null
     */
    private function donTheoMa(User $user, string $ma): ?array
    {
        $ma = trim($ma);

        if (! preg_match('/^DH(\d{6,18})\z/i', $ma, $khop) || strcasecmp(TienIch::ma((int) $khop[1]), $ma) !== 0) {
            return null;
        }

        $don = DB::table('don_hang')
            ->join('org_units', 'org_units.id', '=', 'don_hang.don_vi_id')
            ->leftJoin('users', 'users.id', '=', 'don_hang.nguoi_ban_id')
            ->where('don_hang.id', (int) $khop[1])
            ->whereIn('don_hang.don_vi_id', OrgUnit::queryVisibleTo($user)->select('id'))
            ->first([
                'don_hang.id', 'don_hang.don_vi_id', 'don_hang.hoan_thanh_luc', 'don_hang.tong_tien',
                'don_hang.nguoi_ban_id', 'org_units.name as cua_hang', 'users.name as nguoi_ban',
            ]);

        if ($don === null) {
            return null;
        }

        return [
            'id' => (int) $don->id,
            'don_vi_id' => (int) $don->don_vi_id,
            'cua_hang' => (string) $don->cua_hang,
            'ngay' => $don->hoan_thanh_luc === null ? '—' : TienIch::ngay($don->hoan_thanh_luc),
            'tong_tien' => (int) $don->tong_tien,
            'nguoi_ban' => $don->nguoi_ban ?? '—',
            'nguoi_ban_id' => $don->nguoi_ban_id === null ? null : (int) $don->nguoi_ban_id,
        ];
    }

    private static function tienTe(): string
    {
        /** @var User $user */
        $user = Auth::user();

        return PhamViTien::tienTe($user);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => $this->truyVan(['ky' => 'thang-nay']))
            ->emptyStateHeading('Chưa có số liệu nào trong kỳ này.')
            ->defaultSort('tien', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nhân viên')->description(fn (User $record): ?string => $record->ma_nhan_vien),
                TextColumn::make('so_don')->label('Số đơn')->alignEnd()->summarize(Sum::make()->label('Tổng')),
                TextColumn::make('tien')->label('Doanh số')->alignEnd()
                    ->formatStateUsing(fn (mixed $state): string => TienIch::tien((int) $state, self::tienTe()))
                    ->summarize(Sum::make()->label('Tổng')->formatStateUsing(fn (mixed $state): string => TienIch::tien((int) $state, self::tienTe()))),
            ])
            ->filters([
                Filter::make('ky')
                    ->schema(XepHangCuaHang::oKy())
                    // Them cot vao truy van goc; bo loc thuong chi them duoc dieu kien nen phai tu xay lai tu dau.
                    ->baseQuery(fn (Builder $query, array $data): Builder => $this->truyVan($data)),
            ]);
    }

    /**
     * Don tai quay cua cac don vi trong pham vi dang lam viec (khong phai pham vi cua nguoi ban),
     * nguoi ban gom ca ai da nghi hoac chuyen noi khac nhung co don trong ky.
     *
     * @param  array<string, mixed>  $loc
     * @return Builder<User>
     */
    private function truyVan(array $loc): Builder
    {
        /** @var User $user */
        $user = Auth::user();

        $don = PhamViTien::loc(BaoCaoBanHang::donHoanThanh($loc)
            ->whereIn('don_hang.don_vi_id', OrgUnit::queryVisibleTo($user)->select('org_units.id')), $user, 'don_hang.don_vi_id');
        // Nhieu nuoc: nguoi chua ban gi chi liet ke o nuoc ho dang duoc phan cong.
        $nhanVien = User::query()->staffVisibleTo($user)->when(count(PhamViTien::nuocThayDuoc($user)) > 1, fn (Builder $q): Builder => $q
            ->whereHas('assignments', fn (Builder $pc): Builder => PhamViTien::loc($pc, $user, 'org_unit_id')));

        // theoNguoiBan() chi noi so lieu vao dung nguoi duoc dua vao; o day lay toan bo nguoi roi loc
        // lai theo pham vi HOAC co dong gom (co don trong $don), de khong bo sot nguoi da nghi/chuyen.
        return BaoCaoBanHang::theoNguoiBan($don, User::query())
            ->where(fn (Builder $q): Builder => $q
                ->whereIn('users.id', $nhanVien->select('users.id'))
                ->orWhereNotNull('gom.nguoi_ban_id'));
    }
}
