<?php

namespace Tests\Feature;

use App\Support\KiemTraTruocKhiChay;
use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

/** Kiem tra may chu truoc khi chay that (the VH-01). */
class KiemTraTruocKhiChayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.env' => 'production',
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'app.url' => 'https://vi-du.test',
            'queue.default' => 'redis',
            'services.hoa_don_dien_tu.driver' => 'ban_that',
        ]);
    }

    public function test_cau_hinh_dung_thi_dat(): void
    {
        Redis::shouldReceive('connection->ping')->andReturn(true);

        $this->artisan('he-thong:kiem-tra-truoc-khi-chay')
            ->expectsOutputToContain('Đạt')
            ->assertSuccessful();
    }

    public function test_bao_du_moi_loi_cau_hinh(): void
    {
        Redis::shouldReceive('connection->ping')->andReturn(true);
        config([
            'app.env' => 'local',
            'app.debug' => true,
            'app.key' => '',
            'app.url' => 'http://vi-du.test',
            'queue.default' => 'sync',
        ]);

        $loi = implode("\n", KiemTraTruocKhiChay::loi('8.2.12'));

        foreach (['APP_ENV', 'APP_DEBUG', 'APP_KEY', 'https://', 'PHP 8.2.12', '"sync"'] as $chu) {
            $this->assertStringContainsString($chu, $loi);
        }
        $this->artisan('he-thong:kiem-tra-truoc-khi-chay')->assertFailed();
    }

    public function test_bao_khi_hoa_don_dien_tu_con_chay_gia_lap(): void
    {
        Redis::shouldReceive('connection->ping')->andReturn(true);
        config(['services.hoa_don_dien_tu.driver' => 'gia_lap']);

        $this->assertStringContainsString('HOA_DON_DIEN_TU_DRIVER', implode("\n", KiemTraTruocKhiChay::loi()));

        config(['app.env' => 'local']);
        $this->assertStringNotContainsString('HOA_DON_DIEN_TU_DRIVER', implode("\n", KiemTraTruocKhiChay::loi()));
    }

    public function test_bao_khi_khong_ket_noi_duoc_va_thu_muc_khong_ghi_duoc(): void
    {
        Redis::shouldReceive('connection->ping')->andThrow(new RuntimeException('Connection refused'));
        $goc = config('database.default');
        $kho = storage_path();
        config(['database.default' => 'khong-co']);
        $this->app->useStoragePath($kho.'/khong-co-that');

        try {
            $loi = implode("\n", KiemTraTruocKhiChay::loi());
        } finally {
            config(['database.default' => $goc]);
            $this->app->useStoragePath($kho);
        }

        $this->assertStringContainsString('Không kết nối được cơ sở dữ liệu', $loi);
        $this->assertStringContainsString('Không kết nối được Redis: Connection refused', $loi);
        $this->assertStringContainsString('khong-co-that', $loi);
    }
}
