<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait TaoPhieuNhapHang
{
    private function phieuNhap(int $donVi, int $nguoiTao, string $trangThai = 'cho_duyet'): int
    {
        $nhaCungCap = DB::table('nha_cung_cap')->value('id') ?? DB::table('nha_cung_cap')->insertGetId(['ten' => 'Nhà cung cấp']);

        return DB::table('phieu_nhap_hang')->insertGetId([
            'don_vi_id' => $donVi, 'nha_cung_cap_id' => $nhaCungCap, 'trang_thai' => $trangThai,
            'nguoi_tao_id' => $nguoiTao, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }
}
