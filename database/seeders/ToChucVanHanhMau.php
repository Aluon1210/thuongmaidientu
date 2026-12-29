<?php

namespace Database\Seeders;

use App\Models\NhaCungCap;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Closure;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

final class ToChucVanHanhMau
{
    public const CUA_HANG = ['A01', 'A02', 'A11', 'B01', 'B02'];

    public function __construct(private BuocVanHanhMau $buoc) {}

    public function chu(): User
    {
        $goc = OrgUnit::query()->whereNull('parent_id')->where('is_active', true)->firstOrFail();

        return User::query()->where('is_active', true)->whereHas('assignments', fn ($q) => $q->where('org_unit_id', $goc->id)
            ->whereHas('role', fn ($q) => $q->where('name', Role::OWNER)))->orderBy('id')->firstOrFail();
    }

    /** @template T
     * @param  Closure(): T  $viec
     * @return T
     */
    public static function voi(User $nguoi, OrgUnit $noi, Closure $viec): mixed
    {
        $cu = Auth::user();
        $team = getPermissionsTeamId();
        try {
            Auth::setUser($nguoi->workAt($noi));

            return $viec();
        } finally {
            setPermissionsTeamId($team);
            $nguoi->unsetRelation('roles')->unsetRelation('permissions');
            if ($cu instanceof User) {
                Auth::setUser($cu->unsetRelation('roles')->unsetRelation('permissions'));
            } else {
                Auth::forgetUser();
            }
        }
    }

    public static function donVi(string $ma): OrgUnit
    {
        return OrgUnit::query()->where('code', $ma)->where('is_active', true)->firstOrFail();
    }

    /** @return list<array{ma: string, don_vi: string, vai_tro: string, cap_tren: string|null}> */
    private function keHoach(): array
    {
        $kq = [];
        foreach (['A-MB', 'A-MN', 'B-MT', 'B'] as $ma) {
            $kq[] = ['ma' => strtolower($ma).'-ql', 'don_vi' => $ma, 'vai_tro' => 'Quản lý', 'cap_tren' => null];
        }
        foreach (self::CUA_HANG as $i => $ma) {
            $vaiTro = ['Quản lý', 'Thủ kho', 'Thu ngân', 'Kỹ thuật viên'];
            for ($n = 0; $n < ($i * 7 + 20261229) % 4; $n++) {
                $vaiTro[] = $n % 2 === 0 ? 'Thu ngân' : 'Thủ kho';
            }
            foreach ($vaiTro as $n => $vai) {
                $kq[] = ['ma' => strtolower($ma).'-'.($n + 1), 'don_vi' => $ma, 'vai_tro' => $vai,
                    'cap_tren' => ['A-MB', 'A-MB', 'A-MN', 'B-MT', 'B'][$i]];
            }
        }

        return $kq;
    }

    public function kiemTra(): void
    {
        $this->chu();
        foreach ([...self::CUA_HANG, 'A-KHO', 'A-MB', 'A-MN', 'B-MT', 'B'] as $ma) {
            self::donVi($ma);
        }
        foreach ($this->keHoach() as $p) {
            if (! $this->buoc->daLam('nhan-vien-'.$p['ma']) && User::query()->where('email', 'mau.'.$p['ma'].'@example.test')->exists()) {
                throw new RuntimeException('Email nhân viên mẫu đã tồn tại: '.$p['ma']);
            }
        }
        for ($i = 1; $i <= 4; $i++) {
            if (! $this->buoc->daLam('ncc-'.$i) && NhaCungCap::query()->where('ten', self::tenNcc($i))->exists()) {
                throw new RuntimeException('Nhà cung cấp mẫu trùng tên: '.self::tenNcc($i));
            }
        }
    }

    /** @return array<string, list<int>> */
    public function nhanSu(string $matKhau): array
    {
        $chu = $this->chu();
        $goc = OrgUnit::query()->whereNull('parent_id')->firstOrFail();
        $quanLy = [];
        $nhanSu = [];
        foreach ($this->keHoach() as $i => $p) {
            $actor = $p['cap_tren'] === null ? $chu : User::query()->findOrFail($quanLy[$p['cap_tren']]);
            $noi = $p['cap_tren'] === null ? $goc : self::donVi($p['cap_tren']);
            $id = self::voi($actor, $noi, fn (): int => $this->buoc->chay('nhan-vien-'.$p['ma'], 'users', function () use ($p, $i, $matKhau, $actor): int {
                $u = new User;
                $u->forceFill(['name' => DanhMucVanHanhMau::hoTen(101 + $i).' · '.$p['don_vi'], 'email' => 'mau.'.$p['ma'].'@example.test',
                    'password' => $matKhau, 'email_verified_at' => now(), 'is_active' => true, 'so_dien_thoai' => sprintf('0898%06d', $i + 1),
                    'dia_chi' => 'Địa chỉ nhân viên mẫu tại '.$p['don_vi'], 'ma_nhan_vien' => 'MAU-NV-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'so_cccd' => sprintf('000999%06d', $i + 1), 'ngay_cap_cccd' => '2020-05-15', 'noi_cap_cccd' => 'Thông tin giả lập'])->save();
                $u->syncAssignments([['org_unit_id' => self::donVi($p['don_vi'])->id, 'role_id' => Role::findByName($p['vai_tro'], 'web')->id]], $actor);

                return $u->id;
            }));
            if ($p['cap_tren'] === null) {
                $quanLy[$p['don_vi']] = $id;
            } else {
                $nhanSu[$p['don_vi']][] = $id;
            }
        }

        return $nhanSu;
    }

    /** @return list<int> */
    public function nhaCungCap(): array
    {
        $ids = [];
        for ($i = 1; $i <= 4; $i++) {
            $ids[] = $this->buoc->chay('ncc-'.$i, 'nha_cung_cap', fn (): int => NhaCungCap::query()->create([
                'ten' => self::tenNcc($i), 'so_dien_thoai' => sprintf('0897%06d', $i), 'dia_chi' => 'Khu phân phối mẫu số '.$i,
                'ma_so_thue' => sprintf('000000%04d', $i), 'ghi_chu' => BuocVanHanhMau::MA.'; dữ liệu giả lập.', 'dang_hoat_dong' => true,
            ])->id);
        }

        return $ids;
    }

    private static function tenNcc(int $i): string
    {
        return ['Phân phối Công nghệ Mẫu', 'Gia dụng An Nhiên Mẫu', 'Thực phẩm Bình Minh Mẫu', 'Văn phòng phẩm Hướng Dương Mẫu'][$i - 1];
    }
}
