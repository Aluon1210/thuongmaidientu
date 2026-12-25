<?php

namespace Tests\Concerns;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Don truc tuyen cho xac nhan cho kiem thu: may co bao hanh va op khong bao hanh, moi thu ton 5 o A02 va B01.
 */
trait TaoDonTrucTuyen
{
    private int $may;

    private int $op;

    private function chuanBiHang(): void
    {
        $this->may = $this->bienTheTheoBaoHanh(true);
        $this->op = $this->bienTheTheoBaoHanh(false);
        DB::table('ton_kho')->delete();
        foreach (['A02', 'B01'] as $ma) {
            foreach ([$this->may => 1000, $this->op => 500] as $bienThe => $giaVon) {
                DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe, 'so_luong' => 5, 'gia_von_binh_quan' => $giaVon]);
            }
        }
    }

    private function bienTheTheoBaoHanh(bool $co): int
    {
        return (int) DB::table('bien_the')
            ->join('san_pham', 'san_pham.id', '=', 'bien_the.san_pham_id')
            ->where('san_pham.so_thang_bao_hanh', $co ? '>' : '=', 0)
            ->orderBy('bien_the.id')
            ->value('bien_the.id');
    }

    /**
     * @param  list<array{int, int}>  $dong  [bien the, so luong]
     */
    private function don(string $ma, array $dong): DonHang
    {
        $khach = DB::table('khach_hang')->value('id')
            ?? DB::table('khach_hang')->insertGetId(['so_dien_thoai' => '0912345678', 'ten' => 'Khách']);
        $tong = 100_000 * array_sum(array_column($dong, 1));
        $don = DB::table('don_hang')->insertGetId([
            'kenh' => 'truc_tuyen', 'trang_thai' => 'cho_xac_nhan', 'don_vi_id' => $this->donVi($ma), 'khach_hang_id' => $khach,
            'tien_hang' => $tong, 'tong_tien' => $tong, 'ten_nguoi_nhan' => 'Khách', 'so_dien_thoai_nhan' => '0912345678',
            'dia_chi_giao' => '1 Phố Huế', 'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach ($dong as [$bienThe, $soLuong]) {
            DB::table('chi_tiet_don_hang')->insert([
                'don_hang_id' => $don, 'bien_the_id' => $bienThe, 'ten_hang' => 'Hàng '.$bienThe,
                'so_luong' => $soLuong, 'don_gia' => 100_000, 'gia_von' => 1, 'thue_suat' => '10',
            ]);
        }
        DB::table('thanh_toan')->insert(['don_hang_id' => $don, 'hinh_thuc' => 'thu_ho', 'trang_thai' => 'cho_thanh_toan', 'so_tien' => $tong]);

        return DonHang::query()->findOrFail($don);
    }

    private function ton(string $ma, int $bienThe): int
    {
        return (int) DB::table('ton_kho')->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $bienThe])->value('so_luong');
    }

    private function donVi(string $ma): int
    {
        return (int) OrgUnit::query()->where('code', $ma)->value('id');
    }

    private function nhanVien(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** @param Collection<int, User> $nguoiNhan */
    private function assertChuongBaoNguoiDuyet(Collection $nguoiNhan): void
    {
        $this->assertNotEmpty($nguoiNhan->modelKeys());
        $this->assertEqualsCanonicalizing($nguoiNhan->modelKeys(), DB::table('notifications')->pluck('notifiable_id')->all());
    }

    private function lamViec(string $email, string $ma): User
    {
        return $this->nhanVien($email)->workAt(OrgUnit::query()->where('code', $ma)->firstOrFail());
    }
}
