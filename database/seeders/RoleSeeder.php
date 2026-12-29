<?php

namespace Database\Seeders;

use App\Modules\Nen\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Tao vai tro mau va quyen mac dinh. Chay lai nhieu lan khong sao, dung duoc tren production:
 *   php artisan db:seed --class=RoleSeeder
 *
 * Chu doanh nghiep tu tao them vai tro va chinh quyen trong /admin/shield/roles.
 * Seeder nay chi THEM quyen con thieu cho vai tro mau, khong go quyen chu da tu cap.
 *
 * Gan chu doanh nghiep cho mot tai khoan (o don vi goc, thuong co id = 1):
 *   php artisan shield:super-admin --user=<id nguoi dung> --tenant=<id don vi goc>
 */
class RoleSeeder extends Seeder
{
    private const THU_KHO = [
        'ViewAny:NhaCungCap', 'View:NhaCungCap',
        'ViewAny:PhieuNhapHang', 'View:PhieuNhapHang', 'Create:PhieuNhapHang', 'Update:PhieuNhapHang',
        'ViewAny:BienDongKho', 'View:BienDongKho',
        'ViewAny:SanPham', 'View:SanPham', 'Create:SanPham',
        'ViewAny:PhieuKiemKe', 'View:PhieuKiemKe', 'Create:PhieuKiemKe', 'Update:PhieuKiemKe',
        'ViewAny:PhieuChuyenKho', 'View:PhieuChuyenKho', 'Create:PhieuChuyenKho', 'Update:PhieuChuyenKho',
    ];

    private const KE_TOAN = [
        'ViewAny:OrgUnit', 'View:OrgUnit', 'ViewAny:User', 'View:User', 'View:XepHangCuaHang', 'View:TongQuan', 'View:BangHoaHong', 'ViewAny:DonHang', 'View:DonHang',
        'ViewAny:NhaCungCap', 'View:NhaCungCap', 'Create:NhaCungCap', 'Update:NhaCungCap',
        'ViewAny:PhieuNhapHang', 'View:PhieuNhapHang',
        'ViewAny:PhieuChiNhaCungCap', 'View:PhieuChiNhaCungCap', 'Create:PhieuChiNhaCungCap',
        'ViewAny:BienDongKho', 'View:BienDongKho',
        'ViewAny:PhieuKiemKe', 'View:PhieuKiemKe',
        'ViewAny:PhieuChuyenKho', 'View:PhieuChuyenKho',
        'XuLy:TienVe',
        'View:SoQuy',
        'XuLy:HoaDon',
        'Xem:GiaVon',
    ];

    /**
     * Vai tro mau va quyen mac dinh (ten quyen theo quy uoc cua Shield).
     * Quan ly phai co du quyen cua Thu kho va Ke toan thi moi bo nhiem duoc ho.
     * Chu doanh nghiep dung vai tro super_admin cua Shield: duoc phep moi thao tac.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_ROLES = [
        'Quản lý' => [
            'ViewAny:OrgUnit', 'View:OrgUnit', 'Create:OrgUnit', 'Update:OrgUnit', 'Delete:OrgUnit',
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User',
            'View:XepHangCuaHang', 'View:TongQuan', 'View:DoanhSoTheoNguoiBan', 'Dat:ChiTieuThang',
            'ViewAny:DonHang', 'View:DonHang', 'XuLy:DonHang', 'TraCuu:DonHang', 'BanTaiQuay:DonHang',
            'Duyet:ChungTu',
            'ViewAny:PhieuBaoHanh', 'View:PhieuBaoHanh', 'Create:PhieuBaoHanh', 'XuLy:PhieuBaoHanh', 'TraMay:PhieuBaoHanh',
            'Lap:PhieuThuChi',
            'ChamCong:Sua',
            'ChonHang:SanPham',
            'ViewAny:KhachHang', 'View:KhachHang', 'Update:KhachHang',
            // Duyet, tu choi, tra loi danh gia; chi co tac dung khi dang lam o don vi goc (DanhGiaPolicy).
            'ViewAny:DanhGia', 'View:DanhGia', 'Update:DanhGia',
            ...self::THU_KHO,
            ...self::KE_TOAN,
        ],
        'Kế toán' => self::KE_TOAN,
        'Thủ kho' => self::THU_KHO,
        'Thu ngân' => ['ViewAny:DonHang', 'View:DonHang', 'XuLy:DonHang', 'TraCuu:DonHang', 'BanTaiQuay:DonHang',
            'ViewAny:PhieuBaoHanh', 'View:PhieuBaoHanh', 'Create:PhieuBaoHanh', 'TraMay:PhieuBaoHanh'],
        'Kỹ thuật viên' => ['ViewAny:PhieuBaoHanh', 'View:PhieuBaoHanh', 'XuLy:PhieuBaoHanh'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findOrCreate(Role::OWNER, 'web');

        foreach (self::DEFAULT_ROLES as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');

            foreach ($permissions as $permission) {
                $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
