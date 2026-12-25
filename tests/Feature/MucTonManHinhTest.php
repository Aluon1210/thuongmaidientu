<?php

namespace Tests\Feature;

use App\Filament\Pages\MucTonToiThieu;
use App\Models\BienThe;
use App\Models\TonKho;
use App\Modules\BaoCao\Filament\Widgets\HangSapHet;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\DemoSanPhamSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Concerns\TaoDonTrucTuyen;
use Tests\TestCase;

/**
 * Trang muc ton toi thieu: luu nhieu dong mot lan, nhap sai, pham vi, quyen, va o "Het va sap het".
 */
class MucTonManHinhTest extends TestCase
{
    use RefreshDatabase, TaoDonTrucTuyen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class, DemoSanPhamSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        DB::table('ton_kho')->delete();
    }

    public function test_sua_nhieu_dong_luu_mot_lan_va_o_sap_het_theo_muc_moi(): void
    {
        [$sapHet, $conDu, $giuNguyen] = $this->tonKho('A01', [3, 10, 8]);
        $this->vao('ql.a01@example.com', 'A01');
        Livewire::test(HangSapHet::class)->assertCountTableRecords(0);

        $trang = Livewire::test(MucTonToiThieu::class)->assertSet('donVi', $this->donVi('A01'))
            ->assertCanSeeTableRecords([$sapHet, $conDu, $giuNguyen]);
        $this->go($trang, $sapHet, '5');
        $this->go($trang, $conDu, '4');
        // Go roi tra ve muc cu thi khong con trong nhap.
        $this->go($trang, $giuNguyen, '2');
        $this->go($trang, $giuNguyen, '0');

        // Chua bam Luu thi chua ghi.
        $this->assertSame([0, 0, 0], $this->muc($sapHet, $conDu, $giuNguyen));
        $trang->assertSet('muc', [$sapHet->bien_the_id => '5', $conDu->bien_the_id => '4'])
            ->assertTableColumnStateSet('tinh_trang', 'Chưa lưu', $sapHet)
            ->assertSee('Lưu 2 dòng đã sửa');

        $this->luu($trang)->assertNotified('Đã lưu mức tồn tối thiểu của 2 mặt hàng.')
            ->assertSet('muc', [])
            ->assertTableColumnStateSet('tinh_trang', 'Sắp hết', $sapHet)
            ->assertTableColumnStateSet('ton_toi_thieu', '4', $conDu);
        $this->assertSame([5, 4, 0], $this->muc($sapHet, $conDu, $giuNguyen));

        Livewire::test(HangSapHet::class)
            ->assertCanSeeTableRecords([$sapHet])
            ->assertCanNotSeeTableRecords([$conDu, $giuNguyen]);
    }

    public function test_mot_dong_sai_thi_khong_ghi_dong_nao_va_neu_ten(): void
    {
        [$mot, $hai] = $this->tonKho('A01', [3, 10]);
        $this->vao('ql.a01@example.com', 'A01');

        foreach (['-1', '', '1.5', '1000001'] as $sai) {
            $trang = Livewire::test(MucTonToiThieu::class);
            $this->go($trang, $mot, '5');
            $this->go($trang, $hai, $sai);
            $trang->assertTableColumnStateSet('tinh_trang', 'Mức không hợp lệ', $hai);
            $this->luu($trang)->assertNotified(Notification::make()->danger()
                ->title('Mức tồn tối thiểu là số nguyên từ 0 đến 1.000.000.')
                ->body('Chưa lưu dòng nào. Sửa lại: '.$hai->bienThe->sanPham->ten.' ('.$hai->bienThe->ma_hang.').'));

            $this->assertCount(2, $trang->get('muc'));
            $this->assertSame([0, 0], $this->muc($mot, $hai));
        }
    }

    /** Gia tri so o trinh duyet se bi dong bo lai thanh chuoi va ghi de o nguoi dung dang go do. */
    public function test_o_nhap_nhan_chuoi(): void
    {
        [$mot] = $this->tonKho('A01', [3]);
        $this->vao('ql.a01@example.com', 'A01');

        $cot = Livewire::test(MucTonToiThieu::class)->instance()->getTable()->getColumn('ton_toi_thieu');

        $this->assertSame('0', $cot->record($mot)->getState());
    }

    public function test_chua_sua_gi_thi_bao(): void
    {
        $this->tonKho('A01', [3]);
        $this->vao('ql.a01@example.com', 'A01');

        $this->luu(Livewire::test(MucTonToiThieu::class))->assertNotified('Chưa sửa dòng nào.');
    }

    public function test_ngoai_pham_vi_va_khong_co_quyen(): void
    {
        [$cuaB] = $this->tonKho('B01', [3]);
        $this->vao('ql.a01@example.com', 'A01');

        Livewire::test(MucTonToiThieu::class)->set('donVi', $this->donVi('B01'))->assertCountTableRecords(0);
        // Trinh duyet bi sua: gui thang nhap cho cua hang ngoai pham vi.
        $trang = Livewire::test(MucTonToiThieu::class)->set('donVi', $this->donVi('B01'))->set('muc', [$cuaB->bien_the_id => '9']);
        $trang->call('mountAction', 'luu', [], ['table' => true]);
        $this->assertSame([0], $this->muc($cuaB));

        $this->vao('thukho.a01@example.com', 'A01');
        $this->assertFalse(MucTonToiThieu::canAccess());
        $this->get(MucTonToiThieu::getUrl())->assertForbidden();
    }

    public function test_doi_cua_hang_thi_bo_nhap_va_khong_sinh_quyen_trang(): void
    {
        [$mot] = $this->tonKho('A01', [3]);
        $this->vao('chu@example.com', 'DN');
        $this->get(MucTonToiThieu::getUrl())->assertOk()->assertSee('Chọn cửa hàng để xem hàng');

        $trang = Livewire::test(MucTonToiThieu::class)->set('donVi', $this->donVi('A01'));
        $this->go($trang, $mot, '7');
        $trang->set('donVi', $this->donVi('B01'))->assertSet('muc', []);

        $this->assertArrayNotHasKey(MucTonToiThieu::class, FilamentShield::getPages() ?? []);
    }

    /**
     * @param  list<int>  $soLuong
     * @return list<TonKho>
     */
    private function tonKho(string $ma, array $soLuong): array
    {
        $bienThe = BienThe::query()->orderBy('ma_hang')->limit(count($soLuong))->pluck('id');

        return array_map(function (int $so, int $id) use ($ma): TonKho {
            DB::table('ton_kho')->insert(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $id, 'so_luong' => $so, 'gia_von_binh_quan' => 0]);

            return TonKho::query()->where(['don_vi_id' => $this->donVi($ma), 'bien_the_id' => $id])->firstOrFail();
        }, $soLuong, $bienThe->all());
    }

    /** @return list<int> */
    private function muc(TonKho ...$dong): array
    {
        return array_values(array_map(fn (TonKho $d): int => (int) DB::table('ton_kho')->where('id', $d->id)->value('ton_toi_thieu'), $dong));
    }

    private function go(Testable $trang, TonKho $dong, string $giaTri): void
    {
        $trang->call('updateTableColumnState', 'ton_toi_thieu', (string) $dong->id, $giaTri);
    }

    private function luu(Testable $trang): Testable
    {
        return $trang->callAction(TestAction::make('luu')->table());
    }

    private function vao(string $email, string $ma): User
    {
        $nguoi = $this->lamViec($email, $ma);
        $this->flushSession();
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
