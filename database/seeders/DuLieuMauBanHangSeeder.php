<?php

namespace Database\Seeders;

use App\Modules\DonTrucTuyen\Support\DanhMucWeb;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter as RateLimiterFacade;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Activitylog\Models\Activity;

/**
 * Kich ban van hanh mau lon, chi chay khi goi ro: php artisan db:seed --class=DuLieuMauBanHangSeeder
 * Chay lai thi lam tiep buoc con thieu, khong tao trung. Khong gui thu that: thu, hang doi, bo dem deu gia lap trong luot chay.
 */
class DuLieuMauBanHangSeeder extends Seeder
{
    public function run(BuocVanHanhMau $buoc, TaoDanhMucVanHanhMau $danhMuc, ToChucVanHanhMau $toChuc, KhoVanHanhMau $kho, DonVanHanhMau $don): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Dữ liệu mẫu chỉ chạy trên máy phát triển.');
        }
        $matKhau = (string) config('du-lieu-mau.mat_khau');
        if (mb_strlen($matKhau) < 8) {
            throw new RuntimeException('Đặt DU_LIEU_MAU_MAT_KHAU (từ 8 ký tự) trong tệp .env rồi chạy lại.');
        }

        $khoa = Cache::lock('du-lieu-mau:'.DB::getDatabaseName(), 7200);
        if (! $khoa->get()) {
            throw new RuntimeException('Một lượt tạo dữ liệu mẫu khác đang chạy.');
        }
        $cu = config()->getMany(['cache.default', 'queue.default', 'mail.default', 'services.hoa_don_dien_tu.driver']);
        $gioiHan = app(RateLimiter::class);

        try {
            config(['cache.default' => 'array', 'queue.default' => 'sync', 'mail.default' => 'array', 'services.hoa_don_dien_tu.driver' => 'gia_lap']);
            $this->datGioiHan(new RateLimiter(Cache::store('array')));

            $danhMuc->kiemTra();
            $toChuc->kiemTra();
            $moc = $this->moc($buoc);

            // Nen tang co truoc don cu nhat (400 ngay) de hang nhap truoc khi ban.
            BuocVanHanhMau::luc($moc->subDays(430));
            $hang = $danhMuc->sanPham();
            $khach = $danhMuc->khach($matKhau);
            $nhanSu = $toChuc->nhanSu($matKhau);
            $ncc = $toChuc->nhaCungCap();
            $phanBo = KhoVanHanhMau::phanBo($hang);
            $kho->nhap($moc, $hang, $ncc);
            $kho->chuyen($moc, $phanBo, $nhanSu);
            $don->chay($moc, $khach, $nhanSu, $phanBo);

            BuocVanHanhMau::luc(null);
            $danhMuc->anh();
            $this->banKe();
        } finally {
            BuocVanHanhMau::luc(null);
            config($cu);
            $this->datGioiHan($gioiHan);
            $khoa->release();
            DanhMucWeb::xoaDem();
        }
    }

    private function datGioiHan(RateLimiter $gioiHan): void
    {
        app()->instance(RateLimiter::class, $gioiHan);
        RateLimiterFacade::clearResolvedInstance(RateLimiter::class);
    }

    /** Moc cua ca lich: 10 gio sang gan nhat da qua it nhat mot gio. Luu lai de lan chay sau khong doi lich. */
    private function moc(BuocVanHanhMau $buoc): CarbonImmutable
    {
        if ($cu = $buoc->daLam('moc')) {
            return CarbonImmutable::parse((string) $cu->properties->get('moc'));
        }
        $moc = CarbonImmutable::now('Asia/Ho_Chi_Minh')->setTime(10, 0);
        if ($moc->isAfter(now()->subHour())) {
            $moc = $moc->subDay();
        }
        $moc = $moc->utc();
        activity('du_lieu_mau')->withProperties(['moc' => $moc->toIso8601String()])->log(BuocVanHanhMau::MA.':moc');

        return $moc;
    }

    /** Ban ke de tra cuu, khong co mat khau. */
    private function banKe(): void
    {
        $chungTu = Activity::query()->where('log_name', 'du_lieu_mau')->where('description', 'like', BuocVanHanhMau::MA.':%')->orderBy('id')->get()
            ->filter(fn (Activity $a): bool => $a->properties->has('bang'))
            ->map(fn (Activity $a): array => ['buoc' => str_replace(BuocVanHanhMau::MA.':', '', (string) $a->description), 'bang' => $a->properties->get('bang'), 'id' => $a->properties->get('id')])->values();
        $duongDan = ['don_hang' => '/admin/don-hang/', 'phieu_nhap_hang' => '/admin/phieu-nhap/', 'phieu_chuyen_kho' => '/admin/phieu-chuyen-kho/', 'phieu_bao_hanh' => '/admin/bao-hanh/'];
        $taiKhoan = DB::table('users as u')->leftJoin('model_has_roles as pc', 'pc.model_id', '=', 'u.id')->leftJoin('roles as r', 'r.id', '=', 'pc.role_id')
            ->leftJoin('org_units as dv', 'dv.id', '=', 'pc.org_unit_id')->whereIn('u.id', $chungTu->where('bang', 'users')->pluck('id'))
            ->orderBy('u.id')->get(['u.email', 'u.name as ten', 'r.name as vai_tro', 'dv.code as don_vi']);
        Storage::disk('local')->put('du-lieu-mau/ban-ke.json', (string) json_encode([
            'tai_khoan' => $taiKhoan,
            'chung_tu' => $chungTu->map(fn (array $c): array => $c + (isset($duongDan[$c['bang']]) ? ['lien_ket' => url($duongDan[$c['bang']].$c['id'])] : [])),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        foreach ($chungTu->unique(fn (array $c): string => $c['bang'].$c['id'])->countBy('bang') as $bang => $so) {
            $this->command?->info("{$bang}: {$so}");
        }
    }
}
