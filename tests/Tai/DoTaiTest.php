<?php

namespace Tests\Tai;

use App\Filament\Resources\SanPham\Pages\EditSanPham;
use App\Models\Anh;
use App\Models\SanPham;
use App\Modules\BaoCao\Filament\Pages\TongQuan;
use App\Modules\BaoCao\Filament\Pages\XepHangCuaHang;
use App\Modules\BaoCao\Filament\Widgets\DoanhThuTheoChuoi;
use App\Modules\BaoCao\Filament\Widgets\HangBanChay;
use App\Modules\BaoCao\Filament\Widgets\HangSapHet;
use App\Modules\BaoCao\Filament\Widgets\SoLieuTongQuan;
use App\Modules\DonTrucTuyen\Support\NuocWeb;
use App\Modules\DonTrucTuyen\Support\TraCuuHoaDon;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\KhachHang\Support\LichSuMua;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Livewire\Livewire;
use RuntimeException;

/**
 * Do toc do tren du lieu lon (the VH-06). Khong thuoc bo kiem thu chung, chi doc, chi chay tren co so du lieu do.
 * Cach chay: docs/do-tai.md.
 */
class DoTaiTest extends TestCase
{
    private const LAN = 3;

    // Khong dung Tests\TestCase (chi cho phep *_kiem_thu): ban do nay chi doc va chi chay tren *_do_tai.
    public function createApplication()
    {
        $app = parent::createApplication();
        $ten = (string) $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if (! str_ends_with($ten, '_do_tai')) {
            throw new RuntimeException("Chi do tren co so du lieu *_do_tai (docs/do-tai.md), khong phai {$ten}.");
        }

        return $app;
    }

    public function test_do_toc_do(): void
    {
        $chu = User::query()->where('email', 'chu@example.com')->firstOrFail();
        $goc = OrgUnit::query()->whereNull('parent_id')->firstOrFail();
        $slug = (string) SanPham::query()->where('duong_dan', 'like', 'san-pham-thu-%')->orderBy('id')->value('duong_dan');
        $sanPham = (int) SanPham::query()->where('duong_dan', $slug)->value('id');

        $trangKhach = ['/', '/cua-hang', '/cua-hang?sap=ban-chay', "/san-pham/{$slug}"];
        foreach ($trangKhach as $duong) {
            $this->do("Trang {$duong}", fn () => $this->get($duong)->assertOk()->getContent());
        }

        // da-quoc-gia 7.2: khach chon Lao. Danh sach huyen Lao that dang cho chu, nen chi tro cau hinh sang tep gia trong luc do.
        $tep = tempnam(sys_get_temp_dir(), 'tinh-huyen-lao-gia').'.php';
        file_put_contents($tep, '<?php return '.var_export([9001 => ['Tỉnh giả để đo', [900001 => ['Huyện giả để đo', 17.97, 102.61]]]], true).';');
        $this->beforeApplicationDestroyed(fn () => @unlink($tep));
        config(['quoc-gia.LA.noi_giao.tep' => $tep]);
        $this->withCookie(NuocWeb::COOKIE, 'LA');
        foreach ($trangKhach as $duong) {
            $this->do("Trang {$duong} (Lao)", fn () => $this->get($duong)->assertOk()->assertSee('Nước mua hàng: Lào')->getContent());
        }
        $this->defaultCookies = [];

        $this->actingAs($chu->workAt($goc));
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Livewire::withoutLazyLoading();

        $this->do('Kho anh: danh sach lua chon', fn () => implode('', Anh::luaChon()));
        $this->do('Sua san pham (o chon anh)', fn () => Livewire::test(EditSanPham::class, ['record' => $sanPham])->assertOk()->html());
        $this->do('Bang tong quan: khung trang', fn () => Livewire::test(TongQuan::class)->assertOk()->html());
        foreach ([SoLieuTongQuan::class, DoanhThuTheoChuoi::class, HangBanChay::class, HangSapHet::class] as $khoi) {
            $this->do('Bang tong quan: '.class_basename($khoi), fn () => Livewire::test($khoi, ['pageFilters' => []])->assertOk()->html());
        }
        $this->do('Xep hang cua hang', fn () => Livewire::test(XepHangCuaHang::class)->assertOk()->html());

        // Chu chon nuoc Lao o bang tong quan (lua chon nam trong phien dang nhap).
        PhamViTien::nuoc($chu, OrgUnit::query()->where('ma_quoc_gia', 'LA')->valueOrFail('id'));
        $this->do('Bang tong quan (Lao): khung trang', fn () => Livewire::test(TongQuan::class)->assertOk()->html());
        foreach ([SoLieuTongQuan::class, DoanhThuTheoChuoi::class, HangBanChay::class, HangSapHet::class] as $khoi) {
            $this->do('Bang tong quan (Lao): '.class_basename($khoi), fn () => Livewire::test($khoi, ['pageFilters' => []])->assertOk()->html());
        }
        Livewire::test(SoLieuTongQuan::class, ['pageFilters' => []])->assertSee('₭');
        $this->do('Xep hang cua hang (Lao)', fn () => Livewire::test(XepHangCuaHang::class)->assertOk()->html());

        $seri = (string) DB::table('chi_tiet_don_hang')->whereNotNull('so_seri')->where('don_hang_id', '>', 50_000)->orderBy('id')->value('so_seri');
        $sdt = (string) DB::table('khach_hang')->orderBy('id')->skip(500)->value('so_dien_thoai');
        foreach (['so dien thoai' => $sdt, 'ma don' => 'DH050001', 'se-ri' => $seri, 'khong co' => 'KHONG-CO-SERI'] as $ten => $tu) {
            $this->do("Tra cuu hoa don theo {$ten}", fn () => (string) json_encode(TraCuuHoaDon::tim($chu, $tu)));
        }

        $this->inKeHoach(fn () => TraCuuHoaDon::tim($chu, $sdt));

        // KH-01: quan ly chuoi (rong nhat) va quan ly mot cua hang. Can RoleSeeder moi tren co so du lieu do.
        foreach (['ql.chuoia@example.com' => 'A', 'ql.a01@example.com' => 'A01'] as $email => $ma) {
            $quanLy = User::query()->where('email', $email)->firstOrFail()->workAt(OrgUnit::query()->where('code', $ma)->firstOrFail());
            $trang = fn (string $tu) => KhachHang::query()->trongPhamVi($quanLy)->timSo($tu)->orderByDesc('id')->paginate(25);
            $khach = KhachHang::query()->trongPhamVi($quanLy)->orderByDesc('id')->firstOrFail();
            fwrite(STDERR, "Khach trong pham vi {$ma}: ".$trang('')->total().PHP_EOL);
            $this->do("Khach hang {$ma}: trang dau", fn () => (string) json_encode($trang('')));
            $this->do("Khach hang {$ma}: tim so", fn () => (string) json_encode($trang(substr($khach->so_dien_thoai, -5))));
            $this->do("Khach hang {$ma}: lich su mua", fn () => (string) json_encode(LichSuMua::cua($quanLy, $khach)));
        }
    }

    /**
     * "lanh" = xoa bo nho dem truoc moi lan; "nong" = giu bo nho dem. Moi loai LAN lan, lay lan giua.
     *
     * @param  Closure(): mixed  $viec
     */
    private function do(string $ten, Closure $viec): void
    {
        $so = 0;
        DB::listen(function () use (&$so): void {
            $so++;
        });
        $lan = function () use ($viec, &$so): array {
            // once() va ket noi giu ket qua trong mot yeu cau; moi lan do la mot yeu cau moi.
            Once::flush();
            $so = 0;
            $dau = hrtime(true);
            $ra = (string) $viec();

            return [(hrtime(true) - $dau) / 1e9, $so, strlen($ra)];
        };

        // Mot lan chay mo dau khong tinh: nap lop va bien dich giao dien, nhu may chu that da chay san.
        $lan();
        $giua = function (bool $xoaDem) use ($lan): array {
            $ket = [];
            for ($i = 0; $i < self::LAN; $i++) {
                if ($xoaDem) {
                    Cache::flush();
                }
                $ket[] = $lan();
            }
            usort($ket, fn (array $a, array $b): int => $a[0] <=> $b[0]);

            return [...$ket[intdiv(self::LAN, 2)], $ket[self::LAN - 1][0]];
        };
        [$lanh, $truyVanLanh, $byte, $chamNhat] = $giua(true);
        [$nong, $truyVanNong] = $giua(false);

        fwrite(STDERR, sprintf("%-45s lanh %5.2fs (cham nhat %5.2fs) %3d tv | nong %5.2fs %3d tv | %5d KB\n", $ten, $lanh, $chamNhat, $truyVanLanh, $nong, $truyVanNong, intdiv($byte, 1024)));
        DB::getEventDispatcher()?->forget(QueryExecuted::class);
    }

    /** In EXPLAIN cua cau tra don hang. */
    private function inKeHoach(Closure $viec): void
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $viec();
        foreach (DB::getQueryLog() as $cau) {
            if (str_starts_with($cau['query'], 'select') && str_contains($cau['query'], 'from `don_hang`')) {
                foreach (DB::select('explain '.$cau['query'], $cau['bindings']) as $dong) {
                    fwrite(STDERR, 'EXPLAIN '.json_encode($dong)."\n");
                }
            }
        }
    }
}
