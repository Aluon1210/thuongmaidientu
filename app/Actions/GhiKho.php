<?php

namespace App\Actions;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\Nen\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Cho duy nhat doi so luong ton: khoa dong ton, chan am, tinh gia von binh quan, ghi so kho.
 * Noi goi mo giao dich (nen DB::transaction(..., 5)) va tu kiem quyen, pham vi, trang thai chung tu.
 */
class GhiKho
{
    /**
     * Khoa dong ton theo thu tu bien the, de hai chung tu khong khoa cheo nhau.
     *
     * @param  iterable<int, int>  $bienThe
     * @return Collection<int|string, \stdClass> khoa la id bien the
     */
    public function khoa(int $donVi, iterable $bienThe): Collection
    {
        return DB::table('ton_kho')
            ->where('don_vi_id', $donVi)
            ->whereIn('bien_the_id', collect($bienThe))
            ->orderBy('bien_the_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('bien_the_id');
    }

    /**
     * So duong la nhap (bat buoc co gia_von), so am la xuat (theo gia von binh quan hien tai).
     * Mot dong bi tu choi thi khong dong nao duoc ghi.
     *
     * @param  array<int, array{so_luong: int, gia_von?: int}>  $dong  khoa la id bien the
     * @return array<int, int> gia von da ghi, khoa la id bien the
     */
    public function ghi(int $donVi, array $dong, string $loaiChungTu, int $chungTuId, User $nguoi): array
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('GhiKho::ghi phai nam trong giao dich cua noi goi.');
        }

        ksort($dong);
        $ton = $this->khoa($donVi, array_keys($dong));
        $moc = ['created_at' => now(), 'updated_at' => now()];
        $giaVonDaGhi = $tonMoi = $soKho = [];

        foreach ($dong as $bienThe => $d) {
            $soLuong = $d['so_luong'];
            $cu = (int) ($ton->get($bienThe)->so_luong ?? 0);
            $binhQuan = (int) ($ton->get($bienThe)->gia_von_binh_quan ?? 0);
            $sau = $cu + $soLuong;
            $giaVon = $soLuong > 0 ? ($d['gia_von'] ?? -1) : $binhQuan;

            if ($soLuong === 0 || $giaVon < 0) {
                throw ValidationException::withMessages(['dong' => 'Số lượng phải khác 0; hàng nhập phải có giá vốn không âm.']);
            }
            if ($sau < 0) {
                throw ValidationException::withMessages(['dong' => 'Không đủ hàng trong kho.']);
            }
            if ($soLuong > 0) {
                $binhQuan = $cu > 0 ? (int) round(($cu * $binhQuan + $soLuong * $giaVon) / $sau) : $giaVon;
            }

            $khoa = ['don_vi_id' => $donVi, 'bien_the_id' => $bienThe];
            $tonMoi[$bienThe] = ['so_luong' => $sau, 'gia_von_binh_quan' => $binhQuan];
            $soKho[] = $khoa + [
                'so_luong' => $soLuong,
                'gia_von' => $giaVon,
                'ton_sau' => $sau,
                'loai_chung_tu' => $loaiChungTu,
                'chung_tu_id' => $chungTuId,
                'nguoi_thuc_hien_id' => $nguoi->id,
                ...$moc,
            ];
            $giaVonDaGhi[$bienThe] = $giaVon;
        }

        foreach ($tonMoi as $bienThe => $moi) {
            $khoa = ['don_vi_id' => $donVi, 'bien_the_id' => $bienThe];

            // Dong chua co thi insert thuong: neu trung thi bao loi, khong cong don am tham.
            $ton->has($bienThe)
                ? DB::table('ton_kho')->where($khoa)->update($moi + ['updated_at' => $moc['updated_at']])
                : DB::table('ton_kho')->insert($khoa + $moi + $moc);
        }
        DB::table('bien_dong_kho')->insert($soKho);
        // Ton ghi bang DB::table nen khong co su kien model.
        DanhMucWeb::xoaDem();

        return $giaVonDaGhi;
    }
}
