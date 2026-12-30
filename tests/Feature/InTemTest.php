<?php

namespace Tests\Feature;

use App\Filament\Resources\SanPham\Pages\InTem;
use App\Filament\Resources\SanPham\Pages\ListSanPham;
use App\Filament\Resources\SanPham\SanPhamResource;
use App\Models\BienThe;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Tem 50x30 mm: ma vach cua bien the, chua co thi ma hang; khong in tem quet khong ra dung mot bien the.
 */
class InTemTest extends TestCase
{
    use RefreshDatabase;

    private SanPham $sanPham;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->sanPham = SanPham::query()->create(['ten' => 'Áo thun cổ tròn', 'duong_dan' => 'ao-thun', 'ten_thuoc_tinh_1' => 'Màu']);
    }

    public function test_one_label_per_active_variant_with_name_price_and_code(): void
    {
        $this->bienThe('AT-01', 'Đen');
        $this->bienThe('AT-02', 'Trắng', ['ma_vach' => '2000000000017']);
        $this->bienThe('AT-03', 'Đỏ', ['dang_hoat_dong' => false]);

        $html = $this->taiLieu($this->trang());

        $this->assertSame(2, substr_count($html, 'class="tem"'));
        foreach (['Áo thun cổ tròn', 'Đen', '150.000 ₫', '<desc>AT-01</desc>', '<desc>2000000000017</desc>'] as $can) {
            $this->assertStringContainsString($can, $html);
        }
        $this->assertStringNotContainsString('AT-02', $html);
        $this->assertStringNotContainsString('AT-03', $html);
        $this->assertStringContainsString('size: 50mm 30mm', $html);
    }

    public function test_quantity_is_chosen_and_clamped(): void
    {
        $a = $this->bienThe('AT-01', 'Đen');

        $trang = $this->trang()->set("soTem.{$a->id}", 3);
        $this->assertSame(3, substr_count($this->taiLieu($trang), 'class="tem"'));

        $trang->set("soTem.{$a->id}", -5);
        $this->assertSame(0, substr_count($this->taiLieu($trang), 'class="tem"'));

        $trang->set("soTem.{$a->id}", 100000);
        $this->assertSame(InTem::TOI_DA_MOI_BIEN_THE, substr_count($this->taiLieu($trang), 'class="tem"'));
    }

    public function test_too_many_labels_at_once_prints_nothing(): void
    {
        $ids = array_map(fn (int $i): int => $this->bienThe("AT-0{$i}", "Màu {$i}")->id, range(1, 6));
        $trang = $this->trang();
        foreach ($ids as $id) {
            $trang->set("soTem.{$id}", 100);
        }

        $trang->assertSee('Tối đa 500 tem mỗi lần in');
        $this->assertSame(0, substr_count($this->taiLieu($trang), 'class="tem"'));
    }

    public function test_codes_that_cannot_be_scanned_back_are_refused_with_a_reason(): void
    {
        $this->bienThe('ÁO-01', 'Đen');
        $this->bienThe(str_repeat('AB', 20), 'Trắng');
        $this->bienThe('AT-03', 'Đỏ');
        $this->bienThe('AT-04', 'Xanh', ['ma_vach' => 'AT-03']);

        $trang = $this->trang()
            ->assertSee('Mã có chữ có dấu hoặc ký tự lạ')
            ->assertSee('Mã quá dài so với tem 50×30 mm')
            ->assertSee('Mã hàng này trùng mã vạch của biến thể khác');

        // Chi con bien the AT-04 (ma vach AT-03) in duoc.
        $this->assertSame(1, substr_count($this->taiLieu($trang), 'class="tem"'));
    }

    public function test_only_users_who_can_view_products_may_print(): void
    {
        $this->bienThe('AT-01', 'Đen');

        $this->actingAs($this->nguoi('thungan.a01@example.com'))
            ->get(SanPhamResource::getUrl('in-tem', ['record' => $this->sanPham]))
            ->assertForbidden();

        $this->chu();
        Livewire::test(ListSanPham::class)->assertActionVisible(TestAction::make('inTem')->table($this->sanPham));

        // Chi can quyen xem, khong can quyen sua hay dang o don vi goc.
        $vaiTro = Role::findByName('Thu ngân', 'web');
        foreach (['ViewAny:SanPham', 'View:SanPham'] as $quyen) {
            $vaiTro->givePermissionTo(Permission::findOrCreate($quyen, 'web'));
        }
        $thuNgan = $this->nguoi('thungan.a01@example.com')->workAt(OrgUnit::query()->where('code', 'A01')->firstOrFail());
        $this->actingAs($thuNgan);

        Livewire::test(InTem::class, ['record' => $this->sanPham->id])->assertOk()->assertSee('AT-01');
    }

    private function trang(): Testable
    {
        $this->chu();

        return Livewire::test(InTem::class, ['record' => $this->sanPham->id]);
    }

    private function taiLieu(Testable $trang): string
    {
        /** @var InTem $component */
        $component = $trang->instance();

        return $component->taiLieu();
    }

    private function chu(): void
    {
        $chu = $this->nguoi('chu@example.com')->workAt(OrgUnit::query()->where('code', 'DN')->firstOrFail());
        $this->actingAs($chu);
    }

    private function nguoi(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    /** @param array<string, mixed> $them */
    private function bienThe(string $maHang, string $mau, array $them = []): BienThe
    {
        $bienThe = BienThe::query()->create([
            'san_pham_id' => $this->sanPham->id, 'ma_hang' => $maHang, 'thuoc_tinh_1' => $mau,
            'dang_hoat_dong' => true, ...$them,
        ]);
        $this->datGia($bienThe->id, 150000);

        return $bienThe;
    }
}
