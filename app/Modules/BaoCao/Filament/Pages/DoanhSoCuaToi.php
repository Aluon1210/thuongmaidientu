<?php

namespace App\Modules\BaoCao\Filament\Pages;

use App\Filament\Concerns\CoChonNuoc;
use App\Modules\BaoCao\Support\BaoCaoBanHang;
use App\Modules\Nen\Enums\OrgUnitType;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\Nen\Support\PhamViTien;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Doanh so cua nguoi dang dang nhap: chi loc theo nguoi dang nhap, khong nhan ma nguoi tu duong dan.
 * Cach tinh dung chung voi BC-04 (the BC-01), da tru don tra. Bang theo nhan vien cho quan ly nam o
 * trang rieng DoanhSoNhanVien.
 */
class DoanhSoCuaToi extends Page
{
    use CoChonNuoc;

    protected static ?string $slug = 'doanh-so-cua-toi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Báo cáo';

    protected static ?string $navigationLabel = 'Doanh số của tôi';

    protected static ?string $title = 'Doanh số của tôi';

    protected string $view = 'filament.pages.doanh-so-cua-toi';

    #[Url]
    public string $ky = 'thang-nay';

    #[Url]
    public string $tu = '';

    #[Url]
    public string $den = '';

    public static function canAccess(): bool
    {
        /** @var User|null $user */
        $user = Auth::user();

        return $user !== null && $user->is_active && $user->assignments()->exists();
    }

    protected function getHeaderActions(): array
    {
        return [$this->chonNuoc()];
    }

    public function tienTe(): string
    {
        /** @var User $user */
        $user = Auth::user();

        return PhamViTien::tienTe($user);
    }

    /** @return array<string, mixed> */
    public function loc(): array
    {
        return ['ky' => $this->ky, 'tu' => $this->tu, 'den' => $this->den];
    }

    /** @return array{so_don: int, tien: int} */
    public function cuaToi(): array
    {
        /** @var User $user */
        $user = Auth::user();

        $hang = BaoCaoBanHang::theoNguoiBan(
            PhamViTien::loc(BaoCaoBanHang::donHoanThanh($this->loc()), $user, 'don_hang.don_vi_id'),
            User::query()->whereKey($user->id),
        )->firstOrFail();

        return ['so_don' => (int) $hang['so_don'], 'tien' => (int) $hang['tien']];
    }

    /** Hoa hồng tạm tính tháng này (không theo bộ lọc kỳ), chỉ của người đăng nhập. */
    public function hoaHongThangNay(): int
    {
        /** @var User $user */
        $user = Auth::user();

        return BaoCaoBanHang::hoaHongCaNhanThang($user, CarbonImmutable::now('Asia/Ho_Chi_Minh'));
    }

    /**
     * % đạt chỉ tiêu cá nhân tháng này (cộng dồn mọi cửa hàng); chi_tieu null = chưa được chia.
     *
     * @return array{doanh_so: int, chi_tieu: ?int, phan_tram: ?float}
     */
    public function chiTieuCaNhan(): array
    {
        /** @var User $user */
        $user = Auth::user();
        $thang = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $doanhSo = BaoCaoBanHang::doanhSoCaNhanThang($user, $thang);
        $chiTieu = BaoCaoBanHang::chiTieuCuaNguoi($user, $thang);

        return ['doanh_so' => $doanhSo, 'chi_tieu' => $chiTieu, 'phan_tram' => BaoCaoBanHang::phanTramDat($doanhSo, $chiTieu)];
    }

    /**
     * % đạt chỉ tiêu của cửa hàng đang quản lý tháng này; null nếu không giữ quyền hoặc không quản lý một cửa hàng.
     *
     * @return array{ten: string, tien_te: string, doanh_thu: int, chi_tieu: ?int, phan_tram: ?float}|null
     */
    public function chiTieuCuaHangDangQuanLy(): ?array
    {
        /** @var User $user */
        $user = Auth::user();

        if (! $user->can(BaoCaoBanHang::QUYEN_DAT_CHI_TIEU_THANG)) {
            return null;
        }

        $donVi = $user->activeUnit();

        if ($donVi === null || $donVi->type !== OrgUnitType::Store) {
            return null;
        }

        $thang = CarbonImmutable::now('Asia/Ho_Chi_Minh');
        $doanhThu = BaoCaoBanHang::doanhThuCuaHangThang($donVi, $thang);
        $chiTieu = BaoCaoBanHang::chiTieuCuaHang($donVi, $thang);

        return ['ten' => $donVi->name, 'tien_te' => OrgUnit::tienTeCua($donVi->id), 'doanh_thu' => $doanhThu, 'chi_tieu' => $chiTieu, 'phan_tram' => BaoCaoBanHang::phanTramDat($doanhThu, $chiTieu)];
    }
}
