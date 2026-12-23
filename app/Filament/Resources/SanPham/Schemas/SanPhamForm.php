<?php

namespace App\Filament\Resources\SanPham\Schemas;

use App\Filament\Resources\Anh\AnhResource;
use App\Models\Anh;
use App\Models\NhomHang;
use App\Models\SanPham;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SanPhamForm
{
    public const MUI_GIO = 'Asia/Ho_Chi_Minh';

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông tin')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('ten')
                        ->label('Tên sản phẩm')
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
                        ->validationMessages(['regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.', 'unique' => 'Đường dẫn này đã được dùng.']),
                    Select::make('nhom_hang_id')
                        ->label('Nhóm hàng')
                        ->options(fn (): array => NhomHang::luaChon())
                        ->searchable(),
                    Select::make('thue_suat')
                        ->label('Thuế suất giá trị gia tăng')
                        ->helperText('Giá bán đã gồm thuế.')
                        ->options(SanPham::THUE_SUAT)
                        ->default('10')
                        ->required(),
                    TextInput::make('so_thang_bao_hanh')
                        ->label('Bảo hành (tháng)')
                        ->helperText('0 là không bảo hành.')
                        ->integer()
                        ->minValue(0)
                        ->maxValue(600)
                        ->default(0)
                        ->required(),
                    Toggle::make('dang_hoat_dong')
                        ->label('Còn kinh doanh')
                        ->default(true)
                        ->inline(false),
                    Textarea::make('mo_ta')
                        ->label('Mô tả')
                        ->rows(4)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                ]),

            Section::make('Đăng web')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Select::make('trang_thai')
                        ->label('Trạng thái')
                        ->options(SanPham::TRANG_THAI)
                        ->default('ban_nhap')
                        ->selectablePlaceholder(false)
                        ->required(),
                    DateTimePicker::make('dang_luc')
                        ->label('Thời điểm đăng')
                        ->helperText('Để trống là đăng ngay khi chọn "Đã đăng".')
                        ->timezone(self::MUI_GIO)
                        ->seconds(false),
                ]),

            Section::make('Ảnh')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    self::chonAnh('anh_dai_dien_id')->label('Ảnh đại diện'),
                    // Luu vao san_pham_anh kem thu tu; EditSanPham nap san du lieu.
                    Repeater::make('bo_anh')
                        ->label('Bộ ảnh (kéo để sắp thứ tự)')
                        ->schema([self::chonAnh('anh_id')->label('Ảnh')->hiddenLabel()->required()->distinct()])
                        ->defaultItems(0)
                        ->reorderable()
                        ->addActionLabel('Thêm ảnh vào bộ')
                        ->dehydrated(false)
                        ->saveRelationshipsUsing(function (SanPham $record, ?array $state): void {
                            $thuTu = 0;
                            $record->boAnh()->sync(collect($state ?? [])
                                ->pluck('anh_id')
                                ->filter()
                                ->mapWithKeys(function (int|string $anh) use (&$thuTu): array {
                                    return [(int) $anh => ['thu_tu' => $thuTu++]];
                                })
                                ->all());
                        }),
                ]),

            Section::make('Biến thể')
                ->columnSpanFull()
                ->columns(2)
                ->description('Thứ được bán và lưu kho. Sản phẩm không có thuộc tính thì có đúng một biến thể. Đã lưu thì không xóa được, chỉ tắt "Đang bán".')
                ->schema([
                    TextInput::make('ten_thuoc_tinh_1')
                        ->label('Tên thuộc tính 1')
                        ->placeholder('Màu')
                        ->maxLength(50)
                        ->requiredWith('ten_thuoc_tinh_2')
                        ->live(onBlur: true),
                    TextInput::make('ten_thuoc_tinh_2')
                        ->label('Tên thuộc tính 2')
                        ->placeholder('Kích cỡ')
                        ->maxLength(50)
                        ->live(onBlur: true),
                    self::bienThe(),
                ]),
        ]);
    }

    private static function bienThe(): Repeater
    {
        // Thuoc tinh khong dat ten thi khong giu gia tri.
        $chuanHoa = function (array $data, Get $get): array {
            foreach ([1, 2] as $i) {
                if (blank($get("ten_thuoc_tinh_{$i}"))) {
                    $data["thuoc_tinh_{$i}"] = null;
                }
            }

            return $data;
        };

        return Repeater::make('bienThe')
            ->hiddenLabel()
            ->relationship()
            ->columnSpanFull()
            ->columns(3)
            ->schema([
                TextInput::make('ma_hang')
                    ->label('Mã hàng')
                    ->required()
                    ->maxLength(50)
                    ->distinct()
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['unique' => 'Mã hàng này đã được dùng.', 'distinct' => 'Mã hàng bị lặp.']),
                TextInput::make('ma_vach')
                    ->label('Mã vạch')
                    ->maxLength(50)
                    ->distinct()
                    ->unique(ignoreRecord: true)
                    ->validationMessages(['unique' => 'Mã vạch này đã được dùng.', 'distinct' => 'Mã vạch bị lặp.']),
                TextInput::make('gia_ban')
                    ->label('Giá bán (đ)')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(999_999_999_999),
                TextInput::make('thuoc_tinh_1')
                    ->label(fn (Get $get): string => (string) ($get('../../ten_thuoc_tinh_1') ?: 'Thuộc tính 1'))
                    ->visible(fn (Get $get): bool => filled($get('../../ten_thuoc_tinh_1')))
                    ->required()
                    ->maxLength(50),
                TextInput::make('thuoc_tinh_2')
                    ->label(fn (Get $get): string => (string) ($get('../../ten_thuoc_tinh_2') ?: 'Thuộc tính 2'))
                    ->visible(fn (Get $get): bool => filled($get('../../ten_thuoc_tinh_2')))
                    ->required()
                    ->maxLength(50),
                self::chonAnh('anh_id')->label('Ảnh riêng'),
                Toggle::make('dang_hoat_dong')
                    ->label('Đang bán')
                    ->default(true),
            ])
            ->minItems(1)
            ->defaultItems(1)
            ->reorderable(false)
            ->cloneable()
            ->addActionLabel('Thêm biến thể')
            // Dong da luu khong co nut xoa; may chu cung tu choi (BienThe::deleting).
            ->deleteAction(fn (Action $action): Action => $action->visible(
                fn (array $arguments): bool => ! str_starts_with((string) ($arguments['item'] ?? ''), 'record-'),
            ))
            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                $toHop = collect((array) $value)->map(fn (array $dong): string => mb_strtolower(implode('|', array_map(
                    fn (int $i): string => filled($get("ten_thuoc_tinh_{$i}")) ? trim((string) ($dong["thuoc_tinh_{$i}"] ?? '')) : '',
                    [1, 2],
                ))));

                if ($toHop->duplicates()->isNotEmpty()) {
                    $fail(filled($get('ten_thuoc_tinh_1'))
                        ? 'Có hai biến thể trùng tổ hợp thuộc tính.'
                        : 'Sản phẩm không có thuộc tính chỉ được có một biến thể.');
                }
            })
            ->mutateRelationshipDataBeforeCreateUsing($chuanHoa)
            ->mutateRelationshipDataBeforeSaveUsing($chuanHoa);
    }

    /**
     * Chon anh co san trong kho hoac tai anh moi ngay tai cho.
     */
    private static function chonAnh(string $ten): Select
    {
        return Select::make($ten)
            ->options(fn (): array => Anh::luaChon())
            ->allowHtml()
            ->searchable()
            ->createOptionForm([AnhResource::oTaiTep(), AnhResource::moTa()])
            ->createOptionAction(fn (Action $action): Action => $action
                ->label('Tải ảnh mới')
                ->modalHeading('Tải ảnh mới')
                ->modalSubmitActionLabel('Lưu ảnh')
                ->authorize(fn (): bool => Gate::allows('create', Anh::class)))
            ->createOptionUsing(fn (array $data): int => Anh::taoTuTep(
                $data['tep'],
                $data['van_ban_thay_the'] ?? null,
                ten: $data['ten_goc'] ?? null,
            )->id);
    }
}
