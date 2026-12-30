<?php

namespace Database\Seeders;

use App\Actions\NhapTonDauKy;
use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * San pham mau cho may dev, danh sach o DuLieuSanPhamMau.
 * Chay sau DemoOrgSeeder. Ton dau ky ghi qua phieu kiem ke de ton_kho khop voi bien_dong_kho.
 */
class DemoSanPhamSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $nhom = $this->nhomHang();
            $sanPhamMau = DuLieuSanPhamMau::sanPham();
            $maCuaHang = array_keys(array_merge(...array_column($sanPhamMau, 'kho')));
            $cuaHang = OrgUnit::query()->whereIn('code', $maCuaHang)->pluck('id', 'code');
            $nguoi = User::query()->where('email', 'chu@example.com')->firstOrFail();
            $luc = now();
            $moc = ['created_at' => $luc, 'updated_at' => $luc];
            $ton = [];
            $lao = OrgUnit::query()->where('code', 'L01')->value('id');

            foreach ($sanPhamMau as $thuTu => $sp) {
                if (DB::table('san_pham')->where('duong_dan', $sp['ma'])->exists()) {
                    continue;
                }

                $tenThuocTinh = array_keys($sp['tt']);

                $sanPham = DB::table('san_pham')->insertGetId([
                    'nhom_hang_id' => $nhom[$sp['nhom']],
                    'ten' => $sp['ten'],
                    'duong_dan' => $sp['ma'],
                    'ten_thuoc_tinh_1' => $tenThuocTinh[0] ?? null,
                    'ten_thuoc_tinh_2' => $tenThuocTinh[1] ?? null,
                    'so_thang_bao_hanh' => $sp['bh'],
                    'trang_thai' => 'da_dang',
                    'dang_luc' => Carbon::createFromFormat('!Ym', (string) $sp['ra']),
                    ...$moc,
                ]);

                // shortcut: moi bien the cung gia "tu", ton kho don vao bien the dau; tach ra khi can thu gia theo dung luong.
                foreach (Arr::crossJoin(...array_values($sp['tt'])) as $i => $giaTri) {
                    $bienThe = DB::table('bien_the')->insertGetId([
                        'san_pham_id' => $sanPham,
                        'ma_hang' => sprintf('SP%03d-%02d', $thuTu + 1, $i + 1),
                        'thuoc_tinh_1' => $giaTri[0] ?? null,
                        'thuoc_tinh_2' => $giaTri[1] ?? null,
                        ...$moc,
                    ]);
                    DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $bienThe, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc(), 'gia_ban' => $sp['gia'], ...$moc]);

                    // Vai mon dau co gia kip va ton o cua hang Lao mau de thu quay; con lai "chua co gia o Lao".
                    if ($thuTu < 3 && $lao !== null) {
                        $giaKip = intdiv($sp['gia'] * 5, 6000) * 1000;
                        DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $bienThe, 'quoc_gia_id' => GiaBanTheoNuoc::idNuoc('LA'), 'gia_ban' => $giaKip, ...$moc]);
                        if ($i === 0) {
                            $ton['L01'][$bienThe] = ['so_luong' => 5, 'gia_von' => intdiv($giaKip * 8, 10)];
                        }
                    }

                    // Cua hang chua co trong cay to chuc mau thi bo qua.
                    if ($i === 0) {
                        foreach ($cuaHang->intersectByKeys(array_filter($sp['kho'])) as $ma => $donVi) {
                            $ton[$ma][$bienThe] = ['so_luong' => $sp['kho'][$ma], 'gia_von' => intdiv($sp['gia'] * 8, 10)];
                        }
                    }
                }
            }

            foreach ($ton as $ma => $dong) {
                app(NhapTonDauKy::class)->handle(OrgUnit::query()->where('code', $ma)->firstOrFail(), $dong, $nguoi, 'Tồn đầu kỳ (dữ liệu mẫu)');
            }
        });
    }

    /**
     * @return array<string, int> [duong dan nhom con => id]
     */
    private function nhomHang(): array
    {
        $ids = [];
        $them = fn (string $duongDan, string $ten, ?int $cha): int => DB::table('nhom_hang')->insertGetId([
            'nhom_cha_id' => $cha,
            'ten' => $ten,
            'duong_dan' => $duongDan,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (DuLieuSanPhamMau::NHOM as $duongDan => $nhom) {
            $cha = DB::table('nhom_hang')->where('duong_dan', $duongDan)->value('id');
            $cha ??= $them($duongDan, $nhom['ten'], null);

            foreach ($nhom['con'] as $con => $ten) {
                $ids[$con] = DB::table('nhom_hang')->where('duong_dan', $con)->value('id')
                    ?? $them($con, $ten, $cha);
            }
        }

        return $ids;
    }
}
