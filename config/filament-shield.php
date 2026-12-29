<?php

declare(strict_types=1);
use App\Filament\Pages\ChonHang;
use App\Filament\Pages\ConHang;
use App\Filament\Pages\MucTonToiThieu;
use App\Filament\Pages\PhieuChoDuyet;
use App\Modules\BanTaiQuay\Filament\Pages\BanHang;
use App\Modules\BanTaiQuay\Filament\Pages\CaLamCuaToi;
use App\Modules\BanTaiQuay\Filament\Pages\DonTrongCa;
use App\Modules\BanTaiQuay\Filament\Pages\DuyetGiamGiaQuay;
use App\Modules\BanTaiQuay\Filament\Pages\HoanTienMatQuay;
use App\Modules\BanTaiQuay\Filament\Pages\SoQuyTienMat;
use App\Modules\BanTaiQuay\Filament\Pages\TraCuuBaoHanh;
use App\Modules\BaoCao\Filament\Pages\TongQuan;
use App\Modules\BaoCao\Filament\Widgets\ChuaKiemKe;
use App\Modules\BaoCao\Filament\Widgets\DoanhThuTheoChuoi;
use App\Modules\BaoCao\Filament\Widgets\DoanhThuTheoNgay;
use App\Modules\BaoCao\Filament\Widgets\HangBanChay;
use App\Modules\BaoCao\Filament\Widgets\HangSapHet;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\HoaDonVanHanh\Filament\Pages\HoaDonChuaGui;
use App\Modules\KhachHang\Filament\Resources\KhachHang\KhachHangResource;
use App\Modules\Nen\Filament\Pages\BangCongNhanVien;
use App\Modules\Nen\Filament\Pages\GiamSatTruyCap;
use App\Modules\NoiDung\Filament\Resources\BinhLuan\BinhLuanResource;
use App\Modules\NoiDung\Filament\Resources\DanhGia\DanhGiaResource;
use App\Modules\ThanhToan\Filament\Pages\DoiChieuChuyenKhoan;
use App\Modules\ThanhToan\Filament\Pages\TienVeChuaKhop;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Widgets\AccountWidget;

return [

    /*
    |--------------------------------------------------------------------------
    | Shield Resource
    |--------------------------------------------------------------------------
    |
    | Here you may configure the built-in role management resource. You can
    | customize the URL, choose whether to show model paths, group it under
    | a cluster, and decide which permission tabs to display.
    |
    */

    'shield_resource' => [
        'slug' => 'shield/roles',
        'show_model_path' => true,
        'cluster' => null,
        'tabs' => [
            'pages' => true,
            'widgets' => true,
            'resources' => true,
            'custom_permissions' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy
    |--------------------------------------------------------------------------
    |
    | When your application supports teams, Shield will automatically detect
    | and configure the tenant model during setup. This enables tenant-scoped
    | roles and permissions throughout your application.
    |
    */

    'tenant_model' => null,

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | This value contains the class name of your user model. This model will
    | be used for role assignments and must implement the HasRoles trait
    | provided by the Spatie\Permission package.
    |
    */

    'auth_provider_model' => 'App\\Modules\\Nen\\Models\\User',

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | Here you may define a super admin that has unrestricted access to your
    | application. You can choose to implement this via Laravel's gate system
    | or as a traditional role with all permissions explicitly assigned.
    |
    */

    'super_admin' => [
        'enabled' => true,
        'name' => 'super_admin',
        // Bat: chu cua hang (super_admin) luon duoc phep moi thao tac,
        // ke ca voi man hinh moi them ma chua chay lai shield:generate.
        'define_via_gate' => true,
        'intercept_gate' => 'before',
    ],

    /*
    |--------------------------------------------------------------------------
    | Panel User
    |--------------------------------------------------------------------------
    |
    | When enabled, Shield will create a basic panel user role that can be
    | assigned to users who should have access to your Filament panels but
    | don't need any specific permissions beyond basic authentication.
    |
    */

    // Tat: neu bat, moi tai khoan moi (ke ca khach tu dang ky tren website)
    // se tu dong duoc vao /admin. Quyen vao /admin xet trong User::canAccessPanel().
    'panel_user' => [
        'enabled' => false,
        'name' => 'panel_user',
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Builder
    |--------------------------------------------------------------------------
    |
    | You can customize how permission keys are generated to match your
    | preferred naming convention and organizational standards. Shield uses
    | these settings when creating permission names from your resources.
    |
    | Supported formats: snake, kebab, pascal, camel, upper_snake, lower_snake
    |
    | Note: The separator must not conflict with the case format's own
    | delimiter. For example, `_` cannot be used with snake/lower_snake/
    | upper_snake, and `-` cannot be used with kebab.
    |
    | When `format_custom_permission_keys` is true (default), custom
    | permissions defined below will have their keys formatted according to
    | the case setting. If your custom permissions come from external sources
    | (e.g. Terraform, Keycloak) and must remain unchanged, set this to false.
    | When using the separator in custom permission definitions, each segment
    | will be formatted independently (e.g. 'view:system_log' with pascal
    | case becomes 'View:SystemLog').
    |
    */

    'permissions' => [
        'separator' => ':',
        'case' => 'pascal',
        'generate' => true,
        'format_custom_permission_keys' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | Shield can automatically generate Laravel policies for your resources.
    | Generated policies mirror each model's location: models under
    | app/Models map into the path below (keeping their nesting), models in
    | any other "Models" directory get a sibling "Policies" directory, and
    | vendor models fall back to the path below. When merge is enabled, the
    | methods below will be combined with any resource-specific methods you
    | define in the resources section.
    |
    */

    'policies' => [
        'path' => app_path('Policies'),
        'merge' => true,
        'generate' => true,
        'methods' => [
            'viewAny', 'view', 'create', 'update', 'delete', 'deleteAny', 'restore',
            'forceDelete', 'forceDeleteAny', 'restoreAny', 'replicate', 'reorder',
        ],
        'single_parameter_methods' => [
            'viewAny',
            'create',
            'deleteAny',
            'forceDeleteAny',
            'restoreAny',
            'reorder',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    |
    | Shield supports multiple languages out of the box. When enabled, you
    | can provide translated labels for permissions to create a more
    | localized experience for your international users.
    |
    */

    'localization' => [
        'enabled' => false,
        'key' => 'filament-shield::filament-shield.resource_permission_prefixes_labels',
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Here you can fine-tune permissions for specific Filament resources.
    | Use the 'manage' array to override the default policy methods for
    | individual resources, giving you granular control over permissions.
    |
    */

    'resources' => [
        'subject' => 'model',
        'manage' => [
            RoleResource::class => [
                'viewAny',
                'view',
                'create',
                'update',
                'delete',
            ],
            // Bon quyen dung den (KH-01). merge = true nen Shield hien them quyen mac dinh; KhachHangPolicy tu choi chung.
            KhachHangResource::class => [
                'viewAny',
                'view',
                'update',
                'delete',
            ],
            // Nhu tren (ND-06, ND-07); hai Policy viet tay, khong de Shield sinh lai.
            DanhGiaResource::class => [
                'viewAny',
                'view',
                'update',
                'delete',
            ],
            BinhLuanResource::class => [
                'viewAny',
                'view',
                'update',
                'delete',
            ],
        ],
        'exclude' => [
            //
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Most Filament pages only require view permissions. Pages listed in the
    | exclude array will be skipped during permission generation and won't
    | appear in your role management interface.
    |
    */

    'pages' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            TongQuan::class,
            // Chi chu doanh nghiep (VH-11), khong sinh quyen trang.
            GiamSatTruyCap::class,
            // Dung ChamCong::QUYEN o muc custom_permissions.
            BangCongNhanVien::class,
            // Dung quyen ChonHang:SanPham o muc custom_permissions.
            ChonHang::class,
            MucTonToiThieu::class,
            // Moi nhan vien tra cuu duoc (KHO-13), khong sinh quyen trang.
            ConHang::class,
            // Dung quyen XuLy:TienVe o muc custom_permissions.
            TienVeChuaKhop::class,
            // Cung dung quyen XuLy:TienVe.
            DoiChieuChuyenKhoan::class,
            // Dung quyen duyet chung cua QuyTacDuyet (KHO-07).
            PhieuChoDuyet::class,
            // Dung CaLamViec::QUYEN (QUAY-01).
            CaLamCuaToi::class,
            // Dung CaLamViec::QUYEN (QUAY-08).
            DonTrongCa::class,
            // Dung CaLamViec::QUYEN (QUAY-02).
            BanHang::class,
            // Dung TraCuuHoaDon::QUYEN (QUAY-11).
            TraCuuBaoHanh::class,
            // Dung quyen View:SoQuy o muc custom_permissions (QUAY-17).
            SoQuyTienMat::class,
            // Dung quyen duyet chung cua QuyTacDuyet.
            DuyetGiamGiaQuay::class,
            // Dung quyen Duyet:ChungTu hoac CaLamViec::QUYEN.
            HoanTienMatQuay::class,
            // Dung quyen XuLy:HoaDon o muc custom_permissions (HD-02).
            HoaDonChuaGui::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    |
    | Like pages, widgets typically only need view permissions. Add widgets
    | to the exclude array if you don't want them to appear in your role
    | management interface.
    |
    */

    'widgets' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            ChuaKiemKe::class,
            AccountWidget::class,
            // Bang tong quan dung chung quyen View:TongQuan o muc custom_permissions.
            SoLieuTongQuan::class,
            DoanhThuTheoNgay::class,
            DoanhThuTheoChuoi::class,
            HangBanChay::class,
            HangSapHet::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Permissions
    |--------------------------------------------------------------------------
    |
    | Sometimes you need permissions that don't map to resources, pages, or
    | widgets. Define any custom permissions here and they'll be available
    | when editing roles in your application.
    |
    | Keys are formatted per the Permission Builder settings above; set
    | permissions.format_custom_permission_keys to false to use them as-is.
    |
    */

    'custom_permissions' => [
        'NhapTonDauKy:SanPham' => 'Nhập tồn đầu kỳ',
        'ChonHang:SanPham' => 'Chọn hàng và đặt mức tồn tối thiểu cho cửa hàng',
        'XuLy:DonHang' => 'Xử lý đơn trực tuyến',
        'BanTaiQuay:DonHang' => 'Bán hàng tại quầy (mở ca, thu tiền)',
        'TraCuu:DonHang' => 'Tra cứu hóa đơn và bảo hành (mọi cửa hàng)',
        'XuLy:PhieuBaoHanh' => 'Phân công và xử lý phiếu bảo hành',
        'TraMay:PhieuBaoHanh' => 'Bàn giao máy bảo hành cho khách',
        'Duyet:ChungTu' => 'Duyệt phiếu kho, giảm giá, hủy đơn',
        'ChamCong:Sua' => 'Xem bảng công và sửa giờ chấm công của nhân viên',
        'XuLy:TienVe' => 'Tiền chuyển khoản: đơn vị gốc xử lý và đối chiếu sao kê; cửa hàng chỉ xem đối chiếu',
        'XuLy:HoaDon' => 'Xem hóa đơn điện tử chưa gửi được và gửi lại',
        'View:TongQuan' => 'Xem bảng tổng quan',
        'Xem:GiaVon' => 'Xem giá vốn, lãi gộp và giá nhập trên phiếu của người khác',
        'View:DoanhSoTheoNguoiBan' => 'Xem doanh số từng nhân viên',
        'Dat:ChiTieuThang' => 'Đặt và chia chỉ tiêu doanh số tháng',
        'View:SoQuy' => 'Xem sổ quỹ tiền mặt của cửa hàng',
        'Lap:PhieuThuChi' => 'Lập phiếu thu, chi, nộp tiền mặt',
        // shortcut: chua co tai nguyen Filament nen khai o day, khong thi luu vai tro la mat quyen; go khi co tai nguyen.
        'ViewAny:PhieuChiNhaCungCap' => 'Xem danh sách phiếu chi và công nợ',
        'View:PhieuChiNhaCungCap' => 'Xem phiếu chi',
        'Create:PhieuChiNhaCungCap' => 'Ghi phiếu chi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Entity Discovery
    |--------------------------------------------------------------------------
    |
    | By default, Shield only looks for entities in your default Filament
    | panel. Enable these options if you're using multiple panels and want
    | Shield to discover entities across all of them.
    |
    */

    'discovery' => [
        'discover_all_resources' => false,
        'discover_all_widgets' => false,
        'discover_all_pages' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Policy
    |--------------------------------------------------------------------------
    |
    | Shield can automatically register a policy for role management itself.
    | This lets you control who can manage roles using Laravel's built-in
    | authorization system. Requires a RolePolicy class in your app.
    |
    */

    'register_role_policy' => true,

];
