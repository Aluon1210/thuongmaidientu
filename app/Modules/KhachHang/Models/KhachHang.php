<?php

namespace App\Modules\KhachHang\Models;

use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Settings\BusinessSettings;
use App\Modules\Nen\Support\SoDienThoai;
use App\Modules\Nen\Support\TienIch;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Khach hang, dung chung moi chuoi (the KH-01). Nguoi khong phai chu chi thay khach da co don trong pham vi.
 * DatHang va XacMinhSoDienThoai ghi thang bang nen luat o day chi ap cho thao tac cua nhan vien.
 *
 * @property int $id
 * @property int|null $tai_khoan_id
 * @property string $so_dien_thoai
 * @property string $ten
 * @property string|null $email
 * @property string|null $dia_chi
 * @property string|null $ghi_chu
 * @property CarbonImmutable|null $ngay_sinh
 * @property CarbonImmutable|null $ngung_nhan_thu_at
 */
#[Fillable(['ten', 'so_dien_thoai', 'email', 'dia_chi', 'ghi_chu', 'ngay_sinh'])]
class KhachHang extends Model
{
    use LogsActivity;

    /** Cau hien khi tim khong ra: khong lo khach co o noi khac hay khong. */
    public const KHONG_THAY = 'Không tìm thấy khách trong phạm vi của bạn.';

    protected $table = 'khach_hang';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['ngay_sinh' => 'date', 'ngung_nhan_thu_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (KhachHang $khach): void {
            if (! $khach->isDirty('so_dien_thoai')) {
                return;
            }
            $khach->so_dien_thoai = SoDienThoai::chuanHoa((string) $khach->so_dien_thoai);
            if (! $khach->isDirty('so_dien_thoai')) {
                return;
            }

            $loi = match (true) {
                ! preg_match(SoDienThoai::DANG, $khach->so_dien_thoai) => 'Số điện thoại gồm 10 chữ số, bắt đầu bằng 0.',
                $khach->exists && $khach->tai_khoan_id !== null => 'Khách đã có tài khoản trên trang web. Khách tự xác minh số mới trong tài khoản của mình.',
                // Khong neu ten khach kia: co the nam ngoai pham vi cua nguoi sua.
                self::query()->where('so_dien_thoai', $khach->so_dien_thoai)->whereKeyNot($khach->getKey())->exists() => 'Số điện thoại này đã thuộc một khách khác.',
                default => null,
            };

            if ($loi !== null) {
                throw ValidationException::withMessages(['so_dien_thoai' => $loi]);
            }
        });

        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::deleting(fn (KhachHang $khach): ?bool => $khach->lyDoKhongXoa() === null ? null : false);
    }

    public function lyDoKhongXoa(): ?string
    {
        return match (true) {
            $this->donHang()->exists() => 'Khách đã có đơn hàng nên không xóa được.',
            DB::table('lich_su_diem')->where('khach_hang_id', $this->id)->exists() => 'Khách đã có lịch sử điểm nên không xóa được.',
            default => null,
        };
    }

    /** So diem hien co: tong so diem, dung chung moi chuoi. */
    public function diem(): int
    {
        return (int) DB::table('lich_su_diem')->where('khach_hang_id', $this->id)->sum('so_diem');
    }

    /**
     * Hang thanh vien theo tien mua 12 thang gan nhat, tinh tai cho (the KH-04). Don tra la don am nen tu tru.
     *
     * @return array{ten: string, chiTieu: int, hangKe: string|null, conThieu: int}
     */
    public function hang(): array
    {
        $chi = (int) $this->donHang()->where('trang_thai', 'hoan_thanh')
            ->where('hoan_thanh_luc', '>=', now()->subMonthsNoOverflow(12))
            // Hang thanh vien thuoc mo-dun diem (chi Viet Nam): khong cong tien kip vao nguong tinh bang dong.
            ->whereNotIn('don_vi_id', OrgUnit::query()->whereHas('nuoc', fn ($q) => $q->where('ma_quoc_gia', '!=', 'VN'))->select('org_units.id'))
            ->sum('tong_tien');
        $cai = app(BusinessSettings::class);
        $ten = 'Thành viên';

        foreach (['Bạc' => $cai->tier_silver_spend, 'Vàng' => $cai->tier_gold_spend, 'Kim cương' => $cai->tier_diamond_spend] as $hang => $moc) {
            if ($chi < $moc) {
                return ['ten' => $ten, 'chiTieu' => $chi, 'hangKe' => $hang, 'conThieu' => $moc - $chi];
            }
            $ten = $hang;
        }

        return ['ten' => $ten, 'chiTieu' => $chi, 'hangKe' => null, 'conThieu' => 0];
    }

    /** Mot dong cho quay va quan tri, vi du "Hạng Vàng · còn 30.000.000đ tới Kim cương". */
    public function dongHang(): string
    {
        ['ten' => $ten, 'hangKe' => $ke, 'conThieu' => $thieu] = $this->hang();

        return ($ten === 'Thành viên' ? $ten : "Hạng {$ten}").' · '.($ke === null ? 'hạng cao nhất' : 'còn '.TienIch::tien($thieu)." tới {$ke}");
    }

    /** @return HasMany<DonHang, $this> */
    public function donHang(): HasMany
    {
        return $this->hasMany(DonHang::class, 'khach_hang_id');
    }

    /**
     * Chu thay moi khach; nguoi khac chi thay khach da co don (moi trang thai) trong pham vi dang lam viec.
     *
     * @param  Builder<KhachHang>  $query
     */
    public function scopeTrongPhamVi(Builder $query, User $nguoi): void
    {
        if ($nguoi->isOwner()) {
            return;
        }

        $query->whereHas('donHang', fn (Builder $don) => $don->whereIn('don_vi_id', OrgUnit::queryVisibleTo($nguoi)->select('id')));
    }

    /**
     * Tim theo mot phan so dien thoai; chap nhan khoang trang, dau cham va +84. O trong thi khong loc.
     *
     * @param  Builder<KhachHang>  $query
     */
    public function scopeTimSo(Builder $query, string $tu): void
    {
        $so = SoDienThoai::chuanHoa($tu);

        if ($so !== '') {
            $query->where('so_dien_thoai', 'like', '%'.addcslashes($so, '%_\\').'%');
        }
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
