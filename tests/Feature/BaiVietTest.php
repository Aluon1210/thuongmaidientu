<?php

namespace Tests\Feature;

use App\Models\Anh;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\Role;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use Database\Seeders\DemoOrgSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Phan may chu cua bai viet va trang tinh (the ND-01).
 */
class BaiVietTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('local');
        $this->seed([RoleSeeder::class, DemoOrgSeeder::class]);
    }

    public function test_chi_bai_da_dang_den_gio_va_khong_trong_thung_rac_moi_hien(): void
    {
        $chu = $this->lamO('chu@example.com', 'DN');
        $this->travelTo('2026-12-24 03:00:00');

        $nhap = $this->bai('nhap');
        $this->bai('cho', ['trang_thai' => 'cho_duyet']);
        $ngay = $this->bai('ngay', ['trang_thai' => 'da_dang', 'loai' => 'trang']);
        $hen = $this->bai('hen', ['trang_thai' => 'da_dang', 'dang_luc' => now()->addMinutes(5)]);
        $hien = fn (): array => BaiViet::query()->dangHien()->orderBy('id')->pluck('duong_dan')->all();

        $this->assertSame(['bai_viet', 'ban_nhap', null, $chu->id], [$nhap->loai, $nhap->trang_thai, $nhap->dang_luc, $nhap->nguoi_viet_id]);
        $this->assertSame(['ngay'], $hien());

        $this->travel(6)->minutes();
        $this->assertSame(['ngay', 'hen'], $hien());

        $ngay->delete();
        $this->assertSame(['hen'], $hien());
        $this->assertSame('ngay', BaiViet::onlyTrashed()->sole()->duong_dan);

        $ngay->restore();
        $this->assertSame(['ngay', 'hen'], $hien());
    }

    public function test_quyen_theo_vai_tro_va_don_vi_goc(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $bai = $this->bai('a');
        $duoc = fn (User $nguoi): array => array_map(
            fn (string $viec): bool => Gate::forUser($nguoi)->allows($viec, in_array($viec, ['viewAny', 'create'], true) ? BaiViet::class : $bai),
            ['viewAny', 'create', 'update', 'delete', 'restore'],
        );

        $this->assertSame([true, true, true, true, true], $duoc($this->lamO('chu@example.com', 'DN')));

        $quanLy = $this->lamO('ql.mienbac@example.com', 'A-MB');
        $this->assertSame([false, false, false, false, false], $duoc($quanLy));

        foreach (['ViewAny', 'Create', 'Update', 'Delete', 'Restore'] as $viec) {
            Role::query()->where('name', 'Quản lý')->sole()->givePermissionTo(Permission::findOrCreate($viec.':BaiViet', 'web'));
        }

        // Co quyen nhung khong lam o don vi goc: chi xem.
        $this->assertSame([true, false, false, false, false], $duoc($this->lamO('ql.mienbac@example.com', 'A-MB')));

        // Cung vai tro do o don vi goc thi duoc.
        $goc = OrgUnit::query()->where('code', 'DN')->firstOrFail();
        $quanLy->assignments()->create(['org_unit_id' => $goc->id, 'role_id' => Role::query()->where('name', 'Quản lý')->sole()->id]);
        $this->assertSame([true, true, true, true, true], $duoc($this->lamO('ql.mienbac@example.com', 'DN')));
    }

    public function test_noi_dung_hien_ra_khong_con_ma_chay_duoc(): void
    {
        $this->lamO('chu@example.com', 'DN');
        $bai = $this->bai('a', ['noi_dung' => '<h2>Đề mục</h2><script>alert(1)</script><p onclick="x()">Chữ <a href="javascript:alert(2)">bấm</a></p><iframe src="https://x.test"></iframe><img src="/storage/1/a.png" onerror="x()" alt="ảnh">']);

        $hien = $bai->noiDungHien()->toHtml();

        foreach (['<script', 'alert', 'onclick', 'onerror', 'javascript:', '<iframe'] as $xau) {
            $this->assertStringNotContainsString($xau, $hien);
        }

        $this->assertStringContainsString('<h2>Đề mục</h2>', $hien);
        $this->assertStringContainsString('src="/storage/1/a.png"', $hien);

        $this->expectException(ValidationException::class);
        $bai->update(['noi_dung' => str_repeat('a', BaiViet::NOI_DUNG_TOI_DA + 1)]);
    }

    public function test_anh_dang_chen_trong_bai_khong_xoa_duoc(): void
    {
        $this->lamO('chu@example.com', 'DN');
        [$goc, $nho, $thua] = [$this->anh(), $this->anh(), $this->anh()];

        $bai = $this->bai('a', ['noi_dung' => '<p><img src="'.$goc->getFirstMediaUrl('tep').'"><img src="'.$nho->getFirstMediaUrl('tep', 'thu_nho').'"></p>']);
        $bai->delete();

        // Ke ca khi bai nam trong thung rac.
        $this->assertFalse($goc->delete());
        $this->assertFalse($nho->delete());
        $this->assertTrue($thua->delete());

        $bai->restore();
        $bai->update(['noi_dung' => '<p>bỏ ảnh</p>']);
        $this->assertTrue($goc->fresh()?->delete());
    }

    /** @param array<string, mixed> $them */
    private function bai(string $duongDan, array $them = []): BaiViet
    {
        return BaiViet::query()->create(['tieu_de' => $duongDan, 'duong_dan' => $duongDan, ...$them]);
    }

    private function anh(): Anh
    {
        return Anh::taoTuTep((string) UploadedFile::fake()->image('a.png', 600, 600)->store('tai-len', 'local'));
    }

    private function lamO(string $email, string $ma): User
    {
        $nguoi = User::query()->where('email', $email)->firstOrFail()->workAt(OrgUnit::query()->where('code', $ma)->firstOrFail());
        $this->actingAs($nguoi);

        return $nguoi;
    }
}
