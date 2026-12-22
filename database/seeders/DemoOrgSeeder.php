<?php

namespace Database\Seeders;

use App\Enums\OrgUnitType;
use App\Models\OrgUnit;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Du lieu mau cho may dev. Moi tai khoan dung mat khau "password".
 *
 *   chu@example.com          Chu doanh nghiep   (goc)
 *   ketoan@example.com       Ke toan            (goc)
 *   ql.chuoia@example.com    Quan ly            Chuoi A
 *   ql.mienbac@example.com   Quan ly            Mien Bac (Chuoi A)
 *   ql.a01@example.com       Quan ly            Cua hang A01, va Thu ngan o Cua hang A02
 *   thungan.a01@example.com  Thu ngan           Cua hang A01
 *   thukho.a01@example.com   Thu kho            Cua hang A01
 *   ql.chuoib@example.com    Quan ly            Chuoi B
 */
class DemoOrgSeeder extends Seeder
{
    public function run(): void
    {
        // Goc cay da duoc migration tao san (ma DN).
        $company = OrgUnit::query()->whereNull('parent_id')->firstOrFail();
        $company->update(['name' => 'Công ty Demo']);

        $chainA = $this->unit('A', 'Chuỗi A', OrgUnitType::Chain, $company);
        $north = $this->unit('A-MB', 'Miền Bắc', OrgUnitType::Region, $chainA);
        $a01 = $this->unit('A01', 'Cửa hàng A01 - Hoàn Kiếm', OrgUnitType::Store, $north, '21.0285, 105.8542');
        $a02 = $this->unit('A02', 'Cửa hàng A02 - Cầu Giấy', OrgUnitType::Store, $north, '21.0362, 105.7906');
        $south = $this->unit('A-MN', 'Miền Nam', OrgUnitType::Region, $chainA);
        $this->unit('A11', 'Cửa hàng A11 - Quận 1', OrgUnitType::Store, $south, '10.7769, 106.7009');
        $this->unit('A-KHO', 'Kho Chuỗi A', OrgUnitType::Warehouse, $chainA, '20.9990, 105.8000');

        $chainB = $this->unit('B', 'Chuỗi B', OrgUnitType::Chain, $company);
        $centre = $this->unit('B-MT', 'Miền Trung', OrgUnitType::Region, $chainB);
        $this->unit('B01', 'Cửa hàng B01 - Đà Nẵng', OrgUnitType::Store, $centre, '16.0544, 108.2022');

        $this->staff('chu@example.com', 'Chủ Doanh Nghiệp', [[$company, Role::OWNER]]);
        $this->staff('ketoan@example.com', 'Kế Toán Tổng', [[$company, 'Kế toán']]);
        $this->staff('ql.chuoia@example.com', 'Quản Lý Chuỗi A', [[$chainA, 'Quản lý']]);
        $this->staff('ql.mienbac@example.com', 'Quản Lý Miền Bắc', [[$north, 'Quản lý']]);
        $this->staff('ql.a01@example.com', 'Lan (QL A01, thu ngân A02)', [[$a01, 'Quản lý'], [$a02, 'Thu ngân']]);
        $this->staff('thungan.a01@example.com', 'Thu Ngân A01', [[$a01, 'Thu ngân']]);
        $this->staff('thukho.a01@example.com', 'Thủ Kho A01', [[$a01, 'Thủ kho']]);
        $this->staff('ql.chuoib@example.com', 'Quản Lý Chuỗi B', [[$chainB, 'Quản lý']]);
    }

    private function unit(string $code, string $name, OrgUnitType $type, OrgUnit $parent, ?string $coordinates = null): OrgUnit
    {
        return OrgUnit::query()->firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'type' => $type, 'parent_id' => $parent->id, 'coordinates' => $coordinates],
        );
    }

    /**
     * @param  list<array{0: OrgUnit, 1: string}>  $assignments
     */
    private function staff(string $email, string $name, array $assignments): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => 'password'],
        );

        $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

        foreach ($assignments as [$unit, $roleName]) {
            $user->assignments()->firstOrCreate([
                'org_unit_id' => $unit->id,
                'role_id' => Role::findByName($roleName, 'web')->id,
            ]);
        }
    }
}
