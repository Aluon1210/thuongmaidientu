<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Nha cung cap dung chung toan doanh nghiep. Ngung hop tac thi tat "dang_hoat_dong".
 *
 * @property int $id
 * @property string $ten
 * @property string|null $so_dien_thoai
 * @property string|null $dia_chi
 * @property string|null $ma_so_thue
 * @property string|null $ghi_chu
 * @property bool $dang_hoat_dong
 */
#[Fillable(['ten', 'so_dien_thoai', 'dia_chi', 'ma_so_thue', 'ghi_chu', 'dang_hoat_dong'])]
class NhaCungCap extends Model
{
    use LogsActivity;

    protected $table = 'nha_cung_cap';

    /** @var array<string, mixed> */
    protected $attributes = ['dang_hoat_dong' => true];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['dang_hoat_dong' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Chan o day vi chu doanh nghiep vuot qua moi quy tac phan quyen.
        static::deleting(fn (NhaCungCap $ncc): ?bool => $ncc->coChungTu() ? false : null);
    }

    /** Da co phieu nhap hoac phieu chi (hai bang nay chua co mo hinh: KHO-02, KHO-04). */
    public function coChungTu(): bool
    {
        return DB::table('phieu_nhap_hang')->where('nha_cung_cap_id', $this->id)->exists()
            || DB::table('phieu_chi_nha_cung_cap')->where('nha_cung_cap_id', $this->id)->exists();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
