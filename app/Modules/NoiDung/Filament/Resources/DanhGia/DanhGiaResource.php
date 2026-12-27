<?php

namespace App\Modules\NoiDung\Filament\Resources\DanhGia;

use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Actions\KiemDuyetNoiDung;
use App\Modules\NoiDung\Filament\Resources\BinhLuan\BinhLuanResource;
use App\Modules\NoiDung\Filament\Resources\DanhGia\Pages\ListDanhGia;
use App\Modules\NoiDung\Models\BinhLuan;
use App\Modules\NoiDung\Models\DanhGia;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Duyet va tra loi danh gia san pham (the ND-06). Quyen o DanhGiaPolicy, chi o don vi goc. Khong tao tay.
 */
class DanhGiaResource extends Resource
{
    protected static ?string $model = DanhGia::class;

    protected static ?string $slug = 'danh-gia';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Đánh giá, bình luận';

    protected static ?string $modelLabel = 'đánh giá';

    protected static ?string $pluralModelLabel = 'Đánh giá';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;

    // Tieng Viet khong viet hoa tung chu.
    protected static bool $hasTitleCaseModelLabel = false;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Không có '.static::getModelLabel().' nào')
            ->columns([
                ...static::cotDoiTuong(),
                TextColumn::make('noi_dung')->label('Nội dung')->wrap()
                    ->state(fn (DanhGia|BinhLuan $record): string => $record->noi_dung ?? '(Không viết nội dung)')
                    ->description(fn (DanhGia|BinhLuan $record): ?string => $record->tra_loi === null ? null : 'Cửa hàng trả lời: '.$record->tra_loi),
                // Mo hinh giau email khoi mang va JSON nen lay thang thuoc tinh.
                TextColumn::make('ho_ten')->label('Người gửi')->wrap()->description(fn (DanhGia|BinhLuan $record): ?string => $record->email),
                TextColumn::make('created_at')->label('Gửi lúc')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO),
                TextColumn::make('trang_thai')->label('Trạng thái')->badge()
                    ->formatStateUsing(fn (string $state): string => DanhGia::TRANG_THAI[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'cho_duyet' => 'warning', 'da_duyet' => 'success', default => 'gray',
                    }),
            ])
            ->recordActions([
                self::thaoTac('duyet', fn (DanhGia|BinhLuan $danhGia): bool => $danhGia->trang_thai !== 'da_duyet')
                    ->label('Duyệt')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->action(self::chay(fn (KiemDuyetNoiDung $kiemDuyet, User $nguoi, DanhGia|BinhLuan $danhGia, array $data) => $kiemDuyet->duyet($nguoi, $danhGia, $data['thay']), 'Đã duyệt, '.static::getModelLabel().' hiện trên trang web.')),
                self::thaoTac('tuChoi', fn (DanhGia|BinhLuan $danhGia): bool => $danhGia->trang_thai !== 'tu_choi')
                    ->label('Từ chối')
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->action(self::chay(fn (KiemDuyetNoiDung $kiemDuyet, User $nguoi, DanhGia|BinhLuan $danhGia, array $data) => $kiemDuyet->tuChoi($nguoi, $danhGia, $data['thay']), 'Đã từ chối, '.static::getModelLabel().' không hiện trên trang web.')),
                self::thaoTac('traLoi', fn (DanhGia|BinhLuan $danhGia): bool => $danhGia->trang_thai === 'da_duyet' && $danhGia->tra_loi === null)
                    ->label('Trả lời')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->modalDescription(fn (DanhGia|BinhLuan $record): string => $record->ho_ten.($record instanceof DanhGia ? ' chấm '.$record->so_sao.' sao' : '').($record->noi_dung === null ? '.' : ': '.$record->noi_dung))
                    ->modalSubmitActionLabel('Gửi trả lời')
                    ->schema([
                        Textarea::make('tra_loi')->label('Câu trả lời')->required()->maxLength(1000)->rows(4)
                            ->helperText('Hiện trên trang web. Chỉ trả lời được một lần, không sửa lại được.'),
                    ])
                    ->action(self::chay(fn (KiemDuyetNoiDung $kiemDuyet, User $nguoi, DanhGia|BinhLuan $danhGia, array $data) => $kiemDuyet->traLoi($nguoi, $danhGia, $data['tra_loi']), 'Đã trả lời.')),
            ]);
    }

    /** Muc nay sang ca khi dang o the "Binh luan". */
    public static function getNavigationItemActiveRoutePattern(): string|array
    {
        return [static::getRouteBaseName().'.*', BinhLuanResource::getRouteBaseName().'.*'];
    }

    public static function getPages(): array
    {
        return ['index' => ListDanhGia::route('/')];
    }

    /** @return list<TextColumn> */
    protected static function cotDoiTuong(): array
    {
        return [
            TextColumn::make('sanPham.ten')->label('Sản phẩm')->wrap(),
            TextColumn::make('so_sao')->label('Số sao')->suffix(' ★'),
        ];
    }

    /**
     * Nut dang duoc bam luon coi la hien: nguoi khac vua xu ly truoc thi KiemDuyetNoiDung bao loi,
     * neu khong Filament bo qua nut da an ma khong noi gi.
     *
     * @param  Closure(DanhGia|BinhLuan): bool  $hien
     */
    private static function thaoTac(string $ten, Closure $hien): Action
    {
        return NutDuyet::make($ten)
            // KiemDuyetNoiDung tu mo giao dich.
            ->databaseTransaction(false)
            ->authorize('update')
            ->visible(fn (DanhGia|BinhLuan $record, ListDanhGia $livewire): bool => $hien($record) || collect($livewire->mountedActions)
                ->contains(fn (array $bam): bool => $bam['name'] === $ten && (string) ($bam['context']['recordKey'] ?? '') === (string) $record->getKey()));
    }

    private static function chay(Closure $goi, string $thanhCong): Closure
    {
        return function (DanhGia|BinhLuan $record, array $data, array $arguments, Action $action) use ($goi, $thanhCong): void {
            $data['thay'] = is_string($arguments['thay'] ?? null) ? $arguments['thay'] : null;
            try {
                $goi(app(KiemDuyetNoiDung::class), Auth::user(), $record, $data);
            } catch (ValidationException $loi) {
                if ($thongBao = $loi->errors()['tra_loi'] ?? null) {
                    throw ValidationException::withMessages(['mountedActions.'.$action->getNestingIndex().'.data.tra_loi' => $thongBao]);
                }
                Notification::make()->danger()->title($loi->getMessage())->send();

                return;
            }
            Notification::make()->success()->title($thanhCong)->send();
        };
    }
}
