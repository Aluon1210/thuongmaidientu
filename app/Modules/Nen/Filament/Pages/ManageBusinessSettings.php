<?php

namespace App\Modules\Nen\Filament\Pages;

use App\Modules\Nen\Settings\BusinessSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Cai dat van hanh: nhan don tren trang web, nguong duyet va quy tac tich diem.
 * Chu doanh nghiep vao duoc mac dinh; vai tro khac can quyen "View:ManageBusinessSettings"
 * (tick trong trang Vai tro, tab Pages).
 */
class ManageBusinessSettings extends SettingsPage
{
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

                Section::make('Ngưỡng cần duyệt')
                    ->columnSpanFull()
                    ->description('Phiếu nhập vượt ngưỡng thì phải có quản lý duyệt. Giảm giá vượt ngưỡng thì thu ngân ghi lý do và quản lý được báo.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('discount_approval_percent')
                            ->label('Thu ngân giảm giá vượt')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->maxValue(100)
                            ->suffix('%')
                            ->required(),
                        TextInput::make('purchase_approval_amount')
                            ->label('Phiếu nhập hàng có tổng tiền (gồm thuế) vượt')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('đ')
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
                            ->suffix('đ')
                            ->required(),
                        TextInput::make('loyalty_point_value')
                            ->label('1 điểm đổi được')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('đ')
                            ->required(),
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
                            ->suffix('đ')
                            ->required(),
                        TextInput::make('tier_gold_spend')
                            ->label('Vàng từ')
                            ->numeric()
                            ->integer()
                            ->gt('tier_silver_spend')
                            ->suffix('đ')
                            ->required(),
                        TextInput::make('tier_diamond_spend')
                            ->label('Kim cương từ')
                            ->numeric()
                            ->integer()
                            ->gt('tier_gold_spend')
                            ->suffix('đ')
                            ->required(),
                    ]),
            ]);
    }
}
