<?php

namespace App\Modules\Nen\Actions;

use App\Modules\Nen\Models\LenhChanIp;
use App\Modules\Nen\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\IpUtils;

/**
 * Chan va go chan mot dia chi IP. Chi chu doanh nghiep.
 */
class ChanIp
{
    /** So phut => nhan. */
    public const THOI_HAN = [15 => '15 phút', 60 => '1 giờ', 1440 => '24 giờ'];

    /** Mot dang duy nhat cho moi dia chi; IPv4 anh xa trong IPv6 quy ve IPv4. Null neu sai. */
    public static function chuanHoa(string $ip): ?string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return null;
        }
        $nhiPhan = (string) inet_pton($ip);
        if (strlen($nhiPhan) === 16 && str_starts_with($nhiPhan, str_repeat("\0", 10)."\xff\xff")) {
            $nhiPhan = substr($nhiPhan, 12);
        }

        return (string) inet_ntop($nhiPhan);
    }

    public function chan(User $nguoi, string $ip, string $lyDo, int $phut, string $ipHienTai): LenhChanIp
    {
        $this->chiChu($nguoi);
        if (! config('giam-sat.bat_chan')) {
            $this->loi('ip', 'Chức năng chặn đang tắt. Bật sau khi đã kiểm tra nguồn địa chỉ IP của máy chủ.');
        }

        $ip = self::chuanHoa(trim($ip)) ?? $this->loi('ip', 'Nhập đúng một địa chỉ IPv4 hoặc IPv6.');
        if ($ip === self::chuanHoa($ipHienTai)) {
            $this->loi('ip', 'Đây là địa chỉ bạn đang dùng.');
        }
        if (IpUtils::checkIp($ip, ['127.0.0.0/8', '::1', ...config('giam-sat.ip_bao_ve')])) {
            $this->loi('ip', 'Địa chỉ này được bảo vệ, không chặn được.');
        }
        $lyDo = trim($lyDo);
        if ($lyDo === '' || mb_strlen($lyDo) > 255) {
            $this->loi('ly_do', 'Nhập lý do, tối đa 255 ký tự.');
        }
        if (! isset(self::THOI_HAN[$phut])) {
            $this->loi('phut', 'Chọn một thời hạn trong danh sách.');
        }

        try {
            return DB::transaction(function () use ($nguoi, $ip, $lyDo, $phut): LenhChanIp {
                $cu = LenhChanIp::query()->where('ip_dang_chan', $ip)->lockForUpdate()->first();
                if ($cu?->dangChan()) {
                    $this->loi('ip', 'Địa chỉ này đang bị chặn.');
                }
                $cu?->update(['ip_dang_chan' => null]);

                return LenhChanIp::query()->create([
                    'dia_chi_ip' => $ip, 'ip_dang_chan' => $ip, 'ly_do' => $lyDo, 'nguoi_chan_id' => $nguoi->id,
                    'bat_dau' => now(), 'het_han' => now()->addMinutes($phut),
                ]);
                // 3 lan: hai may cung chan mot IP moi thi MariaDB bao khoa cheo; lan sau thay lenh vua tao.
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->loi('ip', 'Địa chỉ này đang bị chặn.');
        }
    }

    /** False = lenh da het han hoac da duoc go truoc do. */
    public function go(User $nguoi, int $lenhId): bool
    {
        $this->chiChu($nguoi);

        return DB::transaction(function () use ($nguoi, $lenhId): bool {
            $lenh = LenhChanIp::query()->lockForUpdate()->find($lenhId);
            if (! $lenh?->dangChan()) {
                return false;
            }

            return $lenh->update(['nguoi_go_id' => $nguoi->id, 'go_luc' => now(), 'ip_dang_chan' => null]);
        });
    }

    private function chiChu(User $nguoi): void
    {
        if (! $nguoi->isOwner()) {
            throw new AuthorizationException('Chỉ chủ doanh nghiệp được chặn địa chỉ IP.');
        }
    }

    private function loi(string $truong, string $thongBao): never
    {
        throw ValidationException::withMessages([$truong => $thongBao]);
    }
}
