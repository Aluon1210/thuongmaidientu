<?php

namespace App\Filament\Resources\SanPham\Schemas;

use App\Filament\Resources\Anh\AnhResource;
use App\Filament\Resources\SanPham\Pages\CreateSanPham;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Models\Anh;
use App\Models\BienThe;
use App\Models\GiaBanTheoNuoc;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\NoiDung\Filament\Forms\KhungSoan;
use App\Support\ToHopBienThe;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Html;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Size;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class SanPhamForm
{
    public const MUI_GIO = 'Asia/Ho_Chi_Minh';

    /** Hai cot nhu trang soan cua WordPress; man hinh hep thi cot phu xuong duoi. */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Group::make([
                self::tenVaMoTa(),
                self::duLieuSanPham(),
                self::seo(),
            ])->columnSpan(['lg' => 2]),
            Group::make([
                self::hopDang(),
                self::hopNhomHang(),
                self::hopAnhDaiDien(),
                self::hopAlbum(),
            ])->columnSpan(['lg' => 1]),
        ]);
    }

    private static function tenVaMoTa(): Section
    {
        return Section::make()->schema([
            TextInput::make('ten')
                ->label('Tên sản phẩm')
                ->required()
                ->maxLength(255)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                    if (blank($get('duong_dan'))) {
                        $set('duong_dan', self::duongDanTrong(Str::slug((string) $state)));
                    }
                }),
            TextInput::make('duong_dan')
                ->label('Đường dẫn')
                ->prefix('/san-pham/')
                ->helperText('Tự tạo từ tên. Chữ không dấu, nối bằng gạch ngang.')
                ->required()
                ->maxLength(255)
                ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                ->unique(ignoreRecord: true)
                ->validationMessages(['regex' => 'Đường dẫn chỉ gồm chữ thường không dấu, số và gạch ngang.', 'unique' => 'Đường dẫn này đã được dùng.']),
            KhungSoan::make('mo_ta', baiViet: true)
                ->label('Mô tả chi tiết')
                ->helperText('Nội dung hiển thị bên dưới thông tin sản phẩm. Kéo tay nắm ⠿ hoặc dùng nút ↑ ↓, Alt + ↑/↓ để sắp xếp khối như khi soạn bài viết.')
                ->extraInputAttributes(['style' => 'min-height: 16rem'])
                ->maxLength(10000),
        ]);
    }

    /** Duong dan da co san pham dung thi them so dem, nhu WordPress. */
    private static function duongDanTrong(string $goc): string
    {
        for ($thu = $goc, $so = 2; $thu !== '' && SanPham::query()->where('duong_dan', $thu)->exists(); $so++) {
            $thu = $goc.'-'.$so;
        }

        return $thu;
    }

    private static function duLieuSanPham(): Tabs
    {
        return Tabs::make('Dữ liệu sản phẩm')->tabs([
            Tab::make('Giá và biến thể')
                ->icon(Heroicon::OutlinedBanknotes)
                ->badge(fn (Get $get): int => count((array) $get('bienThe')))
                ->schema([
                    Text::make('Hàng chỉ có một loại thì điền đúng một dòng dưới đây. Hàng có nhiều màu, cỡ thì sang thẻ "Thuộc tính" để tạo biến thể hàng loạt. Biến thể đã lưu không xóa được, chỉ tắt "Đang bán".'),
                    self::bienThe(),
                ]),
            Tab::make('Thuộc tính')
                ->icon(Heroicon::OutlinedSwatch)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('ten_thuoc_tinh_1')
                        ->label('Tên thuộc tính 1')
                        ->placeholder('Màu')
                        ->maxLength(50)
                        ->requiredWith('ten_thuoc_tinh_2')
                        ->live(onBlur: true),
                    self::giaTri(1)->placeholder('Đỏ, Đen… gõ xong bấm Enter'),
                    TextInput::make('ten_thuoc_tinh_2')
                        ->label('Tên thuộc tính 2')
                        ->placeholder('Kích cỡ')
                        ->maxLength(50)
                        ->live(onBlur: true),
                    self::giaTri(2)->placeholder('M, L… gõ xong bấm Enter'),
                    TextInput::make('gia_chung')
                        ->label('Giá Việt Nam chung cho biến thể mới (₫)')
                        ->helperText('Không bắt buộc. Sửa riêng từng biến thể được.')
                        ->numeric()
                        ->dehydrated(false),
                    TextInput::make('tien_to_ma')
                        ->label('Đầu mã hàng')
                        ->helperText('Để trống thì lấy từ tên sản phẩm. Ví dụ AT001 cho ra AT001-DO-M.')
                        ->maxLength(20)
                        ->dehydrated(false),
                    Actions::make([self::taoBienThe()])->key('tao-bien-the')->columnSpanFull(),
                ]),
            Tab::make('Thuế và bảo hành')
                ->icon(Heroicon::OutlinedReceiptPercent)
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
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
                ]),
        ]);
    }

    /** Gia tri chi dung de tao bien the; gia tri that nam o tung bien the. */
    private static function giaTri(int $so): TagsInput
    {
        return TagsInput::make("gia_tri_{$so}")
            ->label("Giá trị thuộc tính {$so}")
            ->splitKeys(['|'])
            ->dehydrated(false);
    }

    private static function taoBienThe(): Action
    {
        return Action::make('taoBienThe')
            ->label('Tạo biến thể')
            ->icon(Heroicon::OutlinedSparkles)
            ->action(function (Get $get, Set $set): void {
                $giaTri = [ToHopBienThe::giaTri((array) $get('gia_tri_1')), ToHopBienThe::giaTri((array) $get('gia_tri_2'))];
                $loi = match (true) {
                    blank($get('ten_thuoc_tinh_1')) || $giaTri[0] === [] => 'Nhập tên và ít nhất một giá trị cho thuộc tính 1.',
                    blank($get('ten_thuoc_tinh_2')) !== ($giaTri[1] === []) => 'Thuộc tính 2 cần cả tên và giá trị, hoặc để trống cả hai.',
                    count($giaTri[0]) * max(1, count($giaTri[1])) > ToHopBienThe::TOI_DA => 'Mỗi lần tạo tối đa '.ToHopBienThe::TOI_DA.' biến thể. Hãy bớt giá trị.',
                    max(array_map(mb_strlen(...), array_merge(...$giaTri))) > 50 => 'Mỗi giá trị tối đa 50 ký tự.',
                    default => null,
                };

                if ($loi !== null) {
                    Notification::make()->danger()->title($loi)->send();

                    return;
                }

                $cu = (array) $get('bienThe');
                $moi = ToHopBienThe::them($cu, $giaTri[0], $giaTri[1], (string) ($get('tien_to_ma') ?: $get('ten')), $get('gia_chung'));
                $set('bienThe', $moi);

                $them = count(array_diff_key($moi, $cu));
                $thieu = collect($moi)->contains(fn (array $d): bool => blank($d['thuoc_tinh_1'] ?? null) || ($giaTri[1] !== [] && blank($d['thuoc_tinh_2'] ?? null)));

                Notification::make()
                    ->status($them > 0 ? 'success' : 'info')
                    ->title($them > 0 ? "Đã thêm {$them} biến thể. Xem ở thẻ \"Giá và biến thể\"." : 'Mọi tổ hợp đều đã có biến thể.')
                    ->body($thieu ? 'Có biến thể đã lưu từ trước chưa ghi thuộc tính. Hãy điền cho nó, rồi xóa dòng mới bị trùng.' : null)
                    ->send();
            });
    }

    private static function hopDang(): Section
    {
        $daDang = fn (?SanPham $record): bool => $record?->trang_thai === 'da_dang';

        return Section::make('Đăng')
            ->icon(Heroicon::OutlinedGlobeAlt)
            ->schema([
                Select::make('trang_thai')
                    ->label('Trạng thái')
                    ->options(SanPham::TRANG_THAI)
                    ->default('ban_nhap')
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live(),
                DateTimePicker::make('dang_luc')
                    ->label('Thời điểm đăng')
                    ->helperText('Để trống là đăng ngay. Giờ tương lai là hẹn giờ.')
                    ->timezone(self::MUI_GIO)
                    ->seconds(false)
                    ->live(),
                Toggle::make('dang_hoat_dong')
                    ->label('Còn kinh doanh')
                    ->helperText('Tắt thì ẩn ở cả quầy và trang web.')
                    ->default(true),
            ])
            ->footer([
                Action::make('luuNhap')
                    ->label(fn (Get $get): string => $get('trang_thai') === 'cho_duyet' ? 'Lưu chờ duyệt' : 'Lưu nháp')
                    ->color('gray')
                    ->keyBindings(['mod+s'])
                    ->hidden($daDang)
                    ->action(fn (Get $get, CreateSanPham|EditSanPham $livewire) => $livewire->luuVoiTrangThai($get('trang_thai') === 'cho_duyet' ? 'cho_duyet' : 'ban_nhap')),
                Action::make('dang')
                    ->label(fn (Get $get): string => self::henGio($get('dang_luc')) ? 'Hẹn giờ đăng' : 'Đăng')
                    ->hidden($daDang)
                    ->action(fn (CreateSanPham|EditSanPham $livewire) => $livewire->luuVoiTrangThai('da_dang')),
                Action::make('capNhat')
                    ->label('Cập nhật')
                    ->keyBindings(['mod+s'])
                    ->visible($daDang)
                    ->action(fn (Get $get, CreateSanPham|EditSanPham $livewire) => $livewire->luuVoiTrangThai((string) $get('trang_thai'))),
            ]);
    }

    private static function henGio(mixed $luc): bool
    {
        return is_string($luc) && $luc !== '' && rescue(fn (): bool => Carbon::parse($luc, self::MUI_GIO)->isFuture(), false, false);
    }

    private static function hopNhomHang(): Section
    {
        return Section::make('Nhóm hàng')
            ->icon(Heroicon::OutlinedTag)
            ->schema([
                Select::make('nhom_hang_id')
                    ->label('Nhóm hàng')
                    ->hiddenLabel()
                    ->placeholder('Chọn nhóm hàng')
                    ->options(fn (): array => NhomHang::luaChon())
                    ->searchable()
                    ->createOptionForm([
                        TextInput::make('ten')->label('Tên nhóm')->required()->maxLength(255),
                        Select::make('nhom_cha_id')
                            ->label('Nhóm cha')
                            ->placeholder('Không có (nhóm cấp 1)')
                            ->options(fn (): array => NhomHang::query()->whereNull('nhom_cha_id')->orderBy('ten')->pluck('ten', 'id')->all()),
                    ])
                    ->createOptionAction(fn (Action $action): Action => $action
                        ->label('Thêm nhóm hàng mới')
                        ->modalHeading('Thêm nhóm hàng mới')
                        ->modalSubmitActionLabel('Thêm nhóm')
                        ->authorize(fn (): bool => Gate::allows('create', NhomHang::class)))
                    ->createOptionUsing(function (array $data): int {
                        $goc = Str::slug($data['ten']) ?: 'nhom';
                        for ($thu = $goc, $so = 2; NhomHang::query()->where('duong_dan', $thu)->exists(); $so++) {
                            $thu = $goc.'-'.$so;
                        }

                        return NhomHang::query()->create([...$data, 'duong_dan' => $thu])->id;
                    }),
            ]);
    }

    private static function hopAnhDaiDien(): Section
    {
        return Section::make('Ảnh sản phẩm')
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                self::xemAnh('anh_dai_dien_id', '14rem'),
                self::chonAnh('anh_dai_dien_id')
                    ->label('Ảnh đại diện')
                    ->hiddenLabel()
                    ->helperText('Chọn ảnh có sẵn trong kho, hoặc bấm + để tải ảnh mới.')
                    ->live(),
            ]);
    }

    private static function hopAlbum(): Section
    {
        return Section::make('Album ảnh sản phẩm')
            ->icon(Heroicon::OutlinedRectangleStack)
            ->schema([
                Text::make('Chưa có ảnh nào. Có ảnh rồi thì kéo để sắp thứ tự.')->visible(fn (Get $get): bool => blank($get('bo_anh'))),
                // Luu vao san_pham_anh kem thu tu; EditSanPham nap san du lieu.
                Repeater::make('bo_anh')
                    ->label('Bộ ảnh')
                    ->hiddenLabel()
                    ->schema([
                        Hidden::make('anh_id')->required()->rule('exists:anh,id'),
                        self::xemAnh('anh_id', '6rem'),
                    ])
                    ->grid(['default' => 3, 'lg' => 2])
                    ->defaultItems(0)
                    ->addable(false)
                    ->reorderable()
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
            ])
            ->footer([
                Action::make('chonAlbum')
                    ->label('Chọn từ kho')
                    ->size(Size::Small)
                    ->icon(Heroicon::OutlinedPhoto)
                    ->color('gray')
                    ->modalHeading('Chọn ảnh từ kho')
                    ->modalSubmitActionLabel('Thêm vào album')
                    ->schema([
                        CheckboxList::make('anh')
                            ->label('Ảnh trong kho')
                            ->hiddenLabel()
                            ->options(fn (): array => Anh::luaChon())
                            ->allowHtml()
                            ->searchable()
                            ->columns(['default' => 1, 'sm' => 2])
                            ->required(),
                    ])
                    ->action(fn (array $data, Get $get, Set $set) => self::themVaoAlbum($data['anh'], $get, $set)),
                Action::make('taiAlbum')
                    ->label('Tải ảnh lên')
                    ->size(Size::Small)
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->color('gray')
                    ->authorize(fn (): bool => Gate::allows('create', Anh::class))
                    ->modalHeading('Tải ảnh vào album')
                    ->modalSubmitActionLabel('Tải lên')
                    ->schema([AnhResource::oTaiTep()->multiple()->maxFiles(10)])
                    ->action(fn (array $data, Get $get, Set $set) => self::themVaoAlbum(array_map(
                        fn (string $tep): int => Anh::taoTuTep($tep, ten: $data['ten_goc'][$tep] ?? null)->id,
                        array_values($data['tep']),
                    ), $get, $set)),
            ]);
    }

    /** @param  array<int|string>  $anh */
    private static function themVaoAlbum(array $anh, Get $get, Set $set): void
    {
        $album = (array) $get('bo_anh');
        $daCo = array_map(intval(...), array_column($album, 'anh_id'));

        foreach (array_diff(array_map(intval(...), $anh), $daCo) as $id) {
            $album[(string) Str::uuid()] = ['anh_id' => $id];
        }

        $set('bo_anh', $album);
    }

    private static function xemAnh(string $o, string $cao): Html
    {
        return Html::make(function (Get $get) use ($o, $cao): HtmlString {
            $anh = Anh::query()->with('media')->find((int) $get($o));

            return new HtmlString($anh === null ? '' : '<img src="'.e($anh->getFirstMediaUrl('tep', 'thu_nho')).'" alt="'.e($anh->ten())
                .'" style="display:block;width:100%;height:'.$cao.';object-fit:contain;border-radius:.5rem;background:rgb(148 163 184 / .12)">');
        })->visible(fn (Get $get): bool => filled($get($o)));
    }

    private static function seo(): Section
    {
        return Section::make('Hiển thị trên Google (SEO)')
            ->icon(Heroicon::OutlinedMagnifyingGlass)
            ->collapsible()
            ->schema([
                Group::make([
                    Html::make(function (Get $get): HtmlString {
                        $tieuDe = $get('title') ?: ($get('../ten') ?: 'Tên sản phẩm');
                        $duongDan = rtrim((string) config('app.url'), '/').'/san-pham/'.$get('../duong_dan');

                        return new HtmlString('<div style="padding:.875rem 1rem;border:1px solid rgb(148 163 184 / .35);border-radius:.5rem;overflow-wrap:anywhere">'
                            .'<div style="font-size:.8rem;opacity:.7">'.e($duongDan).'</div>'
                            .'<div style="font-size:1.1rem;color:#1a6fd4">'.e($tieuDe.' - '.config('app.name')).'</div>'
                            .'<div style="font-size:.85rem;opacity:.8">'.e($get('description') ?: 'Mô tả lấy từ phần mô tả sản phẩm.').'</div></div>');
                    }),
                    TextInput::make('title')
                        ->label('Tiêu đề trên Google')
                        ->helperText('Để trống thì dùng tên sản phẩm. Tên trang web được nối tự động phía sau. Nên dưới 60 ký tự.')
                        ->maxLength(120)
                        ->live(onBlur: true),
                    Textarea::make('description')
                        ->label('Mô tả trên Google')
                        ->helperText('Để trống thì lấy đoạn đầu của mô tả sản phẩm. Nên dưới 160 ký tự.')
                        ->rows(3)
                        ->maxLength(320)
                        ->live(onBlur: true),
                ])
                    // EditSanPham nap san du lieu. Bo trong ca hai thi khong giu dong nao trong bang seo.
                    ->statePath('seo')
                    ->dehydrated(false)
                    ->saveRelationshipsUsing(function (SanPham $record, ?array $state): void {
                        $seo = array_map(fn (string $o): ?string => trim((string) ($state[$o] ?? '')) ?: null, ['title' => 'title', 'description' => 'description']);
                        array_filter($seo) === [] ? $record->seo()->delete() : $record->seo()->updateOrCreate([], $seo);
                    }),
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
            ->columns(['default' => 1, 'md' => 3])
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
                ...self::oGia(),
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
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => implode(' / ', array_filter([$state['thuoc_tinh_1'] ?? null, $state['thuoc_tinh_2'] ?? null])) ?: null)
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
     * Moi nuoc mot o gia (config/quoc-gia.php); o nuoc khac Viet Nam de trong = chua ban o nuoc do.
     * Chi chu dat gia nuoc khac va sua gia; nguoi duoc tao san pham dat gia Viet Nam cho bien the moi.
     * O khoa thi Filament khong kiem va khong luu, nen gia tri gui len tu trinh duyet bi bo qua.
     *
     * @return list<TextInput>
     */
    private static function oGia(): array
    {
        $chu = fn (): bool => Auth::user()?->isOwner() === true;
        $o = [];

        foreach (config('quoc-gia') as $ma => $nuoc) {
            $vn = $ma === 'VN';
            $o[] = TextInput::make("gia_{$ma}")
                ->label("Giá bán {$nuoc['ten']} ({$nuoc['ky_hieu']})")
                ->helperText($vn ? null : 'Để trống thì chưa bán ở nước này.')
                ->required($vn)
                ->integer()
                ->minValue(0)
                ->maxValue(999_999_999_999)
                // Luc luu quan he, dong moi da co $record nen phai xet wasRecentlyCreated.
                ->disabled(fn (?Model $record): bool => ! $chu() && (! $vn || ($record instanceof BienThe && ! $record->wasRecentlyCreated)))
                ->afterStateHydrated(function (TextInput $component, ?Model $record) use ($ma): void {
                    if ($record instanceof BienThe) {
                        $component->state($record->giaTai($ma));
                    }
                })
                ->dehydrated(false)
                ->saveRelationshipsUsing(function (BienThe $record, mixed $state) use ($ma): void {
                    $khoa = ['quoc_gia_id' => GiaBanTheoNuoc::idNuoc($ma)];
                    // Sua/xoa qua model de ghi nhat ky va xoa bo nho dem trang web.
                    filled($state)
                        ? $record->giaTheoNuoc()->updateOrCreate($khoa, ['gia_ban' => (int) $state])
                        : $record->giaTheoNuoc()->where($khoa)->first()?->delete();
                });
        }

        return $o;
    }

    /**
     * Chon anh co san trong kho hoac tai anh moi ngay tai cho.
     */
    public static function chonAnh(string $ten): Select
    {
        return Select::make($ten)
            ->placeholder('Chọn ảnh')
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
