<?php

namespace App\Actions;

use App\Models\ChiTietDonHang;
use App\Models\DonHang;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cua hang xu ly don truc tuyen (thiet ke: man-hinh-don-truc-tuyen).
 * cho_xac_nhan -> dang_giao (tru ton) -> hoan_thanh (thu tien, bao hanh) hoac giao_that_bai (nhap lai);
 * cho_xac_nhan -> da_huy. Moi ham khoa dong don va kiem tra lai trang thai, quyen, pham vi.
 */
class XuLyDonHang
{
    public const QUYEN = 'XuLy:DonHang';

    private const GIO = 'Asia/Ho_Chi_Minh';

    /**
     * Nhan vien dang lam viec co phan cong tai dung cua hang nay.
     *
     * @return Builder<User>
     */
    public static function nguoiGiao(int $donVi): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->whereHas('assignments', fn (Builder $q) => $q->where('org_unit_id', $donVi))
            ->orderBy('name');
    }

    /**
     * @param  array<int, string|null>  $seri  [id dong => so se-ri]
     */
    public function xacNhan(DonHang $don, User $nguoi, int $nguoiGiao, array $seri = []): void
    {
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'xac_nhan', 'Xác nhận và giao', function (DonHang $don) use ($nguoi, $nguoiGiao, $seri): void {
            if (! self::nguoiGiao($don->don_vi_id)->whereKey($nguoiGiao)->exists()) {
                $this->tuChoi('Người giao phải là nhân viên đang làm việc tại cửa hàng của đơn.', 'nguoi_giao_id');
            }

            $this->truTon($don, $nguoi);
            $this->ghiSeri($don, $seri);
            $don->forceFill(['trang_thai' => 'dang_giao', 'nguoi_giao_id' => $nguoiGiao, 'bat_dau_giao_luc' => now()]);
        });
    }

    /**
     * Da giao va da thu tien thu ho.
     *
     * @param  array<int, string|null>  $seri
     */
    public function hoanThanh(DonHang $don, User $nguoi, array $seri = []): void
    {
        $this->thucHien($don, $nguoi, 'dang_giao', 'hoan_thanh', 'Đã giao, đã thu tiền', function (DonHang $don) use ($seri): void {
            $this->ghiSeri($don, $seri);
            $this->ghiBaoHanh($don);

            DB::table('thanh_toan')
                ->where(['don_hang_id' => $don->id, 'hinh_thuc' => 'thu_ho', 'trang_thai' => 'cho_thanh_toan'])
                ->update([
                    'trang_thai' => 'da_thanh_toan',
                    'nguoi_thu_id' => $don->nguoi_giao_id,
                    'thanh_toan_luc' => now(),
                    // Chua co man hinh ca nen thuong de trong.
                    'ca_lam_id' => DB::table('ca_lam')
                        ->where(['thu_ngan_id' => $don->nguoi_giao_id, 'don_vi_id' => $don->don_vi_id])
                        ->whereNull('dong_luc')
                        ->orderByDesc('mo_luc')
                        ->value('id'),
                    'updated_at' => now(),
                ]);

            $don->forceFill(['trang_thai' => 'hoan_thanh', 'hoan_thanh_luc' => now()]);
        });
    }

    /**
     * Bam khi hang da mang ve cua hang.
     */
    public function giaoThatBai(DonHang $don, User $nguoi, string $lyDo): void
    {
        $lyDo = $this->lyDo($lyDo);
        $this->thucHien($don, $nguoi, 'dang_giao', 'giao_that_bai', 'Giao không thành', function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->nhapLai($don, $nguoi);
            $this->boThuTien($don);
            $don->forceFill(['trang_thai' => 'giao_that_bai', 'ly_do_huy' => $lyDo]);
        });
    }

    public function huy(DonHang $don, User $nguoi, string $lyDo): void
    {
        $lyDo = $this->lyDo($lyDo);
        $this->thucHien($don, $nguoi, 'cho_xac_nhan', 'huy', 'Hủy đơn', function (DonHang $don) use ($nguoi, $lyDo): void {
            $this->boThuTien($don);
            $don->forceFill(['trang_thai' => 'da_huy', 'ly_do_huy' => $lyDo, 'huy_luc' => now(), 'nguoi_huy_id' => $nguoi->id]);
        });
    }

    /**
     * @param  Closure(DonHang): void  $ghi
     */
    private function thucHien(DonHang $don, User $nguoi, string $tu, string $suKien, string $moTa, Closure $ghi): void
    {
        DB::transaction(function () use ($don, $nguoi, $tu, $suKien, $moTa, $ghi): void {
            $khoa = DonHang::query()->lockForUpdate()->findOrFail($don->id);

            if (! $nguoi->can(self::QUYEN) || ! $nguoi->canAccessUnit($khoa->donVi)) {
                throw new AuthorizationException('Bạn không được xử lý đơn của cửa hàng này.');
            }
            if ($khoa->kenh !== 'truc_tuyen' || $khoa->trang_thai !== $tu) {
                $this->tuChoi('Đơn đã được xử lý. Xem lại trạng thái mới của đơn.');
            }

            $ghi($khoa);
            $khoa->save();

            activity()
                ->performedOn($khoa)
                ->causedBy($nguoi)
                ->event($suKien)
                ->withProperties(['old' => ['trang_thai' => $tu], 'attributes' => ['trang_thai' => $khoa->trang_thai]])
                ->log($moTa);
            // Hai don tru cung dong ton mot luc: MariaDB bao loi 1020 cho nguoi sau, thu lai la doc duoc ton moi.
        }, 5);
    }

    /** Kiem du hang roi tru ton, ghi so kho va gia von luc giao vao dong don. */
    private function truTon(DonHang $don, User $nguoi): void
    {
        [$can, $ton] = $this->tonCanDung($don);

        $thieu = [];
        foreach ($can as $bienThe => $soLuong) {
            $con = (int) ($ton->get($bienThe)->so_luong ?? 0);
            if ($con < $soLuong) {
                $thieu[] = $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->ten_hang." (cần {$soLuong}, còn {$con})";
            }
        }
        if ($thieu !== []) {
            $this->tuChoi('Không đủ hàng trong kho: '.implode('; ', $thieu).'.');
        }

        foreach ($can as $bienThe => $soLuong) {
            $giaVon = (int) $ton->get($bienThe)->gia_von_binh_quan;
            $this->ghiKho($don, $nguoi, $bienThe, -$soLuong, $giaVon, (int) $ton->get($bienThe)->so_luong - $soLuong, $giaVon);
            ChiTietDonHang::query()->where(['don_hang_id' => $don->id, 'bien_the_id' => $bienThe])->update(['gia_von' => $giaVon]);
        }
    }

    /** Cong lai ton theo gia von da xuat va tinh lai gia von binh quan. */
    private function nhapLai(DonHang $don, User $nguoi): void
    {
        [$can, $ton] = $this->tonCanDung($don);

        foreach ($can as $bienThe => $soLuong) {
            $dong = $ton->get($bienThe);
            $giaVon = (int) $don->chiTiet->firstWhere('bien_the_id', $bienThe)?->gia_von;
            $cu = (int) $dong->so_luong;
            $moi = $cu + $soLuong;
            $binhQuan = $cu > 0 ? (int) round(($cu * (int) $dong->gia_von_binh_quan + $soLuong * $giaVon) / $moi) : $giaVon;
            $this->ghiKho($don, $nguoi, $bienThe, $soLuong, $giaVon, $moi, $binhQuan);
        }
    }

    /**
     * So luong theo bien the (hang bao hanh nam nhieu dong) va dong ton bi khoa, theo cung mot thu tu de hai don khong khoa cheo.
     *
     * @return array{Collection<int, int>, Collection<int|string, \stdClass>}
     */
    private function tonCanDung(DonHang $don): array
    {
        $can = $don->chiTiet->groupBy('bien_the_id')
            ->map(fn (Collection $dong): int => (int) $dong->sum('so_luong'))
            ->sortKeys();

        $ton = DB::table('ton_kho')
            ->where('don_vi_id', $don->don_vi_id)
            ->whereIn('bien_the_id', $can->keys())
            ->orderBy('bien_the_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('bien_the_id');

        return [$can, $ton];
    }

    private function ghiKho(DonHang $don, User $nguoi, int $bienThe, int $soLuong, int $giaVon, int $tonSau, int $binhQuan): void
    {
        $khoa = ['don_vi_id' => $don->don_vi_id, 'bien_the_id' => $bienThe];

        DB::table('ton_kho')->where($khoa)->update(['so_luong' => $tonSau, 'gia_von_binh_quan' => $binhQuan, 'updated_at' => now()]);
        DB::table('bien_dong_kho')->insert($khoa + [
            'so_luong' => $soLuong,
            'gia_von' => $giaVon,
            'ton_sau' => $tonSau,
            'loai_chung_tu' => 'don_hang',
            'chung_tu_id' => $don->id,
            'nguoi_thuc_hien_id' => $nguoi->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Chi nhan se-ri cho dong hang bao hanh cua chinh don nay.
     *
     * @param  array<int, string|null>  $seri
     */
    private function ghiSeri(DonHang $don, array $seri): void
    {
        foreach ($don->dongNhapSeri() as $dong) {
            if (! array_key_exists($dong->id, $seri)) {
                continue;
            }
            $so = trim((string) $seri[$dong->id]);
            if (mb_strlen($so) > 100) {
                $this->tuChoi('Số sê-ri dài tối đa 100 ký tự.');
            }
            $dong->forceFill(['so_seri' => $so === '' ? null : $so])->save();
        }
    }

    private function ghiBaoHanh(DonHang $don): void
    {
        $ngay = now(self::GIO)->startOfDay();

        foreach ($don->chiTiet->loadMissing('bienThe.sanPham') as $dong) {
            if ($dong->soThangBaoHanh() === 0) {
                continue;
            }
            if ($don->khach_hang_id === null) {
                $this->tuChoi('Đơn có hàng bảo hành phải gắn số điện thoại khách.');
            }
            // addMonthsNoOverflow: 31/01 cong 1 thang ra cuoi thang 2.
            $dong->forceFill(['bao_hanh_den' => $ngay->addMonthsNoOverflow($dong->soThangBaoHanh())->toDateString()])->save();
        }
    }

    private function boThuTien(DonHang $don): void
    {
        DB::table('thanh_toan')
            ->where(['don_hang_id' => $don->id, 'trang_thai' => 'cho_thanh_toan'])
            ->update(['trang_thai' => 'that_bai', 'updated_at' => now()]);
    }

    private function lyDo(string $lyDo): string
    {
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->tuChoi('Nhập lý do, tối đa 255 ký tự.', 'ly_do');
        }

        return $lyDo;
    }

    private function tuChoi(string $thongBao, string $o = 'don'): never
    {
        throw ValidationException::withMessages([$o => $thongBao]);
    }
}
