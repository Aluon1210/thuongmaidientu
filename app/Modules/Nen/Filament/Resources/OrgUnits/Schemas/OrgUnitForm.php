<?php

namespace App\Modules\Nen\Filament\Resources\OrgUnits\Schemas;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Policies\OrgUnitPolicy;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

class OrgUnitForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Vị trí trong cây')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Select::make('type')
                            ->label('Loại đơn vị')
                            ->options(fn (?OrgUnit $record): array => self::typeOptions($record))
                            ->enum(OrgUnitType::class)
                            ->required()
                            ->live()
                            // Dien san don vi cha SAU khi chon loai: dien luc chua co danh sach thi o hien so id.
                            ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                                if (self::loai($state) === OrgUnitType::Country) {
                                    $set('parent_id', OrgUnit::query()->whereNull('parent_id')->value('id'));
                                } elseif (blank($get('parent_id'))) {
                                    $set('parent_id', self::donViChaMacDinh());
                                }
                            })
                            // Loai don vi khong doi sau khi tao, tranh lam sai cay.
                            ->disabled(fn (?OrgUnit $record): bool => $record !== null),

                        Select::make('parent_id')
                            ->label('Thuộc đơn vị')
                            ->options(fn (Get $get, ?OrgUnit $record): array => self::parentOptions($get('type'), $record))
                            ->required()
                            ->searchable()
                            ->live()
                            ->validationMessages(['in' => 'Chọn đơn vị trong danh sách: đơn vị phải thuộc một nước và không chuyển được sang nước khác.'])
                            ->helperText(fn (?OrgUnit $record): string => self::khoaDonViCha($record)
                                ? 'Ô này giữ nguyên đơn vị cha hiện có. Chỉ chủ hoặc quản lý cấp trên đổi được.'
                                : 'Chỉ hiện các đơn vị trong phạm vi của bạn và hợp lệ với loại đã chọn.')
                            ->hidden(fn (Get $get): bool => $get('type') === OrgUnitType::Company || $get('type') === OrgUnitType::Company->value)
                            ->disabled(fn (?OrgUnit $record): bool => self::khoaDonViCha($record)),

                        Select::make('ma_quoc_gia')
                            ->label('Mã nước')
                            ->options(fn (): array => array_map(fn (array $nuoc): string => $nuoc['ten'], config('quoc-gia')))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->validationMessages(['unique' => 'Nước này đã có.'])
                            ->helperText('Quyết định tiền tệ và mô-đun của cả nước. Không đổi được sau khi tạo.')
                            ->visible(fn (Get $get): bool => self::loai($get('type')) === OrgUnitType::Country)
                            ->disabled(fn (?OrgUnit $record): bool => $record !== null),

                        // Gan tinh la trao quyen xem cua hang, nen chi chu doi duoc (o bi khoa khong duoc luu).
                        Select::make('province_id')
                            ->label('Tỉnh / Thành phố')
                            // Chi tinh cung nuoc voi don vi cha dang chon.
                            ->options(fn (Get $get, ?OrgUnit $record): array => OrgUnit::query()->where('type', OrgUnitType::Province->value)
                                ->where('quoc_gia_id', OrgUnit::query()->whereKey($get('parent_id') ?? $record?->parent_id)->value('quoc_gia_id'))
                                ->orderBy('name')->pluck('name', 'id')->all())
                            ->validationMessages(['in' => 'Tỉnh không cùng nước với đơn vị này.'])
                            ->helperText('Quản lý tỉnh thấy các cửa hàng gắn với tỉnh mình. Chỉ chủ doanh nghiệp đổi được.')
                            ->visible(fn (Get $get): bool => in_array($get('type'), [OrgUnitType::Store, OrgUnitType::Store->value], true))
                            ->disabled(fn (): bool => ! self::user()->isOwner()),
                    ]),

                Section::make('Thông tin')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Tên')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('code')
                            ->label('Mã')
                            ->helperText('Mã ngắn, không trùng, vd A01. Dùng trên hóa đơn và phiếu kho.')
                            ->required()
                            ->maxLength(30)
                            ->unique(ignoreRecord: true),
                        TextInput::make('phone')
                            ->label('Điện thoại')
                            ->tel()
                            ->maxLength(30),
                        TextInput::make('address')
                            ->label('Địa chỉ')
                            ->maxLength(255),
                        TextInput::make('coordinates')
                            ->label('Tọa độ (vĩ độ, kinh độ)')
                            // Thuoc tinh ao khong nam trong attributesToArray: khong nap thi luu se xoa toa do.
                            ->afterStateHydrated(fn (TextInput $component, ?OrgUnit $record) => $component->state($record?->coordinates))
                            ->placeholder('21.0285, 105.8542')
                            ->helperText('Trên Google Maps: chuột phải vào vị trí cửa hàng, bấm vào dòng số đầu tiên để sao chép, rồi dán vào đây. Dùng để tìm cửa hàng gần khách nhất.')
                            ->regex('/^\s*-?([0-8]?\d(\.\d+)?|90(\.0+)?)\s*,\s*-?(1[0-7]\d(\.\d+)?|180(\.0+)?|\d{1,2}(\.\d+)?)\s*$/')
                            ->validationMessages(['regex' => 'Tọa độ phải có dạng "vĩ độ, kinh độ", ví dụ 21.0285, 105.8542.'])
                            ->visible(fn (Get $get): bool => in_array(
                                $get('type') instanceof OrgUnitType ? $get('type') : OrgUnitType::tryFrom((string) $get('type')),
                                [OrgUnitType::Store, OrgUnitType::Warehouse],
                                true,
                            )),
                        Toggle::make('is_active')
                            ->label('Đang hoạt động')
                            ->helperText('Đơn vị ngừng hoạt động thì tắt, không xóa, để giữ lịch sử.')
                            ->default(true),
                        Toggle::make('nhan_don_truc_tuyen')
                            ->label('Nhận đơn trực tuyến')
                            ->helperText('Bật khi cửa hàng đã sẵn sàng giao đơn đặt trên trang web. Tắt thì trang web không tính hàng của cửa hàng này. Chỉ chủ hoặc quản lý cấp trên đổi được.')
                            ->live()
                            ->visible(fn (Get $get): bool => in_array($get('type'), [OrgUnitType::Store, OrgUnitType::Store->value], true))
                            ->disabled(fn (?OrgUnit $record): bool => ! self::duocBatNhanDon($record)),
                        DatePicker::make('nhan_don_tu_ngay')
                            ->label('Nhận đơn từ ngày')
                            ->helperText('Để trống là nhận ngay.')
                            ->visible(fn (Get $get): bool => in_array($get('type'), [OrgUnitType::Store, OrgUnitType::Store->value], true) && (bool) $get('nhan_don_truc_tuyen'))
                            ->disabled(fn (?OrgUnit $record): bool => ! self::duocBatNhanDon($record)),
                    ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private static function typeOptions(?OrgUnit $record): array
    {
        // Chi co mot doanh nghiep goc (tao bang seeder), nen form chi cho tao cac loai con.
        $types = $record?->type === OrgUnitType::Company
            ? [OrgUnitType::Company]
            : array_filter(OrgUnitType::cases(), fn (OrgUnitType $type): bool => $type !== OrgUnitType::Company
                // Nuoc va tinh chi chu tao duoc (don vi da co thi o nay bi khoa, giu nguyen loai).
                && (! in_array($type, [OrgUnitType::Country, OrgUnitType::Province], true) || $record !== null || self::user()->isOwner()));

        return collect($types)
            ->mapWithKeys(fn (OrgUnitType $type): array => [$type->value => $type->getLabel()])
            ->all();
    }

    /**
     * Don vi cha hop le: trong pham vi nguoi dung, dung loai cho phep,
     * va khong phai chinh no hoac nhanh con cua no (khong the chuyen vao trong chinh minh).
     * Nhom theo nuoc; don vi dang sua chi chon duoc trong nuoc cua no.
     *
     * @return array<int|string, string|array<int, string>>
     */
    private static function parentOptions(OrgUnitType|string|null $type, ?OrgUnit $record): array
    {
        $type = self::loai($type);

        if ($type === null) {
            return [];
        }

        // O khoa van bi kiem tra theo danh sach, ma don vi cha co the nam ngoai pham vi: chi giu gia tri hien co.
        if ($record?->parent !== null && self::khoaDonViCha($record)) {
            return [$record->parent->id => $record->parent->name];
        }

        $nuocCua = [];
        $options = OrgUnit::treeOptions(self::user(), function (OrgUnit $unit) use ($type, $record, &$nuocCua): bool {
            $nuocCua[$unit->id] = $unit->quoc_gia_id;

            return in_array($unit->type, $type->allowedParents(), true)
                && ($record === null || $unit->_lft < $record->_lft || $unit->_lft > $record->_rgt)
                && ($record?->quoc_gia_id === null || $type === OrgUnitType::Country || $unit->quoc_gia_id === $record->quoc_gia_id);
        });

        $tenNuoc = OrgUnit::query()->where('type', OrgUnitType::Country->value)->pluck('name', 'id');
        $nhom = [];

        foreach ($options as $id => $label) {
            // Doanh nghiep (cha cua nuoc) khong thuoc nuoc nao, de ngoai nhom.
            if ($nuocCua[$id] === null) {
                $nhom[$id] = $label;
            } else {
                $nhom[$tenNuoc[$nuocCua[$id]]][$id] = $label;
            }
        }

        return $nhom;
    }

    /** Don vi dang lam; o goc thi de trong vi khong loai nao (tru nuoc) nam thang duoi doanh nghiep. */
    private static function donViChaMacDinh(): ?int
    {
        $unit = self::user()->activeUnit();

        return $unit === null || $unit->isRoot() ? null : $unit->id;
    }

    private static function loai(mixed $type): ?OrgUnitType
    {
        return $type instanceof OrgUnitType ? $type : OrgUnitType::tryFrom((string) $type);
    }

    /** Quan ly khong tu chuyen don vi cua chinh minh sang cho khac; quan ly tinh khong chuyen cua hang. */
    private static function khoaDonViCha(?OrgUnit $record): bool
    {
        return $record !== null
            && ! self::user()->isOwner()
            && ($record->is(self::user()->activeUnit()) || self::worksAtProvince());
    }

    private static function duocBatNhanDon(?OrgUnit $record): bool
    {
        return app(OrgUnitPolicy::class)->batNhanDonWeb(self::user(), $record);
    }

    private static function worksAtProvince(): bool
    {
        return self::user()->activeUnit()?->type === OrgUnitType::Province;
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
