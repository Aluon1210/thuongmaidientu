<?php

namespace Database\Seeders;

use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Enums\OrgUnitType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * 1.000 san pham de do toc do trang khach (WEB-11). Chi chay tren co so du lieu do rieng.
 * Chay sau DemoSanPhamSeeder. Ton ghi thang vao ton_kho, khong co so kho, nen khong dung de thu nghiep vu kho.
 */
class DuLieuLonSeeder extends Seeder
{
    public const SO_SAN_PHAM = 1000;

    /** Chot an toan dung chung cho cac bo sinh du lieu lon. */
    public static function chiChayTrenCsdlDo(string $csdl): void
    {
        if (app()->isProduction() || ($csdl !== ':memory:' && ! str_contains($csdl, '_do_') && ! str_ends_with($csdl, '_kiem_thu'))) {
            throw new RuntimeException("Khong sinh du lieu lon vao $csdl: chi chay tren co so du lieu do rieng.");
        }
    }

    public function run(): void
    {
        self::chiChayTrenCsdlDo(DB::getDatabaseName());

        $nhom = DB::table('nhom_hang')->whereNotNull('nhom_cha_id')->pluck('id')->all();
        $cuaHang = DB::table('org_units')->where('type', OrgUnitType::Store->value)->pluck('id')->all();
        $moc = ['created_at' => now(), 'updated_at' => now()];
        $vietNam = GiaBanTheoNuoc::idNuoc();
        $lao = GiaBanTheoNuoc::idNuoc('LA');

        DB::transaction(function () use ($nhom, $cuaHang, $moc, $vietNam, $lao): void {
            for ($i = DB::table('san_pham')->count(); $i < self::SO_SAN_PHAM; $i++) {
                $sanPham = DB::table('san_pham')->insertGetId([
                    'nhom_hang_id' => $nhom[$i % count($nhom)],
                    'ten' => sprintf('Sản phẩm thử %04d', $i),
                    'duong_dan' => sprintf('san-pham-thu-%04d', $i),
                    'ten_thuoc_tinh_1' => 'Màu',
                    'so_thang_bao_hanh' => [0, 6, 12, 24][$i % 4],
                    'trang_thai' => 'da_dang',
                    'dang_luc' => now()->subMinutes($i),
                    ...$moc,
                ]);

                foreach (['Đen', 'Trắng', 'Xanh'] as $j => $mau) {
                    $bienThe = DB::table('bien_the')->insertGetId([
                        'san_pham_id' => $sanPham,
                        'ma_hang' => sprintf('THU%04d-%d', $i, $j),
                        'thuoc_tinh_1' => $mau,
                        ...$moc,
                    ]);
                    $muc = ($i * 137) % 400 + 1;
                    DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $bienThe, 'quoc_gia_id' => $vietNam, 'gia_ban' => $muc * 100_000, ...$moc]);
                    // Gia kip chi de do hai nuoc, khong phai ty gia; cu muoi san pham co mot cai chua ban o Lao.
                    if ($i % 10 !== 5) {
                        DB::table('gia_ban_theo_nuoc')->insert(['bien_the_id' => $bienThe, 'quoc_gia_id' => $lao, 'gia_ban' => $muc * 85_000, ...$moc]);
                    }
                    // Cu muoi san pham co mot cai het hang o moi cua hang.
                    if ($i % 10 !== 0) {
                        DB::table('ton_kho')->insert(['don_vi_id' => $cuaHang[($i + $j) % count($cuaHang)], 'bien_the_id' => $bienThe, 'so_luong' => 5, ...$moc]);
                    }
                }

                if ($i % 3 === 0) {
                    DB::table('danh_gia')->insert(['san_pham_id' => $sanPham, 'ho_ten' => 'Khách thử', 'so_sao' => $i % 5 + 1, 'trang_thai' => 'da_duyet', ...$moc]);
                }
            }
        });
    }
}
