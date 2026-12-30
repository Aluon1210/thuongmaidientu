<?php

namespace App\Models;

use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Gia ban cua mot bien the o mot nuoc (don vi loai quoc gia). Khong co dong = chua ban o nuoc do.
 *
 * @property int $id
 * @property int $bien_the_id
 * @property int $quoc_gia_id
 * @property int $gia_ban
 */
#[Fillable(['bien_the_id', 'quoc_gia_id', 'gia_ban'])]
class GiaBanTheoNuoc extends Model
{
    use LogsActivity;

    protected $table = 'gia_ban_theo_nuoc';

    protected function casts(): array
    {
        return ['bien_the_id' => 'integer', 'quoc_gia_id' => 'integer', 'gia_ban' => 'integer'];
    }

    /** Id don vi quoc gia theo ma nuoc. */
    public static function idNuoc(string $ma = 'VN'): int
    {
        return once(fn (): int => (int) OrgUnit::query()->where('ma_quoc_gia', $ma)->valueOrFail('id'));
    }

    /**
     * Nuoc cua don vi dang lam, dung cho man hinh danh muc; chu o don vi goc thay gia Viet Nam.
     *
     * @return array{int, string} [id don vi quoc gia, tien te]
     */
    public static function nuocDangXem(): array
    {
        /** @var User|null $nguoi */
        $nguoi = Auth::user();
        $donVi = $nguoi?->activeUnit();

        return $donVi?->quoc_gia_id === null
            ? [self::idNuoc(), 'VND']
            : [$donVi->quoc_gia_id, OrgUnit::tienTeCua($donVi->id)];
    }

    /** Noi gia cua mot nuoc vao truy van co bang bien_the; bien the chua co gia o nuoc do bi loai. */
    public static function noi(Builder $truyVan, int $quocGiaId, bool $giuKhiChuaCoGia = false): Builder
    {
        return $truyVan->join('gia_ban_theo_nuoc', fn (JoinClause $noi) => $noi
            ->on('gia_ban_theo_nuoc.bien_the_id', '=', 'bien_the.id')
            ->where('gia_ban_theo_nuoc.quoc_gia_id', $quocGiaId), type: $giuKhiChuaCoGia ? 'left' : 'inner');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontLogEmptyChanges();
    }
}
