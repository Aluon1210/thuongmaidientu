<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Don nhat ky hoat dong qua han (the VH-13). */
class DonNhatKyTest extends TestCase
{
    use RefreshDatabase;

    public function test_lich_hang_dem_xoa_nhat_ky_qua_365_ngay_tren_may_chu_that(): void
    {
        $lich = collect(app(Schedule::class)->events())
            ->sole(fn ($e) => str_contains((string) $e->command, 'activitylog:clean'));
        $this->assertSame(['0 2 * * *', 'Asia/Ho_Chi_Minh'], [$lich->expression, $lich->timezone]);

        foreach (['cu' => 366, 'moi' => 364] as $ten => $ngay) {
            DB::table('activity_log')->insert(['description' => $ten, 'created_at' => now()->subDays($ngay)]);
        }

        // Moi truong production hoi xac nhan: thieu --force thi lenh tu huy, khong xoa gi.
        $this->app['env'] = 'production';
        $this->assertSame(0, Artisan::call(strstr((string) $lich->command, 'activitylog:clean')));

        $this->assertSame(['moi'], DB::table('activity_log')->pluck('description')->all());
    }
}
