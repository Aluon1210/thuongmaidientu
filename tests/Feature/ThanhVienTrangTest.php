<?php

namespace Tests\Feature;

use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

/** Trang /tai-khoan/thanh-vien va the thanh vien (KH-04). Phep tinh hang da kiem o HangThanhVienTest. */
class ThanhVienTrangTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        $this->travelTo('2026-12-24 03:00:00');
    }

    public function test_chua_xac_minh_so_thi_khong_hien_diem_cua_so_tu_khai(): void
    {
        $nguoi = User::factory()->create(['so_dien_thoai' => '0912345678']);
        $khac = $this->khach('0912345678');
        $this->diem($khac, 777);

        $this->actingAs($nguoi)->get(route('thanh-vien'))->assertOk()
            ->assertSee(['Chưa xác minh số điện thoại', 'Xác minh số điện thoại', '#so-dien-thoai', 'Chưa có lịch sử điểm.'])
            ->assertDontSee('777');
        $this->get(route('tai-khoan'))->assertSee(['Thành viên và điểm', 'Chưa xác minh số điện thoại', 'Xem chi tiết điểm và hạng']);
    }

    public function test_da_lien_ket_so_rong_thi_hien_0_diem_du_da_mua(): void
    {
        $nguoi = User::factory()->create();
        $this->don($this->khach('0912345678', $nguoi), 4_000_000);

        $this->actingAs($nguoi)->get(route('thanh-vien'))
            ->assertSeeInOrder(['Tổng điểm tích lũy', '>0<', 'Chưa có lịch sử điểm.'], false)
            ->assertSeeInOrder(['4.000.000 ₫', 'Còn 1.000.000 ₫ tới hạng Bạc']);
        $this->assertSame(0, DB::table('lich_su_diem')->count());
    }

    public function test_don_tra_lam_giam_chi_tieu_va_dat_moc_thi_len_hang(): void
    {
        $nguoi = User::factory()->create();
        $khach = $this->khach('0912345678', $nguoi);
        $goc = $this->don($khach, 10_000_000);
        $this->don($khach, -5_000_000, ['don_goc_id' => $goc]);

        $this->actingAs($nguoi)->get(route('thanh-vien'))
            ->assertSeeInOrder(['Bạc', '5.000.000 ₫', 'Còn 15.000.000 ₫ tới hạng Vàng']);

        $this->don($khach, 45_000_000);
        $this->get(route('thanh-vien'))->assertSeeInOrder(['Kim cương', 'Bạn đã đạt hạng cao nhất.']);
    }

    public function test_lich_su_loc_phan_trang_va_chi_cua_minh(): void
    {
        $nguoi = User::factory()->create();
        $khach = $this->khach('0912345678', $nguoi);
        $khac = $this->khach('0987654321', User::factory()->create());
        $don = $this->don($khach, 500_000);
        $donKhac = $this->don($khac, 500_000);
        $this->diem($khac, 999, don: $donKhac);
        $this->diem($khach, 50, 'tich_diem', '2026-12-01 03:00:00', $don);
        $this->diem($khach, -20, 'doi_diem', '2026-12-02 03:00:00');
        $this->diem($khach, -10, 'tra_hang', '2026-12-03 03:00:00');

        $trang = Livewire::actingAs($nguoi)->withQueryParams(['khach_hang_id' => $khac, 'khach' => $khac])->test('pages::thanh-vien')
            ->assertSeeInOrder(['Trả hàng', '-10', 'Dùng điểm', '-20', 'Tích điểm', '+50'])
            ->assertSeeInOrder(['Tổng điểm tích lũy', '20'])
            ->assertSee(route('don-hang.xem', $don))
            ->assertDontSee(['999', route('don-hang.xem', $donKhac)]);

        // So diem nam trong o bang; so chuoi tran thi de trung ma ngau nhien cua Livewire.
        $trang->set('loai', 'cong')->assertSeeHtml('>+50</td>')->assertDontSeeHtml(['>-20</td>', '>-10</td>']);
        $trang->set('loai', 'tru')->assertSeeHtml('>-20</td>')->assertDontSeeHtml('>+50</td>');
        $trang->set('loai', 'xx')->assertSet('loai', 'tat_ca')->assertSee(['+50', '-20']);

        foreach (range(1, 18) as $i) {
            $this->diem($khach, 1000 + $i, 'dieu_chinh', '2026-12-10 03:00:00');
        }
        // 21 dong: dong cu nhat (+50) sang trang 2.
        $trang->set('loai', 'tat_ca')->assertDontSee('+50')->call('nextPage')->assertSee('+50')->assertDontSee('+1.018');

        // Doi lien ket: yeu cau sau doc theo khach moi.
        DB::table('khach_hang')->where('id', $khach)->update(['tai_khoan_id' => null]);
        $trang->call('$refresh')->assertSee('Chưa xác minh số điện thoại')->assertDontSee('+50');
    }

    public function test_doc_loi_thi_bao_loi_khong_hien_0_diem(): void
    {
        $nguoi = User::factory()->create();
        $this->khach('0912345678', $nguoi);
        Schema::drop('lich_su_diem');

        $this->actingAs($nguoi)->get(route('thanh-vien'))->assertOk()
            ->assertSee(['Chưa tải được điểm và hạng.', 'Chưa tải được lịch sử điểm.', 'Thử lại'])
            ->assertDontSee('Tổng điểm tích lũy');
    }

    private function khach(string $so, ?User $nguoi = null): int
    {
        $id = KhachHang::query()->create(['so_dien_thoai' => $so, 'ten' => 'Khách'])->id;
        DB::table('khach_hang')->where('id', $id)->update(['tai_khoan_id' => $nguoi?->id]);

        return $id;
    }

    /** @param array<string, mixed> $them */
    private function don(int $khach, int $tien, array $them = []): int
    {
        return DB::table('don_hang')->insertGetId($them + [
            'don_vi_id' => OrgUnit::query()->where('code', 'A01')->value('id'),
            'kenh' => 'tai_quay', 'trang_thai' => 'hoan_thanh', 'khach_hang_id' => $khach, 'tong_tien' => $tien, 'tien_hang' => $tien,
            'hoan_thanh_luc' => '2026-12-20 03:00:00', 'created_at' => '2026-12-20 03:00:00',
        ]);
    }

    private function diem(int $khach, int $so, string $lyDo = 'tich_diem', string $luc = '2026-12-01 03:00:00', ?int $don = null): void
    {
        DB::table('lich_su_diem')->insert(['khach_hang_id' => $khach, 'don_hang_id' => $don, 'so_diem' => $so, 'ly_do' => $lyDo, 'created_at' => $luc]);
    }
}
