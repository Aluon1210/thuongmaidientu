<?php

namespace App\Modules\BanTaiQuay\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\TienIch;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Ca lam cua mot nguoi tai mot cua hang; dong_luc trong = dang mo. Mo, dong qua App\Modules\BanTaiQuay\Actions\CaLamViec.
 *
 * @property int $id
 * @property int $don_vi_id
 * @property int $thu_ngan_id
 * @property int $tien_dau_ca
 * @property CarbonInterface $mo_luc
 * @property CarbonInterface|null $dong_luc
 * @property int|null $tien_mat_du_kien
 * @property int|null $tien_mat_dem_duoc trong = chua dem (ca dong truoc the QUAY-12)
 * @property string|null $ghi_chu
 * @property int|null $nguoi_xac_nhan_id
 * @property CarbonInterface|null $xac_nhan_luc
 * @property-read User $thuNgan
 * @property-read OrgUnit $donVi
 */
#[Fillable(['don_vi_id', 'thu_ngan_id', 'tien_dau_ca', 'mo_luc'])]
class CaLam extends Model
{
    use LogsActivity;

    protected $table = 'ca_lam';

    protected function casts(): array
    {
        return ['don_vi_id' => 'integer', 'thu_ngan_id' => 'integer', 'tien_dau_ca' => 'integer', 'mo_luc' => 'datetime', 'dong_luc' => 'datetime', 'tien_mat_du_kien' => 'integer', 'tien_mat_dem_duoc' => 'integer', 'xac_nhan_luc' => 'datetime'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function thuNgan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'thu_ngan_id');
    }

    /** Ca mo truoc hom nay (gio Viet Nam): khong ban, khong thu, khong hoan tien tren ca do nua. */
    public function quaNgay(): bool
    {
        return $this->mo_luc->timezone('Asia/Ho_Chi_Minh')->toDateString() < now('Asia/Ho_Chi_Minh')->toDateString();
    }

    /** Cau nhac dung chung cho may chu va man hinh. */
    public function nhacDongCa(string $deLam = 'bán tiếp'): string
    {
        return 'Ca mở từ ngày '.$this->mo_luc->timezone('Asia/Ho_Chi_Minh')->format('d/m')." chưa đóng. Đóng ca cũ rồi mở ca mới để {$deLam}.";
    }

    /** Cau noi thua thieu; dung chung cho man hinh dem ket va danh sach cho xac nhan. */
    public static function chenhLech(?int $duKien, ?int $demDuoc, string $tienTe = 'VND'): string
    {
        if ($duKien === null || $demDuoc === null) {
            return 'Chưa đếm';
        }
        $lech = $demDuoc - $duKien;

        return $lech === 0 ? 'Khớp' : ($lech < 0 ? 'Thiếu ' : 'Thừa ').TienIch::tien(abs($lech), $tienTe);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['don_vi_id', 'thu_ngan_id', 'tien_dau_ca', 'mo_luc', 'dong_luc', 'tien_mat_du_kien', 'tien_mat_dem_duoc', 'ghi_chu', 'nguoi_xac_nhan_id', 'xac_nhan_luc'])->logOnlyDirty()->dontLogEmptyChanges();
    }
}
