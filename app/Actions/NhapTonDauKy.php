<?php

namespace App\Actions;

use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ghi ton dau ky cho mot cua hang hoac kho: phieu kiem ke, dong ton va so kho trong mot giao dich.
 * Moi cap don vi - bien the chi nhap mot lan; sau do ton chi doi qua chung tu kho.
 */
class NhapTonDauKy
{
    public function __construct(private GhiKho $kho) {}

    /**
     * @param  array<int, array{so_luong: int, gia_von: int}>  $dong  khoa la id bien the; so luong 0 thi bo qua
     * @return int id phieu kiem ke
     */
    public function handle(OrgUnit $donVi, array $dong, User $nguoi, string $ghiChu = 'Tồn đầu kỳ'): int
    {
        if (! in_array($donVi->type, [OrgUnitType::Store, OrgUnitType::Warehouse], true)) {
            throw ValidationException::withMessages(['don_vi_id' => 'Chỉ cửa hàng và kho mới giữ tồn.']);
        }

        $dong = array_filter($dong, fn (array $d): bool => $d['so_luong'] > 0);

        if ($dong === [] || min(array_column($dong, 'gia_von')) < 0) {
            throw ValidationException::withMessages(['dong' => 'Nhập số lượng lớn hơn 0 và giá vốn không âm.']);
        }

        return DB::transaction(function () use ($donVi, $dong, $nguoi, $ghiChu): int {
            // Khoa dong ton truoc roi moi doc so kho: nguoi vao sau thay dong so cua nguoi truoc.
            // Chua co dong ton thi MariaDB khoa cheo mot nguoi, lan thu lai thay so.
            $this->kho->khoa($donVi->id, array_keys($dong));
            if (DB::table('bien_dong_kho')->where('don_vi_id', $donVi->id)->whereIn('bien_the_id', array_keys($dong))->exists()) {
                throw ValidationException::withMessages(['dong' => 'Có biến thể đã có nhập xuất ở đơn vị này, không nhập tồn đầu kỳ được nữa.']);
            }

            $luc = now();
            $moc = ['created_at' => $luc, 'updated_at' => $luc];
            $phieu = DB::table('phieu_kiem_ke')->insertGetId([
                'don_vi_id' => $donVi->id,
                'trang_thai' => 'hoan_thanh',
                'ghi_chu' => $ghiChu,
                'nguoi_tao_id' => $nguoi->id,
                'nguoi_duyet_id' => $nguoi->id,
                'duyet_luc' => $luc,
                'hoan_thanh_luc' => $luc,
                ...$moc,
            ]);

            DB::table('chi_tiet_phieu_kiem_ke')->insert(array_map(fn (int $bienThe): array => [
                'phieu_kiem_ke_id' => $phieu,
                'bien_the_id' => $bienThe,
                'so_luong_he_thong' => 0,
                'so_luong_dem' => $dong[$bienThe]['so_luong'],
            ], array_keys($dong)));

            $this->kho->ghi($donVi->id, $dong, 'phieu_kiem_ke', $phieu, $nguoi);

            return $phieu;
        }, 5);
    }
}
