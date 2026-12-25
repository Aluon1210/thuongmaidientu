<?php

namespace App\Modules\NoiDung\Models;

use App\Models\SanPham;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Danh gia san pham cua khach (the ND-06). Gui qua App\Modules\NoiDung\Actions\GuiDanhGia; duyet, tra loi qua App\Modules\NoiDung\Actions\KiemDuyetNoiDung.
 * Email chi de lien lac: giau khoi mang va JSON, khong ghi nhat ky.
 *
 * @property int $id
 * @property int $san_pham_id
 * @property int|null $tai_khoan_id
 * @property string $ho_ten
 * @property string|null $email
 * @property int $so_sao
 * @property string|null $noi_dung
 * @property string $trang_thai
 * @property string|null $tra_loi
 */
#[Hidden(['email'])]
class DanhGia extends Model
{
    use LogsActivity;

    public const TRANG_THAI = ['cho_duyet' => 'Chờ duyệt', 'da_duyet' => 'Đã duyệt', 'tu_choi' => 'Từ chối'];

    protected $table = 'danh_gia';

    /** @var list<string> Them, sua di qua hai lop nghiep vu va tu ghi nhat ky; o day chi ghi luc xoa. */
    protected static $recordEvents = ['deleted'];

    protected static function booted(): void
    {
        static::deleted(DanhMucWeb::xoaDem(...));
    }

    /** @return BelongsTo<SanPham, $this> */
    public function sanPham(): BelongsTo
    {
        return $this->belongsTo(SanPham::class, 'san_pham_id');
    }

    protected function casts(): array
    {
        return ['so_sao' => 'integer', 'tra_loi_luc' => 'datetime'];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logOnly(['san_pham_id', 'ho_ten', 'so_sao', 'noi_dung', 'trang_thai', 'tra_loi']);
    }
}
