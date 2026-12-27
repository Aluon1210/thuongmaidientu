<?php

namespace App\Modules\HoaDonVanHanh\Support;

use App\Modules\HoaDonVanHanh\Notifications\CanhBaoNguoiTruc;
use App\Modules\Nen\Support\GuiThu;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;
use Throwable;

/**
 * Thu bao su co cho nguoi truc (the VH-04). Loi giong nhau trong GOP_PHUT phut chi gui mot thu,
 * so lan lap bao sau khi het khoang. Thu khong mang du lieu yeu cau; thong diep loi da che.
 */
class BaoNguoiTruc
{
    public const GOP_PHUT = 15;

    /** Chan vong lap: loi phat sinh trong luc gui canh bao chi ghi nhat ky. */
    private static bool $dangGui = false;

    public static function loiMayChu(Throwable $loi): void
    {
        self::an(fn () => self::bao(self::khoa($loi), 'Lỗi máy chủ: '.class_basename($loi), self::chiTiet($loi)));
    }

    public static function viecHong(JobFailed $su): void
    {
        self::an(function () use ($su): void {
            $viec = $su->job->resolveName();
            if ($viec === CanhBaoNguoiTruc::class) {
                return;
            }
            // Cung khoa voi loiMayChu: hang doi bao loi nay them lan nua thi gop, khong gui hai thu.
            self::bao(self::khoa($su->exception), 'Việc hàng đợi hỏng: '.class_basename($viec),
                ['Việc: '.$viec, ...self::chiTiet($su->exception)]);
        });
    }

    public static function saoLuuHong(BackupHasFailed|CleanupHasFailed $su): void
    {
        self::an(fn () => self::bao('sao-luu:'.self::khoa($su->exception),
            $su instanceof BackupHasFailed ? 'Sao lưu hỏng' : 'Dọn bản sao lưu cũ hỏng',
            ['Nơi lưu: '.($su->diskName ?? 'không rõ'), ...self::chiTiet($su->exception)]));
    }

    public static function saoLuuKhongDat(UnhealthyBackupWasFound $su): void
    {
        self::an(fn () => self::bao('sao-luu:'.$su->diskName.':'.$su->failureMessages->pluck('check')->implode(','),
            'Bản sao lưu không đạt kiểm tra',
            ['Nơi lưu: '.$su->diskName, ...$su->failureMessages->map(fn (array $f): string => $f['check'].': '.self::che($f['message']))->all()]));
    }

    /**
     * @param  list<string>  $dong  da che san
     */
    public static function bao(string $khoa, string $tieuDe, array $dong, int $phut = self::GOP_PHUT): void
    {
        if (self::nguoiTruc() === []) {
            return;
        }

        $kho = self::kho();
        $khoa = md5($khoa);
        if (! $kho->add("canh-bao:{$khoa}", true, now()->addMinutes($phut))) {
            $kho->increment("canh-bao-lap:{$khoa}");

            return;
        }

        $lap = (int) $kho->pull("canh-bao-lap:{$khoa}");
        // shortcut: danh sach cho khong khoa, hai loi moi cung luc co the mat mot dong tong ket.
        $kho->forever('canh-bao-cho', [...$kho->get('canh-bao-cho', []), $khoa => $tieuDe]);
        self::gui($tieuDe, $lap > 0 ? [...$dong, "Đã lặp thêm {$lap} lần kể từ thư trước."] : $dong);
    }

    /** Gui thu tong ket cho cac loi con lap lai sau thu dau, khi khoang gop da het. */
    public static function tongKet(): void
    {
        $kho = self::kho();
        $cho = $kho->get('canh-bao-cho', []);
        foreach ($cho as $khoa => $tieuDe) {
            if ($kho->has("canh-bao:{$khoa}")) {
                continue;
            }
            unset($cho[$khoa]);
            $lap = (int) $kho->pull("canh-bao-lap:{$khoa}");
            if ($lap > 0) {
                self::gui('Lỗi lặp lại: '.$tieuDe, ["Sau thư đầu, lỗi này lặp thêm {$lap} lần."]);
            }
        }
        $kho->forever('canh-bao-cho', $cho);
    }

    /** Kho dem rieng (mac dinh tep tren dia) de Redis hong van bao duoc. */
    public static function kho(): Repository
    {
        return Cache::store(config('services.nguoi_truc.kho_dem'));
    }

    /** Che gia tri co the la bi mat hoac du lieu ca nhan; chi giu dong dau, bo cau SQL. */
    public static function che(string $thongDiep): string
    {
        $chu = (preg_split('/\R|\s*\((?:Connection|SQL):/', $thongDiep) ?: [''])[0];
        $chu = preg_replace([
            '/\'[^\']*\'|"[^"]*"|`[^`]*`/u',
            '/\S+@\S+/u',
            '/\b(password|passwd|mật khẩu|mat_khau|mat khau|token|secret|api[_-]?key|authorization|bearer|pin|cccd|cmnd|otp)\b[\s:=]+(?:(?:là|is|bearer)\s+)?\S+/iu',
            '/\d(?:[ .\-]?\d){5,}/',
            '/[A-Za-z0-9+\/=_$.\-]{24,}/',
        ], ['[đã che]', '[đã che]', '$1 [đã che]', '[đã che]', '[đã che]'], $chu) ?? '[đã che]';

        return mb_strimwidth($chu, 0, 300, '…');
    }

    /** @return list<string> */
    private static function nguoiTruc(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) config('services.nguoi_truc.email')))));
    }

    private static function khoa(Throwable $loi): string
    {
        return $loi::class.'|'.$loi->getFile().'|'.$loi->getLine();
    }

    /** @return list<string> */
    private static function chiTiet(Throwable $loi): array
    {
        // Mau duong dan (reset-password/{token}), khong phai dia chi that: khong lo tham so.
        $duong = app()->runningInConsole() && ! app()->runningUnitTests()
            ? 'dòng lệnh'
            : (request()->route()?->uri() ?? self::che(request()->path()));

        return [
            'Loại: '.$loi::class,
            'Thông điệp: '.self::che($loi->getMessage()),
            'Tại: '.str_replace([base_path().DIRECTORY_SEPARATOR, '\\'], ['', '/'], $loi->getFile()).':'.$loi->getLine(),
            'Đường dẫn: '.$duong,
        ];
    }

    /** @param list<string> $dong */
    private static function gui(string $tieuDe, array $dong): void
    {
        $dong[] = 'Thời điểm: '.now('Asia/Ho_Chi_Minh')->format('d/m/Y H:i:s');

        // shortcut: loi bao trong giao dich roi quay lui thi GuiThu bo thu; bo xu ly loi chay sau khi quay lui nen hiem gap.
        GuiThu::toi(self::nguoiTruc(), new CanhBaoNguoiTruc($tieuDe, $dong));
    }

    /** Bao su co khong bao gio duoc lam hong them yeu cau dang loi. */
    private static function an(\Closure $viec): void
    {
        if (self::$dangGui) {
            return;
        }

        self::$dangGui = true;
        try {
            $viec();
        } catch (Throwable $e) {
            Log::warning('Không gửi được cảnh báo cho người trực: '.$e::class);
        } finally {
            self::$dangGui = false;
        }
    }
}
