<?php

namespace App\Filament\Resources\BaiViet;

use App\Filament\Resources\BaiViet\Pages\CreateBaiViet;
use App\Filament\Resources\BaiViet\Pages\EditBaiViet;
use App\Filament\Resources\BaiViet\Pages\ListBaiViet;
use App\Filament\Resources\SanPham\Schemas\SanPhamForm;
use App\Models\Anh;
use App\Models\BaiViet;
use App\Models\ChuyenMuc;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Tin tuc va trang tinh (ND-01). Quyen o BaiVietPolicy; khong co xoa han.
 */
class BaiVietResource extends Resource
{
    protected static ?string $model = BaiViet::class;

    protected static ?string $slug = 'bai-viet';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Nội dung';

    protected static ?string $navigationLabel = 'Bài viết';

    protected static ?string $modelLabel = 'bài viết';

    protected static ?string $pluralModelLabel = 'bài viết';

    protected static ?string $recordTitleAttribute = 'tieu_de';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Bài')->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('loai')
                    ->label('Loại')
                    ->options(BaiViet::LOAI)
                    ->default('bai_viet')
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                TextInput::make('tieu_de')
                    ->label('Tiêu đề')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        if (blank($get('duong_dan'))) {
                            $set('duong_dan', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('duong_dan')
                    ->label('Đường dẫn')
                    ->helperText('Chữ không dấu, nối bằng gạch ngang.')
                    ->required()
                    ->maxLength(255)
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.', 'unique' => 'Đường dẫn này đã được dùng, kể cả bài trong thùng rác.'])
                    ->columnSpanFull(),
                Select::make('chuyenMuc')
                    ->label('Chuyên mục')
                    ->relationship('chuyenMuc', 'ten')
                    // shortcut: doc lai bang chuyen muc cho tung muc, nho lai khi co hang tram chuyen muc.
                    ->getOptionLabelFromRecordUsing(fn (ChuyenMuc $record): string => ChuyenMuc::luaChon()[$record->id])
                    ->multiple()
                    ->preload()
                    ->visible(fn (Get $get): bool => $get('loai') === 'bai_viet')
                    ->columnSpanFull(),
                RichEditor::make('noi_dung')
                    ->label('Nội dung')
                    // Tep tai thang vao khung soan nam ngoai kho anh: chi chen anh co san trong kho.
                    ->fileAttachments(false)
                    ->tools([RichEditorTool::make('anhKho')->label('Chèn ảnh từ kho')->icon(Heroicon::OutlinedPhoto)->action()])
                    ->registerActions([self::chenAnh()])
                    ->enableToolbarButtons(['anhKho'])
                    ->columnSpanFull(),
            ]),
            Section::make('Đăng web')->columns(['default' => 1, 'md' => 2])->schema([
                Select::make('trang_thai')
                    ->label('Trạng thái')
                    ->options(BaiViet::TRANG_THAI)
                    ->default('ban_nhap')
                    ->selectablePlaceholder(false)
                    ->required(),
                DateTimePicker::make('dang_luc')
                    ->label('Thời điểm đăng')
                    ->helperText('Để trống là đăng ngay khi chọn "Đã đăng". Giờ tương lai là hẹn giờ.')
                    ->timezone(SanPhamForm::MUI_GIO)
                    ->seconds(false),
                SanPhamForm::chonAnh('anh_dai_dien_id')->label('Ảnh đại diện'),
            ]),
        ]);
    }

    private static function chenAnh(): Action
    {
        return Action::make('anhKho')
            ->label('Chèn ảnh từ kho')
            ->modalHeading('Chèn ảnh từ kho')
            ->modalSubmitActionLabel('Chèn')
            ->schema([SanPhamForm::chonAnh('anh_id')->label('Ảnh')->required()])
            ->action(function (array $arguments, array $data, RichEditor $component): void {
                $anh = Anh::query()->whereKey($data['anh_id'])->firstOrFail();

                $component->runCommands(
                    [EditorCommand::make('insertContent', arguments: [[
                        'type' => 'image',
                        'attrs' => ['src' => $anh->getFirstMediaUrl('tep'), 'alt' => $anh->ten()],
                    ]])],
                    editorSelection: $arguments['editorSelection'] ?? null,
                );
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->stackedOnMobile()
            ->emptyStateHeading('Chưa có bài viết nào')
            ->columns([
                TextColumn::make('tieu_de')->label('Tiêu đề')->searchable()->wrap(),
                TextColumn::make('loai')->label('Loại')->formatStateUsing(fn (string $state): string => BaiViet::LOAI[$state] ?? $state),
                TextColumn::make('trang_thai')
                    ->label('Trạng thái')
                    ->badge()
                    ->state(fn (BaiViet $record): string => $record->trashed() ? 'Trong thùng rác' : self::nhanTrangThai($record))
                    ->color(fn (string $state): string => match ($state) {
                        'Đã đăng' => 'success', 'Hẹn giờ' => 'info', 'Chờ duyệt' => 'warning', 'Trong thùng rác' => 'danger', default => 'gray',
                    }),
                TextColumn::make('dang_luc')->label('Thời điểm đăng')->dateTime('d/m/Y H:i', SanPhamForm::MUI_GIO)->placeholder('—'),
                TextColumn::make('nguoiViet.name')->label('Người viết'),
            ])
            ->filters([
                SelectFilter::make('loai')->label('Loại')->options(BaiViet::LOAI),
                SelectFilter::make('trang_thai')->label('Trạng thái')->options(BaiViet::TRANG_THAI),
                TrashedFilter::make()->label('Thùng rác'),
            ])
            ->recordActions([
                ViewAction::make()->visible(fn (BaiViet $record): bool => ! self::canEdit($record)),
                EditAction::make(),
                DeleteAction::make()->label('Bỏ vào thùng rác'),
                RestoreAction::make()->label('Khôi phục'),
            ]);
    }

    private static function nhanTrangThai(BaiViet $baiViet): string
    {
        return $baiViet->trang_thai === 'da_dang' && $baiViet->dang_luc?->isFuture()
            ? 'Hẹn giờ'
            : (BaiViet::TRANG_THAI[$baiViet->trang_thai] ?? $baiViet->trang_thai);
    }

    /**
     * Mo duoc ca bai trong thung rac de khoi phuc.
     *
     * @return Builder<BaiViet>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return BaiViet::query()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBaiViet::route('/'),
            'create' => CreateBaiViet::route('/create'),
            'edit' => EditBaiViet::route('/{record}/edit'),
        ];
    }
}
