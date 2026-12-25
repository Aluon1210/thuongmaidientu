<?php

namespace App\Modules\NoiDung\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Binh luan duoi tin tuc (the ND-07). Gui qua GuiBinhLuan; duyet, tra loi qua KiemDuyetNoiDung.
 * Email chi de lien lac: giau khoi mang va JSON, khong ghi nhat ky.
 *
 * @property int $id
 * @property int $bai_viet_id
 * @property int|null $tai_khoan_id
 * @property string $ho_ten
 * @property string|null $email
 * @property string $noi_dung
 * @property string $trang_thai
 * @property string|null $tra_loi
 * @property Carbon|null $created_at
 */
#[Hidden(['email'])]
class BinhLuan extends Model
{
    use LogsActivity;

    protected $table = 'binh_luan';

    /** @var list<string> Them, sua di qua hai lop nghiep vu va tu ghi nhat ky; o day chi ghi luc xoa. */
    protected static $recordEvents = ['deleted'];

    /** @return BelongsTo<BaiViet, $this> */
    public function baiViet(): BelongsTo
    {
        return $this->belongsTo(BaiViet::class, 'bai_viet_id');
    }

    protected function casts(): array
    {
        return ['tra_loi_luc' => 'datetime'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['bai_viet_id', 'ho_ten', 'noi_dung', 'trang_thai', 'tra_loi']);
    }
}
