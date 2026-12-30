<?php

namespace App\Modules\KhachHang\Actions;

use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\KhachHang\Notifications\ThuTriAn;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\GuiThu;
use App\Modules\Nen\Support\TienIch;
use App\Support\NhacKiemKe;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Gui thu tri an. Khach khong co email hoac da bam ngung nhan thi bo qua.
 * Moc diem va sinh nhat ghi vao thu_da_gui truoc khi gui: chay lai khong gui trung.
 */
class GuiThuTriAn
{
    public function __construct(private BusinessSettings $caiDat) {}

    /**
     * Nghe DonHoanThanh, chay sau TichDiem trong cung giao dich. Thu chi di sau khi giao dich xong;
     * loi o day chi ghi nhat ky, khong lam hong don.
     */
    public function handle(DonHoanThanh $suKien): void
    {
        rescue(function () use ($suKien): void {
            $don = DB::table('don_hang')->where('id', $suKien->donHangId)->whereNull('don_goc_id')->whereNotNull('khach_hang_id')
                ->first(['id', 'kenh', 'khach_hang_id', 'tong_tien', 'don_vi_id']);
            $email = $don === null ? null : $this->email($don->khach_hang_id);
            if ($email === null) {
                return;
            }

            $diem = (int) DB::table('lich_su_diem')->where('khach_hang_id', $don->khach_hang_id)->sum('so_diem');
            $diemCong = (int) DB::table('lich_su_diem')->where(['don_hang_id' => $don->id, 'ly_do' => 'tich_diem'])->sum('so_diem');

            $coDiem = OrgUnit::query()->whereKey($don->don_vi_id)->firstOrFail()->batMoDun('diem_thanh_vien');

            // Vuot nhieu moc mot luc thi ghi het, chi gui mot thu cho moc cao nhat.
            $moc = null;
            foreach ($coDiem ? $this->caiDat->mocDiem() : [] as $m) {
                if ($m <= $diem && $this->ghi($don->khach_hang_id, ThuTriAn::DAT_MOC, (string) $m)) {
                    $moc = $m;
                }
            }

            if ($moc !== null) {
                $this->gui($email, $don->khach_hang_id, ThuTriAn::DAT_MOC, ['moc' => $moc, 'diem_cong' => $diemCong, 'diem' => $diem]);
            } elseif ($don->kenh === 'tai_quay') {
                // Don truc tuyen da co thu "Da giao don" kem loi cam on (ThuTinhTrangDon).
                $this->gui($email, $don->khach_hang_id, ThuTriAn::CAM_ON, [
                    'ma_don' => TienIch::ma($don->id),
                    'tong_tien' => (int) $don->tong_tien,
                    'tien_te' => OrgUnit::tienTeCua((int) $don->don_vi_id),
                    'cua_hang' => (string) DB::table('org_units')->where('id', $don->don_vi_id)->value('name'),
                ] + ($coDiem ? ['diem_cong' => $diemCong, 'diem' => $diem] : []));
            }
        });
    }

    /**
     * Thu sinh nhat cho khach co ngay sinh hom nay (gio Viet Nam). Sinh 29/2 thi nam khong nhuan gui ngay 28/2.
     *
     * @return int so thu da gui
     */
    public function sinhNhat(?CarbonImmutable $hom = null): int
    {
        $hom ??= CarbonImmutable::now(NhacKiemKe::GIO);
        $soThu = 0;

        $this->khachNhanThu()
            ->where(function (Builder $q) use ($hom): void {
                $q->whereMonth('ngay_sinh', $hom->month)->whereDay('ngay_sinh', $hom->day);
                if ($hom->month === 2 && $hom->day === 28 && ! $hom->isLeapYear()) {
                    $q->orWhere(fn (Builder $q) => $q->whereMonth('ngay_sinh', 2)->whereDay('ngay_sinh', 29));
                }
            })
            ->select('khach_hang.id')
            ->chunkById(500, function ($khach) use ($hom, &$soThu): void {
                foreach ($khach as $k) {
                    $email = $this->email($k->id);
                    if ($email === null || ! $this->ghi($k->id, ThuTriAn::SINH_NHAT, (string) $hom->year)) {
                        continue;
                    }
                    if ($this->gui($email, $k->id, ThuTriAn::SINH_NHAT)) {
                        $soThu++;
                    } else {
                        // Hang doi hong hoac dia chi sai dang: xoa dau da gui de lan chay sau trong ngay gui lai.
                        DB::table('thu_da_gui')->where(['khach_hang_id' => $k->id, 'loai' => ThuTriAn::SINH_NHAT, 'khoa' => (string) $hom->year])->delete();
                    }
                }
            }, 'khach_hang.id', 'id');

        return $soThu;
    }

    /** Email cua khach, khong co thi lay email tai khoan trang web da lien ket. */
    private function email(int $khachHangId): ?string
    {
        $dong = $this->khachNhanThu()->where('khach_hang.id', $khachHangId)
            ->leftJoin('users', 'users.id', '=', 'khach_hang.tai_khoan_id')
            ->first(['khach_hang.email', 'users.email as email_tai_khoan']);

        return filled($dong?->email) ? $dong->email : ($dong?->email_tai_khoan ?: null);
    }

    private function khachNhanThu(): Builder
    {
        return DB::table('khach_hang')->whereNull('khach_hang.ngung_nhan_thu_at');
    }

    /** @return bool true neu lan dau, false neu da gui roi */
    private function ghi(int $khachHangId, string $loai, string $khoa): bool
    {
        return DB::table('thu_da_gui')->insertOrIgnore([
            'khach_hang_id' => $khachHangId, 'loai' => $loai, 'khoa' => $khoa, 'created_at' => now(), 'updated_at' => now(),
        ]) === 1;
    }

    /** @param  array<string, int|string>  $chiTiet */
    private function gui(string $email, int $khachHangId, string $loai, array $chiTiet = []): bool
    {
        return GuiThu::toi($email, new ThuTriAn($khachHangId, $loai, $chiTiet)) === 1;
    }
}
