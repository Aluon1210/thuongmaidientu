<?php

namespace Database\Seeders;

use App\Models\Role;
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
    /**
     * Vai tro mau va quyen o giai doan 1 (ten quyen theo quy uoc cua Shield).
     * Chu doanh nghiep dung vai tro super_admin cua Shield: duoc phep moi thao tac.
     *
     * @var array<string, list<string>>
     */
    public const DEFAULT_ROLES = [
        'Quản lý' => [
            'ViewAny:OrgUnit', 'View:OrgUnit', 'Create:OrgUnit', 'Update:OrgUnit', 'Delete:OrgUnit',
            'ViewAny:User', 'View:User', 'Create:User', 'Update:User', 'Delete:User',
            'View:XepHangCuaHang', 'View:TongQuan',
            'ViewAny:DonHang', 'View:DonHang', 'XuLy:DonHang',
            'Duyet:ChungTu',
        ],
        'Kế toán' => ['ViewAny:OrgUnit', 'View:OrgUnit', 'ViewAny:User', 'View:User', 'View:XepHangCuaHang', 'View:TongQuan', 'ViewAny:DonHang', 'View:DonHang'],
        'Thủ kho' => [],
        'Thu ngân' => ['ViewAny:DonHang', 'View:DonHang', 'XuLy:DonHang'],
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
