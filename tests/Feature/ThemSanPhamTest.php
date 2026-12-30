<?php

namespace Tests\Feature;

use App\Filament\Resources\SanPham\Pages\CreateSanPham;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Models\Anh;
use App\Models\BienThe;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Support\MoTaSanPham;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Trang them san pham hai cot (thay doi OpenSpec them-san-pham-kieu-wordpress). Quyen va rang buoc bien the o ProductAdminTest.
 */
class ThemSanPhamTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Repeater::fake();
        $this->actingAs(User::query()->where('email', 'chu@example.com')->sole()->workAt(OrgUnit::query()->where('code', 'DN')->sole()));
    }

    public function test_nut_dang_va_luu_nhap_dat_dung_trang_thai(): void
    {
        $this->trangThem('ao-a', 'A')->callAction($this->nut('dang'))->assertHasNoFormErrors()->assertNotified('Đã đăng sản phẩm.');
        $a = SanPham::query()->where('duong_dan', 'ao-a')->sole();
        $this->assertSame('da_dang', $a->trang_thai);
        $this->assertNotNull($a->dang_luc);
        $this->get('/san-pham/ao-a')->assertOk();

        $this->trangThem('ao-b', 'B')->callAction($this->nut('luuNhap'))->assertNotified('Đã lưu bản nháp.');
        $this->assertSame('ban_nhap', SanPham::query()->where('duong_dan', 'ao-b')->value('trang_thai'));
        $this->get('/san-pham/ao-b')->assertNotFound();

        $this->trangThem('ao-c', 'C')->fillForm(['trang_thai' => 'cho_duyet'])->callAction($this->nut('luuNhap'))->assertNotified('Đã lưu, chờ duyệt.');
        $this->assertSame('cho_duyet', SanPham::query()->where('duong_dan', 'ao-c')->value('trang_thai'));

        $this->trangThem('ao-d', 'D')->fillForm(['dang_luc' => now()->addDays(2)->format('Y-m-d H:i:s')])->callAction($this->nut('dang'))->assertNotified('Đã hẹn giờ đăng sản phẩm.');
        $this->get('/san-pham/ao-d')->assertNotFound();

        // San pham da dang: go xuong ban nhap bang nut Cap nhat.
        Livewire::test(EditSanPham::class, ['record' => $a->id])
            ->assertActionVisible('xemTrenWeb')
            ->fillForm(['trang_thai' => 'ban_nhap'])
            ->callAction($this->nut('capNhat'))
            ->assertHasNoFormErrors();
        $this->assertSame('ban_nhap', $a->refresh()->trang_thai);
    }

    public function test_dang_bi_loi_thi_khong_luu_va_giu_trang_thai_cu(): void
    {
        Livewire::test(CreateSanPham::class)
            ->fillForm(['ten' => 'Thiếu giá'])
            ->callAction($this->nut('dang'))
            ->assertHasFormErrors(['bienThe.0.ma_hang', 'bienThe.0.gia_VN'])
            ->assertFormSet(['trang_thai' => 'ban_nhap']);
        $this->assertSame(0, SanPham::query()->count());
    }

    public function test_tao_bien_the_tu_gia_tri_thuoc_tinh(): void
    {
        $this->sanPham('SP')->bienThe()->update(['ma_hang' => 'AT-DO-M']);

        $trang = Livewire::test(CreateSanPham::class)
            ->fillForm([
                'ten' => 'Áo thun', 'duong_dan' => 'ao-thun', 'tien_to_ma' => 'AT', 'gia_chung' => 150000,
                'ten_thuoc_tinh_1' => 'Màu', 'gia_tri_1' => ['Đỏ', 'Đen', ' đỏ '],
                'ten_thuoc_tinh_2' => 'Cỡ', 'gia_tri_2' => ['M', 'L'],
            ])
            ->callAction($this->nut('taoBienThe'))
            ->assertNotified('Đã thêm 4 biến thể. Xem ở thẻ "Giá và biến thể".');
        // Bam lan hai khong sinh trung.
        $trang->callAction($this->nut('taoBienThe'))->assertNotified('Mọi tổ hợp đều đã có biến thể.')
            ->call('create')->assertHasNoFormErrors();

        $sanPham = SanPham::query()->where('duong_dan', 'ao-thun')->sole();
        // AT-DO-M da co san pham khac dung nen them so dem.
        $this->assertSame(
            [['AT-DO-M-2', 'Đỏ', 'M', 150000], ['AT-DO-L', 'Đỏ', 'L', 150000], ['AT-DEN-M', 'Đen', 'M', 150000], ['AT-DEN-L', 'Đen', 'L', 150000]],
            $sanPham->bienThe()->orderBy('id')->get()->map(fn (BienThe $b): array => [$b->ma_hang, $b->thuoc_tinh_1, $b->thuoc_tinh_2, $b->giaTai()])->all(),
        );

        // Trang sua: them mot gia tri thi chi sinh phan con thieu, bien the cu giu nguyen.
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->assertFormSet(['gia_tri_1' => ['Đỏ', 'Đen'], 'gia_tri_2' => ['M', 'L']])
            ->fillForm(['gia_tri_2' => ['M', 'L', 'XL'], 'gia_chung' => 170000])
            ->callAction($this->nut('taoBienThe'))
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(6, $sanPham->bienThe()->count());
        $this->assertSame(4, $sanPham->bienThe()->whereHas('giaTheoNuoc', fn ($q) => $q->where('gia_ban', 150000))->count());
    }

    public function test_tao_bien_the_bao_loi_khi_thieu_hoac_qua_nhieu(): void
    {
        $bam = fn (array $du): Testable => Livewire::test(CreateSanPham::class)->fillForm($du)->callAction($this->nut('taoBienThe'));

        $bam([])->assertNotified('Nhập tên và ít nhất một giá trị cho thuộc tính 1.');
        $bam(['ten_thuoc_tinh_1' => 'Màu', 'gia_tri_1' => ['Đỏ'], 'gia_tri_2' => ['M']])->assertNotified('Thuộc tính 2 cần cả tên và giá trị, hoặc để trống cả hai.');
        $bam(['ten_thuoc_tinh_1' => 'Màu', 'gia_tri_1' => array_map(strval(...), range(1, 51))])->assertNotified('Mỗi lần tạo tối đa 50 biến thể. Hãy bớt giá trị.');
    }

    public function test_mo_ta_co_dinh_dang_duoc_loc_va_mo_ta_cu_van_hien_dung(): void
    {
        $sanPham = $this->sanPham('SP');
        $sanPham->update(['trang_thai' => 'da_dang', 'mo_ta' => '<h2>Chất liệu</h2><p onclick="x()">Vải <strong>cotton</strong></p><script>alert(1)</script>']);
        $trang = $this->get('/san-pham/sp')->assertOk()
            ->assertSee('<h2>Chất liệu</h2>', false)
            ->assertSee('<strong>cotton</strong>', false)
            ->assertDontSee('alert(1)', false)
            ->assertDontSee('onclick="x()"', false);
        $this->assertStringContainsString('"description":"Chất liệu Vải cotton', $trang->getContent());

        $sanPham->update(['mo_ta' => "Dòng 1\nDòng 2 < 3\n\nĐoạn sau"]);
        $this->assertSame('<p>Dòng 1<br>Dòng 2 &lt; 3</p><p>Đoạn sau</p>', MoTaSanPham::html($sanPham->mo_ta));
        // Mo trang sua roi luu thi mo ta cu thanh HTML, khong mat chu nao.
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->call('save')->assertHasNoFormErrors();
        $this->assertStringStartsWith('<p>Dòng 1<br>Dòng 2 &lt; 3</p><p>Đoạn sau</p>', (string) $sanPham->refresh()->mo_ta);

        $this->assertSame('', MoTaSanPham::hien('<p></p>'));
        $this->assertSame('', MoTaSanPham::hien(null));
    }

    public function test_mo_ta_nhu_bai_viet_luu_mo_lai_va_hien_dinh_dang_an_toan(): void
    {
        $anh = $this->anh('Ảnh chất liệu');
        $noiDung = '<h2>Chất liệu</h2><p style="text-align: center"><strong>Vải mềm</strong> '
            .'<span class="color" data-color="red" style="--color: red">Đỏ</span> <mark>Thoáng mát</mark></p>'
            .'<img src="'.$anh->getFirstMediaUrl('tep').'" width="320" height="320" alt="Cận cảnh chất liệu">'
            .'<p>Hướng dẫn bảo quản</p>';

        $this->trangThem('ao-chi-tiet', 'ACT')->fillForm(['mo_ta' => $noiDung])
            ->callAction($this->nut('dang'))->assertHasNoFormErrors();
        $sanPham = SanPham::query()->sole();
        $this->assertFalse($anh->delete());

        $page = Livewire::test(EditSanPham::class, ['record' => $sanPham->id]);
        $moTa = RichContentRenderer::make($page->get('data.mo_ta'))->toHtml();
        $this->assertStringContainsString('text-align: center', $moTa);
        $this->assertStringContainsString('data-color="red"', $moTa);
        $this->assertStringContainsString('--color:', $moTa);
        $this->assertStringContainsString('width="320"', $moTa);
        $this->assertStringContainsString('Cận cảnh chất liệu', $moTa);
        $page->call('save')->assertHasNoFormErrors();

        $this->get('/san-pham/ao-chi-tiet')->assertOk()
            ->assertSeeInOrder(['id="mo-ta"', '<h2>Chất liệu</h2>', '<strong>Vải mềm</strong>', 'Cận cảnh chất liệu', 'Hướng dẫn bảo quản'], false)
            ->assertSee('text-align: center', false)
            ->assertSee('data-color="red"', false)
            ->assertSee('--color:', false)
            ->assertSee('width="320"', false)
            ->assertSee('<mark>Thoáng mát</mark>', false);

        // Du lieu tu nguon khac van phai qua cung bo loc dinh dang cua bai viet.
        $sanPham->update(['mo_ta' => '<p style="text-align: center;position:fixed;z-index:9999;background-image:url(https://x.test)">An toàn</p>'
            .'<img src="'.$anh->getFirstMediaUrl('tep').'" onerror="alert(7)"><script>alert(8)</script>']);
        $html = MoTaSanPham::hien($sanPham->mo_ta);
        $this->assertStringContainsString('text-align: center', $html);
        foreach (['position:', 'z-index:', 'url(', 'onerror', '<script', 'alert('] as $cam) {
            $this->assertStringNotContainsString($cam, $html);
        }
        $this->get('/san-pham/ao-chi-tiet')->assertOk()->assertSee('An toàn')->assertDontSee('alert(7)', false);
    }

    public function test_mo_ta_qua_dai_thi_bao_loi(): void
    {
        $this->trangThem('ao', 'A')
            ->fillForm(['mo_ta' => '<p>'.str_repeat('a', 10001).'</p>'])
            ->call('create')
            ->assertHasFormErrors(['mo_ta']);
        // Chu it nhung ma dinh dang vuot suc chua cua cot.
        $this->trangThem('ao', 'A')
            ->fillForm(['mo_ta' => str_repeat('<p><strong>a</strong></p>', 3000)])
            ->call('create')
            ->assertHasErrors(['data.mo_ta']);
        $this->assertSame(0, SanPham::query()->count());
    }

    public function test_anh_chen_trong_mo_ta_khong_bi_xoa(): void
    {
        $anh = $this->anh('A');
        $sanPham = $this->sanPham('SP');
        $sanPham->update(['mo_ta' => '<p>x</p><img src="'.$anh->getFirstMediaUrl('tep').'">']);
        $this->assertFalse($anh->delete());

        $sanPham->update(['mo_ta' => '<p>x</p>']);
        $this->assertTrue($anh->delete());
    }

    public function test_them_nhom_hang_va_album_ngay_trong_bieu_mau(): void
    {
        NhomHang::query()->create(['ten' => 'Áo', 'duong_dan' => 'ao']);
        [$a, $b] = [$this->anh('A'), $this->anh('B')];

        $this->trangThem('ao-moi', 'A')
            ->callAction(TestAction::make('createOption')->schemaComponent('nhom_hang_id'), ['ten' => 'Áo'])
            ->assertHasNoActionErrors()
            ->callAction($this->nut('chonAlbum'), ['anh' => [$b->id]])
            ->callAction($this->nut('chonAlbum'), ['anh' => [$a->id, $b->id]])
            ->callAction($this->nut('taiAlbum'), ['tep' => [UploadedFile::fake()->image('c.jpg', 300, 300), UploadedFile::fake()->image('d.jpg', 300, 300)]])
            ->assertHasNoActionErrors()
            ->call('create')
            ->assertHasNoFormErrors();

        $sanPham = SanPham::query()->sole();
        $this->assertSame('ao-2', $sanPham->nhomHang?->duong_dan);
        $this->assertSame([$b->id, $a->id], $sanPham->boAnh->pluck('id')->take(2)->all());
        $this->assertCount(4, $sanPham->boAnh);
    }

    public function test_seo_rieng_hien_tren_trang_khach_va_bo_trong_thi_ve_mac_dinh(): void
    {
        $this->trangThem('ao', 'A')
            ->fillForm(['seo' => ['title' => 'Áo <đẹp>', 'description' => 'Mô tả riêng']])
            ->callAction($this->nut('dang'))
            ->assertHasNoFormErrors();
        $this->get('/san-pham/ao')
            ->assertSee('<title>Áo &lt;đẹp&gt; - ', false)
            ->assertSee('name="description" content="Mô tả riêng"', false)
            ->assertSee('<h1>Sản phẩm ao</h1>', false);

        $sanPham = SanPham::query()->sole();
        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->assertFormSet(['seo.title' => 'Áo <đẹp>']);
        $trang->fillForm(['seo' => ['title' => 'Đổi', 'description' => null]])->call('save')->assertHasNoFormErrors();
        $this->assertSame([['Đổi', null]], DB::table('seo')->get()->map(fn ($s): array => [$s->title, $s->description])->all());

        $trang->fillForm(['seo' => ['title' => ' ', 'description' => null]])->call('save');
        $this->assertSame(0, DB::table('seo')->count());
        $this->get('/san-pham/ao')->assertSee('<title>Sản phẩm ao - ', false);

        $trang->fillForm(['seo' => ['title' => 'X']])->call('save');
        $trang->callAction(DeleteAction::class);
        $this->assertSame([0, 0], [SanPham::query()->count(), DB::table('seo')->count()]);
    }

    public function test_duong_dan_tu_them_so_khi_trung_ten(): void
    {
        SanPham::query()->create(['ten' => 'Áo thun', 'duong_dan' => 'ao-thun']);

        Livewire::test(CreateSanPham::class)->fillForm(['ten' => 'Áo thun'])->assertFormSet(['duong_dan' => 'ao-thun-2']);
    }

    private function nut(string $ten): TestAction
    {
        // Nut nam trong chan hop, khoa cua hop lay theo tieu de.
        return TestAction::make($ten)->schemaComponent(match ($ten) {
            'taoBienThe' => 'tao-bien-the',
            'chonAlbum', 'taiAlbum' => 'album-anh-san-pham::data::section',
            default => 'dang::data::section',
        });
    }

    private function trangThem(string $duongDan, string $maHang): Testable
    {
        return Livewire::test(CreateSanPham::class)->fillForm([
            'ten' => 'Sản phẩm '.$duongDan,
            'duong_dan' => $duongDan,
            'bienThe' => [['ma_hang' => $maHang, 'gia_VN' => 1000, 'dang_hoat_dong' => true]],
        ]);
    }

    private function sanPham(string $maHang): SanPham
    {
        $sanPham = SanPham::query()->create(['ten' => $maHang, 'duong_dan' => strtolower($maHang)]);
        $this->datGia($sanPham->bienThe()->create(['ma_hang' => $maHang])->id, 1000);

        return $sanPham;
    }

    private function anh(string $moTa): Anh
    {
        return Anh::taoTuTep((string) UploadedFile::fake()->image('a.png', 600, 600)->store('tai-len', 'local'), $moTa);
    }
}
