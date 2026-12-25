<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use App\Modules\NoiDung\Support\TinTuc;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Truy van tin tuc cho trang web (the ND-03, muc 4).
 */
class TinTucTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->actingAs(User::factory()->create());
    }

    public function test_bai_chua_duoc_hien_khong_lot_ra_o_ca_bon_truy_van(): void
    {
        $muc = $this->muc('tin');
        $hien = $this->bai('hien');
        $an = [
            $this->bai('ban-nhap', ['trang_thai' => 'ban_nhap']),
            $this->bai('cho-duyet', ['trang_thai' => 'cho_duyet']),
            $this->bai('chua-den-gio', ['dang_luc' => now()->addMinute()]),
            $this->bai('trang-tinh', ['loai' => 'trang']),
            $rac = $this->bai('thung-rac'),
        ];
        foreach ([$hien, ...$an] as $bai) {
            $bai->chuyenMuc()->attach($muc);
        }
        $rac->delete();

        $this->assertSame(['hien'], TinTuc::danhSach()->pluck('duong_dan')->all());
        $this->assertSame(['hien'], TinTuc::theoChuyenMuc('tin')['bai']->pluck('duong_dan')->all());
        $this->assertSame(['hien'], TinTuc::moiNhat()->pluck('duong_dan')->all());
        $this->assertSame($hien->id, TinTuc::chiTiet('hien')->id);
        foreach ([...array_column($an, 'duong_dan'), 'khong-co'] as $duongDan) {
            $this->assertKhongThay(fn () => TinTuc::chiTiet($duongDan));
        }

        // Den gio hen thi tu hien, khong can thao tac gi.
        $this->travel(2)->minutes();
        $this->assertSame(['chua-den-gio', 'hien'], TinTuc::danhSach()->pluck('duong_dan')->all());
        $this->assertSame('chua-den-gio', TinTuc::chiTiet('chua-den-gio')->duong_dan);
    }

    public function test_chuyen_muc_cha_gom_ca_con_chau_va_moi_bai_mot_lan(): void
    {
        $cha = $this->muc('cha');
        $con = $this->muc('con', $cha);
        $chau = $this->muc('chau', $con);
        $khac = $this->muc('khac');
        $this->muc('trong');
        $this->bai('o-cha')->chuyenMuc()->attach($cha);
        $this->bai('o-con-va-chau')->chuyenMuc()->attach([$con->id, $chau->id]);
        $this->bai('o-khac')->chuyenMuc()->attach($khac);
        $tren = fn (string $muc): array => TinTuc::theoChuyenMuc($muc)['bai']->pluck('duong_dan')->sort()->values()->all();

        $this->assertSame(['o-cha', 'o-con-va-chau'], $tren('cha'));
        $this->assertSame(2, TinTuc::theoChuyenMuc('cha')['bai']->total());
        $this->assertSame(['o-con-va-chau'], $tren('con'));
        $this->assertSame(['o-con-va-chau'], $tren('chau'));
        $this->assertSame([], $tren('trong'));
        $this->assertSame($con->id, TinTuc::theoChuyenMuc('con')['chuyen_muc']->id);
        $this->assertKhongThay(fn () => TinTuc::theoChuyenMuc('khong-co'));
        $this->assertKhongThay(fn () => TinTuc::theoChuyenMuc(''));
    }

    public function test_moi_nhat_truoc_co_phan_trang_va_khong_nap_noi_dung(): void
    {
        foreach (range(1, 12) as $i) {
            $this->bai("bai-{$i}", ['dang_luc' => now()->subDays(20 - $i)]);
        }

        $trang = TinTuc::danhSach();

        $this->assertSame([12, 10, 'bai-12'], [$trang->total(), $trang->count(), $trang->items()[0]->duong_dan]);
        $this->assertArrayNotHasKey('noi_dung', $trang->items()[0]->getAttributes());
        $this->assertSame(['bai-12', 'bai-11', 'bai-10'], TinTuc::moiNhat()->pluck('duong_dan')->all());
        $this->assertStringContainsString('Noi dung', (string) TinTuc::chiTiet('bai-1')->noiDungHien());
    }

    private function assertKhongThay(callable $viec): void
    {
        try {
            $viec();
            $this->fail('Phai bao khong tim thay.');
        } catch (ModelNotFoundException) {
            $this->addToAssertionCount(1);
        }
    }

    /** @param  array<string, mixed>  $doi */
    private function bai(string $duongDan, array $doi = []): BaiViet
    {
        return BaiViet::query()->create($doi + [
            'tieu_de' => $duongDan, 'duong_dan' => $duongDan, 'noi_dung' => '<p>Noi dung</p>',
            'trang_thai' => 'da_dang', 'dang_luc' => now()->subHour(),
        ]);
    }

    private function muc(string $duongDan, ?ChuyenMuc $cha = null): ChuyenMuc
    {
        return ChuyenMuc::query()->create(['ten' => $duongDan, 'duong_dan' => $duongDan, 'chuyen_muc_cha_id' => $cha?->id]);
    }
}
