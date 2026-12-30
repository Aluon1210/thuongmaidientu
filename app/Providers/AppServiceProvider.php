<?php

namespace App\Providers;

use App\Models\Anh;
use App\Models\BienThe;
use App\Models\GiaBanTheoNuoc;
use App\Models\NhomHang;
use App\Models\PhieuChuyenKho;
use App\Models\PhieuKiemKe;
use App\Models\PhieuNhapHang;
use App\Models\SanPham;
use App\Modules\BanTaiQuay\Models\CaLam;
use App\Modules\BaoCao\Actions\TinhHoaHong;
use App\Modules\BaoHanh\Models\PhieuBaoHanh;
use App\Modules\BaoHanh\Policies\PhieuBaoHanhPolicy;
use App\Modules\DonTrucTuyen\Actions\ChotDonChoTraTien;
use App\Modules\DonTrucTuyen\Events\DonDaHuy;
use App\Modules\DonTrucTuyen\Events\DonHoanThanh;
use App\Modules\DonTrucTuyen\Models\DonHang;
use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use App\Modules\HoaDonVanHanh\Listeners\LapHoaDonKhiDonXong;
use App\Modules\HoaDonVanHanh\Support\BaoNguoiTruc;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDon;
use App\Modules\HoaDonVanHanh\Support\DuongTruyenHoaDonGiaLap;
use App\Modules\KhachHang\Actions\GuiThuTriAn;
use App\Modules\KhachHang\Actions\TichDiem;
use App\Modules\KhachHang\Models\KhachHang;
use App\Modules\Nen\Models\OrgUnit;
use App\Modules\Nen\Models\User;
use App\Modules\NoiDung\Models\BaiViet;
use App\Modules\NoiDung\Models\BinhLuan;
use App\Modules\NoiDung\Models\ChuyenMuc;
use App\Modules\NoiDung\Models\DanhGia;
use App\Modules\ThanhToan\Events\TienDaVe;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles;
use Carbon\CarbonImmutable;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use RuntimeException;
use Spatie\Backup\Events\BackupHasFailed;
use Spatie\Backup\Events\CleanupHasFailed;
use Spatie\Backup\Events\UnhealthyBackupWasFound;

class AppServiceProvider extends ServiceProvider
{
    /** Cot Filament co gia tri la ten rieng, lien he hoac ma: giu nguyen khi dich tu dong. */
    public const COT_GIU_NGUYEN = '/(^|\\.)(id|name|code|ho_ten|ten_nguoi_nhan|so_dien_thoai\\w*|phone|email|dia_chi\\w*|address|so_seri|imei|ma_\\w+|ip_\\w+|tai_khoan|chung_tu)$/';

    /**
     * Register any application services.
     */
    public function register(): void
    {
        // composer dev: nhan ket noi tu may khac cung mang LAN (dien thoai, may tinh bang), mo bang http://<IP may>:8000.
        DevCommands::artisan('serve --host=0.0.0.0 --port=8000', 'server');

        $this->app->singleton(DuongTruyenHoaDon::class, function (Application $app): DuongTruyenHoaDon {
            $driver = config('services.hoa_don_dien_tu.driver');

            return match ($driver) {
                'gia_lap' => $app->make(DuongTruyenHoaDonGiaLap::class),
                default => throw new RuntimeException("Chưa có bản truyền hóa đơn điện tử cho driver \"{$driver}\". Cấu hình HOA_DON_DIEN_TU_DRIVER=gia_lap hoặc thêm bản thật."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::policy(PhieuBaoHanh::class, PhieuBaoHanhPolicy::class);

        RateLimiter::for('dich-ngon-ngu', fn (Request $request): array => [
            Limit::perMinute((int) config('ngon-ngu.yeu_cau_phien'))->by('dich-phien:'.$request->session()->getId()),
            Limit::perMinute((int) config('ngon-ngu.yeu_cau_ip'))->by('dich-ip:'.$request->ip()),
        ]);

        // Bo dich bo qua ten nguoi, don vi, lien he va ma; nhan dien theo ten cot.
        $giuNguyen = function (TextColumn|TextEntry $o): void {
            if (preg_match(self::COT_GIU_NGUYEN, $o->getName())) {
                $o->extraAttributes(['translate' => 'no'], merge: true);
            }
        };
        // Nut nho va bang vai tro cua Shield (khong sua duoc trong thu vien): VH-17.
        FilamentView::registerRenderHook(PanelsRenderHook::STYLES_AFTER, fn (): View => view('filament.nut-bam'));
        Table::configureUsing(function (Table $table): void {
            if ($table->getLivewire() instanceof ListRoles) {
                $table->stackedOnMobile();
            }
        });

        TextColumn::configureUsing($giuNguyen);
        TextEntry::configureUsing($giuNguyen);

        // Ten ngan cho quan he da hinh cua danh muc. User, OrgUnit giu nguyen ten lop cu lam khoa
        // (NM-09 dot 2): model_has_roles, notifications, activity_log dang luu "App\Models\User"/
        // "App\Models\OrgUnit", doi khoa se lam moi nguoi mat vai tro da gan. Khong dung enforceMorphMap:
        // cac bang khac van con luu ten lop that o noi chua kiem het.
        Relation::morphMap([
            'anh' => Anh::class, 'san_pham' => SanPham::class, 'bien_the' => BienThe::class, 'gia_ban_theo_nuoc' => GiaBanTheoNuoc::class, 'nhom_hang' => NhomHang::class,
            'phieu_bao_hanh' => PhieuBaoHanh::class,
            'don_hang' => DonHang::class, 'phieu_nhap_hang' => PhieuNhapHang::class, 'phieu_kiem_ke' => PhieuKiemKe::class,
            'phieu_chuyen_kho' => PhieuChuyenKho::class, 'bai_viet' => BaiViet::class, 'chuyen_muc' => ChuyenMuc::class,
            'ca_lam' => CaLam::class, 'khach_hang' => KhachHang::class, 'danh_gia' => DanhGia::class, 'binh_luan' => BinhLuan::class,
            'App\Models\User' => User::class, 'App\Models\OrgUnit' => OrgUnit::class,
        ]);

        // Danh muc trang khach dang dem thi dem lai khi san pham, gia, nhom hang hay cua hang doi (ton: xem GhiKho).
        foreach ([SanPham::class, BienThe::class, GiaBanTheoNuoc::class, NhomHang::class, OrgUnit::class] as $lop) {
            $lop::saved(DanhMucWeb::xoaDem(...));
            $lop::deleted(DanhMucWeb::xoaDem(...));
        }

        Event::listen(DonHoanThanh::class, TichDiem::class);
        // Dang ky sau TichDiem: thu tri an doc so diem vua cong.
        Event::listen(DonHoanThanh::class, GuiThuTriAn::class);
        Event::listen(DonDaHuy::class, [TichDiem::class, 'thuHoi']);
        Event::listen(DonHoanThanh::class, TinhHoaHong::class);
        Event::listen(DonDaHuy::class, [TinhHoaHong::class, 'huy']);
        Event::listen(DonHoanThanh::class, LapHoaDonKhiDonXong::class);
        Event::listen(DonDaHuy::class, [LapHoaDonKhiDonXong::class, 'huy']);
        Event::listen(TienDaVe::class, ChotDonChoTraTien::class);
        // Thu cho nguoi truc (VH-04).
        Event::listen(JobFailed::class, [BaoNguoiTruc::class, 'viecHong']);
        Event::listen([BackupHasFailed::class, CleanupHasFailed::class], [BaoNguoiTruc::class, 'saoLuuHong']);
        Event::listen(UnhealthyBackupWasFound::class, [BaoNguoiTruc::class, 'saoLuuKhongDat']);

        // Moi lan tim nguoi dung de dang nhap (mat khau, passkey, "ghi nho", phien dang mo) deu bo qua tai khoan da tat.
        Auth::provider('active-users', fn (Application $app, array $config): EloquentUserProvider => (new EloquentUserProvider($app->make(Hasher::class), $config['model']))
            ->withQuery(fn (Builder $query): Builder => $query->where('is_active', true)));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
