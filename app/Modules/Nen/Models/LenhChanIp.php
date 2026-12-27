<?php

namespace App\Modules\Nen\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lenh chan mot dia chi IP co thoi han. Ghi qua App\Modules\Nen\Actions\ChanIp.
 *
 * @property int $id
 * @property string $dia_chi_ip
 * @property string $ly_do
 * @property int|null $nguoi_chan_id
 * @property CarbonInterface $bat_dau
 * @property CarbonInterface $het_han
 * @property int|null $nguoi_go_id
 * @property CarbonInterface|null $go_luc
 * @property string|null $ip_dang_chan
 * @property-read User|null $nguoiChan
 * @property-read User|null $nguoiGo
 */
#[Fillable(['dia_chi_ip', 'ly_do', 'nguoi_chan_id', 'bat_dau', 'het_han', 'nguoi_go_id', 'go_luc', 'ip_dang_chan'])]
class LenhChanIp extends Model
{
    use MassPrunable;

    public const GIU_NGAY = 90;

    protected $table = 'lenh_chan_ip';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['bat_dau' => 'datetime', 'het_han' => 'datetime', 'go_luc' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiChan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_chan_id');
    }

    /** @return BelongsTo<User, $this> */
    public function nguoiGo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nguoi_go_id');
    }

    public function dangChan(): bool
    {
        return $this->go_luc === null && $this->het_han->isFuture();
    }

    /** @param  Builder<LenhChanIp>  $query */
    public function scopeConHieuLuc(Builder $query, string $ip): void
    {
        $query->where('dia_chi_ip', $ip)->whereNull('go_luc')->where('het_han', '>', now());
    }

    /**
     * Giu lich su 90 ngay ke tu khi lenh ket thuc (go som hoac het han).
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $moc = now()->subDays(self::GIU_NGAY);

        return static::query()->where(fn (Builder $q) => $q
            ->where('go_luc', '<', $moc)
            ->orWhere(fn (Builder $q) => $q->whereNull('go_luc')->where('het_han', '<', $moc)));
    }
}
