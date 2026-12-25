<?php

namespace Tests\Feature;

use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\ChuyenMuc;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Trang tin tuc cho khach (the ND-03). Truy van da kiem o TinTucTest; o day kiem trang.
 */
class TrangTinTucTest extends TestCase
{
    use RefreshDatabase;

    private User $nguoiViet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->nguoiViet = User::factory()->create();
    }

    public function test_danh_sach_moi_nhat_truoc_va_phan_trang(): void
    {
        foreach (range(1, 11) as $so) {
            $this->bai("tin-{$so}", ['dang_luc' => now()->subMinutes(20 - $so)]);
        }

        $this->get(route('tin-tuc'))->assertOk()
            ->assertSeeInOrder(['Bai tin-11', 'Bai tin-10'])->assertDontSee('Bai tin-1<', false)
            ->assertSee('Trang 1/2')->assertSee('?page=2', false);
        $this->get(route('tin-tuc', ['page' => 2]))->assertSee('Bai tin-1')->assertSee('Trang trước');
        $this->get(route('tin-tuc', ['page' => 9]))->assertOk()->assertSee('Không có bài ở trang này.');
    }

    public function test_bai_hien_noi_dung_da_loc_gio_cua_hang_va_chuyen_muc(): void
    {
        $muc = ChuyenMuc::query()->create(['ten' => 'Khuyến mãi', 'duong_dan' => 'khuyen-mai']);
        $bai = $this->bai('co-ma', [
            'noi_dung' => '<p>Đoạn văn</p><script>alert(1)</script><img src="x.png" onerror="alert(2)">',
            'dang_luc' => '2026-01-02 03:04:00',
        ]);
        $bai->chuyenMuc()->attach($muc);

        $this->get(route('tin-tuc.bai', 'co-ma'))->assertOk()
            ->assertSee('<p>Đoạn văn</p>', false)
            ->assertDontSee('alert(', false)
            ->assertSee('02/01/2026 10:04')
            ->assertSee(route('tin-tuc.chuyen-muc', 'khuyen-mai'), false);
        $this->get(route('tin-tuc.chuyen-muc', 'khuyen-mai'))->assertOk()->assertSee('Bai co-ma');
    }

    public function test_chuyen_muc_trong_van_mo_duoc_con_khong_co_thi_404(): void
    {
        ChuyenMuc::query()->create(['ten' => 'Trống', 'duong_dan' => 'trong']);

        $this->get(route('tin-tuc.chuyen-muc', 'trong'))->assertOk()->assertSee('Chuyên mục này chưa có bài.');
        $this->get(route('tin-tuc.chuyen-muc', 'khong-co'))->assertNotFound();
    }

    public function test_bai_chua_duoc_hien_mo_thang_thi_404(): void
    {
        $this->bai('ban-nhap', ['trang_thai' => 'ban_nhap']);
        $this->bai('cho-duyet', ['trang_thai' => 'cho_duyet']);
        $this->bai('chua-den-gio', ['dang_luc' => now()->addMinutes(5)]);
        $this->bai('thung-rac')->delete();

        foreach (['ban-nhap', 'cho-duyet', 'chua-den-gio', 'thung-rac'] as $duongDan) {
            $this->get(route('tin-tuc.bai', $duongDan))->assertNotFound();
        }

        // Den gio hen thi tu hien, khong can thao tac gi.
        $this->travel(6)->minutes();
        $this->get(route('tin-tuc.bai', 'chua-den-gio'))->assertOk();
    }

    public function test_lien_ket_dau_trang_va_khoi_tin_o_trang_chu(): void
    {
        $this->get(route('tin-tuc'))->assertSee('Chưa có tin nào.');
        $this->get(route('home'))->assertOk()->assertSee(route('tin-tuc'), false)->assertDontSee('Tin mới');

        foreach (range(1, 4) as $so) {
            $this->bai("tin-{$so}", ['dang_luc' => now()->subMinutes(10 - $so)]);
        }

        $this->get(route('home'))->assertSee('Tin mới')
            ->assertSeeInOrder(['Bai tin-4', 'Bai tin-3', 'Bai tin-2'])
            ->assertDontSee('Bai tin-1');
    }

    /** @param  array<string, mixed>  $them */
    private function bai(string $duongDan, array $them = []): BaiViet
    {
        $bai = new BaiViet([
            'tieu_de' => "Bai {$duongDan}", 'duong_dan' => $duongDan,
            'trang_thai' => 'da_dang', 'dang_luc' => now()->subMinute(), ...$them,
        ]);
        $bai->nguoi_viet_id = $this->nguoiViet->id;
        $bai->save();

        return $bai;
    }
}
