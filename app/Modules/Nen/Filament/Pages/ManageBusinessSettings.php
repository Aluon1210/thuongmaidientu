<?php

namespace App\Modules\Nen\Filament\Pages;

use App\Modules\DonTrucTuyen\Support\QuaNamMoi;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\GuiThu;
use App\Modules\ThanhToan\Support\MaQrChuyenKhoan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Support\RawJs;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;
use UnitEnum;

/**
 * Cai dat van hanh: nhan don tren trang web, nguong duyet va quy tac tich diem.
 * Chu doanh nghiep vao duoc mac dinh; vai tro khac can quyen "View:ManageBusinessSettings"
 * (tick trong trang Vai tro, tab Pages).
 */
class ManageBusinessSettings extends SettingsPage
{
    private const TAI_KHOAN = ['nhan_tien_ngan_hang', 'nhan_tien_so_tai_khoan', 'nhan_tien_chu_tai_khoan'];

    /** @var array<string, string|null> */
    private array $taiKhoanCu = [];

    protected static string $settings = BusinessSettings::class;

    protected static ?string $slug = 'settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?string $navigationLabel = 'Cài đặt';

    protected static ?string $title = 'Cài đặt vận hành';

    public static function canAccess(): bool
    {
        return Auth::user()?->can('View:ManageBusinessSettings') ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('guiThuThu')
                ->label('Gửi thư thử')
                ->icon(Heroicon::OutlinedEnvelope)
                ->color('gray')
                ->authorize(fn (): bool => static::canAccess())
                ->modalDescription('Gửi ngay một thư để kiểm tra máy chủ thư.')
                ->modalSubmitActionLabel('Gửi')
                ->fillForm(fn (): array => ['email' => Auth::user()?->email])
                ->schema([
                    TextInput::make('email')->label('Gửi tới địa chỉ')->email()->required()->maxLength(255),
                ])
                ->action(fn (array $data) => $this->guiThuThu($data['email'])),
        ];
    }

    private function guiThuThu(string $email): void
    {
        // Toi da 5 lan trong 10 phut moi nguoi, tinh ca lan loi: nut nay khong duoc thanh cong cu gui thu rac.
        $khoa = 'gui-thu-thu:'.Auth::id();
        if (RateLimiter::tooManyAttempts($khoa, 5)) {
            $phut = (int) ceil(RateLimiter::availableIn($khoa) / 60);
            Notification::make()->warning()->title("Bạn đã gửi thử quá nhiều lần. Thử lại sau {$phut} phút.")->send();

            return;
        }
        RateLimiter::hit($khoa, 600);

        try {
            GuiThu::thu($email);
        } catch (Throwable $loi) {
            report($loi);
            // Khong hien nguyen van loi: co the lo ten dang nhap hay chi tiet may chu.
            Notification::make()->danger()->title('Chưa gửi được thư')->body(self::lyDo($loi))->persistent()->send();

            return;
        }

        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            Notification::make()->warning()->title('Thư không ra ngoài')
                ->body('Máy này đang để MAIL_MAILER='.config('mail.default').'. Đặt MAIL_MAILER=smtp trong tệp .env để gửi thật.')->send();

            return;
        }

        Notification::make()->success()->title('Đã gửi thư thử tới '.$email)->body('Kiểm tra hộp thư, kể cả mục thư rác.')->send();
    }

    private static function lyDo(Throwable $loi): string
    {
        $chu = $loi->getMessage();

        return match (true) {
            ! $loi instanceof TransportExceptionInterface => 'Cấu hình thư bị lỗi. Kiểm tra các dòng MAIL_ trong tệp .env; chi tiết ở nhật ký máy chủ.',
            str_contains($chu, 'authenticat') || str_contains($chu, '535') => 'Máy chủ thư từ chối đăng nhập. Kiểm tra MAIL_USERNAME và MAIL_PASSWORD.',
            str_contains($chu, 'Connection') => 'Không kết nối được máy chủ thư. Kiểm tra MAIL_HOST, MAIL_PORT, MAIL_SCHEME và tường lửa.',
            default => 'Máy chủ thư không nhận thư. Kiểm tra địa chỉ nhận và MAIL_FROM_ADDRESS; chi tiết ở nhật ký máy chủ.',
        };
    }

    /**
     * Muc moi co gia tri mac dinh nhung co so du lieu chua co dong: tao dong truoc, khong thi thu vien tu choi luu ca trang.
     */
    protected function beforeSave(): void
    {
        $caiDat = app(BusinessSettings::class)->refresh();
        $thieu = $caiDat->settingsConfig()->getDefaultValueLoadedProperties();
        foreach ($thieu as $ten) {
            $caiDat->getRepository()->createProperty(BusinessSettings::group(), $ten, $caiDat->{$ten});
        }
        if ($thieu !== []) {
            $caiDat->refresh();
        }
        $this->taiKhoanCu = Arr::only($caiDat->toArray(), self::TAI_KHOAN);
    }

    /** Doi noi nhan tien la viec phai lan ra duoc nguoi lam; cung giao dich voi luc luu. */
    protected function afterSave(): void
    {
        $moi = Arr::only(app(BusinessSettings::class)->toArray(), self::TAI_KHOAN);
        if ($moi !== $this->taiKhoanCu) {
            activity()->causedBy(Auth::user())->event('doi_tai_khoan_nhan_tien')
                ->withProperties(['old' => $this->taiKhoanCu, 'attributes' => $moi])
                ->log('Đổi tài khoản nhận tiền');
        }
    }

    /** O so tien co dau cham ngan hang nghin; dau cham bi bo truoc khi kiem va luu. */
    private static function oTien(string $ten, string $nhan, string $giaiThich): TextInput
    {
        return TextInput::make($ten)
            ->label($nhan)
            ->helperText($giaiThich)
            ->mask(RawJs::make("\$money(\$input, ',', '.', 0)"))
            ->stripCharacters('.')
            ->numeric()
            ->integer()
            ->minValue(0)
            ->suffix('₫')
            ->required();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Trang web bán hàng')
                    ->columnSpanFull()
                    ->schema([
                        Toggle::make('nhan_don_truc_tuyen')
                            ->label('Nhận đơn trên trang web')
                            ->helperText('Tắt thì khách vẫn xem được hàng nhưng không bỏ giỏ và đặt hàng được.'),
                        TextInput::make('so_dien_thoai_ho_tro')
                            ->label('Số điện thoại hỗ trợ')
                            ->helperText('Hiện ở chân trang web để khách gọi. Để trống thì không hiện.')
                            ->tel()
                            ->maxLength(20),
                        TextInput::make('ban_kinh_giao_km')
                            ->label('Chỉ giao đơn trong bán kính')
                            ->helperText('Nơi nhận cách cửa hàng từ số này trở lên thì không đặt hàng được. Tính đường thẳng, không theo đường đi.')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->suffix('km')
                            ->required(),
                        TextInput::make('phut_nhac_don_cho')
                            ->label('Nhắc cửa hàng khi đơn chờ xác nhận quá')
                            ->helperText('Mỗi đơn được nhắc nhiều nhất một lần trong 24 giờ.')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(10_080)
                            ->suffix('phút')
                            ->required(),
                    ]),

                Section::make('Quà năm mới')
                    ->columnSpanFull()
                    ->description(function (): string {
                        ['mo' => $mo, 'dung' => $dung, 'giam' => $giam] = QuaNamMoi::thongKe();

                        return "Trang Recap 2026. Đã mở {$mo} hộp, đã dùng {$dung} quà, đã giảm ".number_format($giam, 0, ',', '.').' ₫.';
                    })
                    ->visible(fn (): bool => Auth::user()?->isOwner() ?? false)
                    ->columns(2)
                    ->schema([
                        Toggle::make('qua_nam_moi')
                            ->label('Quà năm mới giảm 50%')
                            ->helperText('Chỉ bật trên trang thật sau khi kế toán xác nhận thủ tục khuyến mại. Tắt thì không mở thêm hộp, quà đã mở vẫn dùng được.')
                            ->columnSpanFull(),
                        self::oTien('qua_nam_moi_gia_tu', 'Bốc món có giá gốc từ', 'Giá bán trên trang web.'),
                        self::oTien('qua_nam_moi_gia_den', 'Đến', 'Khách được bớt nhiều nhất một nửa số này cho mỗi món.')
                            ->gte('qua_nam_moi_gia_tu'),
                    ]),

                Section::make('Biểu tượng xác nhận của cơ quan quản lý')
                    ->columnSpanFull()
                    ->description('Chỉ điền sau khi được cấp. Đủ cả liên kết và ảnh thì chân trang web mới hiện biểu tượng.')
                    ->schema([
                        TextInput::make('xac_nhan_lien_ket')
                            ->label('Liên kết trang xác nhận')
                            ->rule('url:http,https')
                            ->validationMessages(['url' => 'Liên kết phải bắt đầu bằng http:// hoặc https://.'])
                            ->maxLength(500)
                            ->requiredWith('xac_nhan_anh'),
                        FileUpload::make('xac_nhan_anh')
                            ->label('Ảnh biểu tượng')
                            ->helperText('Ảnh được cấp: PNG, JPG hoặc WebP, tối đa 1 MB.')
                            ->disk('public')
                            ->directory('xac-nhan')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                            ->rule('extensions:png,jpg,jpeg,webp')
                            ->maxSize(1024)
                            ->preventFilePathTampering()
                            ->requiredWith('xac_nhan_lien_ket'),
                    ]),

                // Khoi an thi Filament khong nhan du lieu cua no: nguoi khac duoc vao trang cung khong doi duoc.
                Section::make('Tài khoản nhận chuyển khoản')
                    ->columnSpanFull()
                    ->description('Mã QR ở quầy chỉ vào tài khoản này. Bỏ trống cả ba ô thì quầy không hiện mã. Mỗi lần đổi đều được ghi nhật ký.')
                    ->visible(fn (): bool => Auth::user()?->isOwner() ?? false)
                    ->columns(3)
                    ->schema([
                        Select::make('nhan_tien_ngan_hang')
                            ->label('Ngân hàng')
                            ->options(MaQrChuyenKhoan::NGAN_HANG)
                            ->searchable()
                            ->requiredWith('nhan_tien_so_tai_khoan,nhan_tien_chu_tai_khoan'),
                        TextInput::make('nhan_tien_so_tai_khoan')
                            ->label('Số tài khoản')
                            ->regex('/\A[0-9A-Za-z]{1,19}\z/')
                            ->validationMessages(['regex' => 'Số tài khoản gồm tối đa 19 chữ số hoặc chữ cái, không có khoảng trắng.'])
                            ->requiredWith('nhan_tien_ngan_hang,nhan_tien_chu_tai_khoan'),
                        TextInput::make('nhan_tien_chu_tai_khoan')
                            ->label('Tên tài khoản')
                            ->maxLength(100)
                            ->requiredWith('nhan_tien_ngan_hang,nhan_tien_so_tai_khoan'),
                    ]),

                Section::make('Ngưỡng cần duyệt')
                    ->columnSpanFull()
                    ->description('Vượt mức nào dưới đây thì phải có người duyệt. Bằng đúng mức thì không cần.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('discount_approval_percent')
                            ->label('Giảm giá ở quầy vượt (% giá trị đơn)')
                            ->helperText('Thu ngân giảm quá mức này phải chờ quản lý duyệt.')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                        self::oTien('giam_gia_can_duyet', 'Hoặc giảm thẳng ở quầy vượt', 'Thu ngân giảm quá số tiền này phải chờ quản lý duyệt, dù chưa quá mức %.'),
                        self::oTien('phieu_nop_can_duyet', 'Phiếu nộp tiền về công ty vượt', 'Phiếu nộp lớn hơn số này phải chờ duyệt mới trừ quỹ.'),
                        self::oTien('phieu_chi_can_duyet', 'Phiếu chi tiền mặt vượt', 'Phiếu chi lớn hơn số này phải chờ duyệt mới trừ quỹ.'),
                        self::oTien('purchase_approval_amount', 'Phiếu nhập hàng có tổng tiền (gồm thuế) vượt', 'Phiếu nhập lớn hơn số này phải chờ duyệt mới vào kho.'),
                    ]),

                Section::make('Dự trù nhập hàng')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('so_ngay_tinh_binh_quan')
                            ->label('Tính sức bán bình quân theo')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->suffix('ngày gần nhất')
                            ->required(),
                        TextInput::make('so_ngay_du_ban')
                            ->label('Nhập đủ hàng bán trong')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(365)
                            ->suffix('ngày')
                            ->required(),
                    ]),

                Section::make('Tích điểm khách hàng')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('loyalty_amount_per_point')
                            ->label('Mua bao nhiêu tiền được 1 điểm')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->suffix('₫')
                            ->required(),
                        TextInput::make('loyalty_point_value')
                            ->label('1 điểm đổi được')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('₫')
                            ->required(),
                        TextInput::make('moc_diem_tri_an')
                            ->label('Gửi thư tri ân khi khách đạt mốc điểm')
                            ->helperText('Các mốc cách nhau dấu phẩy, ví dụ 1000, 5000, 10000. Mỗi mốc mỗi khách nhận một thư. Để trống là không gửi.')
                            ->regex('/^\s*(\d+\s*(,\s*\d+\s*)*)?$/')
                            ->validationMessages(['regex' => 'Chỉ gõ số và dấu phẩy.'])
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make('Hạng thành viên')
                    ->columnSpanFull()
                    ->description('Theo tổng chi tiêu 12 tháng gần nhất.')
                    ->columns(3)
                    ->schema([
                        TextInput::make('tier_silver_spend')
                            ->label('Bạc từ')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('₫')
                            ->required(),
                        TextInput::make('tier_gold_spend')
                            ->label('Vàng từ')
                            ->numeric()
                            ->integer()
                            ->gt('tier_silver_spend')
                            ->suffix('₫')
                            ->required(),
                        TextInput::make('tier_diamond_spend')
                            ->label('Kim cương từ')
                            ->numeric()
                            ->integer()
                            ->gt('tier_gold_spend')
                            ->suffix('₫')
                            ->required(),
                    ]),
            ]);
    }
}
