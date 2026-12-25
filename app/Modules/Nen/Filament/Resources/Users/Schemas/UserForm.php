<?php

namespace App\Modules\Nen\Filament\Resources\Users\Schemas;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\StaffAssignment;
use App\Modules\Nen\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\Rules\Password;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Tài khoản')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Họ tên')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label('Email đăng nhập')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            // Chu mo duoc tai khoan cua minh o day; doi email, mat khau thi phai qua cho hoi mat khau hien tai.
                            ->disabled(fn (?User $record): bool => self::isSelf($record))
                            ->helperText(fn (?User $record): ?HtmlString => self::isSelf($record)
                                ? new HtmlString('Đổi email, mật khẩu của bạn ở <a href="'.route('tai-khoan').'"><u>trang tài khoản</u></a>.')
                                : null),
                        TextInput::make('password')
                            ->label('Mật khẩu')
                            ->password()
                            ->revealable()
                            ->hidden(fn (?User $record): bool => self::isSelf($record))
                            ->required(fn (?User $record): bool => $record === null)
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            // Cung luat voi khach tu dang ky (AppServiceProvider): ban that bat buoc mat khau manh.
                            ->rule(Password::default())
                            ->helperText(fn (?User $record): ?string => $record ? 'Để trống nếu không đổi.' : null),
                        Toggle::make('is_active')
                            ->label('Đang làm việc')
                            ->helperText('Nhân viên nghỉ việc thì tắt: không đăng nhập được nhưng vẫn giữ lịch sử.')
                            ->default(true)
                            ->disabled(fn (?User $record): bool => self::isSelf($record)),
                    ]),

                Section::make('Hồ sơ')
                    ->columnSpanFull()
                    ->columns(2)
                    ->description('Số CCCD được mã hóa khi lưu. Chỉ người sửa được nhân viên này và chính nhân viên đó xem được.')
                    // Khong ai tu sua ho so cua minh, ke ca chu.
                    ->disabled(fn (?User $record): bool => self::isSelf($record))
                    ->schema([
                        TextInput::make('ma_nhan_vien')
                            ->label('Mã nhân viên')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true)
                            // Chi la goi y; trung thi bao loi de nguoi tao sua.
                            ->default(fn (): string => User::staffCode((int) User::query()->max('id') + 1))
                            ->validationMessages([
                                'required' => 'Nhập mã nhân viên.',
                                'unique' => 'Mã nhân viên này đã được dùng.',
                            ]),
                        TextInput::make('so_cccd')
                            ->label('Số CCCD')
                            ->regex('/^\d{12}$/')
                            ->validationMessages(['regex' => 'Số CCCD phải gồm đúng 12 chữ số.']),
                        DatePicker::make('ngay_cap_cccd')
                            ->label('Ngày cấp CCCD')
                            ->maxDate(now())
                            ->validationMessages(['before_or_equal' => 'Ngày cấp không được sau hôm nay.']),
                        TextInput::make('noi_cap_cccd')
                            ->label('Nơi cấp CCCD')
                            ->maxLength(255),
                    ]),

                Section::make('Phân công')
                    ->columnSpanFull()
                    ->description('Mỗi dòng là một nơi làm và vai trò ở nơi đó. Vai trò quyết định làm được việc gì; nơi làm quyết định thấy dữ liệu ở đâu (nơi đó và mọi đơn vị con).')
                    ->schema([
                        // Trang Edit/Create nap san du lieu (EditUser::mutateFormDataBeforeFill)
                        // va luu bang User::syncAssignments(), co kiem tra lai quyen tung dong.
                        Repeater::make('assignments')
                            ->hiddenLabel()
                            ->schema([
                                Select::make('org_unit_id')
                                    ->label('Nơi làm')
                                    ->options(fn (?User $record): array => self::unitOptions($record))
                                    ->required()
                                    ->searchable()
                                    ->live()
                                    ->distinct()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
                                // Chi gom vai tro nguoi dang dang nhap duoc phep phan cong o noi da chon;
                                // Select tu chan gia tri nam ngoai danh sach.
                                Select::make('role_id')
                                    ->label('Vai trò')
                                    ->options(fn (Get $get, ?User $record): array => self::roleOptions($get('org_unit_id'), $record))
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->defaultItems(1)
                            ->addActionLabel('Thêm nơi làm')
                            ->dehydrated(false)
                            ->saveRelationshipsUsing(function (User $record, ?array $state): void {
                                $record->syncAssignments(array_values($state ?? []), self::user());
                            })
                            ->disabled(fn (?User $record): bool => self::isSelf($record))
                            ->helperText(fn (?User $record): ?string => self::isSelf($record)
                                ? 'Không thể tự đổi phân công của chính mình.'
                                : null),
                    ]),
            ]);
    }

    /**
     * Don vi da tat chi hien khi dang la noi lam cua nguoi nay, de luu lai ho so khong mat phan cong cu.
     *
     * @return array<int, string>
     */
    private static function unitOptions(?User $record): array
    {
        $current = $record?->assignments->pluck('org_unit_id')->all() ?? [];
        $options = OrgUnit::treeOptions(self::user(), fn (OrgUnit $unit): bool => $unit->is_active || in_array($unit->id, $current, true));

        foreach (OrgUnit::query()->whereKey($current)->where('is_active', false)->pluck('id') as $id) {
            if (isset($options[$id])) {
                $options[$id] .= ' (đã ngừng hoạt động)';
            }
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    private static function roleOptions(int|string|null $unitId, ?User $record): array
    {
        $unit = $unitId ? OrgUnit::query()->find($unitId) : null;

        if ($unit === null) {
            return [];
        }

        return Role::query()
            ->with('permissions')
            ->orderBy('name')
            ->get()
            ->filter(fn (Role $role): bool => self::user()->canAssign($unit, $role)
                // Don vi da tat: chi con vai tro dang giu o do.
                && ($unit->is_active || $record?->assignments->contains(
                    fn (StaffAssignment $assignment): bool => $assignment->org_unit_id === $unit->id && $assignment->role_id === $role->id,
                )))
            ->mapWithKeys(fn (Role $role): array => [$role->id => $role->label()])
            ->all();
    }

    private static function isSelf(?User $record): bool
    {
        return $record !== null && $record->is(self::user());
    }

    private static function user(): User
    {
        /** @var User */
        return Auth::user();
    }
}
