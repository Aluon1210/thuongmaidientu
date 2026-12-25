<?php

namespace App\Modules\BaoCao\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Chi tieu doanh so mot thang cua mot cua hang (nhan_vien_id trong) hoac phan chia rieng cho mot
 * nhan vien tai cua hang do. Dat, chia va doc % dat qua App\Modules\BaoCao\Support\BaoCaoBanHang,
 * khong ghi/doc thang nay truc tiep tu noi khac (BC-02).
 *
 * @property int $id
 * @property CarbonInterface $thang
 * @property int $don_vi_id
 * @property int|null $nhan_vien_id
 * @property int $so_tien
 * @property-read OrgUnit $donVi
 * @property-read User|null $nhanVien
 */
#[Fillable(['thang', 'don_vi_id', 'nhan_vien_id', 'so_tien'])]
class ChiTieuThang extends Model
{
    protected $table = 'chi_tieu_thang';

    protected function casts(): array
    {
        return ['thang' => 'date', 'don_vi_id' => 'integer', 'nhan_vien_id' => 'integer', 'so_tien' => 'integer'];
    }

    /** @return BelongsTo<OrgUnit, $this> */
    public function donVi(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class, 'don_vi_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nhanVien(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nhan_vien_id');
    }
}
