<?php

namespace Database\Seeders;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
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
 *   ql.hanoi@example.com     Quan ly            Tinh Ha Noi (A01, A02, B02)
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
        $a11 = $this->unit('A11', 'Cửa hàng A11 - Quận 1', OrgUnitType::Store, $south, '10.7769, 106.7009');
        $this->unit('A-KHO', 'Kho Chuỗi A', OrgUnitType::Warehouse, $chainA, '20.9990, 105.8000');

        $chainB = $this->unit('B', 'Chuỗi B', OrgUnitType::Chain, $company);
        $centre = $this->unit('B-MT', 'Miền Trung', OrgUnitType::Region, $chainB);
        $b01 = $this->unit('B01', 'Cửa hàng B01 - Đà Nẵng', OrgUnitType::Store, $centre, '16.0544, 108.2022');
        $b02 = $this->unit('B02', 'Cửa hàng B02 - Hà Đông', OrgUnitType::Store, $chainB, '20.9714, 105.7788');

        // Tinh gom cua hang cua nhieu chuoi. Chi gan cua hang chua co tinh, de khong ghi de lua chon da sua.
        $haNoi = $this->unit('T-HN', 'Hà Nội', OrgUnitType::Province, $company);
        $provinces = [
            [$haNoi, [$a01, $a02, $b02]],
            [$this->unit('T-DN', 'Đà Nẵng', OrgUnitType::Province, $company), [$b01]],
            [$this->unit('T-HCM', 'TP.HCM', OrgUnitType::Province, $company), [$a11]],
        ];
        foreach ($provinces as [$province, $stores]) {
            foreach ($stores as $store) {
                if ($store->refresh()->province_id === null) {
                    $store->update(['province_id' => $province->id]);
                }
            }
        }

        $this->staff('chu@example.com', 'Chủ Doanh Nghiệp', [[$company, Role::OWNER]]);
        $this->staff('ketoan@example.com', 'Kế Toán Tổng', [[$company, 'Kế toán']]);
        $this->staff('ql.chuoia@example.com', 'Quản Lý Chuỗi A', [[$chainA, 'Quản lý']]);
        $this->staff('ql.mienbac@example.com', 'Quản Lý Miền Bắc', [[$north, 'Quản lý']]);
        $this->staff('ql.a01@example.com', 'Lan (QL A01, thu ngân A02)', [[$a01, 'Quản lý'], [$a02, 'Thu ngân']]);
        $this->staff('thungan.a01@example.com', 'Thu Ngân A01', [[$a01, 'Thu ngân']]);
        $this->staff('thukho.a01@example.com', 'Thủ Kho A01', [[$a01, 'Thủ kho']]);
        $this->staff('ql.chuoib@example.com', 'Quản Lý Chuỗi B', [[$chainB, 'Quản lý']]);
        $this->staff('ql.hanoi@example.com', 'Quản Lý Tỉnh Hà Nội', [[$haNoi, 'Quản lý']]);
    }

    private function unit(string $code, string $name, OrgUnitType $type, OrgUnit $parent, ?string $coordinates = null): OrgUnit
    {
        return OrgUnit::query()->firstOrCreate(
            ['code' => $code],
            ['name' => $name, 'type' => $type, 'parent_id' => $parent->id, 'coordinates' => $coordinates, 'nhan_don_truc_tuyen' => $type === OrgUnitType::Store],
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

        $user->forceFill([
            'email_verified_at' => $user->email_verified_at ?? now(),
            'ma_nhan_vien' => $user->ma_nhan_vien ?? User::staffCode($user->id),
        ])->save();

        foreach ($assignments as [$unit, $roleName]) {
            $user->assignments()->firstOrCreate([
                'org_unit_id' => $unit->id,
                'role_id' => Role::findByName($roleName, 'web')->id,
            ]);
        }
    }
}
