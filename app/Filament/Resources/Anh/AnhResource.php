<?php

namespace App\Filament\Resources\Anh;

use App\Filament\Resources\Anh\Pages\ManageAnh;
use App\Filament\VietHoaChuDau;
use App\Models\AlbumAnh;
use App\Models\Anh;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Http\UploadedFile;
use UnitEnum;

class AnhResource extends Resource
{
    use VietHoaChuDau;

    protected static ?string $model = Anh::class;

    protected static ?string $slug = 'kho-anh';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Hàng hóa';

    protected static ?string $navigationLabel = 'Kho ảnh';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'ảnh';

    protected static ?string $pluralModelLabel = 'kho ảnh';

    /**
     * O tai tep dung chung cho trang Kho anh va nut "tao moi" trong bieu mau san pham.
     * Tep nam tam o dia rieng tu, Anh::taoTuTep chuyen sang kho.
     */
    public static function oTaiTep(): FileUpload
    {
        // PHP cua may chu co the gioi han thap hon 5 MB; ghi dung so that de nguoi dung khong gap loi tai len kho hieu.
        $kb = (int) min(Anh::DUNG_LUONG_KB, UploadedFile::getMaxFilesize() / 1024);

        return FileUpload::make('tep')
            ->label('Tệp ảnh')
            ->helperText('JPG, PNG hoặc WebP, tối đa '.str_replace('.', ',', (string) round($kb / 1024, 1)).' MB và '.Anh::CANH_TOI_DA.' điểm ảnh mỗi cạnh.')
            ->disk('local')
            ->directory('tai-len')
            ->acceptedFileTypes(Anh::LOAI_TEP)
            ->rule('extensions:'.implode(',', Anh::DUOI_TEP))
            ->rule('dimensions:max_width='.Anh::CANH_TOI_DA.',max_height='.Anh::CANH_TOI_DA)
            ->maxSize($kb)
            ->validationMessages([
                'extensions' => 'Chỉ nhận ảnh JPG, PNG hoặc WebP.',
                'dimensions' => 'Mỗi cạnh ảnh tối đa '.Anh::CANH_TOI_DA.' điểm ảnh. Hãy thu nhỏ ảnh rồi tải lại.',
            ])
            ->storeFileNamesIn('ten_goc')
            // Khong cho gui duong dan tep co san tren may chu thay cho tep tai len.
            ->preventFilePathTampering()
            ->required();
    }

    public static function chonAlbum(): Select
    {
        return Select::make('album_anh_id')
            ->label('Album')
            ->placeholder('Không xếp album')
            ->options(fn (): array => AlbumAnh::query()->orderBy('ten')->pluck('ten', 'id')->all());
    }

    public static function moTa(): TextInput
    {
        return TextInput::make('van_ban_thay_the')
            ->label('Chữ mô tả ảnh')
            ->helperText('Đọc cho người không nhìn thấy ảnh.')
            ->maxLength(255);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([self::moTa(), self::chonAlbum()]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['media', 'album']))
            ->defaultSort('id', 'desc')
            // Man hinh hep: moi dong thanh mot the, nut cuoi dong khong bi day ra ngoai khung.
            ->stackedOnMobile()
            ->emptyStateHeading('Không có ảnh nào')
            ->emptyStateDescription('Bấm "Tải ảnh lên" để thêm ảnh, hoặc đổi từ khóa và bộ lọc.')
            ->columns([
                ImageColumn::make('hinh')
                    ->label('Ảnh')
                    ->state(fn (Anh $record): string => $record->getFirstMediaUrl('tep', 'thu_nho'))
                    ->checkFileExistence(false)
                    ->imageSize(64),
                TextColumn::make('ten')
                    ->label('Tên hoặc mô tả')
                    ->state(fn (Anh $record): string => $record->ten())
                    ->searchable(query: fn ($query, string $search) => $query
                        ->where('van_ban_thay_the', 'like', "%{$search}%")
                        ->orWhereHas('media', fn ($media) => $media->where('name', 'like', "%{$search}%"))),
                TextColumn::make('album.ten')->label('Album')->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('album_anh_id')
                    ->label('Album')
                    ->options(fn (): array => AlbumAnh::query()->orderBy('ten')->pluck('ten', 'id')->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->failureNotificationTitle('Không xóa được: ảnh đang dùng cho sản phẩm hoặc bài viết.'),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnh::route('/')];
    }
}
