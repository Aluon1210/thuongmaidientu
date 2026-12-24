<?php

namespace App\Actions;

use App\Models\OrgUnit;
use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use LogicException;
use SensitiveParameter;

/**
 * Ma PIN de quan ly duyet ngay tren may ban (the QUAY-06). Chi luu dang bam.
 */
class MaPin
{
    public const DO_DAI = 6;

    public const SAI_TOI_DA = 5;

    public const KHOA_GIAY = 900;

    public function __construct(private readonly QuyTacDuyet $quyTac) {}

    /** Nguoi co quyen duyet o bat ky phan cong nao (hoac chu) moi dat duoc PIN. */
    public function duocDat(User $nguoi): bool
    {
        return $nguoi->is_active && $nguoi->assignments()->whereHas('role', $this->vaiTroDuyet(...))->exists();
    }

    /**
     * Dat hoac doi PIN cua chinh minh.
     *
     * @throws AuthorizationException
     * @throws ValidationException khoa mat_khau hoac ma_pin
     */
    public function dat(User $nguoi, #[SensitiveParameter] string $matKhau, #[SensitiveParameter] string $pin): void
    {
        if (! $this->duocDat($nguoi)) {
            throw new AuthorizationException('Chỉ người có quyền duyệt mới đặt được mã PIN.');
        }

        $this->thu("dat-pin:{$nguoi->id}", 'mat_khau', 'Mật khẩu không đúng.', fn (): bool => Hash::check($matKhau, $nguoi->password));

        if (! preg_match('/^\d{'.self::DO_DAI.'}\z/', $pin) || count(array_unique(str_split($pin))) === 1 || in_array($pin, ['123456', '654321'], true)) {
            throw ValidationException::withMessages(['ma_pin' => 'Mã PIN gồm 6 chữ số, không dùng số quá dễ đoán như 111111 hay 123456.']);
        }

        $nguoi->forceFill(['ma_pin' => Hash::make($pin)])->save();
    }

    /**
     * Danh sach de thu ngan chon nguoi duyet; gom ca nguoi chua dat PIN.
     *
     * @return list<array{id: int, ten: string}>
     */
    public function nguoiDuyet(OrgUnit $donVi, int $nguoiLapId): array
    {
        return array_values(User::query()->where('is_active', true)
            ->whereHas('assignments', fn (Builder $q) => $q->whereHas('role', $this->vaiTroDuyet(...)))
            ->orderBy('name')->orderBy('id')->get()
            ->filter(fn (User $mot): bool => $this->quyTac->duocDuyet($mot, $donVi, $nguoiLapId))
            ->map(fn (User $mot): array => ['id' => $mot->id, 'ten' => $mot->name])
            ->all());
    }

    /**
     * Kiem PIN nguoi duyet nhap tren may cua thu ngan. $donVi va $nguoiLapId lay tu may chu, khong tu trinh duyet.
     *
     * @return User nguoi duyet, de ghi vao chung tu
     *
     * @throws ValidationException khoa nguoi_duyet_id hoac ma_pin
     */
    public function kiem(User $thuNgan, OrgUnit $donVi, int $nguoiDuyetId, #[SensitiveParameter] string $pin, int $nguoiLapId): User
    {
        // Kiem quyen truoc: nguoi khong duoc duyet thi khong co phep thu PIN.
        $nguoiDuyet = User::query()->find($nguoiDuyetId);

        if ($nguoiDuyet === null || ! $this->quyTac->duocDuyet($nguoiDuyet, $donVi, $nguoiLapId)) {
            throw ValidationException::withMessages(['nguoi_duyet_id' => 'Người này không được duyệt việc này.']);
        }

        $this->thu("pin:{$thuNgan->id}:{$nguoiDuyet->id}", 'ma_pin', 'Mã PIN không đúng.', fn (): bool => $nguoiDuyet->ma_pin !== null && Hash::check($pin, $nguoiDuyet->ma_pin));

        return $nguoiDuyet;
    }

    /** @param  Builder<Role>  $vaiTro */
    private function vaiTroDuyet(Builder $vaiTro): void
    {
        $vaiTro->where('name', Role::OWNER)->orWhereHas('permissions', fn (Builder $q) => $q->where('name', QuyTacDuyet::QUYEN));
    }

    /**
     * Gioi han so lan sai. Dem truoc khi kiem, trong khoa, de cac yeu cau song song khong lot qua.
     * Bo dem khong theo giao dich co so du lieu: giao dich ban bi huy thi lan sai van con.
     *
     * @param  Closure(): bool  $dung
     *
     * @throws ValidationException
     */
    private function thu(string $khoa, string $o, string $sai, Closure $dung): void
    {
        // Kho "database" ghi cung ket noi nen bi huy theo giao dich.
        $kho = Cache::store(config('cache.default') === 'database' ? 'file' : null);
        $dem = new RateLimiter($kho);
        $khoaDuoc = $kho->getStore();

        if (! $khoaDuoc instanceof LockProvider) {
            throw new LogicException('Kho dem cua ma PIN phai khoa duoc.');
        }

        $khoaDuoc->lock("{$khoa}:dang-thu", 10)->block(5, function () use ($dem, $khoa, $o, $sai, $dung): void {
            if ($dem->hit($khoa, self::KHOA_GIAY) > self::SAI_TOI_DA) {
                throw ValidationException::withMessages([$o => 'Nhập sai quá nhiều lần. Thử lại sau '.(int) ceil($dem->availableIn($khoa) / 60).' phút.']);
            }
            if (! $dung()) {
                throw ValidationException::withMessages([$o => $sai]);
            }

            $dem->clear($khoa);
        });
    }
}
