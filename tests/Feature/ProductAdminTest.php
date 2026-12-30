<?php

namespace Tests\Feature;

use App\Actions\NhapTonDauKy;
use App\Filament\Resources\AlbumAnh\Pages\ManageAlbumAnh;
use App\Filament\Resources\Anh\Pages\ManageAnh;
use App\Filament\Resources\NhomHang\Pages\ManageNhomHang;
use App\Filament\Resources\SanPham\Pages\CreateSanPham;
use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Filament\Resources\SanPham\Pages\ListSanPham;
use App\Models\AlbumAnh;
use App\Models\Anh;
use App\Models\BienThe;
use App\Models\NhomHang;
use App\Models\SanPham;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Man hinh san pham trong trang quan tri (thay doi OpenSpec man-hinh-san-pham).
 */
class ProductAdminTest extends TestCase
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
    }

    public function test_chu_tao_san_pham_co_bien_the_anh_va_bo_anh_theo_thu_tu(): void
    {
        $this->actAs('chu@example.com', 'DN');
        [$a, $b] = [$this->anh('A'), $this->anh('B')];

        Livewire::test(CreateSanPham::class)
            ->fillForm([
                ...$this->sanPham(),
                'ten_thuoc_tinh_1' => 'Màu',
                'anh_dai_dien_id' => $a->id,
                'bo_anh' => [['anh_id' => $b->id], ['anh_id' => $a->id]],
                'bienThe' => [
                    ['ma_hang' => 'AT-DO', 'gia_VN' => 150000, 'thuoc_tinh_1' => 'Đỏ', 'anh_id' => $b->id, 'dang_hoat_dong' => true],
                    ['ma_hang' => 'AT-DEN', 'gia_VN' => 160000, 'thuoc_tinh_1' => 'Đen', 'dang_hoat_dong' => true],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $sanPham = SanPham::query()->sole();
        $this->assertSame(['ban_nhap', null, $a->id], [$sanPham->trang_thai, $sanPham->dang_luc, $sanPham->anh_dai_dien_id]);
        $this->assertSame(['AT-DO', 'AT-DEN'], $sanPham->bienThe->pluck('ma_hang')->all());
        $this->assertSame([$b->id, $a->id], $sanPham->boAnh->pluck('id')->all());

        // Mo lai va luu khong doi gi thi thu tu bo anh giu nguyen.
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->call('save')->assertHasNoFormErrors();
        $this->assertSame([$b->id, $a->id], $sanPham->boAnh()->pluck('anh.id')->all());
    }

    public function test_thu_kho_va_quan_ly_tu_cap_chuoi_tao_duoc_va_ghi_dung_nguoi_tao(): void
    {
        foreach (['thukho.a01' => 'A01', 'ql.chuoia' => 'A', 'ql.hanoi' => 'T-HN'] as $ai => $ma) {
            $nguoi = $this->actAs($ai.'@example.com', $ma);

            Livewire::test(CreateSanPham::class)
                ->fillForm([...$this->sanPham(), 'ten' => $ai, 'duong_dan' => Str::slug($ai), 'bienThe' => [
                    ['ma_hang' => $ai, 'gia_VN' => 120000, 'dang_hoat_dong' => true],
                ]])
                ->call('create')
                ->assertHasNoFormErrors();

            $sanPham = SanPham::query()->where('ten', $ai)->sole();
            $bienThe = $sanPham->bienThe()->sole();
            $this->assertSame(120000, $bienThe->giaTai());

            foreach ([$sanPham, $bienThe] as $banGhi) {
                $this->assertDatabaseHas('activity_log', [
                    'subject_type' => $banGhi->getMorphClass(), 'subject_id' => $banGhi->id,
                    'event' => 'created', 'causer_id' => $nguoi->id,
                ]);
            }

            // Sua gia san pham vua tao cung bi tu choi o may chu.
            Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->assertForbidden();
            $this->assertFalse(Gate::allows('update', $sanPham));
            $this->assertFalse(Gate::allows('delete', $sanPham));
        }
    }

    public function test_quan_ly_cua_hang_goi_thang_bi_tu_choi_tao_san_pham(): void
    {
        $this->actAs('ql.a01@example.com', 'A01');

        Livewire::test(CreateSanPham::class)->assertForbidden();
        $this->assertFalse(Gate::allows('create', SanPham::class));
    }

    public function test_bieu_mau_bao_loi_bien_the_khong_hop_le(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $this->taoSanPham('DA-CO');

        $tao = fn (array $du) => Livewire::test(CreateSanPham::class)->fillForm([...$this->sanPham(), ...$du])->call('create');

        $tao(['bienThe' => []])->assertHasFormErrors(['bienThe']);
        $tao(['bienThe' => [['ma_hang' => 'DA-CO', 'gia_VN' => 1]]])->assertHasFormErrors(['bienThe.0.ma_hang' => 'unique']);
        $tao(['bienThe' => [['ma_hang' => 'X', 'gia_VN' => -1]]])->assertHasFormErrors(['bienThe.0.gia_VN']);
        // Khong co thuoc tinh thi chi mot bien the.
        $tao(['bienThe' => [['ma_hang' => 'X', 'gia_VN' => 1], ['ma_hang' => 'Y', 'gia_VN' => 1]]])->assertHasFormErrors(['bienThe']);
        $tao(['ten_thuoc_tinh_1' => 'Màu', 'bienThe' => [['ma_hang' => 'X', 'gia_VN' => 1]]])->assertHasFormErrors(['bienThe.0.thuoc_tinh_1' => 'required']);
        $tao(['ten_thuoc_tinh_1' => 'Màu', 'bienThe' => [
            ['ma_hang' => 'X', 'gia_VN' => 1, 'thuoc_tinh_1' => 'Đỏ'],
            ['ma_hang' => 'Y', 'gia_VN' => 1, 'thuoc_tinh_1' => 'đỏ '],
        ]])->assertHasFormErrors(['bienThe']);

        $this->assertSame(1, SanPham::query()->count());
    }

    public function test_dang_ngay_hoac_hen_gio_theo_gio_viet_nam(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $this->travelTo('2026-12-23 03:00:00');
        $sanPham = $this->taoSanPham('SP');

        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->fillForm(['trang_thai' => 'da_dang', 'dang_luc' => '2026-12-23 12:00:00'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('2026-12-23 05:00:00', $sanPham->refresh()->dang_luc?->format('Y-m-d H:i:s'));
        $tong = fn (): int => Livewire::test('pages::cua-hang')->instance()->trang['tong'];
        $this->assertSame(0, $tong());

        $this->travelTo('2026-12-23 05:00:01');
        $this->assertSame(1, $tong());

        $khac = $this->taoSanPham('SP2');
        $khac->update(['trang_thai' => 'da_dang']);
        $this->assertNotNull($khac->dang_luc);
    }

    public function test_khong_xoa_duoc_bien_the_va_du_lieu_dang_dung(): void
    {
        $chu = $this->actAs('chu@example.com', 'DN');
        $nhom = NhomHang::query()->create(['ten' => 'Áo', 'duong_dan' => 'ao']);
        $sanPham = $this->taoSanPham('SP', $nhom);
        $bienThe = $sanPham->bienThe->first();

        $this->assertFalse($bienThe->delete());

        Livewire::test(ManageNhomHang::class)->callAction(TestAction::make('delete')->table($nhom))
            ->assertNotified('Không xóa được: nhóm còn sản phẩm hoặc nhóm con.');
        $this->assertModelExists($nhom);

        app(NhapTonDauKy::class)->handle($this->unit('A01'), [$bienThe->id => ['so_luong' => 1, 'gia_von' => 0]], $chu);
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])->callAction(DeleteAction::class)
            ->assertNotified('Không xóa được: sản phẩm đã có tồn kho hoặc chứng từ. Hãy tắt "Còn kinh doanh".');
        $this->assertModelExists($sanPham);

        $moi = $this->taoSanPham('MOI');
        Livewire::test(EditSanPham::class, ['record' => $moi->id])->callAction(DeleteAction::class);
        $this->assertModelMissing($moi);
    }

    public function test_nhom_hang_chi_hai_cap(): void
    {
        $this->actAs('chu@example.com', 'DN');

        $trang = Livewire::test(ManageNhomHang::class)
            ->callAction('create', ['ten' => 'Áo', 'duong_dan' => 'ao'])
            ->assertHasNoActionErrors();
        $ao = NhomHang::query()->sole();

        $trang->callAction('create', ['ten' => 'Áo thun', 'duong_dan' => 'ao-thun', 'nhom_cha_id' => $ao->id])->assertHasNoActionErrors();
        $aoThun = NhomHang::query()->where('duong_dan', 'ao-thun')->sole();
        $this->assertSame('Áo › Áo thun', NhomHang::luaChon()[$aoThun->id]);
        $this->assertFalse($ao->delete());

        // Nhom cap 2 khong duoc lam nhom cha; duong dan khong duoc trung.
        Livewire::test(ManageNhomHang::class)->callAction('create', ['ten' => 'Cấp ba', 'duong_dan' => 'cap-ba', 'nhom_cha_id' => $aoThun->id])->assertHasActionErrors(['nhom_cha_id']);
        Livewire::test(ManageNhomHang::class)->callAction('create', ['ten' => 'Trùng', 'duong_dan' => 'ao'])->assertHasActionErrors(['duong_dan' => 'unique']);
        $this->assertSame(2, NhomHang::query()->count());
    }

    public function test_tai_anh_moi_ngay_trong_bieu_mau_san_pham(): void
    {
        $this->actAs('chu@example.com', 'DN');

        $trang = Livewire::test(CreateSanPham::class)
            ->callAction(TestAction::make('createOption')->schemaComponent('anh_dai_dien_id'), [
                'tep' => [UploadedFile::fake()->image('moi.jpg', 500, 500)],
                'van_ban_thay_the' => 'Ảnh mới',
            ])
            ->assertHasNoActionErrors();

        $anh = Anh::query()->sole();
        $this->assertSame('Ảnh mới', $anh->van_ban_thay_the);
        $trang->assertFormSet(['anh_dai_dien_id' => $anh->id]);
    }

    public function test_tai_anh_vao_kho_va_chan_tep_khong_phai_anh(): void
    {
        $this->actAs('chu@example.com', 'DN');
        Livewire::test(ManageAlbumAnh::class)->callAction('create', ['ten' => 'Áo 2026'])->assertHasNoActionErrors();
        $album = AlbumAnh::query()->sole();

        Livewire::test(ManageAnh::class)
            ->callAction('taiLen', ['tep' => [UploadedFile::fake()->image('Áo đỏ.png', 800, 800)], 'album_anh_id' => $album->id])
            ->assertHasNoActionErrors();

        $anh = Anh::query()->sole();
        $this->assertSame($album->id, $anh->album_anh_id);
        $tep = $anh->getFirstMedia('tep');
        $this->assertNotNull($tep);
        $this->assertSame('Áo đỏ', $anh->ten());
        Storage::disk('public')->assertExists($tep->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($tep->getPathRelativeToRoot('thu_nho'));
        // Doi sang jpg thi anh nen trong suot bi nen den.
        $this->assertStringEndsWith('.png', $tep->getPathRelativeToRoot('thu_nho'));

        foreach ([
            UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'),
            UploadedFile::fake()->create('a.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->image('a.png')->size(Anh::DUNG_LUONG_KB + 1),
            UploadedFile::fake()->image('a.png', Anh::CANH_TOI_DA + 1, 10),
            UploadedFile::fake()->createWithContent('a.html', UploadedFile::fake()->image('a.png')->getContent()),
        ] as $sai) {
            Livewire::test(ManageAnh::class)->callAction('taiLen', ['tep' => [$sai]])->assertHasActionErrors();
        }
        $this->assertSame(1, Anh::query()->count());

        // Xoa album thi anh van con.
        $album->delete();
        $this->assertNull($anh->refresh()->album_anh_id);

        // Duong dan tep rieng tu tren may chu khong the bi dua ra dia cong khai.
        $this->expectException(ValidationException::class);
        Anh::taoTuTep('../.env');
    }

    public function test_anh_dang_dung_khong_bi_xoa_ca_tep(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $anh = $this->anh('A');
        $duongDan = (string) $anh->getFirstMedia('tep')?->getPathRelativeToRoot();
        $sanPham = $this->taoSanPham('SP');

        foreach ([
            fn () => $sanPham->update(['anh_dai_dien_id' => $anh->id]),
            fn () => $sanPham->update(['anh_dai_dien_id' => null]) && $sanPham->boAnh()->attach($anh),
            fn () => $sanPham->boAnh()->detach() && $sanPham->bienThe()->update(['anh_id' => $anh->id]),
        ] as $dung) {
            $dung();
            Livewire::test(ManageAnh::class)->callAction(TestAction::make('delete')->table($anh))
                ->assertNotified('Không xóa được: ảnh đang dùng cho sản phẩm hoặc bài viết.');
            $this->assertModelExists($anh);
            Storage::disk('public')->assertExists($duongDan);
        }

        $sanPham->bienThe()->update(['anh_id' => null]);
        Livewire::test(ManageAnh::class)->callAction(TestAction::make('delete')->table($anh));
        $this->assertModelMissing($anh);
        Storage::disk('public')->assertMissing($duongDan);
    }

    public function test_moi_bang_tro_toi_anh_va_bien_the_deu_duoc_kiem_tra_truoc_khi_xoa(): void
    {
        $troToi = fn (string $dich): array => collect(Schema::getTableListing(Schema::getCurrentSchemaListing(), schemaQualified: false))
            ->flatMap(fn (string $bang): array => collect(Schema::getForeignKeys($bang))
                ->where('foreign_table', $dich)
                ->map(fn (array $khoa): string => $bang.'.'.$khoa['columns'][0])
                ->all())
            ->sort()->values()->all();

        $this->assertSame($troToi('anh'), collect(Anh::NOI_DUNG)->map(fn (string $cot, string $bang): string => "{$bang}.{$cot}")->sort()->values()->all());
        // Gia theo nuoc khong phai chung tu: xoa bien the thi gia di theo.
        $this->assertSame(array_values(array_diff($troToi('bien_the'), ['gia_ban_theo_nuoc.bien_the_id'])), collect(BienThe::BANG_CHUNG_TU)->map(fn (string $bang): string => "{$bang}.bien_the_id")->sort()->values()->all());
    }

    public function test_trang_cua_hang_hien_anh_dai_dien_kem_mo_ta(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $anh = $this->anh('Áo <đỏ>');
        $this->taoSanPham('SP')->update(['anh_dai_dien_id' => $anh->id, 'trang_thai' => 'da_dang']);

        $this->get('/cua-hang')->assertOk()
            ->assertSee('src="'.e($anh->getFirstMediaUrl('tep', 'thu_nho')).'"', false)
            ->assertSee('alt="Áo &lt;đỏ&gt;"', false);
    }

    public function test_nhap_ton_dau_ky_mot_lan_cho_moi_noi(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $sanPham = $this->taoSanPham('SP');
        $bienThe = $sanPham->bienThe->first();
        $a01 = $this->unit('A01');

        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->mountAction('nhapTonDauKy')
            ->setActionData(['don_vi_id' => $a01->id]);
        $dong = array_key_first($trang->instance()->mountedActions[0]['data']['dong']);
        $trang->setActionData(["dong.{$dong}.so_luong" => 5, "dong.{$dong}.gia_von" => 90000])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $a01->id, 'bien_the_id' => $bienThe->id, 'so_luong' => 5, 'gia_von_binh_quan' => 90000]);
        $this->assertDatabaseHas('bien_dong_kho', ['bien_the_id' => $bienThe->id, 'so_luong' => 5, 'ton_sau' => 5, 'loai_chung_tu' => 'phieu_kiem_ke', 'chung_tu_id' => DB::table('phieu_kiem_ke')->value('id')]);

        // Lan hai khong con dong nao de nhap, va nghiep vu cung tu choi.
        Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->mountAction('nhapTonDauKy')
            ->setActionData(['don_vi_id' => $a01->id])
            ->assertActionDataSet(['dong' => []]);

        foreach ([$a01, $this->unit('A')] as $donVi) {
            try {
                app(NhapTonDauKy::class)->handle($donVi, [$bienThe->id => ['so_luong' => 9, 'gia_von' => 1]], $this->staff('chu@example.com'));
                $this->fail('Phai tu choi.');
            } catch (ValidationException) {
                $this->assertSame(5, (int) DB::table('ton_kho')->sum('so_luong'));
                $this->assertSame(1, DB::table('phieu_kiem_ke')->count());
            }
        }
    }

    public function test_ton_dau_ky_phai_co_gia_von_hang_tang_thi_go_0(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $sanPham = $this->taoSanPham('SP');
        $a01 = $this->unit('A01');
        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham->id])
            ->mountAction('nhapTonDauKy')
            ->setActionData(['don_vi_id' => $a01->id]);
        $dong = array_key_first($trang->instance()->mountedActions[0]['data']['dong']);

        $trang->setActionData(["dong.{$dong}.so_luong" => 5])
            ->callMountedAction()
            ->assertHasActionErrors(["dong.{$dong}.gia_von" => 'required']);
        $this->assertSame(0, DB::table('ton_kho')->count());

        $trang->setActionData(["dong.{$dong}.gia_von" => 0])
            ->callMountedAction()
            ->assertHasNoActionErrors();
        $this->assertDatabaseHas('ton_kho', ['don_vi_id' => $a01->id, 'so_luong' => 5, 'gia_von_binh_quan' => 0]);
    }

    public function test_chi_don_vi_goc_co_quyen_moi_tao_sua(): void
    {
        $sanPham = $this->taoSanPham('SP');
        $quyen = ['ViewAny:SanPham', 'View:SanPham', 'Create:SanPham', 'Update:SanPham', 'Delete:SanPham', 'NhapTonDauKy:SanPham'];
        foreach ($quyen as $ten) {
            Permission::findOrCreate($ten);
        }

        // Chua co quyen thi khong thay gi.
        Role::query()->where('name', 'Quản lý')->sole()->revokePermissionTo(['ViewAny:SanPham', 'View:SanPham']);
        $this->actAs('ql.a01@example.com', 'A01');
        $this->get('/admin/san-pham')->assertForbidden();

        Role::query()->where('name', 'Quản lý')->sole()->givePermissionTo($quyen);
        $quanLy = $this->actAs('ql.a01@example.com', 'A01');

        // O cua hang: chi xem.
        $this->get('/admin/san-pham')->assertOk();
        $this->get('/admin/san-pham/create')->assertForbidden();
        $this->get("/admin/san-pham/{$sanPham->id}/edit")->assertForbidden();
        $this->assertFalse($quanLy->can('nhapTonDauKy', SanPham::class));
        $this->assertFalse($quanLy->can('delete', $sanPham));

        // Cung vai tro do o don vi goc thi duoc.
        $quanLy->assignments()->create(['org_unit_id' => $this->unit('DN')->id, 'role_id' => Role::query()->where('name', 'Quản lý')->sole()->id]);
        $quanLy = $this->actAs('ql.a01@example.com', 'DN');
        $this->assertTrue($quanLy->can('create', SanPham::class));
        $this->assertTrue($quanLy->can('nhapTonDauKy', SanPham::class));
    }

    public function test_chu_cap_duoc_quyen_nhap_ton_o_trang_vai_tro(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $vaiTro = Role::query()->where('name', 'Quản lý')->sole();
        $quyenCu = $vaiTro->permissions->pluck('name')->all();

        Livewire::test(EditRole::class, ['record' => $vaiTro->getKey()])
            ->assertSee('Nhập Tồn Đầu Kỳ')
            // O danh dau gom moi quyen rieng: giu quyen vai tro da co, them quyen nhap ton.
            ->fillForm(['custom_permissions_tab' => array_values(array_intersect(array_keys(config('filament-shield.custom_permissions')), [...$quyenCu, 'NhapTonDauKy:SanPham']))])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEqualsCanonicalizing([...$quyenCu, 'NhapTonDauKy:SanPham'], $vaiTro->refresh()->permissions->pluck('name')->all());
    }

    public function test_them_bien_the_roi_luu_hai_lan_khong_tao_trung(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $sanPham = $this->taoSanPham('SP');
        $sanPham->update(['ten_thuoc_tinh_1' => 'Màu']);
        $sanPham->bienThe()->update(['thuoc_tinh_1' => 'Đỏ']);

        $trang = Livewire::test(EditSanPham::class, ['record' => $sanPham->id]);
        $dong = $trang->instance()->data['bienThe'];
        $trang->set('data.bienThe', [...$dong, 'moi' => ['ma_hang' => 'SP-DEN', 'ma_vach' => null, 'gia_VN' => 5, 'thuoc_tinh_1' => 'Đen', 'anh_id' => null, 'dang_hoat_dong' => true]])
            ->call('save')->assertHasNoFormErrors()
            ->call('save')->assertHasNoFormErrors();

        $this->assertSame(['SP', 'SP-DEN'], $sanPham->bienThe()->orderBy('id')->pluck('ma_hang')->all());

        // Gui thieu dong da luu (sua yeu cau tay) cung khong xoa duoc bien the.
        $trang->set('data.bienThe', array_slice($trang->instance()->data['bienThe'], 1, null, true))->call('save');
        $this->assertSame(2, $sanPham->bienThe()->count());
    }

    public function test_danh_sach_tim_theo_ma_hang_va_loc_theo_nhom_cha(): void
    {
        $this->actAs('chu@example.com', 'DN');
        $cha = NhomHang::query()->create(['ten' => 'Áo', 'duong_dan' => 'ao']);
        $con = NhomHang::query()->create(['ten' => 'Áo thun', 'duong_dan' => 'ao-thun', 'nhom_cha_id' => $cha->id]);
        [$a, $b] = [$this->taoSanPham('MA-A', $con), $this->taoSanPham('MA-B')];

        Livewire::test(ListSanPham::class)
            ->filterTable('nhom_hang_id', $cha->id)
            ->assertCanSeeTableRecords([$a])
            ->assertCanNotSeeTableRecords([$b]);

        Livewire::test(ListSanPham::class)
            ->assertCanSeeTableRecords([$a, $b])
            ->searchTable('MA-A')
            ->assertCanSeeTableRecords([$a])
            ->assertCanNotSeeTableRecords([$b]);
    }

    /**
     * @return array<string, mixed>
     */
    private function sanPham(): array
    {
        return ['ten' => 'Áo thun', 'duong_dan' => 'ao-thun'];
    }

    private function taoSanPham(string $maHang, ?NhomHang $nhom = null): SanPham
    {
        $sanPham = SanPham::query()->create(['ten' => $maHang, 'duong_dan' => strtolower($maHang), 'nhom_hang_id' => $nhom?->id, 'dang_hoat_dong' => true]);
        $bienThe = BienThe::query()->create(['san_pham_id' => $sanPham->id, 'ma_hang' => $maHang, 'dang_hoat_dong' => true]);
        $this->datGia($bienThe->id, 100000);

        return $sanPham;
    }

    private function anh(string $moTa): Anh
    {
        $tep = UploadedFile::fake()->image('a.png', 600, 600)->store('tai-len', 'local');

        return Anh::taoTuTep((string) $tep, $moTa);
    }

    private function actAs(string $email, string $unitCode): User
    {
        $user = $this->staff($email)->workAt($this->unit($unitCode));
        $this->actingAs($user);

        return $user;
    }

    private function staff(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }

    private function unit(string $code): OrgUnit
    {
        return OrgUnit::query()->where('code', $code)->firstOrFail();
    }
}
