<?php

namespace App\Modules\Nen\Support;

use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Notifications\ThuKiemTra;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as ThongBao;

/**
 * Gui thu dung chung (the NM-11): sau khi giao dich xong, qua hang doi, loi chi ghi nhat ky.
 * Thu khach dang cho tren man hinh (MaXacMinhSo) khong dung ham nay vi loi phai bao ra.
 */
class GuiThu
{
    /**
     * Bo qua nguoi da nghi, dia chi trong hoac sai dang; mot dia chi chi nhan mot thu trong mot lan goi.
     *
     * @param  User|string|iterable<User|string>  $nguoiNhan
     * @return int so thu da dua vao hang doi. Goi trong giao dich thi la so thu se gui khi giao dich xong.
     */
    public static function toi(User|string|iterable $nguoiNhan, Notification&ShouldQueue $thu): int
    {
        $nhan = [];
        foreach (is_iterable($nguoiNhan) ? $nguoiNhan : [$nguoiNhan] as $ai) {
            if ($ai instanceof User && ! $ai->is_active) {
                continue;
            }
            $email = trim((string) ($ai instanceof User ? $ai->email : $ai));
            if (filter_var($email, FILTER_VALIDATE_EMAIL, FILTER_FLAG_EMAIL_UNICODE) !== false) {
                $nhan[mb_strtolower($email)] ??= $ai instanceof User ? $ai : ThongBao::route('mail', $email);
            }
        }

        $hong = 0;
        foreach ($nhan as $ai) {
            // Giao dich quay lui thi Laravel bo luon viec nay, khong co thu nao.
            DB::afterCommit(function () use ($ai, $thu, &$hong): void {
                rescue(fn () => $ai->notify($thu), function () use (&$hong): void {
                    $hong++;
                });
            });
        }

        return count($nhan) - $hong;
    }

    /** Gui NGAY mot thu thu de kiem cau hinh; khac cac ham khac, loi nem ra cho noi goi (WEB-06). */
    public static function thu(string $email): void
    {
        ThongBao::route('mail', $email)->notifyNow(new ThuKiemTra);
    }

    /**
     * Gui cho nhan vien dang lam o cua hang co quyen $quyen; khong co ai thi gui chu
     * (cach chon nguoi giong XuLyDonHang::baoCuaHang).
     */
    public static function choCuaHang(int $donVi, string $quyen, Notification&ShouldQueue $thu): int
    {
        return rescue(function () use ($donVi, $quyen, $thu): int {
            $co = fn (\Closure $phanCong) => User::query()->where('is_active', true)->whereHas('assignments', $phanCong)->get();

            $nguoi = $co(fn (Builder $q) => $q->where('org_unit_id', $donVi)->whereHas('role.permissions', fn (Builder $p) => $p->where('name', $quyen)));
            if ($nguoi->isEmpty()) {
                $nguoi = $co(fn (Builder $q) => $q->whereHas('role', fn (Builder $r) => $r->where('name', Role::OWNER)));
            }

            return self::toi($nguoi, $thu);
        }, 0);
    }
}
