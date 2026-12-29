<?php

namespace Tests\Feature;

use App\Modules\ThanhToan\Actions\DocGiaoDichSePay;
use App\Modules\ThanhToan\Models\TienVe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocGiaoDichSePayTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private static function gd(string $id, int $tien, string $ma, string $noiDung = 'CK DH000001'): array
    {
        return ['id' => $id, 'transfer_type' => 'in', 'amount_in' => $tien, 'amount_out' => 0, 'transaction_content' => $noiDung, 'reference_number' => $ma];
    }

    /**
     * @param  list<array<string, mixed>>  $dong
     * @return array<string, mixed>
     */
    private static function trang(array $dong, bool $conNua = false): array
    {
        return ['status' => 'success', 'data' => $dong, 'meta' => ['pagination' => ['has_more' => $conNua]]];
    }

    public function test_chua_dat_token_thi_khong_goi_sepay(): void
    {
        config(['services.sepay.token' => '']);
        Http::fake();

        $this->assertNull(app(DocGiaoDichSePay::class)->handle());
        Http::assertNothingSent();
    }

    public function test_doc_het_trang_ghi_moi_luu_moc_lan_sau_doc_tu_moc(): void
    {
        config(['services.sepay.token' => 'token-thu', 'services.sepay.url' => 'https://sepay.test/v2']);
        Http::fakeSequence('sepay.test/*')
            ->push(self::trang([self::gd('u1', 500_000, 'FT0001'), self::gd('u2', 1000, '')], true))
            ->push(self::trang([self::gd('u3', 2000, 'FT0003', 'khong ma'), self::gd('u4', 3000, 'FT0001')]))
            ->push(self::trang([]));

        // FT0001 lap lai (webhook da ghi hoac SePay tra trung) chi tinh mot lan; u2 thieu ma ngan hang thi bo qua.
        $this->assertSame(2, app(DocGiaoDichSePay::class)->handle());
        $this->assertSame(['FT0001' => 500_000, 'FT0003' => 2000], TienVe::query()->pluck('so_tien', 'ma_giao_dich')->all());
        $this->assertSame(['DH000001', null], TienVe::query()->orderBy('id')->pluck('ma_tham_chieu')->all());
        $this->assertSame('u4', Cache::get(DocGiaoDichSePay::MOC));

        $this->assertSame(0, app(DocGiaoDichSePay::class)->handle());
        $gui = Http::recorded()->map(fn (array $cap): Request => $cap[0])->values();
        $this->assertSame('Bearer token-thu', $gui[0]->header('Authorization')[0]);
        $this->assertSame(['in', 'asc', '1'], [$gui[0]['transfer_type'], $gui[0]['transaction_date_sort'], (string) $gui[0]['page']]);
        $this->assertArrayHasKey('transaction_date_from', $gui[0]->data());
        $this->assertSame('2', (string) $gui[1]['page']);
        $this->assertSame('u4', $gui[2]['since_id']);
    }

    public function test_sepay_loi_thi_bao_loi_va_giu_moc_cu(): void
    {
        config(['services.sepay.token' => 'token-thu', 'services.sepay.url' => 'https://sepay.test/v2']);
        Cache::forever(DocGiaoDichSePay::MOC, 'u9');
        Http::fake(['sepay.test/*' => Http::response(['status' => 'error'], 429)]);

        try {
            app(DocGiaoDichSePay::class)->handle();
            $this->fail('Phải báo lỗi khi SePay trả 429.');
        } catch (RequestException) {
            $this->assertSame('u9', Cache::get(DocGiaoDichSePay::MOC));
            $this->assertSame(0, TienVe::query()->count());
        }
    }
}
