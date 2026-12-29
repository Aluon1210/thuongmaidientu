<?php

namespace Database\Seeders;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

final class BuocVanHanhMau
{
    public const MA = 'van-hanh-20261229-v1';

    /** Dat dong ho gia lap cua luot chay; null la tro ve gio that. */
    public static function luc(?CarbonInterface $luc): void
    {
        Date::setTestNow($luc);
        Carbon::setTestNow($luc);
    }

    public function daLam(string $ma): ?Activity
    {
        return Activity::query()->where('log_name', 'du_lieu_mau')->where('description', self::MA.':'.$ma)->first();
    }

    /** @param Closure(): int $lam */
    public function chay(string $ma, string $bang, Closure $lam, bool $giaoDich = true): int
    {
        if ($cu = $this->daLam($ma)) {
            $id = (int) $cu->properties->get('id');
            if (! DB::table($bang)->where('id', $id)->exists()) {
                throw new RuntimeException("Bước {$ma} đã ghi nhưng mất bản ghi {$bang} #{$id}; cần đối chiếu bản sao.");
            }

            return $id;
        }
        $viec = function () use ($ma, $bang, $lam): int {
            $id = $lam();
            activity('du_lieu_mau')->withProperties(['bang' => $bang, 'id' => $id])->log(self::MA.':'.$ma);

            return $id;
        };

        return $giaoDich ? DB::transaction($viec, 5) : $viec();
    }
}
