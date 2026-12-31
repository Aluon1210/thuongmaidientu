<?php

namespace Database\Seeders;

use App\Models\Anh;
use App\Models\GiaBanTheoNuoc;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use DateTimeImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Du lieu de thu tai (the VH-06): 50 cua hang (mot phan muoi o Lao), 100.000 don, 3.000 anh, ton o moi cua hang.
 * Chay sau DuLieuLonSeeder, tren co so du lieu do rieng. Ghi thang vao bang: khong co so kho, thanh toan
 * hay tep anh, nen chi dung de do toc do, khong dung de thu nghiep vu.
 */
class DuLieuTaiSeeder extends Seeder
{
    public const SO_CUA_HANG = 50;

    public const SO_DON = 100_000;

    public const SO_ANH = 3000;

    public const SO_KHACH = 20_000;

    private const MOI_LO = 1000;

    public function run(): void
    {
        DuLieuLonSeeder::chiChayTrenCsdlDo(DB::getDatabaseName());

        if (DB::table('don_hang')->exists()) {
            throw new RuntimeException('Da co don hang: bo sinh nay chi chay mot lan tren co so du lieu trong.');
        }

        // So co dinh de hai lan sinh ra cung mot bo du lieu.
        mt_srand(2026);
        $this->cuaHang();
        DB::transaction(function (): void {
            // Cua hang => nuoc; gia, ton va don cua moi cua hang lay theo nuoc cua no.
            $cuaHang = DB::table('org_units')->where('type', OrgUnitType::Store->value)->orderBy('id')->pluck('quoc_gia_id', 'id')->all();
            $bienThe = [];
            foreach (array_unique($cuaHang) as $nuoc) {
                $bienThe[$nuoc] = GiaBanTheoNuoc::noi(DB::table('bien_the'), $nuoc)
                    ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')->orderBy('bien_the.id')
                    ->get(['bien_the.id', 'gia_ban_theo_nuoc.gia_ban', 'san_pham.ten', 'san_pham.so_thang_bao_hanh'])->all();
            }

            $this->anh();
            $this->ton($cuaHang, $bienThe);
            $this->khach();
            $this->don($cuaHang, $bienThe);
        });
    }

    private function cuaHang(): void
    {
        // Cu muoi cua hang co mot cai o Lao (duoi Chuoi Lao, chua co tinh); con lai o Viet Nam, gan tinh cung nuoc.
        $vietNam = OrgUnit::query()->where('ma_quoc_gia', 'VN')->valueOrFail('id');
        $chuoiLao = OrgUnit::query()->where('code', 'L')->valueOrFail('id');
        $cha = OrgUnit::query()->where('quoc_gia_id', $vietNam)->whereIn('type', [OrgUnitType::Chain->value, OrgUnitType::Region->value])->orderBy('id')->get();
        $tinh = OrgUnit::query()->where('quoc_gia_id', $vietNam)->where('type', OrgUnitType::Province->value)->orderBy('id')->pluck('id')->all();
        $co = OrgUnit::query()->where('type', OrgUnitType::Store->value)->count();

        for ($i = $co; $i < self::SO_CUA_HANG; $i++) {
            $oLao = $i % 10 === 9;
            OrgUnit::query()->create([
                'code' => sprintf('TAI%03d', $i), 'name' => sprintf('Cửa hàng thử tải %03d', $i), 'type' => OrgUnitType::Store, 'nhan_don_truc_tuyen' => true,
                'parent_id' => $oLao ? $chuoiLao : $cha[$i % $cha->count()]->id, 'province_id' => $oLao ? null : $tinh[$i % count($tinh)],
                'coordinates' => $oLao ? sprintf('%.4f, %.4f', 17.9 + ($i % 5) * 0.1, 102.6) : sprintf('%.4f, %.4f', 10 + ($i % 11), 105.5 + ($i % 4) * 0.7),
            ]);
        }
    }

    private function anh(): void
    {
        $loai = (new Anh)->getMorphClass();
        $moc = ['created_at' => now(), 'updated_at' => now()];
        $dau = (int) DB::table('anh')->max('id') + 1;

        foreach (array_chunk(range($dau, $dau + self::SO_ANH - 1), self::MOI_LO) as $lo) {
            DB::table('anh')->insert(array_map(fn (int $id): array => ['id' => $id, 'van_ban_thay_the' => "Ảnh thử {$id}", ...$moc], $lo));
            DB::table('media')->insert(array_map(fn (int $id): array => [
                'model_type' => $loai, 'model_id' => $id, 'uuid' => (string) Str::uuid(), 'collection_name' => 'tep',
                'name' => "anh-{$id}", 'file_name' => "anh-{$id}.jpg", 'mime_type' => 'image/jpeg', 'disk' => 'public', 'conversions_disk' => 'public',
                'size' => 50_000, 'manipulations' => '[]', 'custom_properties' => '[]', 'generated_conversions' => '{"thu_nho":true}',
                'responsive_images' => '[]', 'order_column' => 1, ...$moc,
            ], $lo));
        }

        foreach (DB::table('san_pham')->orderBy('id')->pluck('id') as $i => $id) {
            DB::table('san_pham')->where('id', $id)->update(['anh_dai_dien_id' => $dau + $i % self::SO_ANH]);
        }
    }

    /**
     * Moi cua hang ban 600 mat hang, khoang mot phan muoi sap het.
     *
     * @param  array<int, int>  $cuaHang  id cua hang => id nuoc
     * @param  array<int, array<int, \stdClass>>  $bienThe  id nuoc => bien the co gia o nuoc do
     */
    private function ton(array $cuaHang, array $bienThe): void
    {
        $moc = ['created_at' => now(), 'updated_at' => now()];
        $dong = [];
        $c = 0;

        foreach ($cuaHang as $donVi => $nuoc) {
            $ds = $bienThe[$nuoc];
            for ($k = 0; $k < 600; $k++) {
                $dong[] = [
                    'don_vi_id' => $donVi, 'bien_the_id' => $ds[($c * 61 + $k) % count($ds)]->id,
                    'so_luong' => mt_rand(0, 40), 'ton_toi_thieu' => 3, 'gia_von_binh_quan' => 100_000, ...$moc,
                ];
            }
            DB::table('ton_kho')->upsert($dong, ['don_vi_id', 'bien_the_id'], ['so_luong', 'ton_toi_thieu', 'gia_von_binh_quan']);
            $dong = [];
            $c++;
        }
    }

    private function khach(): void
    {
        $moc = ['created_at' => now(), 'updated_at' => now()];

        foreach (array_chunk(range(1, self::SO_KHACH), self::MOI_LO) as $lo) {
            DB::table('khach_hang')->insert(array_map(fn (int $i): array => ['id' => $i, 'so_dien_thoai' => sprintf('09%08d', $i), 'ten' => "Khách thử {$i}", ...$moc], $lo));
        }
    }

    /**
     * Don trong 12 thang gan day; 80% tai quay, chu yeu da hoan thanh, moi don 1-3 dong, gia theo nuoc cua cua hang.
     *
     * @param  array<int, int>  $cuaHang  id cua hang => id nuoc
     * @param  array<int, array<int, \stdClass>>  $bienThe  id nuoc => bien the co gia o nuoc do
     */
    private function don(array $cuaHang, array $bienThe): void
    {
        $don = $dong = [];
        $bayGio = now()->getTimestamp();
        $idCuaHang = array_keys($cuaHang);

        for ($id = 1; $id <= self::SO_DON; $id++) {
            $trucTuyen = $id % 5 === 0;
            $trangThai = match (true) {
                $id % 50 === 0 => 'da_huy',
                $trucTuyen && $id % 500 === 5 => 'cho_xac_nhan',
                $trucTuyen && $id % 500 === 10 => 'dang_giao',
                default => 'hoan_thanh',
            };
            $luc = date('Y-m-d H:i:s', $bayGio - intdiv((self::SO_DON - $id) * 365 * 86400, self::SO_DON));
            $tong = 0;
            $donVi = $idCuaHang[mt_rand(0, count($idCuaHang) - 1)];
            $ds = $bienThe[$cuaHang[$donVi]];

            for ($k = mt_rand(1, 3); $k > 0; $k--) {
                $b = $ds[mt_rand(0, count($ds) - 1)];
                $soLuong = mt_rand(1, 2);
                $tong += $soLuong * $b->gia_ban;
                $baoHanh = $b->so_thang_bao_hanh > 0;
                $dong[] = [
                    'don_hang_id' => $id, 'bien_the_id' => $b->id, 'ten_hang' => $b->ten, 'so_luong' => $soLuong, 'don_gia' => $b->gia_ban,
                    'gia_von' => intdiv($b->gia_ban * 7, 10), 'thue_suat' => '10',
                    'bao_hanh_den' => $baoHanh ? (new DateTimeImmutable($luc))->modify("+{$b->so_thang_bao_hanh} months")->format('Y-m-d') : null,
                    'so_seri' => $baoHanh ? sprintf('TAI-SR-%07d-%d', $id, $k) : null,
                ];
            }

            $don[] = [
                'id' => $id, 'kenh' => $trucTuyen ? 'truc_tuyen' : 'tai_quay', 'trang_thai' => $trangThai,
                'don_vi_id' => $donVi, 'khach_hang_id' => mt_rand(1, self::SO_KHACH),
                'tien_hang' => $tong, 'tong_tien' => $tong, 'hoan_thanh_luc' => $trangThai === 'hoan_thanh' ? $luc : null,
                'created_at' => $luc, 'updated_at' => $luc,
            ];

            if (count($don) === self::MOI_LO || $id === self::SO_DON) {
                DB::table('don_hang')->insert($don);
                DB::table('chi_tiet_don_hang')->insert($dong);
                $don = $dong = [];
            }
        }
    }
}
